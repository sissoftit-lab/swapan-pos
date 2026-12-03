<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The app saves transactions of type 'stock_return' and payment methods such as
 * 'bkash' and 'advance', but no earlier migration allowed them. With MySQL strict
 * mode off, those values were silently stored as ''.
 */
return new class extends Migration
{
    public function up(): void
    {
        $type = $this->columnType('transactions', 'type');

        // Append to the existing list so that no current value can be lost.
        if ($type !== null && str_starts_with($type, 'enum(') && ! str_contains($type, "'stock_return'")) {
            $enum = substr($type, 0, -1) . ",'stock_return')";
            DB::statement("ALTER TABLE `transactions` MODIFY COLUMN `type` {$enum} DEFAULT NULL");
        }

        $method = $this->columnType('transaction_payments', 'method');

        if ($method !== null && str_starts_with($method, 'enum(')) {
            DB::statement('ALTER TABLE `transaction_payments` MODIFY COLUMN `method` VARCHAR(50) DEFAULT NULL');
        }
    }

    public function down(): void
    {
        // Not reversible: narrowing these columns would blank existing rows.
    }

    private function columnType(string $table, string $column): ?string
    {
        $row = DB::selectOne(
            'SELECT COLUMN_TYPE AS column_type FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?',
            [$table, $column]
        );

        return $row?->column_type;
    }
};
