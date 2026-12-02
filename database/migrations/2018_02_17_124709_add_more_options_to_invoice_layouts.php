<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class AddMoreOptionsToInvoiceLayouts extends Migration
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
                if (! Schema::hasColumn('invoice_layouts', 'invoice_heading_paid')) {
                    $table->string('invoice_heading_paid')->nullable()->after('invoice_heading');
                }
                if (! Schema::hasColumn('invoice_layouts', 'invoice_heading_not_paid')) {
                    $table->string('invoice_heading_not_paid')->nullable()->after('invoice_heading');
                }
                if (! Schema::hasColumn('invoice_layouts', 'total_due_label')) {
                    $table->string('total_due_label')->nullable()->after('total_label');
                }
                if (! Schema::hasColumn('invoice_layouts', 'paid_label')) {
                    $table->string('paid_label')->nullable()->after('total_due_label');
                }
                if (! Schema::hasColumn('invoice_layouts', 'show_payments')) {
                    $table->boolean('show_payments')->default(0)->after('show_barcode');
                }
                if (! Schema::hasColumn('invoice_layouts', 'show_customer')) {
                    $table->boolean('show_customer')->default(0)->after('show_payments');
                }
                if (! Schema::hasColumn('invoice_layouts', 'customer_label')) {
                    $table->string('customer_label')->nullable()->after('show_customer');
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
            $table->dropColumn('invoice_heading_paid');
            $table->dropColumn('invoice_heading_not_paid');
            $table->dropColumn('total_due_label');
            $table->dropColumn('paid_label');
            $table->dropColumn('show_payments');
            $table->dropColumn('show_customer');
            $table->dropColumn('customer_label');
        });
    }
}
