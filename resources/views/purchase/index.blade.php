@extends('layouts.app')
@section('title', __('purchase.purchases'))

@section('content')

<!-- Content Header (Page header) -->
<section class="content-header no-print">
    <h1>@lang('purchase.purchases')
        <small></small>
    </h1>
    <!-- <ol class="breadcrumb">
        <li><a href="#"><i class="fa fa-dashboard"></i> Level</a></li>
        <li class="active">Here</li>
    </ol> -->
</section>

<!-- Main content -->
<section class="content no-print">

    <div class="box">
        <div class="box-header">
            <h3 class="box-title">@lang('purchase.all_purchases')</h3>
            @can('purchase.create')
                <div class="box-tools">
                    <a class="btn btn-block btn-primary" href="{{action('PurchaseController@create')}}">
                    <i class="fa fa-plus"></i> @lang('messages.add')</a>
                </div>
            @endcan
             <div class="text-center" style="font-size:25px" id='loader' style='display: none;'>
                  <i class="fa fa-circle-o-notch fa-spin"></i>
            </div>
        </div>
        <div class="box-body">
            @can('purchase.view')
                <div class="row">
                    <div class="col-sm-1">

                       <select name="shorting" id="shorting">
                           <option value="50">50</option>
                           <option value="100">100</option>
                           <option value="200">200</option>
                           <option value="500">500</option>
                           <option value="">All</option>
                       </select>
                    </div>
                    <div class="col-sm-3">
                        <select class="form-control select2" id="supplier" data-live-search="true">
                            <option value="" hidden>Select A Supplier</option>
                            @foreach($suppliers as $item)
                            <option value="{{$item->id}}">{{$item->name}}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-sm-3">
                        <div class="form-group">
                            {!! Form::text('date_range', null, ['placeholder' => __('lang_v1.select_a_date_range'), 'class' => 'form-control', 'id' => 'tr_date_range', 'readonly']); !!}
                          </div>
                    </div>

                    <div class="col-sm-5">
                        <div class="row">    
                            <div class="col-xs-8 col-xs-offset-2">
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
                <div class="table-responsive">
                
                </div>
            @endcan
        </div>
    </div>

    <div class="modal fade product_modal" tabindex="-1" role="dialog" 
        aria-labelledby="gridSystemModalLabel">
    </div>

    <div class="modal fade payment_modal" tabindex="-1" role="dialog" 
        aria-labelledby="gridSystemModalLabel">
    </div>

    <div class="modal fade edit_payment_modal" tabindex="-1" role="dialog" 
        aria-labelledby="gridSystemModalLabel">
    </div>

</section>

<section id="receipt_section" class="print_section"></section>

<!-- /.content -->
@stop
@section('javascript')
<script src="{{ asset('js/purchase.js?v=' . $asset_v) }}"></script>
<script src="{{ asset('js/payment.js?v=' . $asset_v) }}"></script>
<script>
        //Date range as a button
    $(document).ready(function(){
    // default data fetch
             fetch_data();
        // default data fetch with date range picker
        if($('#tr_date_range').length == 1){
            $('#tr_date_range').daterangepicker({
                ranges: ranges,
                autoUpdateInput: false,
                startDate: moment().startOf('month'),
                endDate: moment().endOf('month'),
                locale: {
                    format: 'YYYY-MM-DD',
                    separator: " to "
                }
            });
            $('#tr_date_range').on('apply.daterangepicker', function(ev, picker) {
                $(this).val(picker.startDate.format('YYYY-MM-DD') + ' to ' + picker.endDate.format('YYYY-MM-DD'));
                fetch_data();
            });

            $('#tr_date_range').on('cancel.daterangepicker', function(ev, picker) {
                $(this).val('');
                fetch_data();
            });
        }

            $('#tr_date_range, #shorting,#supplier').change( function(){
                
                fetch_data();
            });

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
        // default data fetch function
            var date ='';
            var value='';
            var shorting='';
            var supplier_id='';

            function fetch_data(page=null){
                value=$('input#search').val();
                date=$('input#tr_date_range').val();
                shorting=$('#shorting').find(":selected").val();
                supplier_id=$('#supplier').find(":selected").val();
                $.ajax({
                    type: 'GET',
                    url: '{{ action("PurchaseController@index")}}?page='+page,
                    dataType: 'html',
                    data:{q:value,date:date,shorting:shorting,supplier_id:supplier_id},
                    beforeSend: function(){
                    // Show image container
                    $("#loader").show();
                   },
                    success: function (res) {
                        $('div.table-responsive').html(res);
                        countStatus();
                    },
                    complete:function(res){
                    // Hide image container
                    $("#loader").hide();
                   },
                    error:function(){ 
                        
                    }
                });
            }
        });


        function countStatus(){

            var green=document.getElementsByClassName('bg-light-green').length
            var red=document.getElementsByClassName('bg-danger').length
            var blue=document.getElementsByClassName('bg-light-blue').length

            $('#paid_class').text(green);
            $('#due_class').text(red);
            $('#partials_class').text(blue);
        }
</script>
    
@endsection