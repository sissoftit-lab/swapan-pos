<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class AddEnableInlineTaxColumnToBusinessTable extends Migration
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
                if (! Schema::hasColumn('business', 'enable_inline_tax')) {
                    $table->boolean('enable_inline_tax')->default(1)->after('item_addition_method');
                }
                if (! Schema::hasColumn('business', 'currency_symbol_placement')) {
                    $table->enum('currency_symbol_placement', ['before', 'after'])->after('enable_inline_tax')->default('before');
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
