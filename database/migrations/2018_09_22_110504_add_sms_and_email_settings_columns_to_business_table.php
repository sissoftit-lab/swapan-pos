<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class AddSmsAndEmailSettingsColumnsToBusinessTable extends Migration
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
                if (! Schema::hasColumn('business', 'email_settings')) {
                    $table->text('email_settings')->nullable()->after('created_by');
                }
                if (! Schema::hasColumn('business', 'sms_settings')) {
                    $table->text('sms_settings')->nullable()->after('email_settings');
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
