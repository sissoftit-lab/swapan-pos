<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

class AddPaidOnIndexToTransactionPayments extends Migration
{
    public function up()
    {
        $exists = DB::select("SHOW INDEX FROM `transaction_payments` WHERE Key_name = 'idx_tp_paid_on'");
        if (empty($exists)) {
            DB::statement('ALTER TABLE `transaction_payments` ADD INDEX `idx_tp_paid_on` (`paid_on`, `transaction_id`)');
        }
    }

    public function down()
    {
        DB::statement('ALTER TABLE `transaction_payments` DROP INDEX `idx_tp_paid_on`');
    }
}
