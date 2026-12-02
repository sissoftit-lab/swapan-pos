<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class AddDateFormatAndTimeFormatToBusiness extends Migration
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
                if (! Schema::hasColumn('business', 'date_format')) {
                    $table->string('date_format')->default('m/d/Y')->after('enabled_modules');
                }
                if (! Schema::hasColumn('business', 'time_format')) {
                    $table->enum('time_format', [12, 24])->default(24)->after('date_format');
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
