<table class="table table-bordered table-striped text-center">
	<thead>
		<tr>
            <th>@lang('messages.date')</th>
            <th>@lang('purchase.ref_no')</th>
            <th>@lang('purchase.location')</th>
            <th>@lang('purchase.supplier')</th>
            <th>@lang('purchase.purchase_status')</th>
            <th>@lang('purchase.payment_status')</th>
            <th>@lang('purchase.grand_total')</th>
            <th>Created By</th>
            <th>@lang('purchase.payment_due')</th>
            <th>@lang('messages.action')</th>
        </tr>
	</thead>
      <tbody>
            @php
                  $total_paid=0;
                  $total_due=0;
            @endphp
            @foreach($results as $item)

            @php
                  $paid=$item->payment_lines->sum('amount');
                  $total_paid +=$paid;
                  $due=($item->final_total - $paid);
                  $total_due +=$due;
            @endphp
            <tr>
                  <td>{{date('d-m-Y', strtotime($item->transaction_date ))}}</td>
                  <td>
                        @if($item->return_parent)
                        <small class="label bg-red label-round" title="@('lang_v1.some_qty_returned')"><i class="fa fa-undo"></i></small>
                        @endif
                        {{ $item->ref_no}}
                  </td>
                  <td>{{ $item->location->name}}</td>
                  <td>{{ $item->contact->name}}</td>
                  <td>{{ $item->status}}</td>
                  <td>
                        @if($item->payment_status=='paid')
                        <a><span class="label bg-light-green">Paid
                        </span></a>
                        @elseif($item->payment_status=='due')
                        <a><span class="label bg-danger" style="background-color:brown">Due
                        </span></a>
                        @else
                        <a><span class="label bg-light-blue">Partials
                        </span></a>
                        @endif
                    </td>
                  <td>{{ $item->final_total}}</td>
                  <td>{{ $item->createUser->username}}</td>
                  <td>{{number_format($due,2)}}</td>
                  <td>
                        <div class="btn-group">
                                <button type="button" class="btn btn-info dropdown-toggle btn-xs" 
                                    data-toggle="dropdown" aria-expanded="false">@lang("messages.actions")<span class="caret"></span><span class="sr-only">Toggle Dropdown
                                    </span>
                                </button>
                              <ul class="dropdown-menu dropdown-menu-right" role="menu">
                               @if(auth()->user()->can("purchase.view"))
                                <li><a href="#" data-href="{{action('PurchaseController@show', [$item->id])}}" class="btn-modal" data-container=".view_modal"><i class="fa fa-eye" aria-hidden="true"></i>@lang("messages.view")</a></li>
                                @endif
                               @if(auth()->user()->can("purchase.view"))
                                <li><a href="#" class="print-invoice" data-href="{{action('PurchaseController@printInvoice', [$item->id])}}"><i class="fa fa-print" aria-hidden="true"></i>@lang("messages.print")</a></li>
                                @endif
                                @if(auth()->user()->can("purchase.update"))
                                    <li><a href="{{action('PurchaseController@edit', [$item->id])}}"><i class="glyphicon glyphicon-edit"></i>@lang("messages.edit")</a>
                                    </li>
                                @endif
                                @if(auth()->user()->can("purchase.delete"))
                                    <li><a href="{{action('PurchaseController@destroy', [$item->id]) }}" class="delete-purchase"><i class="fa fa-trash"></i>@lang("messages.delete")</a></li>
                                @endif

                                <li>
                                    <a href="{{action('LabelsController@show') . '?purchase_id=' . $item->id}}" data-toggle="tooltip" title="Print Barcode/Label"><i class="fa fa-barcode"></i>@lang('barcode.labels')</a>
                                </li>

                                            
                                @if(auth()->user()->can("purchase.create"))
                                    <li class="divider"></li>
                                    @if($item->payment_status != 'paid') 
                                        <li>
                                            <a href="{{action('TransactionPaymentController@addPayment', [$item->id]) }}" class="add_payment_modal"><i class="fa fa-money" aria-hidden="true"></i>@lang("purchase.add_payment")</a>
                                        </li>
                                    @endif
                                    <li><a href="{{action('TransactionPaymentController@show', [$item->id])}}" 
                                        class="view_payment_modal"><i class="fa fa-money" aria-hidden="true" ></i>@lang("purchase.view_payments")</a>
                                    </li>
                                @endif

                                @if(auth()->user()->can("purchase.update"))
                                <li>
                                    <a href="{{action('PurchaseReturnController@add', [$item->id])}}"><i class="fa fa-undo" aria-hidden="true" >
                                    </i>@lang("lang_v1.purchase_return")</a>
                                </li>
                                @endif

                             </ul>
                        </div>
                  </td>
            </tr>
            @endforeach
      </tbody>

      <tfoot>
            <tr class="bg-gray font-15 footer-total text-center">
                  <th colspan="5" class="text-center">Total</th>
                  <td>
                      <span>Paid:</span> <b id="paid_class"></b><br>
                      <span>Due:</span> <b id="due_class"></b><br>
                      <span>Paritails:</span> <b id="partials_class"></b>
                  </td>
                  <td>{{number_format($results->sum('final_total'),2)}}</td>
                  <td></td>
                  <td>{{number_format($total_due,2)}}</td>
                  
            </tr>
      </tfoot>
</table>

@if($is_paginate)
<p>{!! urldecode(str_replace("/?","?",$results->appends(Request::all())->render())) !!}</p>
@endif