<div id="preview_body">
@php
	$loop_count = 0;
	$barcode_cache = []; // generate each barcode PNG once per product, not once per sticker
	$stickers_in_row = max((int) $barcode_details->stickers_in_one_row, 1);
	$stickers_in_sheet = max((int) $barcode_details->stickers_in_one_sheet, 1);

	// ---- Auto-scale content to the sticker size (works for 25mm - 38mm and any other size) ----
	$sticker_w_px = max(($barcode_details->width * 0.97) * 96, 20);
	$sticker_h_px = max($barcode_details->height * 96, 20);
	$pad_px = max(round(min($sticker_w_px, $sticker_h_px) * 0.04), 1);
	$inner_w_px = $sticker_w_px - 2 * $pad_px;
	$inner_h_px = $sticker_h_px - 2 * $pad_px;

	$text_lines = 0;
	if (!empty($print['business_name'])) $text_lines++;
	if (!empty($print['name'])) $text_lines++;
	if (!empty($print['variations'])) $text_lines++;
	if (!empty($print['price'])) $text_lines++;

	// Barcode gets ~40% of the height (or all of it when nothing else is printed)
	$barcode_h_px = $text_lines > 0 ? floor($inner_h_px * 0.40) : floor($inner_h_px);
	$text_area_px = $inner_h_px - $barcode_h_px;
	$line_px = $text_lines > 0 ? $text_area_px / $text_lines : 0;
	$font_px = max(min(floor($line_px * 0.85), 14), 6);
	$price_font_px = max(min(floor($line_px * 0.95), 18), 7);
@endphp
@foreach($product_details as $details)
	@while($details['qty'] > 0)
		@php
			$loop_count += 1;
			$is_new_row = (!$barcode_details->is_continuous) && (($loop_count == 1) || ($loop_count % $stickers_in_row) == 1) ? true : false;
		@endphp

		@if(($barcode_details->is_continuous && $loop_count == 1) || (!$barcode_details->is_continuous && ($loop_count % $stickers_in_sheet) == 1))
			{{-- Actual Paper --}}
			<div style="@if(!$barcode_details->is_continuous) height:{{$barcode_details->paper_height}}in !important; @else height:100% !important; @endif width:{{$barcode_details->paper_width}}in !important; line-height: 1.1 !important;" class="label-border-outer">

			{{-- Paper Internal --}}
			<div style="margin-top:{{$barcode_details->top_margin}}in !important; margin-left:{{$barcode_details->left_margin}}in !important; margin-right:{{$barcode_details->left_margin}}in !important;" class="label-border-internal">
		@endif

		@if((!$barcode_details->is_continuous) && ($loop_count % $stickers_in_sheet) <= $stickers_in_row)
			@php $first_row = true @endphp
		@elseif($barcode_details->is_continuous && ($loop_count <= $stickers_in_row) )
			@php $first_row = true @endphp
		@else
			@php $first_row = false @endphp
		@endif

		<div style="height:{{$barcode_details->height}}in !important; width:{{$barcode_details->width*0.97}}in !important; padding:{{$pad_px}}px; display: inline-block; vertical-align: top; text-align:center; line-height:1.1; @if(!$is_new_row) margin-left:{{$barcode_details->col_distance}}in !important; @endif @if(!$first_row)margin-top:{{$barcode_details->row_distance}}in !important; @endif" class="sticker-border text-center">
		<div style="width:100%; height:100%; display:flex; flex-direction:column; justify-content:center; align-items:center; overflow:hidden;">
			{{-- Business Name --}}
			@if(!empty($print['business_name']))
				<span style="display:block; max-width:100%; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; font-weight:bold; font-size:{{$font_px}}px; line-height:{{round($line_px)}}px;" class="text-uppercase">{{$business_name}}</span>
			@endif

			{{-- Product Name --}}
			@if(!empty($print['name']))
				<span style="display:block; max-width:100%; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; font-size:{{$font_px}}px; line-height:{{round($line_px)}}px;">
					{{$details['details']->product_actual_name}}
				</span>
			@endif

			{{-- Variation --}}
			@if(!empty($print['variations']) && $details['details']->is_dummy != 1)
				<span style="display:block; max-width:100%; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; font-size:{{$font_px}}px; line-height:{{round($line_px)}}px; font-weight:bold;">
					{{$details['details']->product_variation_name}}:{{$details['details']->variation_name}}
				</span>
			@endif

			{{-- Barcode: bar width 1 + CSS width 100% keeps it inside the sticker at any size --}}
			<img style="display:block; width:{{floor($inner_w_px)}}px; max-width:100%; height:{{$barcode_h_px}}px; object-fit:fill; opacity:1;" src="data:image/png;base64,{{ $barcode_cache[$details['details']->sub_sku . '|' . $details['details']->barcode_type] ??= DNS1D::getBarcodePNG($details['details']->sub_sku, $details['details']->barcode_type, 2, 60, array(0, 0, 0), false) }}">

			{{-- Price --}}
			@if(!empty($print['price']))
				<span style="display:block; white-space:nowrap; font-size:{{$price_font_px}}px; line-height:{{round($line_px)}}px; font-weight:bold;">
					Price:
					<span class="display_currency" data-currency_symbol="true">
						@if($print['price_type'] == 'inclusive')
							{{$details['details']->sell_price_inc_tax}}
						@else
							{{$details['details']->default_sell_price}}
						@endif
					</span>
				</span>
			@endif
		</div>
		</div>

		@if(!$barcode_details->is_continuous && ($loop_count % $stickers_in_sheet) == 0)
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

@if($barcode_details->is_continuous || ($loop_count % $stickers_in_sheet) != 0)
	{{-- Actual Paper --}}
	</div>

	{{-- Paper Internal --}}
	</div>
@endif

</div>

<style type="text/css">

	#preview_body .sticker-border{
		box-sizing: border-box;
		overflow: hidden;
		page-break-inside: avoid;
	}
	#preview_body img{
		image-rendering: pixelated;
		image-rendering: crisp-edges;
	}

	@media print{
		#preview_body{
			display: block !important;
		}
		#preview_body *{
			-webkit-print-color-adjust: exact;
			print-color-adjust: exact;
		}
	}
	@page {
		size: {{$barcode_details->paper_width}}in @if($barcode_details->paper_height != 0){{$barcode_details->paper_height}}in @endif;

		margin-top: 0in;
		margin-bottom: 0in;
		margin-left: 0in;
		margin-right: 0in;

		@if($barcode_details->is_continuous)
			page-break-inside : avoid !important;
		@endif
	}
</style>
