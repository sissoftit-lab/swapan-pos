@php
	$width_in = (float) $barcode_details->width;
	$height_in = (float) $barcode_details->height;
	$col_gap_in = (float) $barcode_details->col_distance;
	$row_gap_in = (float) $barcode_details->row_distance;
	$per_row = max((int) $barcode_details->stickers_in_one_row, 1);
	$is_continuous = (bool) $barcode_details->is_continuous;

	// Label printer roll with one sticker per row: every sticker is its own page
	$is_single_roll = $is_continuous && $per_row == 1;

	$pad_in = max(min($width_in, $height_in) * 0.03, 0.01);
	$inner_w_in = $width_in - 2 * $pad_in;
	$inner_h_px = ($height_in - 2 * $pad_in) * 96;

	$dot_in = 1 / 203; // one dot of a 203 dpi thermal printer
	$quiet = 10; // blank modules required on each side of a barcode

	// SVG (vector) barcode, built once per code
	$barcodes = [];
	$make_barcode = function ($code, $type) use (&$barcodes, $inner_w_in, $dot_in, $quiet) {
		$key = $type . '|' . $code;
		if (isset($barcodes[$key])) {
			return $barcodes[$key];
		}

		// EAN/UPC need an exact digit count, otherwise the scanned value differs from the SKU
		$lengths = ['EAN13' => 13, 'EAN8' => 8, 'UPCA' => 12];
		if (isset($lengths[$type]) && (!ctype_digit($code) || strlen($code) != $lengths[$type])) {
			$type = 'C128';
		}

		try {
			$svg = DNS1D::getBarcodeSVG($code, $type ?: 'C128', 1, 100, 'black', false, true);
		} catch (\Exception $e) {
			$svg = DNS1D::getBarcodeSVG($code, 'C128', 1, 100, 'black', false, true);
		}

		preg_match('/<svg width="([\d.]+)" height="([\d.]+)"/', $svg, $size);
		$modules = $size[1] + 2 * $quiet;

		// Keep every bar a whole number of printer dots; shrink to fit only if 2 dots do not fit
		$dots = min(floor($inner_w_in / ($modules * $dot_in)), 3);
		$svg_w_in = $dots >= 2 ? $modules * $dots * $dot_in : $inner_w_in;

		return $barcodes[$key] = str_replace(
			$size[0],
			'<svg viewBox="-' . $quiet . ' 0 ' . $modules . ' ' . $size[2] . '" preserveAspectRatio="none" style="display:block; flex:none; width:' . round($svg_w_in, 4) . 'in; height:__H__px;"',
			$svg
		);
	};

	// Shrink long text to fit on one line (char_em = average character width)
	$fit_font = function ($text, $max_px, $char_em) use ($inner_w_in) {
		return max(min($max_px, floor($inner_w_in * 96 / (max(mb_strlen($text), 1) * $char_em))), min($max_px, 8));
	};

	$labels = [];
	foreach ($product_details as $item) {
		for ($i = 0; $i < $item['qty']; $i++) {
			$labels[] = $item['details'];
		}
	}

	$per_sheet = $is_continuous ? count($labels) : max((int) $barcode_details->stickers_in_one_sheet, 1);
	$sheets = array_chunk($labels, max($per_sheet, 1));
