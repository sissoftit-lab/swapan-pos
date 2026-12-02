<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class AddBusinessSettingsOptions extends Migration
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
                if (! Schema::hasColumn('business', 'enable_brand')) {
                    $table->boolean('enable_brand')->default(true)->after('keyboard_shortcuts');
                }
                if (! Schema::hasColumn('business', 'enable_category')) {
                    $table->boolean('enable_category')->default(true)->after('enable_brand');
                }
                if (! Schema::hasColumn('business', 'enable_sub_category')) {
                    $table->boolean('enable_sub_category')->default(true)->after('enable_category');
                }
                if (! Schema::hasColumn('business', 'enable_price_tax')) {
                    $table->boolean('enable_price_tax')->default(true)->after('enable_sub_category');
                }
                if (! Schema::hasColumn('business', 'enable_purchase_status')) {
                    $table->boolean('enable_purchase_status')->nullable()->default(true)->after('enable_price_tax');
                }
                if (! Schema::hasColumn('business', 'default_unit')) {
                    $table->integer('default_unit')->nullable()->after('enable_purchase_status');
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
