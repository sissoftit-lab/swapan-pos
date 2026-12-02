<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class AddEnabledModulesBusinessTable extends Migration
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
                if (! Schema::hasColumn('business', 'enabled_modules')) {                    $table->text('enabled_modules')
                    ->after('currency_symbol_placement')
                    ->nullable();                }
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
