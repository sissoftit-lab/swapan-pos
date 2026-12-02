<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Database\Migrations\Migration;

class ModifyVariableProductData extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        $this->createExistingProductsVariationsToTemplate();
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        //
    }

    /**
     * Map existing variable product variations to variation templates and
     * variation value templates, creating them when missing.
     *
     * @return void
     */
    private function createExistingProductsVariationsToTemplate()
    {
        try {
            DB::beginTransaction();

            $variable_products = \App\Models\Product::where('type', 'variable')
                                    ->with('product_variations', 'product_variations.variations')
                                    ->get();

            foreach ($variable_products as $product) {
                foreach ($product->product_variations as $product_variation) {
                    $variation_template = \App\Models\VariationTemplate::where('business_id', $product->business_id)
                                    ->whereRaw('LOWER(name) = "' . strtolower($product_variation->name) . '"')
                                    ->with(['values'])
                                    ->first();

                    if (empty($variation_template)) {
                        $variation_template = \App\Models\VariationTemplate::create([
                            'business_id' => $product->business_id,
                            'name' => $product_variation->name
                        ]);
                    }
                    $product_variation->variation_template_id = $variation_template->id;
                    $product_variation->save();

                    foreach ($product_variation->variations as $variation) {
                        $variation_value = $variation_template->values->filter(function ($item) use ($variation) {
                            return strtolower($variation->name) == strtolower($item->name);
                        })->first();

                        if (empty($variation_value)) {
                            $variation_value = \App\Models\VariationValueTemplate::create([
                                'name' => $variation->name,
                                'variation_template_id' => $variation_template->id
                            ]);
                        }
                        $variation->variation_value_id = $variation_value->id;
                        $variation->save();
                    }
                }
            }
            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            die($e->getMessage());
        }
    }
}
