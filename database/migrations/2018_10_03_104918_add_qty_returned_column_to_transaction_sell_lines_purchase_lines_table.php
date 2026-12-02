<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class AddQtyReturnedColumnToTransactionSellLinesPurchaseLinesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if (Schema::hasTable('transaction_sell_lines_purchase_lines')) {
            Schema::table('transaction_sell_lines_purchase_lines', function (Blueprint $table) {
                if (! Schema::hasColumn('transaction_sell_lines_purchase_lines', 'qty_returned')) {
                    $table->decimal('qty_returned', 20, 4)->default(0)->after('quantity');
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
    }
}
