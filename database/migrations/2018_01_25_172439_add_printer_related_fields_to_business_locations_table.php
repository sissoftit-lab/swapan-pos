<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class AddPrinterRelatedFieldsToBusinessLocationsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if (Schema::hasTable('business_locations')) {
            Schema::table('business_locations', function (Blueprint $table) {
            
                if (! Schema::hasColumn('business_locations', 'print_receipt_on_invoice')) {            
                    $table->boolean('print_receipt_on_invoice')->nullable()->default(1)->after('invoice_layout_id');            
                }

                if (! Schema::hasColumn('business_locations', 'receipt_printer_type')) {

                    $table->enum('receipt_printer_type', ['browser', 'printer'])->default('browser')->after('print_receipt_on_invoice');

                }

                if (! Schema::hasColumn('business_locations', 'printer_id')) {

                    $table->integer('printer_id')->nullable()->after('receipt_printer_type');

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
        Schema::table('business_locations', function (Blueprint $table) {
            //
        });
    }
}
