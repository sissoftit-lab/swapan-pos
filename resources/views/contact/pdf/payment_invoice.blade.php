<div class="box">
    <div class="box-header">
        <h3 class="box-title">
            <i class="fa fa-money margin-r-5"></i>
            {{$contact->name}} Payment Invoice List 
        </h3>
    </div>
    <div class="box-body">
        <div class="row">
            <div class="col-sm-12">
                <table class="table table-bordered table-striped" cellspacing="1">
                    <thead>
                        <tr>
                            <th>@lang('messages.date')</th>
                            <th>Ref No</th>
                            <th>@lang('sale.total_amount')</th>
                            <th>Received By</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($invoices as $item)
                            <tr>
                                <td>{{date('d.m.Y',strtotime($item->paid_on))}}</td>
                                <td>{{$item->payment_ref_no}}</td>
                                <td>{{$item->amount}}</td>
                                <td>{{$item->username}}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<style>
    
    .table {background-color:#000;}
.table td,th,caption{background-color:#fff}

</style>