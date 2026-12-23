<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateDailyStockSnapshotsTable extends Migration
{
    public function up()
    {
        Schema::create('daily_stock_snapshots', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('business_id')->unsigned();
            $table->integer('location_id')->unsigned();
            $table->date('stock_date');
            $table->decimal('opening_stock', 22, 4)->default(0);
            $table->decimal('total_purchase', 22, 4)->default(0);
            $table->decimal('total_sell', 22, 4)->default(0);
            $table->decimal('total_adjustment', 22, 4)->default(0);
            $table->decimal('closing_stock', 22, 4)->default(0);
            $table->integer('closed_by')->unsigned()->nullable();
            $table->timestamps();

            $table->unique(['business_id', 'location_id', 'stock_date'], 'dss_business_location_date_unique');
        });
    }

    public function down()
    {
        Schema::dropIfExists('daily_stock_snapshots');
    }
}
