@can('product.view')
<table class="table table-bordered table-striped ajax_view text-center">
	<thead>
		<tr>
            <th>Image</th>
			<th>@lang('sale.product')</th>
			<th>@lang('product.product_type')</th>
			<th>@lang('product.category')</th>
			<th>@lang('product.sub_category')</th>
            <th>@lang('product.unit')</th>
			<th>@lang('product.brand')</th>
			<th>@lang('product.sku')</th>
            <th>Stock</th>
			<th>@lang('messages.action')</th>
		</tr>
	</thead>
    <tbody>
        @forelse($products as $product)
        <tr data-href="{{action('ProductController@view', [$product->id]) }}" role="row" class="odd">
            <td>
                @if($product->image)
                <img src="{{ asset('storage/img/'.$product->image)}}" width="70">
                @else
                <img src="{{asset('/img/default.png')}}" width="70">
                @endif
            </td>
            <td>{{$product->name}}</td>
            <td>{{$product->type}}</td>
            <td>{{$product->category? $product->category->name:''}}</td>
            <td>{{$product->sub_category?$product->sub_category->name:''}}</td>
            <td>{{$product->unit?$product->unit->actual_name:''}}</td>
            <td>{{$product->brand? $product->brand->name:''}}</td>
            <td>{{$product->sku}}</td>
            <td>{{$product->variation_location_details->sum('qty_available')}}</td>
            <td>
                <div class="btn-group">
                    <button type="button" class="btn btn-info dropdown-toggle btn-xs" data-toggle="dropdown" aria-expanded="false">Action<span class="caret"></span><span class="sr-only">Toggle Dropdown</span></button>
                    <ul class="dropdown-menu dropdown-menu-right" role="menu">
                        <li>
                            <a href="{{action('LabelsController@show') . '?product_id=' . $product->id}}" data-toggle="tooltip" title="Print Barcode/Label"><i class="fa fa-barcode"></i>
                            Print Barcode</a>
                        </li>

                        <li><a href="{{action('ProductController@view', [$product->id]) }}" class="view-product"><i class="fa fa-eye"></i>View</a>
                        </li>
                    

                        @can('product.update')
                        <li>
                            <a href="{{action('ProductController@edit', [$product->id])}}"><i class="glyphicon glyphicon-edit"></i>Edit</a>
                        </li>
                        @endcan
                    

                        @can('product.delete')
                        <li><a href="{{action('ProductController@destroy', [$product->id]) }}" class="delete-product"><i class="fa fa-trash"></i>delete </a></li>
                        @endcan
                        <li class="divider"></li>
                        <li>
                            <a  data-href="{{action('OpeningStockController@add', ['product_id' => $product->id]) }}" class="add-opening-stock"><i class="fa fa-database"></i> Add or edit opening stock
                            </a>
                        </li>
           
                        @can('product.create')
                        <li>
                            <a href="{{action('ProductController@addSellingPrices', [$product->id]) }}">
                                <i class="fa fa-money"></i>Selling Price
                            </a>
                        </li>
                        
                        <li>
                            <a href="{{action('ProductController@create', ['d' => $product->id])}}"><i class="fa fa-copy"></i> Duplicate Product
                            </a>
                        </li>
                        @endcan

                    </ul>
                </div>
            </td>           
        </tr>
        @empty
        <tr>
            <td colspan="10" class="alert alert-danger">No products found!</td>
        </tr>
        @endforelse
    </tbody>
    <tfoot>
        
    </tfoot>
</table>

@if($is_paginate)
<p>{!! urldecode(str_replace("/?","?",$products->appends(Request::all())->render())) !!}</p>
@endif
@endcan