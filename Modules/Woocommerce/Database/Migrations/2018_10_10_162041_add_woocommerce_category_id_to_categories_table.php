<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class AddWoocommerceCategoryIdToCategoriesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('categories', function (Blueprint $table) {
            if (! Schema::hasColumn('categories', 'woocommerce_cat_id')) {                $table->integer('woocommerce_cat_id')->nullable()->after('created_by');            }
        });

        Schema::table('products', function (Blueprint $table) {
            if (! Schema::hasColumn('products', 'woocommerce_product_id')) {                $table->integer('woocommerce_product_id')->nullable()->after('created_by');            }
        });

        Schema::table('transactions', function (Blueprint $table) {
            if (! Schema::hasColumn('transactions', 'woocommerce_order_id')) {                $table->integer('woocommerce_order_id')->nullable()->after('created_by');            }
        });

        Schema::table('transaction_sell_lines', function (Blueprint $table) {
            if (! Schema::hasColumn('transaction_sell_lines', 'woocommerce_line_items_id')) {                $table->integer('woocommerce_line_items_id')->nullable()->after('sell_line_note');            }
        });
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
