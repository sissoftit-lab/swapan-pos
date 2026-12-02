<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * purchase_line_id is filtered on when calculating stock (dashboard opening/closing stock),
 * but had no index, so every lookup scanned the whole table.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transaction_sell_lines_purchase_lines', function (Blueprint $table) {
            $table->index('purchase_line_id');
        });
    }

    public function down(): void
    {
        Schema::table('transaction_sell_lines_purchase_lines', function (Blueprint $table) {
            $table->dropIndex(['purchase_line_id']);
        });
    }
};
