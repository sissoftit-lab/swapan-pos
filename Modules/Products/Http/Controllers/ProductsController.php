<?php

namespace Modules\Products\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Modules\Products\Http\Requests\StoreProductRequest;
use Modules\Products\Http\Requests\UpdateProductRequest;

class ProductsController extends Controller
{
    /**
     * List products for the current business.
     */
    public function index(Request $request)
    {
        $business_id = session('user.business_id');

        $products = Product::where('business_id', $business_id)
            ->when($request->filled('search'), function ($query) use ($request) {
                $term = '%' . $request->input('search') . '%';
                $query->where(function ($q) use ($term) {
                    $q->where('name', 'like', $term)->orWhere('sku', 'like', $term);
                });
            })
            ->orderBy('name')
            ->paginate(config('products.per_page', 25));

        return view('products::index.index', compact('products'));
    }

    public function create()
    {
        return view('products::form.create');
    }

    public function store(StoreProductRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['business_id'] = session('user.business_id');
        $data['created_by'] = auth()->id();

        DB::transaction(fn () => Product::create($data));

        return redirect()
            ->route('products.module.index')
            ->with('status', __('lang_v1.added_success'));
    }

    public function show($id)
    {
        $product = $this->findForBusiness($id);

        return view('products::index.show', compact('product'));
    }

    public function edit($id)
    {
        $product = $this->findForBusiness($id);

        return view('products::form.edit', compact('product'));
    }

    public function update(UpdateProductRequest $request, $id): RedirectResponse
    {
        $product = $this->findForBusiness($id);

        DB::transaction(fn () => $product->update($request->validated()));

        return redirect()
            ->route('products.module.show', $product->id)
            ->with('status', __('lang_v1.updated_success'));
    }

    public function destroy($id): RedirectResponse
    {
        $product = $this->findForBusiness($id);
        $product->delete(); // SoftDeletes

        return redirect()
            ->route('products.module.index')
            ->with('status', __('lang_v1.deleted_success'));
    }

    /**
     * Fetch a product only if it belongs to the logged-in business.
     */
    protected function findForBusiness($id): Product
    {
        return Product::where('business_id', session('user.business_id'))
            ->findOrFail($id);
    }
}
