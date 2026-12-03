<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Restores data lost when old migrations were re-run on 2026-12-02:
 * blank transactions.type, blank transaction_payments.method and the dropped
 * stock_adjustment_lines rows. Values come from a clean dump taken before that.
 */
class RepairLostData extends Command
{
    protected $signature = 'pos:repairLostData
                            {--apply : Write the changes (default is a report only)}
                            {--force : Do not ask for confirmation}';

    protected $description = 'Restore blank transaction types, payment methods and lost stock adjustment lines';

    private const TYPES = ['purchase', 'sell', 'expense', 'stock_adjustment', 'sell_transfer', 'purchase_transfer',
        'opening_stock', 'sell_return', 'opening_balance', 'purchase_return', 'stock_return'];

    private const LINE_COLUMNS = ['id', 'transaction_id', 'product_id', 'variation_id', 'quantity', 'unit_price',
        'removed_purchase_line', 'lot_no_line_id', 'created_at', 'updated_at'];

    public function handle(): int
    {
        $data = json_decode(file_get_contents(database_path('repair/lost-data-2026-12-02.json')), true, 512, JSON_THROW_ON_ERROR);

        // The data file holds UTC timestamps. Strict mode makes a bad value fail instead of becoming ''.
        DB::statement("SET SESSION time_zone = '+00:00', sql_mode = 'STRICT_ALL_TABLES,NO_ENGINE_SUBSTITUTION'");

        $this->info('Database: ' . DB::getDatabaseName());

        $types = $this->planTypes($data['types']);
        $methods = $this->planMethods($data['payments']);
        $lines = $this->planLines($data['lines']);

        if ($lines === null) {
            return self::FAILURE;
        }

        if (! $this->option('apply')) {
            $this->warn('Report only, nothing was changed. Back up the database, then run again with --apply.');

            return self::SUCCESS;
        }

        if (! $this->option('force') && ! $this->confirm('Do you have a fresh backup, and is nobody using the POS right now?')) {
            return self::FAILURE;
        }

        // ALTER TABLE cannot be rolled back, but these only widen the columns.
        $this->widenColumns();

        DB::transaction(function () use ($types, $methods, $lines) {
            foreach ($types as $type => $ids) {
                foreach (array_chunk($ids, 500) as $chunk) {
                    DB::table('transactions')->whereIn('id', $chunk)->where('type', '')->update(['type' => $type]);
                }
            }

            foreach ($methods as $method => $ids) {
                DB::table('transaction_payments')->whereIn('id', $ids)->where('method', '')->update(['method' => $method]);
            }

            foreach ($lines['renumber'] as [$oldId, $newId, $createdAt]) {
                DB::table('stock_adjustment_lines')->where('id', $oldId)->update(['id' => $newId]);
                // Old mappings can share this id, so only move those made with the new line.
                DB::table('transaction_sell_lines_purchase_lines')
                    ->where('stock_adjustment_line_id', $oldId)
                    ->where('created_at', '>=', $createdAt)
                    ->update(['stock_adjustment_line_id' => $newId]);
            }

            foreach (array_chunk($lines['insert'], 500) as $chunk) {
                DB::table('stock_adjustment_lines')->insert($chunk);
            }
        });

        if ($lines['insert']) {
            DB::statement('ALTER TABLE stock_adjustment_lines AUTO_INCREMENT = ' . (int) $lines['next_id']);
        }

        $this->info('Done. Blank types left: ' . DB::table('transactions')->where('type', '')->count()
            . ', blank payment methods left: ' . DB::table('transaction_payments')->where('method', '')->count()
            . ', stock adjustment lines: ' . DB::table('stock_adjustment_lines')->count());

        return self::SUCCESS;
    }

    private function planTypes(array $saved): array
    {
        $known = [];
        foreach ($saved as [$id, $type, $createdAt]) {
            $known[$id] = [$type, $createdAt];
        }

        $blank = DB::table('transactions as t')
            ->leftJoin('transactions as p', 'p.id', '=', 't.return_parent_id')
            ->where('t.type', '')
            ->get(['t.id', 't.created_at', 't.status', 't.contact_id', 't.payment_status', 't.adjustment_type',
                't.opening_stock_product_id', 't.transfer_parent_id', 'p.type as parent_type']);

        $plan = [];
        $fromDump = $inferred = 0;
        $unknown = [];

        foreach ($blank as $row) {
            if (isset($known[$row->id]) && $known[$row->id][1] === $row->created_at) {
                $type = $known[$row->id][0];
                $fromDump++;
            } elseif ($type = $this->inferType($row)) {
                $inferred++;
            } else {
                $unknown[] = $row->id;
                continue;
            }
            $plan[$type][] = $row->id;
        }

        $this->line("Blank transaction types: {$blank->count()} (from dump: {$fromDump}, worked out from other columns: {$inferred}, unknown: " . count($unknown) . ')');
        foreach ($plan as $type => $ids) {
            $this->line("  {$type}: " . count($ids));
        }
        if ($unknown) {
            $this->warn('  Check by hand, will stay blank: ' . implode(', ', array_slice($unknown, 0, 50)));
        }

        return $plan;
    }

