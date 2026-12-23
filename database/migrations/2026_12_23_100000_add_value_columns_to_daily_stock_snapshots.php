<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddValueColumnsToDailyStockSnapshots extends Migration
{
    public function up()
    {
        Schema::table('daily_stock_snapshots', function (Blueprint $table) {
            $table->decimal('opening_value', 22, 4)->default(0)->after('closing_stock');
            $table->decimal('purchase_value', 22, 4)->default(0)->after('opening_value');
            $table->decimal('sell_value', 22, 4)->default(0)->after('purchase_value');
            $table->decimal('adjustment_value', 22, 4)->default(0)->after('sell_value');
            $table->decimal('total_stock_value', 22, 4)->default(0)->after('adjustment_value');
        });
    }

    public function down()
    {
        Schema::table('daily_stock_snapshots', function (Blueprint $table) {
            $table->dropColumn(['opening_value', 'purchase_value', 'sell_value', 'adjustment_value', 'total_stock_value']);
        });
    }
}
