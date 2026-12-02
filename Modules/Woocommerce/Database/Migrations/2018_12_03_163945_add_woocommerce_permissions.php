<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;

class AddWoocommercePermissions extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Permission::findOrCreate('woocommerce.syc_categories');
        Permission::findOrCreate('woocommerce.sync_products');
        Permission::findOrCreate('woocommerce.sync_orders');
        Permission::findOrCreate('woocommerce.map_tax_rates');
        Permission::findOrCreate('woocommerce.access_woocommerce_api_settings');
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        
    }
}
