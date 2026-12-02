<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class AddPurchaseLineIdToStockAdjustmentLineTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if (Schema::hasTable('stock_adjustment_lines')) {
            Schema::table('stock_adjustment_lines', function (Blueprint $table) {
                if (! Schema::hasColumn('stock_adjustment_lines', 'purchase_line_id')) {
                    $table->integer('purchase_line_id')->nullable()->after('unit_price');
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
        Schema::table('stock_adjustment_lines', function (Blueprint $table) {
            //
        });
    }
}
