<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

class AddIndexesForSellsListing extends Migration
{
    private function addIndex($table, $name, $columns)
    {
        $exists = DB::select("SHOW INDEX FROM `$table` WHERE Key_name = ?", [$name]);
        if (empty($exists)) {
            DB::statement("ALTER TABLE `$table` ADD INDEX `$name` ($columns)");
        }
    }

    public function up()
    {
        $this->addIndex('transactions', 'idx_tx_biz_type_status_date', '`business_id`, `type`, `status`, `transaction_date`');
        $this->addIndex('transactions', 'idx_tx_return_parent', '`return_parent_id`');
        $this->addIndex('transaction_payments', 'idx_tp_transaction', '`transaction_id`');
        $this->addIndex('transaction_sell_lines', 'idx_tsl_transaction', '`transaction_id`');
    }

    public function down()
    {
        DB::statement('ALTER TABLE `transactions` DROP INDEX `idx_tx_biz_type_status_date`');
        DB::statement('ALTER TABLE `transactions` DROP INDEX `idx_tx_return_parent`');
        DB::statement('ALTER TABLE `transaction_payments` DROP INDEX `idx_tp_transaction`');
        DB::statement('ALTER TABLE `transaction_sell_lines` DROP INDEX `idx_tsl_transaction`');
    }
}
