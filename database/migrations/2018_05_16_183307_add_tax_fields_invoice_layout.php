<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class AddTaxFieldsInvoiceLayout extends Migration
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
                if (! Schema::hasColumn('invoice_layouts', 'client_tax_label')) {
                    $table->string('client_tax_label')->after('client_id_label')->nullable();
                }
                if (! Schema::hasColumn('invoice_layouts', 'cat_code_label')) {
                    $table->string('cat_code_label')->after('table_subtotal_label')->nullable();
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
