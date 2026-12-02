<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class AddInlineDiscountFieldsInPurchaseLines extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if (Schema::hasTable('purchase_lines')) {
            Schema::table('purchase_lines', function (Blueprint $table) {
                if (! Schema::hasColumn('purchase_lines', 'pp_without_discount')) {
                    $table->decimal('pp_without_discount', 20, 2)->after('quantity')->default(0)->comment('Purchase price before inline discounts');
                }
                if (! Schema::hasColumn('purchase_lines', 'discount_percent')) {
                    $table->decimal('discount_percent', 5, 2)->after('pp_without_discount')->default(0)->comment('Inline discount percentage');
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
        Schema::table('purchase_lines', function (Blueprint $table) {
            //
        });
    }
}
