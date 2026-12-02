@extends('layouts.app')
@section('title', __('sale.products'))

@section('content')

<!-- Content Header (Page header) -->
<section class="content-header">
    <h1>Single @lang('sale.products')
        <small>@lang('lang_v1.manage_products')</small>
    </h1>
</section>

<!-- Main content -->
<section class="content">

    <div class="box">
        <div class="box-header">
            <h3 class="box-title">@lang('lang_v1.all_products')</h3>
            @can('product.create')
                <div class="box-tools">
                    <a class="btn btn-block btn-primary btn-sm" href="{{action('ProductController@create')}}">
                    <i class="fa fa-plus"></i> @lang('messages.add')</a>
                </div>
            @endcan
            <div class="text-center" style="font-size:25px" id='loader' style='display: none;'>
                  <i class="fa fa-circle-o-notch fa-spin"></i>
            </div>
        </div>
        <div class="box-body">
           <div class="row">
                <div class="col-md-12">
                    <div class="col-sm-3">
                        <label> Per Page </label>
                        <select name="shorting" id="shorting" class="form-control">
                           <option value="25">25</option>
                           <option value="50">50</option>
                           <option value="100">100</option>
                           <option value="200">200</option>
                           <option value="500">500</option>
                           <option value="">All</option>
                        </select>
                    </div>

                    <div class="col-sm-3">
                        <div class="form-group">
                            {!! Form::label('date_range',   'Date Filter:') !!}
                            {!! Form::text('date_range', null, ['placeholder' => __('lang_v1.select_a_date_range'), 'class' => 'form-control', 'id' => 'product_date_filter', 'readonly']); !!}
                        </div>
                    </div>
                    
                    
                    <div class="col-md-3">
                        <div class="form-group">
                            {!! Form::label('location_id',  __('purchase.business_location') . ':') !!}
                            {!! Form::select('location_id', $business_locations, null, ['class' => 'form-control select2', 'style' => 'width:100%']); !!}
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group">
                            {!! Form::label('category_id', __('category.category') . ':') !!}
                            {!! Form::select('category_id', $categories, null, ['placeholder' => __('messages.all'), 'class' => 'form-control select2', 'style' => 'width:100%', 'id' => 'category_id']); !!}
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group">
                            {!! Form::label('sub_category_id', __('product.sub_category') . ':') !!}
                            {!! Form::select('sub_category', array(), null, ['placeholder' => __('messages.all'), 'class' => 'form-control select2', 'style' => 'width:100%', 'id' => 'sub_category_id']); !!}
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group">
                            {!! Form::label('brand', __('product.brand') . ':') !!}
                            {!! Form::select('brand', $brands, null, ['placeholder' => __('messages.all'), 'class' => 'form-control select2', 'style' => 'width:100%']); !!}
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group">
                            {!! Form::label('unit',__('product.unit') . ':') !!}
                            {!! Form::select('unit', $units, null, ['placeholder' => __('messages.all'), 'class' => 'form-control select2', 'style' => 'width:100%']); !!}
                        </div>
                    </div>
                            
                            
                    <div class="col-sm-3">
                        <div class="row">    
                            <div class="">
                                <label> Search </label>
                                <div class="input-group">
                                    <input type="text" class="form-control" id="search" placeholder="Search term...">
                                    <span class="input-group-btn">
                                        <button class="btn btn-default" type="button"><span class="glyphicon glyphicon-search"></span></button>
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div><br>

            <div class="table-responsive">
             
           
            </div>
        </div>
    </div>

    <input type="hidden" id="is_rack_enabled" value="{{$rack_enabled}}">

    <div class="modal fade product_modal" tabindex="-1" role="dialog" 
        aria-labelledby="gridSystemModalLabel">
    </div>

    <div class="modal fade" id="view_product_modal" tabindex="-1" role="dialog" 
        aria-labelledby="gridSystemModalLabel">
    </div>

    <div class="modal fade" id="opening_stock_modal" tabindex="-1" role="dialog" 
        aria-labelledby="gridSystemModalLabel">
    </div>

</section>
<!-- /.content -->

@endsection

