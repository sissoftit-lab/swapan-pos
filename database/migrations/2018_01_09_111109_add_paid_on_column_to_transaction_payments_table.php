<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class AddPaidOnColumnToTransactionPaymentsTable extends Migration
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
                if (! Schema::hasColumn('transaction_payments', 'paid_on')) {
                    $table->dateTime('paid_on')->nullable()->after('bank_account_number');
                }
                if (! Schema::hasColumn('transaction_payments', 'created_by')) {
                    $table->integer('created_by')->after('paid_on');
                }

                //Indexing
                if (! Schema::hasColumn('transaction_payments', 'created_by')) {
                    $table->index('created_by');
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