    /** For rows created after the dump. These rules matched the clean dump with no wrong answers. */
    private function inferType(object $row): ?string
    {
        return match (true) {
            $row->opening_stock_product_id !== null => 'opening_stock',
            $row->adjustment_type !== null => 'stock_adjustment',
            $row->parent_type === 'sell' => 'sell_return',
            $row->parent_type === 'purchase' => 'purchase_return',
            $row->status === 'received' && $row->contact_id !== null
                && $row->payment_status === null && $row->transfer_parent_id === null => 'stock_return',
            default => null,
        };
    }

    private function planMethods(array $saved): array
    {
        $blank = DB::table('transaction_payments')->where('method', '')->pluck('created_at', 'id');

        $plan = [];
        $count = 0;
        foreach ($saved as [$id, $method, $createdAt]) {
            if (isset($blank[$id]) && $blank[$id] === $createdAt) {
                $plan[$method][] = $id;
                $count++;
            }
        }
        $this->line("Blank payment methods: {$blank->count()} (restorable from dump: {$count}; 28 were already blank in the dump)");

        return $plan;
    }

    private function planLines(array $saved): ?array
    {
        $none = ['renumber' => [], 'insert' => [], 'next_id' => 0];
        $savedTransaction = array_column($saved, 1, 0);
        $live = DB::table('stock_adjustment_lines')->orderBy('id')->get(['id', 'transaction_id', 'created_at']);

        $original = $live->filter(fn ($l) => isset($savedTransaction[$l->id]) && (int) $savedTransaction[$l->id] === (int) $l->transaction_id);
        if ($original->isNotEmpty()) {
            $this->line("Stock adjustment lines: {$original->count()} original lines are present, the table was not emptied. Nothing to restore.");

            return $none;
        }

        $existing = DB::table('transactions')->whereIn('id', array_unique(array_values($savedTransaction)))->pluck('id')->flip();
        $products = DB::table('products')->pluck('id')->flip();
        $variations = DB::table('variations')->pluck('id')->flip();
        $insert = [];
        foreach ($saved as $line) {
            if (isset($existing[$line[1]], $products[$line[2]], $variations[$line[3]])) {
                $insert[] = array_combine(self::LINE_COLUMNS, $line);
            }
        }

        $lastSaved = max(array_column($saved, 0));
        $lastSavedAt = max(array_column($saved, 8));
        $next = 1 + max($lastSaved, (int) $live->max('id'),
            (int) DB::table('transaction_sell_lines_purchase_lines')->max('stock_adjustment_line_id'));

        // Lines added after the table was emptied reuse old ids, so move them out of the way.
        $renumber = [];
        foreach ($live as $line) {
            if ($line->id > $lastSaved) {
                continue;
            }
            if ($line->created_at === null || $line->created_at <= $lastSavedAt) {
                $this->error("Stock adjustment line {$line->id} is not newer than the dump. Stopping, please check it by hand.");

                return null;
            }
            $renumber[] = [$line->id, $next++, $line->created_at];
        }

        $this->line('Stock adjustment lines: table was emptied. To restore: ' . count($insert)
            . ', skipped (transaction, product or variation no longer exists): ' . (count($saved) - count($insert))
            . ', newer lines to renumber: ' . count($renumber));

        return ['renumber' => $renumber, 'insert' => $insert, 'next_id' => $next];
    }

    private function widenColumns(): void
    {
        $type = $this->columnType('transactions', 'type');
        if (str_starts_with($type, 'enum(')) {
            $missing = array_filter(self::TYPES, fn ($t) => ! str_contains($type, "'{$t}'"));
            if ($missing) {
                $enum = substr($type, 0, -1) . ",'" . implode("','", $missing) . "')";
                DB::statement("ALTER TABLE transactions MODIFY COLUMN type {$enum} DEFAULT NULL");
            }
        }

        if (str_starts_with($this->columnType('transaction_payments', 'method'), 'enum(')) {
            DB::statement('ALTER TABLE transaction_payments MODIFY COLUMN method VARCHAR(50) DEFAULT NULL');
        }
    }

    private function columnType(string $table, string $column): string
    {
        return DB::selectOne(
            'SELECT COLUMN_TYPE AS column_type FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?',
            [$table, $column]
        )->column_type;
    }
}
