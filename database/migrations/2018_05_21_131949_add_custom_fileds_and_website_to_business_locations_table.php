<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class AddCustomFiledsAndWebsiteToBusinessLocationsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if (Schema::hasTable('business_locations')) {
            Schema::table('business_locations', function (Blueprint $table) {
                if (! Schema::hasColumn('business_locations', 'website')) {
                    $table->string('website')->nullable()->after('email');
                }
                if (! Schema::hasColumn('business_locations', 'custom_field1')) {
                    $table->string('custom_field1')->nullable()->after('website');
                }
                if (! Schema::hasColumn('business_locations', 'custom_field2')) {
                    $table->string('custom_field2')->nullable()->after('custom_field1');
                }
                if (! Schema::hasColumn('business_locations', 'custom_field3')) {
                    $table->string('custom_field3')->nullable()->after('custom_field2');
                }
                if (! Schema::hasColumn('business_locations', 'custom_field4')) {
                    $table->string('custom_field4')->nullable()->after('custom_field3');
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
        Schema::table('business_locations', function (Blueprint $table) {
            //
        });
    }
}
