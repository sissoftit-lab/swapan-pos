<?php

namespace Modules\Products\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Tighten with a Policy or permission check when ready.
    }

    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'sku' => 'nullable|string|max:255',
            'type' => 'required|in:single,variable,combo',
            'unit_id' => 'nullable|integer',
            'brand_id' => 'nullable|integer',
            'category_id' => 'nullable|integer',
            'enable_stock' => 'boolean',
            'alert_quantity' => 'nullable|numeric|min:0',
        ];
    }
}