@section('javascript')
    <script src="{{ asset('js/product.js?v=' . $asset_v) }}"></script>
    <script src="{{ asset('js/opening_stock.js?v=' . $asset_v) }}"></script>
    <script type="text/javascript">
        $(document).ready( function(){
            

            // default data fetch with pagination
            $(document).on('click','.pagination a',function(e){
                e.preventDefault();
               var page=$(this).attr('href').split('page=')[1]; 
               
               fetch_data(page);
            });
            
            
            if($('#product_date_filter').length == 1){
                $('#product_date_filter').daterangepicker({
                    ranges: ranges,
                    autoUpdateInput: false,
                    startDate: moment().startOf('month'),
                    endDate: moment().endOf('month'),
                    locale: {
                        format: 'YYYY-MM-DD',
                        separator: " to "
                    }
                });
                $('#product_date_filter').on('apply.daterangepicker', function(ev, picker) {
                    $(this).val(picker.startDate.format('YYYY-MM-DD') + ' to ' + picker.endDate.format('YYYY-MM-DD'));
                    fetch_data();
                });
            
                $('#product_date_filter').on('cancel.daterangepicker', function(ev, picker) {
                    $(this).val('');
                    fetch_data();
                });
            }
            
            $('#product_date_filter').change( function(){
                
                fetch_data();
            });

    
            fetch_data();
            
        // default data fetch with input search

            $(document).on('keyup','input#search',function(){
                    fetch_data();
            });

            $('#shorting, #location_id, #category_id, #sub_category_id, #brand, #unit').on('change', function() {
                fetch_data();
            });
    

            function fetch_data(page=null){
                var q=$('input#search').val();
                var shorting=$('#shorting').find(":selected").val();
                var location_id=$('#location_id').find(":selected").val();
                var category_id=$('#category_id').find(":selected").val();
                var sub_category_id=$('#sub_category_id').find(":selected").val();
                var brand_id=$('#brand').find(":selected").val();
                var unit_id=$('#unit').find(":selected").val();
                
                var start = '';
                var end = '';
                if($('#product_date_filter').val()){
                    start = $('input#product_date_filter').data('daterangepicker').startDate.format('YYYY-MM-DD');
                    end = $('input#product_date_filter').data('daterangepicker').endDate.format('YYYY-MM-DD');
                }
                
                $.ajax({
                    type: 'GET',
                    url: '{{ action("ProductController@index")}}?page='+page,
                    dataType: 'html',
                    data:{q,shorting, start, end, location_id, category_id, sub_category_id,brand_id, unit_id},
                    beforeSend: function(){
                    // Show image container
                    $("#loader").show();
                   },
                    success: function (res) {
                        $('div.table-responsive').html(res);
                    },
                    complete:function(res){
                    // Hide image container
                    $("#loader").hide();
                   },
                    error:function(){ 
                        
                    }
                });
            }

            // Array to track the ids of the details displayed rows
            var detailRows = [];

            $('#product_table tbody').on( 'click', 'tr i.rack-details', function () {
                var i = $(this);
                var tr = $(this).closest('tr');
                var row = product_table.row( tr );
                var idx = $.inArray( tr.attr('id'), detailRows );

                if ( row.child.isShown() ) {
                    i.addClass( 'fa-plus-circle text-success' );
                    i.removeClass( 'fa-minus-circle text-danger' );

                    row.child.hide();
         
                    // Remove from the 'open' array
                    detailRows.splice( idx, 1 );
                } else {
                    i.removeClass( 'fa-plus-circle text-success' );
                    i.addClass( 'fa-minus-circle text-danger' );

                    row.child( get_product_details( row.data() ) ).show();
         
                    // Add to the 'open' array
                    if ( idx === -1 ) {
                        detailRows.push( tr.attr('id') );
                    }
                }
            });

            $(document).on('click', 'a.delete-product', function(e){
                e.preventDefault();
                swal({
                  title: LANG.sure,
                  icon: "warning",
                  buttons: true,
                  dangerMode: true,
                }).then((willDelete) => {
                    if (willDelete) {
                        var href = $(this).attr('href');
                        $.ajax({
                            method: "DELETE",
                            url: href,
                            dataType: "json",
                            success: function(result){
                                if(result.success == true){
                                    toastr.success(result.msg);
                                    product_table.ajax.reload();
                                } else {
                                    toastr.error(result.msg);
                                }
                            }
                        });
                    }
                });
            });

            $(document).on('click', '#delete-selected', function(e){
                e.preventDefault();
                var selected_rows = [];
                var i = 0;
                $('.row-select:checked').each(function () {
                    selected_rows[i++] = $(this).val();
                }); 
                
                if(selected_rows.length > 0){
                    $('input#selected_rows').val(selected_rows);
                    swal({
                        title: LANG.sure,
                        icon: "warning",
                        buttons: true,
                        dangerMode: true,
                    }).then((willDelete) => {
                        if (willDelete) {
                            $('form#mass_delete_form').submit();
                        }
                    });
                } else{
                    $('input#selected_rows').val('');
                    swal('@lang("lang_v1.no_row_selected")');
                }    
            })
        });
    </script>
@endsection