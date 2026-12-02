<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class AddExpiryPeriodAndExpiryPeriodTypeColumnsToProductsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if (Schema::hasTable('products')) {
            Schema::table('products', function (Blueprint $table) {
                if (! Schema::hasColumn('products', 'expiry_period')) {
                    $table->decimal('expiry_period', 4, 2)->after('barcode_type')->nullable();
                }
                if (! Schema::hasColumn('products', 'expiry_period_type')) {
                    $table->enum('expiry_period_type', ['days', 'months'])->after('expiry_period')->nullable();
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
        Schema::table('products', function (Blueprint $table) {
            //
        });
    }
}
