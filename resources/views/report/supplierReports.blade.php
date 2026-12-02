@extends('layouts.app')
@section('title', __('report.reports'))

@section('content')

<!-- Content Header (Page header) -->
<section class="content-header">
    <h1>{{ __('report.supplier')}} {{ __('report.reports')}}</h1>
    <!-- <ol class="breadcrumb">
        <li><a href="#"><i class="fa fa-dashboard"></i> Level</a></li>
        <li class="active">Here</li>
    </ol> -->
</section>

<!-- Main content -->
<section class="content">

	<div class="box">
        <div class="box-body">
            
            <div class="row">
                
                <div class="col-md-4">
                    <div class="form-group">

                        {!! Form::label('spr_date_filter', __('report.date_range') . ':') !!}
                        {!! Form::text('date_range', null, ['placeholder' => __('lang_v1.select_a_date_range'), 'class' => 'form-control', 'id' => 'supplier_report_date_filter', 'readonly']); !!}
                    </div>
                </div>
                    
            </div>
            <div class="table-responsive">
        	<table class="table table-bordered table-striped" id="report_supplier_tbl">
        		<thead>
        			<tr>
        				<th>Supplier</th>
        				<th>@lang('report.total_purchase')</th>
        				<th>Purchase Paid </th>
                        <th>@lang('lang_v1.total_purchase_return')</th>
        				
                        <th>@lang('lang_v1.opening_balance_due')</th>
                        <th>@lang('report.total_due') &nbsp;&nbsp;<i class="fa fa-info-circle text-info" data-toggle="tooltip" data-placement="bottom" data-html="true" data-original-title="{{ __('messages.due_tooltip')}}" aria-hidden="true"></i></th>
        			</tr>
        		</thead>
        		
        		<tfoot>
                    <tr class="bg-gray font-17 text-center footer-total">
                        <td ><strong>@lang('sale.total'):</strong></td>
                        <td><span class="display_currency" id="footer_total_invoice" data-currency_symbol ="true"></span></td>
                        <td><span class="display_currency" id="footer_total_paid" data-currency_symbol ="true"></span></td>
                        <td></td>
                        <td></td>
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