<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

class AddSuperadminRelatedFieldsBusiness extends Migration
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
                if (! Schema::hasColumn('business', 'created_by')) {
                    $table->integer('created_by')->nullable()->after('ref_no_prefixes');
                }
                if (! Schema::hasColumn('business', 'is_active')) {
                    $table->boolean('is_active')->default(true)->after('created_by');
                }
            });
        }

        DB::table('system')->updateOrInsert(['key' => 'default_business_active_status'], ['value' => 1]);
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
