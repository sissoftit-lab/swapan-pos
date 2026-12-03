<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

class AddTypeDateIndexToTransactions extends Migration
{
    public function up()
    {
        $exists = DB::select("SHOW INDEX FROM `transactions` WHERE Key_name = 'idx_tx_biz_type_date'");
        if (empty($exists)) {
            DB::statement('ALTER TABLE `transactions` ADD INDEX `idx_tx_biz_type_date` (`business_id`, `type`, `transaction_date`)');
        }
    }

    public function down()
    {
        DB::statement('ALTER TABLE `transactions` DROP INDEX `idx_tx_biz_type_date`');
    }
}
