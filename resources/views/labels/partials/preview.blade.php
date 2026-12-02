<div id="preview_body">
@php
	$loop_count = 0;
@endphp
@foreach($product_details as $details)
	@while($details['qty'] > 0)
		@php
			$loop_count += 1;
			$is_new_row = (!$barcode_details->is_continuous) && (($loop_count == 1) || ($loop_count % $barcode_details->stickers_in_one_row) == 1) ? true : false;
		@endphp

		@if(($barcode_details->is_continuous && $loop_count == 1) || (!$barcode_details->is_continuous && ($loop_count % $barcode_details->stickers_in_one_sheet) == 1))
			{{-- Actual Paper --}}
			<div style="@if(!$barcode_details->is_continuous) height:{{$barcode_details->paper_height}}in !important; @else height:100% !important; @endif width:{{$barcode_details->paper_width}}in !important; line-height: 16px !important;" class="label-border-outer">

			{{-- Paper Internal --}}
			<div style=margin-bottom:{{$barcode_details->top_margin}}in !important; margin-left:{{$barcode_details->left_margin}}in !important;margin-right:{{$barcode_details->left_margin}}in !important;" class="label-border-internal">
		@endif

		@if((!$barcode_details->is_continuous) && ($loop_count % $barcode_details->stickers_in_one_sheet) <= $barcode_details->stickers_in_one_row)
			@php $first_row = true @endphp
		@elseif($barcode_details->is_continuous && ($loop_count <= $barcode_details->stickers_in_one_row) )
			@php $first_row = true @endphp
		@else
			@php $first_row = false @endphp
		@endif

		<div style="height:{{$barcode_details->height}}in !important; line-height: .20in; width:{{$barcode_details->width*0.97}}in !important; display: inline-block; @if(!$is_new_row) margin-left:{{$barcode_details->col_distance}}in !important; @endif @if(!$first_row)margin-top:{{$barcode_details->row_distance}}in !important; @endif" class="sticker-border text-center">
		<div style="display:inline-block;vertical-align:middle;line-height:10px !important;">
			{{-- Business Name --}}
			@if(!empty($print['business_name']))
				<span style="display: block !important;font-weight: bold;margin-top:5px;font-size: 12px;" class="text-uppercase">{{$business_name}}</span>
			@endif

			{{-- Product Name --}}
			@if(!empty($print['name']))
				<span style="display: block !important;font-size: 13px;margin-bottom: 1px;">
					{{$details['details']->product_actual_name}}
				</span>
			@endif

			{{-- Variation --}}
			@if(!empty($print['variations']) && $details['details']->is_dummy != 1)
				<span style="display: block !important;padding:2px;font-size: 14px;font-weight: bold;">
					<span>{{$details['details']->product_variation_name}}
						
					</span>:{{$details['details']->variation_name}}
					(<span>Price:</span>
					<span class="display_currency" data-currency_symbol = true>
        					@if($print['price_type'] == 'inclusive')
        						{{$details['details']->sell_price_inc_tax}}
        					@else
        						{{$details['details']->default_sell_price}}
        					@endif
        				</span>)
				</span>
				
			@endif

		{{-- Price --}}
		
			{{-- Barcode --}}
			<img class="center-block" style="height:30px !important; opacity:1;margin-top: 3px;" src="data:image/png;base64,{{DNS1D::getBarcodePNG($details['details']->sub_sku, $details['details']->barcode_type, 4,40,array(39, 48, 54), false)}}">
			
			@if(!empty($print['price']))
				<br><b style="font-size: 20px;">Price:</b>
				<span style="font-size: 20px;font-weight: bold;" class="display_currency" data-currency_symbol = true>
					@if($print['price_type'] == 'inclusive')
						{{$details['details']->sell_price_inc_tax}}
					@else
						{{$details['details']->default_sell_price}}
					@endif
				</span><br>
			@endif
			
           
		      
		</div>
		</div>

		@if(!$barcode_details->is_continuous && ($loop_count % $barcode_details->stickers_in_one_sheet) == 0)
			{{-- Actual Paper --}}
			</div>

			{{-- Paper Internal --}}
			</div>
		@endif

		@php
			$details['qty'] = $details['qty'] - 1;
		@endphp
	@endwhile
@endforeach

@if($barcode_details->is_continuous || ($loop_count % $barcode_details->stickers_in_one_sheet) != 0)
	{{-- Actual Paper --}}
	</div>

	{{-- Paper Internal --}}
	</div>
@endif

</div>

<style type="text/css">

	@media print{
		#preview_body{
			display: block !important;
		}
	}
	@page {
		size: {{$barcode_details->paper_width}}in @if($barcode_details->paper_height != 0){{$barcode_details->paper_height}}in @endif;

		/*width: {{$barcode_details->paper_width}}in !important;*/
		/*height:@if($barcode_details->paper_height != 0){{$barcode_details->paper_height}}in !important @else auto @endif;*/
		margin-top: 0in;
		margin-bottom: 0in;
		margin-left: 0in;
		margin-right: 0in;
		
		@if($barcode_details->is_continuous)
			page-break-inside : avoid !important;
		@endif
	}
</style>