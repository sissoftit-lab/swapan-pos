<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class AddCustomFiledsToContactsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if (Schema::hasTable('contacts')) {
            Schema::table('contacts', function (Blueprint $table) {
                if (! Schema::hasColumn('contacts', 'custom_field1')) {
                    $table->string('custom_field1')->nullable()->after('customer_group_id');
                }
                if (! Schema::hasColumn('contacts', 'custom_field2')) {
                    $table->string('custom_field2')->nullable()->after('custom_field1');
                }
                if (! Schema::hasColumn('contacts', 'custom_field3')) {
                    $table->string('custom_field3')->nullable()->after('custom_field2');
                }
                if (! Schema::hasColumn('contacts', 'custom_field4')) {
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
        Schema::table('contacts', function (Blueprint $table) {
            //
        });
    }
}
