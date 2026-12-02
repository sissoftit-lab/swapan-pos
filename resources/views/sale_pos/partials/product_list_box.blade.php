<div class="box box-widget">
	<div class="box-header with-border">

	@if(!empty($categories))
		<select class="select2" id="product_category" style="width:45% !important">

			<option value="all">@lang('lang_v1.all_category')</option>

			@foreach($categories as $ci=>$category)
				<option value="{{$ci}}">{{$category}}</option>
			@endforeach
			
		</select>
	@endif

	@if(!empty($brands))
		&nbsp;
		{!! Form::select('size', $brands, null, ['id' => 'product_brand', 'class' => 'select2', 'name' => null, 'style' => 'width:45% !important']) !!}
		
	@endif

	

	<div class="box-tools pull-right">
		<button type="button" class="btn btn-box-tool" data-widget="collapse"><i class="fa fa-minus"></i></button>
	</div>

	<!-- /.box-tools -->
	</div>
	<!-- /.box-header -->

	<div class="box-body" id="product_list_body">
		
	</div>
	<!-- /.box-body -->
</div>