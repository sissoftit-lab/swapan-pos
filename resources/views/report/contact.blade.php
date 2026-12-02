 @extends('layouts.app')
@section('title', __('report.reports'))

@section('content')

<!-- Content Header (Page header) -->
<section class="content-header">
    <h1>{{ __('report.customer')}} {{ __('report.reports')}}</h1>
    <!-- <ol class="breadcrumb">
        <li><a href="#"><i class="fa fa-dashboard"></i> Level</a></li>
        <li class="active">Here</li>
    </ol> -->
</section>

<!-- Main content -->
<section class="content">
    <div class="row no-print">
           
        <div class="col-md-3">
            <div class="form-group">

                {!! Form::label('product_sr_date_filter', __('report.date_range') . ':') !!}
                {!! Form::text('date_range', null, ['placeholder' => __('lang_v1.select_a_date_range'), 'class' => 'form-control', 'id' => 'customer_report_date_filter', 'readonly']); !!}
            </div>
        </div>
    </div>
    <br>
        
	<div class="box">
        
        <div class="box-body">
            <div class="table-responsive">
        	<table class="table table-bordered table-striped" id="supplier_report_tbl">
        		<thead>
        			<tr>
        				<th>Customer</th>
        				<th>Phone</th>
        				<th>Address</th>
        				<th> Contact Id</th>
        				<th> Contact Group</th>
        				<th> Advance Balance</th>
        				<th>@lang('report.total_sell')</th>
        				<th>Total Sell Payment</th>
                        <th>@lang('lang_v1.total_sell_return')</th>
                        <th>@lang('lang_v1.opening_balance_due')</th>
                        <th> Du Paid</th>
                        <th>@lang('report.total_due') &nbsp;&nbsp;<i class="fa fa-info-circle text-info" data-toggle="tooltip" data-placement="bottom" data-html="true" data-original-title="{{ __('messages.due_tooltip')}}" aria-hidden="true"></i></th>
        			</tr>
        		</thead>
        		
        		<tfoot>
                    <tr class="bg-gray font-17 text-center footer-total">
                        <td></td>
                        <td></td>
                        <td  colspan="3"><strong>@lang('sale.total'):</strong></td>
                        <td><span class="display_currency" id="footer_total_advance" data-currency_symbol ="true"></span></td>
                        <td><span class="display_currency" id="footer_total_invoice" data-currency_symbol ="true"></span></td>
                        <td><span class="display_currency" id="footer_invoice_received" data-currency_symbol ="true"></span></td>
                        <td><span class="display_currency" id="footer_sell_return" data-currency_symbol ="true"></span></td>
                        <td></td>
                        <td><span class="display_currency" id="footer_total_due_paid" data-currency_symbol ="true"></span></td>
                        <td><span class="display_currency" id="footer_total_due" data-currency_symbol ="true"></span></td> 
                    </tr>
                </tfoot>
                    
        	</table>
            </div>
        </div>
    </div>

</section>
<!-- /.content -->

@endsection

@section('javascript')
    <script src="{{ asset('js/report.js?v=' . $asset_v) }}"></script>
@endsection