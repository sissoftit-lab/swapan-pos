<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class AddMfgDateAndExpDatePurchaseLinesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if (Schema::hasTable('purchase_lines')) {
            Schema::table('purchase_lines', function (Blueprint $table) {
                if (! Schema::hasColumn('purchase_lines', 'mfg_date')) {
                    $table->date('mfg_date')->after('tax_id')->nullable();
                }
                if (! Schema::hasColumn('purchase_lines', 'exp_date')) {
                    $table->date('exp_date')->after('mfg_date')->nullable();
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
        Schema::table('purchase_lines', function (Blueprint $table) {
            //
        });
    }
}
