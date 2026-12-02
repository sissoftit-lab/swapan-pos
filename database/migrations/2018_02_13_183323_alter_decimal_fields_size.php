<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

class AlterDecimalFieldsSize extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        $notNull0 = "NOT NULL DEFAULT 0";

        // [table, column, extra column definition]
        $columns = [
            ['business', 'default_sales_discount', ''],

            ['transactions', 'total_before_tax', $notNull0],
            ['transactions', 'tax_amount', $notNull0],
            ['transactions', 'shipping_charges', $notNull0],
            ['transactions', 'final_total', $notNull0],
            ['transactions', 'exchange_rate', "NOT NULL DEFAULT 1"],

            ['variations', 'default_purchase_price', ''],
            ['variations', 'dpp_inc_tax', $notNull0],
            ['variations', 'profit_percent', $notNull0],
            ['variations', 'default_sell_price', ''],
            ['variations', 'sell_price_inc_tax', ''],

            ['purchase_lines', 'purchase_price', ''],
            ['purchase_lines', 'purchase_price_inc_tax', $notNull0],
            ['purchase_lines', 'item_tax', ''],

            ['transaction_sell_lines', 'unit_price', ''],
            ['transaction_sell_lines', 'unit_price_inc_tax', ''],
            ['transaction_sell_lines', 'item_tax', ''],

            ['cash_registers', 'closing_amount', $notNull0],

            ['variation_location_details', 'qty_available', ''],

            ['transaction_payments', 'amount', $notNull0],

            ['cash_register_transactions', 'amount', $notNull0],
        ];

        foreach ($columns as [$table, $column, $definition]) {
            $current = DB::selectOne(
                "SELECT DATA_TYPE, NUMERIC_PRECISION, NUMERIC_SCALE FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?",
                [$table, $column]
            );

            // Each MODIFY rebuilds the whole table, so skip columns that are
            // missing or already DECIMAL(20,2) or wider.
            if (! $current) {
                continue;
            }
            if (strtolower($current->DATA_TYPE) === 'decimal'
                && $current->NUMERIC_PRECISION >= 20
                && $current->NUMERIC_SCALE >= 2) {
                continue;
            }

            DB::statement("ALTER TABLE `{$table}` MODIFY COLUMN `{$column}` DECIMAL(20,2) {$definition}");
        }
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        //
    }
}
