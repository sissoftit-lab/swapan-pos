<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class AddItemAdditionMethodToBusinessTable extends Migration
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
                if (! Schema::hasColumn('business', 'item_addition_method')) {
                    $table->boolean('item_addition_method')->default(1)->after('sales_cmsn_agnt');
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
