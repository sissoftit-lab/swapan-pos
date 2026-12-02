<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class AddTransactionEditDaysToBusinessTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if (Schema::hasTable('business')) {
            Schema::table('business', function (Blueprint $table) {
                if (! Schema::hasColumn('business', 'transaction_edit_days')) {
                    $table->integer('transaction_edit_days')->unsigned()->after('p_exchange_rate')->default(30);
                }
                if (! Schema::hasColumn('business', 'stock_expiry_alert_days')) {
                    $table->integer('stock_expiry_alert_days')->unsigned()->after('transaction_edit_days')->default(30);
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
        Schema::table('business', function (Blueprint $table) {
            $table->dropColumn('transaction_edit_days');
        });
    }
}
