@extends('layouts.app')
@section('title', __('contact.view_contact'))

@section('content')

<!-- Content Header (Page header) -->
<section class="content-header no-print">
    <h1>{{ __('contact.view_contact') }}</h1>
</section>

<!-- Main content -->
<section class="content no-print">
	<div class="box">
        <div class="box-header">
        	<h3 class="box-title">
                <i class="fa fa-user margin-r-5"></i>
                @if($contact->type == 'both') 
                    @lang( 'contact.contact_info', ['contact' => __('contact.contact') ])
                @else
                    @lang( 'contact.contact_info', ['contact' => ucfirst($contact->type) ])
                @endif
            </h3>
        </div>
        <div class="box-body">
            <span id="view_contact_page"></span>
            <div class="row">
                <div class="col-sm-3">
                    <div class="well well-sm">
                        <strong>{{ $contact->name }}</strong><br><br>
                        <strong><i class="fa fa-map-marker margin-r-5"></i> @lang('business.address')</strong>
                        <p class="text-muted">
                            @if($contact->landmark)
                                {{ $contact->landmark }}
                            @endif

                            {{ ', ' . $contact->city }}

                            @if($contact->state)
                                {{ ', ' . $contact->state }}
                            @endif
                            <br>
                            @if($contact->country)
                                {{ $contact->country }}
                            @endif
                        </p>
                        @if($contact->supplier_business_name)
                            <strong><i class="fa fa-briefcase margin-r-5"></i> 
                            @lang('business.business_name')</strong>
                            <p class="text-muted">
                                {{ $contact->supplier_business_name }}
                            </p>
                        @endif
                    </div>
                </div>
                <div class="col-sm-3">
                    <div class="well well-sm">
                        <strong><i class="fa fa-mobile margin-r-5"></i> @lang('contact.mobile')</strong>
                        <p class="text-muted">
                            {{ $contact->mobile }}
                        </p>
                        @if($contact->landline)
                            <strong><i class="fa fa-phone margin-r-5"></i> @lang('contact.landline')</strong>
                            <p class="text-muted">
                                {{ $contact->landline }}
                            </p>
                        @endif
                        @if($contact->alternate_number)
                            <strong><i class="fa fa-phone margin-r-5"></i> @lang('contact.alternate_contact_number')</strong>
                            <p class="text-muted">
                                {{ $contact->alternate_number }}
                            </p>
                        @endif
                    </div>
                </div>
                @if( $contact->type != 'customer')
                    <div class="col-sm-3">
                        <div class="well well-sm">
                            <strong><i class="fa fa-info margin-r-5"></i> @lang('contact.tax_no')</strong>
                            <p class="text-muted">
                                {{ $contact->tax_number }}
                            </p>
                            @if($contact->pay_term_type)
                                <strong><i class="fa fa-calendar margin-r-5"></i> @lang('contact.pay_term_period')</strong>
                                <p class="text-muted">
                                    {{ ucfirst($contact->pay_term_type) }}
                                </p>
                            @endif
                            @if($contact->pay_term_number)
                                <strong><i class="fa fa-handshake-o margin-r-5"></i> @lang('contact.pay_term')</strong>
                                <p class="text-muted">
                                    {{ $contact->pay_term_number }}
                                </p>
                            @endif
                        </div>
                    </div>
                @endif
                <div class="col-sm-3">
                    <div class="well well-sm">
                    @if( $contact->type == 'supplier' || $contact->type == 'both')
                        <strong>@lang('report.total_purchase')</strong>
                        <p class="text-muted">
                        <span class="display_currency" data-currency_symbol="true">
                        {{ $contact->total_purchase }}</span>
                        </p>
                        <strong>@lang('contact.total_purchase_paid')</strong>
                        <p class="text-muted">
                        <span class="display_currency" data-currency_symbol="true">
                        {{ $contact->purchase_paid }}</span>
                        </p>
                        <strong>@lang('contact.total_purchase_due')</strong>
                        <p class="text-muted">
                        <span class="display_currency" data-currency_symbol="true">
                        {{ $contact->total_purchase - $contact->purchase_paid -$contact->total_stock_return }}</span>
                        </p>
                        <strong>Remaining Balance</strong>
                        <p class="text-muted">
                        <span class="display_currency" data-currency_symbol="true">
                            
                            {{ $contact->balance - $contact->sell_paid_advance}}
                        </span>
                        </p>
                    @endif
                    @if( $contact->type == 'customer' || $contact->type == 'both')
                        <strong>@lang('report.total_sell')</strong>
                        <p class="text-muted">
                        <span class="display_currency" data-currency_symbol="true">
                        {{ $contact->total_invoice }}</span>
                        </p>
                        <strong>@lang('contact.total_sale_paid')</strong>
                        <p class="text-muted">
                        <span class="display_currency" data-currency_symbol="true">
                        {{ $contact->invoice_received }}</span>
                        </p>
                        <strong>@lang('contact.total_sale_due')</strong>
                        <p class="text-muted">
                        <span class="display_currency" data-currency_symbol="true">
                        {{ $contact->total_invoice - $contact->invoice_received }}</span>
                        </p>
                        <strong>Remaining Balance</strong>
                        <p class="text-muted">
                        <span class="display_currency" data-currency_symbol="true">
                        {{ $contact->balance - $contact->sell_paid_advance}}</span>
                        </p>

                        <strong>Remain Point</strong>
                        <p class="text-muted">
                        <span class="display_currency" data-currency_symbol="true">
                        {{ $contact->reward}}</span>
                        </p>
                        
                        <strong>Advance</strong>
                        <p class="text-muted">
                        <span class="display_currency" data-currency_symbol="true">
                        {{ $contact->balance - $contact->sell_paid_advance}}</span>
                        </p>
                        

                    @endif
                    @if(!empty($contact->opening_balance) && $contact->opening_balance != '0.00')
                        <strong>@lang('lang_v1.opening_balance')</strong>
                        <p class="text-muted">
                        <span class="display_currency" data-currency_symbol="true">
                        {{ $contact->opening_balance }}</span>
                        </p>
                        <strong>@lang('lang_v1.opening_balance_due')</strong>
                        <p class="text-muted">
                        <span class="display_currency" data-currency_symbol="true">
                        {{ $contact->opening_balance - $contact->opening_balance_paid }}</span>
                        </p>
                    @endif
                    </div>
                </div>
                @if( $contact->type == 'supplier' ||  $contact->type == 'customer' || $contact->type == 'both')
                    <div class="clearfix"></div>
                    <div class="col-sm-12">
                        @if(($contact->total_purchase - $contact->purchase_paid) > 0 || ($contact->total_sell - $contact->sell_paid) > 0)
                            <a href="{{action('TransactionPaymentController@getPayContactDue', [$contact->id])}}?type={{$contact->t_type}}" class="pay_purchase_due btn btn-primary btn-sm pull-right"><i class="fa fa-money" aria-hidden="true"></i> @lang("contact.pay_due_amount")</a>
                        @endif
                     
                            <a href="{{action('TransactionPaymentController@getAddAdvance', [$contact->id])}}" class="pay_purchase_due btn btn-primary btn-sm pull-right"><i class="fa fa-money" aria-hidden="true"></i> Add Advance</a>
                       
                    </div>
                 
                @endif
            </div>
        </div>
    </div>
    <!-- list purchases -->
    @include('contact.partials.invoice_page')
    @if( in_array($contact->type, ['supplier', 'both']) )
        <div class="box">
            <div class="box-header">
                <h3 class="box-title">
                    <i class="fa fa-money margin-r-5"></i>
                    @lang( 'contact.all_purchases_linked_to_this_contact')
                </h3>
            </div>
            <div class="box-body">
                <div class="row">
                    <div class="col-sm-1">

                       <select name="shorting" id="shorting">
                           <option value="10">10</option>
                           <option value="50">50</option>
                           <option value="100">100</option>
                           <option value="200">200</option>
                           <option value="500">500</option>
                           <option value="">All</option>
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
            </div>
        </div>
    @endif

    <!-- list sales -->
    @if( in_array($contact->type, ['customer', 'both']) )
        <div class="box">
            <div class="box-header">
                <h3 class="box-title">
                    <i class="fa fa-money margin-r-5"></i>
                    @lang( 'contact.all_sells_linked_to_this_contact')
                </h3>
            </div>
            <div class="box-body">
               <div class="row">
                    <div class="col-sm-2">

                       <select name="shorting" id="shorting">
                           <option value="10">10</option>
                           <option value="50">50</option>
                           <option value="100">100</option>
                           <option value="200">200</option>
                           <option value="500">500</option>
                           <option value="">All</option>
                       </select>
                    </div>


                    <div class="col-sm-5">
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
                
                <div class="table-responsive" id="sell_table">
                 
               
                </div>
            </div>
        </div>
    @endif
    
    