@endphp
<div id="preview_body">
@foreach($sheets as $sheet)
	@if(!$is_single_roll)
		<div class="label-border-outer label-page" style="width:{{$barcode_details->paper_width}}in; @if(!$is_continuous) height:{{$barcode_details->paper_height - 0.01}}in; @endif overflow:hidden;">
		<div class="label-border-internal" style="padding-top:{{$barcode_details->top_margin}}in; padding-left:{{$barcode_details->left_margin}}in;">
	@endif

	@foreach(array_chunk($sheet, $per_row) as $row)
		<div class="label-row {{ $is_single_roll ? 'label-page label-single' : '' }}" style="display:flex; @if($is_single_roll) width:{{$barcode_details->paper_width}}in; height:{{$height_in + $row_gap_in - 0.01}}in; justify-content:center; align-items:flex-start; overflow:hidden; @elseif(!$loop->first) margin-top:{{$row_gap_in}}in; @endif">
		@foreach($row as $label)
			@php
				$code = trim((string) $label->sub_sku);
				$show_variation = !empty($print['variations']) && $label->is_dummy != 1;

				// Barcode sits in the exact middle: equal space above and below it
				$code_px = max(min(floor($inner_h_px * 0.12), 12), 7);
				$barcode_px = floor($inner_h_px * 0.38);
				$side_px = floor(($inner_h_px - $barcode_px - $code_px) / 2);

				$top_lines = (int) !empty($print['business_name']) + (int) !empty($print['name']);
				$bottom_lines = (int) $show_variation + (int) !empty($print['price']);
				$top_px = floor($side_px / max($top_lines, 1));
				$bottom_px = floor($side_px / max($bottom_lines, 1));

				$top_font = max(min(floor($top_px * 0.9), 13), 6);
				$bottom_font = max(min(floor($bottom_px * 0.9), 13), 6);
				$price_font = max(min(floor($bottom_px), 13), 7);

				$line_style = 'display:block; flex:none; max-width:100%; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;';
			@endphp
			<div class="sticker-border" style="width:{{$width_in}}in; height:{{$height_in}}in; padding:{{$pad_in}}in; @if(!$loop->first) margin-left:{{$col_gap_in}}in; @endif">
				<div class="label-side" style="justify-content:flex-end;">
					@if(!empty($print['business_name']))
						<span class="text-uppercase" style="{{$line_style}} line-height:{{$top_px}}px; font-size:{{$fit_font($business_name, $top_font, 0.7)}}px;">{{$business_name}}</span>
					@endif

					@if(!empty($print['name']))
						<span style="{{$line_style}} line-height:{{$top_px}}px; font-size:{{$fit_font($label->product_actual_name, $top_font, 0.6)}}px;">{{$label->product_actual_name}}</span>
					@endif
				</div>

				<div style="flex:none; display:flex; flex-direction:column; align-items:center; width:100%; height:{{$barcode_px + $code_px}}px;">
					@if($code !== '')
						{!! str_replace('__H__', $barcode_px, $make_barcode($code, $label->barcode_type)) !!}
						<span style="display:block; flex:none; white-space:nowrap; font-size:{{$code_px}}px; line-height:{{$code_px}}px; letter-spacing:1px; padding-left:1px;">{{$code}}</span>
					@endif
				</div>

				<div class="label-side" style="justify-content:flex-start;">
					@if($show_variation)
						<span style="{{$line_style}} line-height:{{$bottom_px}}px; font-size:{{$bottom_font}}px;">{{$label->product_variation_name}}: {{$label->variation_name}}</span>
					@endif

					@if(!empty($print['price']))
						<span style="{{$line_style}} line-height:{{$bottom_px}}px; font-size:{{$price_font}}px;">
							Price:
							<span class="display_currency" data-currency_symbol="true">{{ $print['price_type'] == 'inclusive' ? $label->sell_price_inc_tax : $label->default_sell_price }}</span>
						</span>
					@endif
				</div>
			</div>
		@endforeach
		</div>
	@endforeach

	@if(!$is_single_roll)
		</div>
		</div>
	@endif
@endforeach
</div>

<style type="text/css">
	#preview_body{
		color: #000;
		font-family: Arial, Helvetica, sans-serif;
		font-weight: bold;
	}
	#preview_body .label-side{
		flex: 1 1 0;
		min-height: 0;
		width: 100%;
		display: flex;
		flex-direction: column;
		align-items: center;
		overflow: hidden;
	}
	#preview_body .sticker-border{
		box-sizing: border-box;
		flex: none;
		display: flex;
		flex-direction: column;
		justify-content: center;
		align-items: center;
		text-align: center;
		overflow: hidden;
		background: #fff;
		page-break-inside: avoid;
	}

	@media print{
		#preview_body{
			display: block !important;
		}
		#preview_body *{
			-webkit-print-color-adjust: exact;
			print-color-adjust: exact;
		}
		/* centre the sticker on whatever paper size the printer reports */
		#preview_body .label-single{
			width: 100% !important;
			height: calc(100vh - 1px) !important;
			align-items: center !important;
		}
		#preview_body .label-page{
			page-break-after: always;
		}
		#preview_body > .label-page:last-child{
			page-break-after: auto;
		}
	}

	@page {
		@if($is_single_roll)
			size: {{$barcode_details->paper_width}}in {{$height_in + $row_gap_in}}in;
		@else
			size: {{$barcode_details->paper_width}}in @if($barcode_details->paper_height != 0){{$barcode_details->paper_height}}in @endif;
		@endif
		margin: 0;
	}
</style>
