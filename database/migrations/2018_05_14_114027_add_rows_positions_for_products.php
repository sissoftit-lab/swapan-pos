<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class AddRowsPositionsForProducts extends Migration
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
                if (! Schema::hasColumn('business', 'enable_row')) {
                    $table->boolean('enable_row')->after('enable_racks')->default(false);
                }
                if (! Schema::hasColumn('business', 'enable_position')) {
                    $table->boolean('enable_position')->after('enable_row')->default(false);
                }
            });
        }

        if (Schema::hasTable('product_racks')) {
            Schema::table('product_racks', function (Blueprint $table) {
                if (! Schema::hasColumn('product_racks', 'row')) {
                    $table->string('row')->after('rack')->nullable();
                }
                if (! Schema::hasColumn('product_racks', 'position')) {
                    $table->string('position')->after('row')->nullable();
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
            $table->dropColumn('enable_row');
            $table->dropColumn('enable_position');
        });

        Schema::table('product_racks', function (Blueprint $table) {
            $table->dropColumn('row');
            $table->dropColumn('position');
        });
    }
}
