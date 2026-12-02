<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class AddCustomFieldsToProductsTable extends Migration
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
                if (! Schema::hasColumn('products', 'product_custom_field1')) {
                    $table->string('product_custom_field1')->nullable()->after('weight');
                }
                if (! Schema::hasColumn('products', 'product_custom_field2')) {
                    $table->string('product_custom_field2')->nullable()->after('product_custom_field1');
                }
                if (! Schema::hasColumn('products', 'product_custom_field3')) {
                    $table->string('product_custom_field3')->nullable()->after('product_custom_field2');
                }
                if (! Schema::hasColumn('products', 'product_custom_field4')) {
                    $table->string('product_custom_field4')->nullable()->after('product_custom_field3');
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
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn('product_custom_field1');
            $table->dropColumn('product_custom_field2');
            $table->dropColumn('product_custom_field3');
            $table->dropColumn('product_custom_field4');
        });
    }
}
