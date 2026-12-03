<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

class AddNewPaymentMethodsToTransactionPaymentsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        // Only widen the original enum. On a varchar column this would blank methods such as 'bkash' and 'advance'.
        $method = DB::selectOne(
            "SELECT COLUMN_TYPE FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'transaction_payments' AND COLUMN_NAME = 'method'"
        );
        if ($method && strpos($method->COLUMN_TYPE, 'enum(') === 0 && strpos($method->COLUMN_TYPE, "'custom_pay_1'") === false) {
            DB::statement("ALTER TABLE transaction_payments MODIFY COLUMN method ENUM('cash','card', 'cheque', 'bank_transfer', 'custom_pay_1', 'custom_pay_2', 'custom_pay_3', 'other')");
        }

        if (Schema::hasTable('transaction_payments')) {
            Schema::table('transaction_payments', function (Blueprint $table) {
                if (! Schema::hasColumn('transaction_payments', 'transaction_no')) {
                    $table->string('transaction_no')->nullable()->after('method');
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('transaction_payments', function (Blueprint $table) {
            //
        });
    }
}
