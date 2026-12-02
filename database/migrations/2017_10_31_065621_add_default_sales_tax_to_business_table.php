<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class AddDefaultSalesTaxToBusinessTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if (Schema::hasTable('business') && ! Schema::hasColumn('business', 'default_sales_tax')) {
            Schema::table('business', function (Blueprint $table) {
                if (! Schema::hasColumn('business', 'default_sales_tax')) {
                    $table->integer('default_sales_tax')->unsigned()->nullable()->after('tax_label_2');
                }
                if (! Schema::hasColumn('business', 'default_sales_tax')) {
                    $table->foreign('default_sales_tax')->references('id')->on('tax_rates');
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
            //
        });
    }
}
