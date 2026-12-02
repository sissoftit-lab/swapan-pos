<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class AddSellReturnToTransactionPayments extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if (Schema::hasTable('transaction_payments')) {
            Schema::table('transaction_payments', function (Blueprint $table) {
                if (! Schema::hasColumn('transaction_payments', 'is_return')) {
                    $table->boolean('is_return')->after('transaction_id')->default(false)->comment('Used during sales to return the change');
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
            $table->dropColumn('is_return');
        });
    }
}
