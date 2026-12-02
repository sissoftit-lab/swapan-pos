<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

class ModifyTransactionsTableForExpenses extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        // Each MODIFY rebuilds the whole table, so only run when really needed.
        $columns = collect(DB::select(
            "SELECT COLUMN_NAME, COLUMN_TYPE, IS_NULLABLE FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'transactions'
             AND COLUMN_NAME IN ('type', 'contact_id')"
        ))->keyBy('COLUMN_NAME');

        if (! isset($columns['type']) || strpos($columns['type']->COLUMN_TYPE, "'expense'") === false) {
            DB::statement("ALTER TABLE transactions MODIFY COLUMN type ENUM('purchase','sell', 'expense')");
        }

        if (! isset($columns['contact_id']) || $columns['contact_id']->IS_NULLABLE !== 'YES') {
            DB::statement("ALTER TABLE transactions MODIFY COLUMN contact_id INT(11) UNSIGNED DEFAULT NULL");
        }

        if (Schema::hasTable('transactions')) {
            Schema::table('transactions', function (Blueprint $table) {
                if (! Schema::hasColumn('transactions', 'expense_category_id')) {
                    $table->integer('expense_category_id')->nullable()->unsigned()->after('final_total');
                }
                if (! Schema::hasColumn('transactions', 'expense_category_id')) {
                    $table->foreign('expense_category_id')->references('id')->on('expense_categories')->onDelete('cascade');
                }
                if (! Schema::hasColumn('transactions', 'expense_for')) {
                    $table->integer('expense_for')->nullable()->unsigned()->after('expense_category_id');
                }
                if (! Schema::hasColumn('transactions', 'expense_for')) {
                    $table->foreign('expense_for')->references('id')->on('users')->onDelete('cascade');
                }

                if (! Schema::hasColumn('transactions', 'expense_category_id')) {

                    $table->index('expense_category_id');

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
        Schema::table('transactions', function (Blueprint $table) {
            //
        });
    }
}
