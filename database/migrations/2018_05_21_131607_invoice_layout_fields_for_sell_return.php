<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class InvoiceLayoutFieldsForSellReturn extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if (Schema::hasTable('invoice_layouts')) {
            Schema::table('invoice_layouts', function (Blueprint $table) {
                if (! Schema::hasColumn('invoice_layouts', 'cn_heading')) {
                    $table->string('cn_heading')->after('design')->nullable()->comment("cn = credit note");
                }
                if (! Schema::hasColumn('invoice_layouts', 'cn_no_label')) {
                    $table->string('cn_no_label')->after('cn_heading')->nullable();
                }
                if (! Schema::hasColumn('invoice_layouts', 'cn_amount_label')) {
                    $table->string('cn_amount_label')->after('cn_no_label')->nullable();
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
        Schema::table('invoice_layouts', function (Blueprint $table) {
            //
        });
    }
}
