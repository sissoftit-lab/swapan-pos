@extends('layouts.app')
@section('title', __('Variable Product'))

@section('content')

<!-- Content Header (Page header) -->
<section class="content-header">
    <h1>Variable @lang('sale.products')
        <small> @lang('lang_v1.manage_products')</small>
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
                    <div class="col-sm-2">

                       <select name="shorting" id="shorting">
                           <option value="25">25</option>
                           <option value="50">50</option>
                           <option value="100">100</option>
                           <option value="200">200</option>
                           <option value="500">500</option>
                           <option value="">All</option>
                       </select>
                    </div>

                    <div class="col-sm-6"></div>
                    <div class="col-sm-3">
                        <div class="row">    
                            <div class="">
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
            fetch_data();

            // default data fetch with pagination
            $(document).on('click','.pagination a',function(e){
                e.preventDefault();
               var page=$(this).attr('href').split('page=')[1]; 
               
               fetch_data(page);
            });

        // default data fetch with input search

            $(document).on('keyup','input#search',function(){
                    fetch_data();
            });

            $('#shorting').on('change', function() {
                fetch_data();
            });
    
            var value='';
            var shorting='';
           function fetch_data(page=null){
                value=$('input#search').val();
                shorting=$('#shorting').find(":selected").val();
                $.ajax({
                    type: 'GET',
                    url: '{{ action("ProductController@variableProduct")}}?page='+page,
                    dataType: 'html',
                    data:{q:value,shorting:shorting},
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