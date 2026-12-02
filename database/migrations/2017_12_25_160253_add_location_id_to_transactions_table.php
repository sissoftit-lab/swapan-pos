<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class AddLocationIdToTransactionsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if (Schema::hasTable('transactions') && ! Schema::hasColumn('transactions', 'location_id')) {
            Schema::table('transactions', function (Blueprint $table) {
                if (! Schema::hasColumn('transactions', 'location_id')) {
                    $table->integer('location_id')->unsigned()->after('business_id');
                }
                if (! Schema::hasColumn('transactions', 'location_id')) {
                    $table->foreign('location_id')->references('id')->on('business_locations');
                }

                if (! Schema::hasColumn('transactions', 'location_id')) {

                    $table->index('location_id');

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
        Schema::table('transactions', function (Blueprint $table) {
                $table->dropColumn('location_id');
        });
    }
}
