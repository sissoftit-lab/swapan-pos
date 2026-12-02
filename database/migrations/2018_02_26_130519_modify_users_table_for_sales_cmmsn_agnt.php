<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

class ModifyUsersTableForSalesCmmsnAgnt extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        DB::statement("ALTER TABLE users MODIFY COLUMN surname CHAR(10)");

        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $table) {
                if (! Schema::hasColumn('users', 'contact_no')) {
                    $table->char('contact_no', 15)->nullable()->after('language');
                }
                if (! Schema::hasColumn('users', 'address')) {
                    $table->text('address')->nullable()->after('contact_no');
                }
                if (! Schema::hasColumn('users', 'is_cmmsn_agnt')) {
                    $table->boolean('is_cmmsn_agnt')->default(0)->after('business_id');
                }
                if (! Schema::hasColumn('users', 'cmmsn_percent')) {
                    $table->decimal('cmmsn_percent', 4, 2)->default(0)->after('is_cmmsn_agnt');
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
        Schema::table('users', function (Blueprint $table) {
            //
        });
    }
}
