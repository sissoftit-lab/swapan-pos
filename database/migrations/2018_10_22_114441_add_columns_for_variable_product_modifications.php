<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class AddColumnsForVariableProductModifications extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if (Schema::hasTable('product_variations')) {
            Schema::table('product_variations', function (Blueprint $table) {
                if (! Schema::hasColumn('product_variations', 'variation_template_id')) {
                    $table->integer('variation_template_id')->nullable()->after('id');
                }
            });
        }
        
        if (Schema::hasTable('variations')) {
            Schema::table('variations', function (Blueprint $table) {
                if (! Schema::hasColumn('variations', 'variation_value_id')) {
                    $table->integer('variation_value_id')->nullable()->after('product_variation_id');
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
