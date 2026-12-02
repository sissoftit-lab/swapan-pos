@extends('layouts.app')
@section('title', __('Custom Order Update'))

@section('content')

<!-- Content Header (Page header) -->
<section class="content-header">
<br>
    <h1>Update Cutom Order</h1>
</section>

<!-- Main content -->
<section class="content no-print">
	{!! Form::open(['url' => action('CustomOrderController@update',['id'=>$order->id]), 'method' => 'PUT' ]) !!}
	<input type="hidden" name="_token" value="{{csrf_token()}}">
	<div class="box box-solid">
		<div class="box-body">
			<div class="row">
				<div class="col-sm-3">
					<div class="form-group {{ $errors->has('name') ? 'has-error' : ''}}">
						{!! Form::label('name', __('Name').':*') !!}
						{!! Form::text('name', $order->name, ['class' => 'form-control', 'placeholder' => __('Name')]); !!}

						{!! $errors->first('name', '<p class="help-block">:message</p>') !!}
					</div>
				</div>

				<div class="col-sm-3">
					<div class="form-group {{ $errors->has('phone') ? 'has-error' : ''}}">
						{!! Form::label('phone', __('Phonr Number').':*') !!}
						{!! Form::text('phone',  $order->phone, ['class' => 'form-control', 'placeholder' => __('Phone Number')]); !!}
						{!! $errors->first('phone', '<p class="help-block">:message</p>') !!}
					</div>
				</div>

				<div class="col-sm-3">
					<div class="form-group {{ $errors->has('tracking_number') ? 'has-error' : ''}}">
						{!! Form::label('tracking_number', __('tracking number').':*') !!}
						{!! Form::text('tracking_number',  $order->tracking_number, ['class' => 'form-control', 'placeholder' => __('tracking Number')]); !!}
						{!! $errors->first('tracking_number', '<p class="help-block">:message</p>') !!}
					</div>
				</div>


				<div class="col-sm-3">
					<div class="form-group {{ $errors->has('courier_id') ? 'has-error' : ''}}">
						{!! Form::label('courier_id', __('Courier').':*') !!}
						<select class="form-control select2" name="courier_id">
							<option value="" hidden>Select Courier</option>
							@foreach($courier as $item)
							<option value="{{ $item->id}}" {{ ($item->id == $order->courier_id) ? 'selected' :''}}>{{ $item->name}}</option>
							@endforeach
						</select>
						{!! $errors->first('courier_id', '<p class="help-block">:message</p>') !!}
					</div>
				</div>

				<div class="col-sm-4">
					<div class="form-group {{ $errors->has('address') ? 'has-error' : ''}}">
						{!! Form::label('address', __('Address').':*') !!}
						<textarea name="address" class="form-control" placeholder="Address">{{ $order->address }}</textarea>
						{!! $errors->first('address', '<p class="help-block">:message</p>') !!}
					</div>
				</div>

				<div class="col-sm-3">
					<div class="form-group {{ $errors->has('shipping_charge') ? 'has-error' : ''}}">
						{!! Form::label('shipping_charge', __('Shipping Charge').':*') !!}
						{!! Form::number('shipping_charge', $order->shipping_charge, ['class' => 'form-control', 'placeholder' => __('Charge')]); !!}
						{!! $errors->first('shipping_charge', '<p class="help-block">:message</p>') !!}
					</div>
				</div>

				<div class="col-sm-3">
					<div class="form-group {{ $errors->has('location_id') ? 'has-error' : ''}}">
						{!! Form::label('location_id', __('purchase.business_location').':*') !!}
						{!! Form::select('location_id', $business_locations, $order->location_id, ['class' => 'form-control select2', 'placeholder' => __('messages.please_select'), 'required']); !!}
						{!! $errors->first('location_id', '<p class="help-block">:message</p>') !!}
					</div>
				</div>
	
			</div>
		</div>
	</div> <!--box end-->
	<div class="box box-solid">
		<div class="box-header">
        	<h3 class="box-title">{{ __('stock_adjustment.search_products') }}</h3>
       	</div>
		<div class="box-body">
			<div class="row">
				<div class="col-sm-8 col-sm-offset-2">
					<div class="form-group">
						<div class="input-group">
							<span class="input-group-addon">
								<i class="fa fa-search"></i>
							</span>
							{!! Form::text('search_product', null, ['class' => 'form-control', 'id' => 'search_product_for_srock_adjustment', 'placeholder' => __('stock_adjustment.search_product')]); !!}
						</div>
					</div>
				</div>
			</div>
			<div class="row">
				<div class="col-sm-10 col-sm-offset-1">
					<input type="hidden" id="product_row_index" value="{{ $order->details->count()}}">
					<input type="hidden" id="total_amount" name="amount" value="{{ $order->amount}}">
					<div class="table-responsive">
					<table class="table table-bordered table-striped table-condensed" 
					id="stock_adjustment_product_table">
						<thead>
							<tr>
								<th class="col-sm-4 text-center">	
									@lang('sale.product')
								</th>
								<th class="col-sm-2 text-center">	
									Stock
								</th>
								<th class="col-sm-2 text-center">
									@lang('sale.qty')
								</th>
								<th class="col-sm-2 text-center">
									@lang('sale.unit_price')
								</th>
								<th class="col-sm-2 text-center">
									@lang('sale.subtotal')
								</th>

								<th>Discount Percent</th>
								<th class="col-sm-2 text-center"><i class="fa fa-trash" aria-hidden="true"></i></th>
							</tr>
						</thead>
						<tbody>
							@foreach($order->details as $row_index => $item)

							@php
								$product=$item->product;
								$product->qty_available=$item->location_details->sum('qty_available');
							@endphp
							<tr class="product_row">
							    <td>
							        {{$product->name}}
							        <br/>
							        {{$product->sku}}
							    </td>
							    <td>
							        {{$product->qty_available}}
							    </td>
							    <td>

							        <input type="hidden" name="products[{{$row_index}}][product_id]" class="form-control product_id" value="{{$item->product_id}}">

							        <input type="hidden" value="{{$item->variation_id}}" 
							            name="products[{{$row_index}}][variation_id]">

							        <input type="hidden" value="{{$product->enable_stock}}" 
							            name="products[{{$row_index}}][enable_stock]">
							        

							        <input type="text" class="form-control product_quantity input_number" value="{{@num_format($item->quantity)}}" name="products[{{$row_index}}][quantity]" max="{{$product->qty_available}}" data-qty_available="{{$product->qty_available}}">
							        {{$product->unit->actual_name}}
							    </td>
							    <td>
							        <input type="text" name="products[{{$row_index}}][unit_price]" class="form-control product_unit_price input_number" value="{{@num_format($item->price)}}">
							    </td>
							    <td>
							        <input type="text" readonly name="products[{{$row_index}}][price]" class="form-control product_line_total" value="{{@num_format($item->quantity*$item->price)}}">
							    </td>
							    
							    <td>
                                    <input type="text" name="products[{{$row_index}}][discount]" class="form-control discount" value="{{@num_format($item->discount)}}">
                                </td>
    
							    <td class="text-center">
							        <i class="fa fa-trash remove_product_row cursor-pointer" aria-hidden="true"></i>
							    </td>
							</tr>

							@endforeach
						</tbody>
						<tfoot>
							<tr class="text-center"><td colspan="4"></td><td><div class="pull-right"><b>@lang('stock_adjustment.total_amount'):</b> <span id="total_adjustment">{{ $order->amount}}</span></div></td></tr>
						</tfoot>
					</table>
					</div>
				</div>
			</div>
		</div>
	</div> <!--box end-->

	<div class="box box-solid">
		<div class="box-body">
			<div class="row">
				<div class="col-sm-12">
					<button type="submit" class="btn btn-primary pull-right">@lang('messages.update')</button>
				</div>
			</div>

		</div>
	</div> <!--box end-->


	{!! Form::close() !!}
</section>
@stop
@section('javascript')
	<script src="{{ asset('js/custom_order.js?v=' . $asset_v) }}"></script>

	<script type="text/javascript">
		$(document).on('blur', 'input.input_number', function() {
		  var _this = $(this);
		  var max = parseInt(_this.data('qty_available')) || 100; 
		  var val = parseInt(_this.val()) || (min - 1);

	  	if (max <val){
	  		swal('Warning','sorry ,Quanity Is Over from Stock','error');
	    	_this.val(max);
	  	}
	});
	</script>
@endsection
