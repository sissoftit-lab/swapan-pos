<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class AddChangesForSrNumberInProductsAndSaleLinesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if (Schema::hasTable('products')) {
            Schema::table('products', function (Blueprint $table) {
                if (! Schema::hasColumn('products', 'enable_sr_no')) {
                    $table->boolean('enable_sr_no')->default(0)->after('expiry_period_type');
                }
            });
        }
        if (Schema::hasTable('transaction_sell_lines')) {
            Schema::table('transaction_sell_lines', function (Blueprint $table) {
                if (! Schema::hasColumn('transaction_sell_lines', 'sell_line_note')) {
                    $table->text('sell_line_note', 300)->nullable()->after('tax_id');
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
        //
    }
}