</section>
<!-- /.content -->
<div class="modal fade payment_modal" tabindex="-1" role="dialog" 
        aria-labelledby="gridSystemModalLabel">
</div>
<div class="modal fade edit_payment_modal" tabindex="-1" role="dialog" 
    aria-labelledby="gridSystemModalLabel">
</div>
<div class="modal fade pay_contact_due_modal" tabindex="-1" role="dialog" 
        aria-labelledby="gridSystemModalLabel"></div>
@stop
@section('javascript')

<script src="{{ asset('js/payment.js?v=' . $asset_v) }}"></script>

@if( in_array($contact->type, ['supplier', 'both']) )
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
                supplier_id='{{ $contact->id }}';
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
@endif

@if( in_array($contact->type, ['customer', 'both']) )
<script type="text/javascript">

$(document).ready(function(){
    // default data fetch
     fetch_sell_data();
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
        fetch_sell_data();
    });

    $('#tr_date_range').on('cancel.daterangepicker', function(ev, picker) {
        $(this).val('');
        fetch_sell_data();
    });
}

    $('#tr_date_range, #shorting').change( function(){
        
        fetch_sell_data();
    });

// default data fetch with pagination
    $(document).on('click','.pagination a',function(e){
        e.preventDefault();
       var page=$(this).attr('href').split('page=')[1]; 
       
       fetch_sell_data(page);
    });

// default data fetch with input search

    $(document).on('keyup','input#search',function(){
            fetch_sell_data();
    });


// default data fetch function
    var date ='';
    var q='';
    var shorting='';

    function fetch_sell_data(page=null){
        q=$('input#search').val();
        date=$('input#tr_date_range').val();
        shorting=$('#shorting').find(":selected").val();
        var customer_id='{{ $contact->id}}';
        $.ajax({
            type: 'GET',
            url: '{{ action("SellController@getSell")}}?page='+page,
            dataType: 'html',
            data:{q,date,shorting,customer_id},
            beforeSend: function(){
            // Show image container
            $("#loader").show();
           },
            success: function (res) {
                $('div#sell_table').html(res);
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
@endif
@endsection
