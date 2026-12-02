<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class AddMoreFieldsToPackagesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('packages', function (Blueprint $table) {
            if (! Schema::hasColumn('packages', 'is_private')) {                $table->boolean('is_private')->default(0)->after('is_active');            }
            if (! Schema::hasColumn('packages', 'is_one_time')) {
                $table->boolean('is_one_time')->default(0)->after('is_private');
            }
            if (! Schema::hasColumn('packages', 'enable_custom_link')) {
                $table->boolean('enable_custom_link')->default(0)->after('is_one_time');
            }
            if (! Schema::hasColumn('packages', 'custom_link')) {
                $table->string('custom_link')->nullable()->after('enable_custom_link');
            }
            if (! Schema::hasColumn('packages', 'custom_link_text')) {
                $table->string('custom_link_text')->nullable()->after('custom_link');
            }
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
