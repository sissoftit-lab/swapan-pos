<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class AddInvoiceSchemeIdAndInvoiceLayoutIdToBusinessLocations extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if (Schema::hasTable('business_locations') && ! Schema::hasColumn('business_locations', 'invoice_scheme_id')) {
            Schema::table('business_locations', function (Blueprint $table) {
                if (! Schema::hasColumn('business_locations', 'invoice_scheme_id')) {
                    $table->integer('invoice_scheme_id')->unsigned()->after('zip_code');
                }
                if (! Schema::hasColumn('business_locations', 'invoice_scheme_id')) {
                    $table->foreign('invoice_scheme_id')->references('id')->on('invoice_schemes')->onDelete('cascade');
                }
                 if (! Schema::hasColumn('business_locations', 'invoice_layout_id')) {
                     $table->integer('invoice_layout_id')->unsigned()->after('invoice_scheme_id');
                 }
                if (! Schema::hasColumn('business_locations', 'invoice_layout_id')) {
                    $table->foreign('invoice_layout_id')->references('id')->on('invoice_layouts')->onDelete('cascade');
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
