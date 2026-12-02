<table class="table table-bordered table-striped ajax_view">
    <thead>
        <tr>
            <th>@lang('messages.date')</th>
            <th>@lang('sale.invoice_no')</th>
            <th>@lang('Waiter')</th>
            <th>@lang('sale.location')</th>
            <th>@lang('sale.payment_status')</th>
            <th>@lang('sale.total_amount')</th>
            <th>Total Discount</th>
            <th>Payment Method</th>
            <th>@lang('sale.total_paid')</th>
            <th>@lang('purchase.payment_due')</th>
            <th>@lang('messages.action')</th>
        </tr>
    </thead>
    <tbody>
    @php
    	$total_due=0;
    @endphp
    @foreach($results as $result)

	@php
		$paid=$result->total_paid;
	
		$due=($result->final_total - $paid);
		$total_due +=$due;
	@endphp
	<tr>
		<td>{{date('d M , Y', strtotime($result->transaction_date ))}}</td>

		<td>
            @if($result->return_parent)
            &nbsp;<small class="label bg-red label-round" title="Some qty Returned From Sell"><i class="fa fa-undo"></i></small>
            {{$result->invoice_no}}
            @else
            {{$result->invoice_no}}
            @endif
        </td>

		<td>{{$result->service_staff? $result->service_staff->username:''}}</td>
		<td>{{$result->location->name}}</td>

		<td>
            @if($result->payment_status == 'paid')
            <a><span class="label bg-light-green">Paid
            </span></a>
            @elseif($result->payment_status == 'due')
            <a>
                <span class="label bg-danger">Due
                </span>
            </a>
            @else
            <a><span class="label bg-light-blue">Partials
            </span></a>
            @endif
        </td>

		<td>{{number_format($result->final_total,2)}}</td>
		<td>{{number_format($result->discount,1)}}</td>
        <td>
            @foreach($result->payment_lines as $p_line)
                {{$p_line->method}}
            @endforeach
        </td>
		<td>{{number_format($paid,2)}}</td>
		<td>{{number_format($due,2)}}</td>
		<td>
			<div class="btn-group">
                    <button type="button" class="btn btn-info dropdown-toggle btn-xs" 
                        data-toggle="dropdown" aria-expanded="false">
                        @lang("messages.actions")<span class="caret"></span><span class="sr-only">Toggle Dropdown
                        </span>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-right" role="menu">
                    @if(auth()->user()->can("sell.view") || auth()->user()->can("direct_sell.access") )
                        <li><a href="#" data-href="{{action('SellController@show', [$result->id])}}" class="btn-modal" data-container=".view_modal"><i class="fa fa-external-link" aria-hidden="true"></i> @lang("messages.view")</a></li>
                    @endif
                    @if($result->is_direct_sale == 0)
                        @can("sell.update")
                        <li><a target="_blank" href="{{action('SellPosController@edit', [$result->id])}}"><i class="glyphicon glyphicon-edit"></i> @lang("messages.edit")</a></li>
                        @endcan
                        @else
                        @can("direct_sell.access")
                            <li><a target="_blank" href="{{action('SellController@edit', [$result->id])}}"><i class="glyphicon glyphicon-edit"></i> @lang("messages.edit")</a></li>
                        @endcan
                    @endif
                    @can("sell.delete")
                    <li><a href="{{action('SellPosController@destroy', [$result->id])}}" class="delete-sale"><i class="fa fa-trash"></i> @lang("messages.delete")</a></li>
                    @endcan

                    @if(auth()->user()->can("sell.view") || auth()->user()->can("direct_sell.access") )
                        <li><a href="#" class="print-invoice" data-href="{{route('sell.printInvoice', [$result->id])}}"><i class="fa fa-print" aria-hidden="true"></i> @lang("messages.print")</a></li>
                    @endif
                    
                    <li class="divider"></li> 
                    @if($result->payment_status != "paid")
                        @if(auth()->user()->can("sell.create") || auth()->user()->can("direct_sell.access") )
                            <li><a href="{{action('TransactionPaymentController@addPayment', [$result->id])}}" class="add_payment_modal"><i class="fa fa-money"></i> @lang("purchase.add_payment")</a></li>
                        @endif
                    @endif
                        <li><a href="{{action('TransactionPaymentController@show', [$result->id])}}" class="view_payment_modal"><i class="fa fa-money"></i> @lang("purchase.view_payments")</a></li>
                    @can("sell.create")
                        <li><a href="{{action('SellController@duplicateSell', [$result->id])}}"><i class="fa fa-copy"></i> @lang("lang_v1.duplicate_sell")</a></li>

                        <li><a href="{{action('SellReturnController@add', [$result->id])}}"><i class="fa fa-undo"></i> @lang("lang_v1.sell_return")</a></li>
                    @endcan
                    
                    </ul></div>
		</td>
	</tr>
	@endforeach    
	</tbody>
	<tfoot>
		<tr class="bg-gray font-15 footer-total text-center">
			<th colspan="4" class="text-center">Total</th>
            <td>
                <span>Paid:</span> <b id="paid_class"></b>
                <span>Due:</span> <b id="due_class"></b>
                <span>Paritails:</span> <b id="partials_class"></b>
            </td>
			<td>{{number_format($results->sum('final_total'),2)}}</td>
    		<td>
    		    
                {{number_format($results->sum('discount'),2)}}
            </td>
            <td></td>
			<td>{{number_format($results->sum('total_paid'),2)}}</td>
			<td>{{number_format($total_due,2)}}</td>
		</tr>
	</tfoot>
    
   
</table>
@if($is_paginate)
<p>{!! urldecode(str_replace("/?","?",$results->appends(Request::all())->render())) !!}</p>
@endif
<style>
    .bg-danger {
    background-color: #9d1212;
}
</style>