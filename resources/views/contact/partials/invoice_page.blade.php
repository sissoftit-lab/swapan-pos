<div class="box">
    <div class="box-header">
        <h3 class="box-title">
            <i class="fa fa-money margin-r-5"></i>
            Payment Invoice List <a class="btn btn-sm btn-info" href="{{ action('ContactController@paymentInvoiceDownload',[$contact->id])}}"> <i class="fa fa-download"></i>Pdf Download </a>
        </h3>
    </div>
    <div class="box-body">
        <div class="row">
            <div class="col-sm-12">
                <table class="table table-bordered table-striped">
                    <thead>
                        <tr>
                            <th>@lang('messages.date')</th>
                            <th>Ref No</th>
                            <th>@lang('sale.total_amount')</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($invoices as $item)
                            <tr>
                                <td>{{date('d.m.Y',strtotime($item->paid_on))}}</td>
                                <td>{{$item->payment_ref_no}}</td>
                                <td>{{$item->amount}}</td>
                                <td>
                                    <a href="#" class="btn btn-info btn-xs print-invoice" data-href="{{ action('TransactionPaymentController@allInvoicePrint',[$item->id])}}"><i class="fa fa-print"></i></a>
                                    
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        <p>{!! urldecode(str_replace("/?","?",$invoices->appends(Request::all())->render())) !!}</p>
    </div>
</div>

<div class="box">
    <div class="box-header">
        <h3 class="box-title">
            <i class="fa fa-money margin-r-5"></i>
            Advance Invoice List 
        </h3>
    </div>
    <div class="box-body">
        <div class="row">
            <div class="col-sm-12">
                <table class="table table-bordered table-striped">
                    <thead>
                        <tr>
                            <th>@lang('messages.date')</th>
                            <th>Ref No</th>
                            <th>@lang('sale.total_amount')</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($contact->advances as $item)
                            <tr>
                                <td>{{date('d.m.Y',strtotime($item->created_at))}}</td>
                                <td>{{$item->ref_no}}</td>
                                <td>{{$item->balance}}</td>
                                
                                <td>
                                    <a href="#" class="btn btn-info btn-xs print-invoice" data-href="{{ action('TransactionPaymentController@advanceInvoice',[$item->id])}}"><i class="fa fa-print"></i></a>
                                    
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                    
                    <tfoot>
                        <tr>
                            <th> Total </th>
                            <td></td>
                            <th> {{$contact->advances->sum('balance')}} </th>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>
</div>






