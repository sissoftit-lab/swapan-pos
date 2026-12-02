@extends('layouts.app')
@section('title', 'Custom Order')

@section('content')


<section class="content-header">
    <h1>custom-orders 
        <small></small>
    </h1>
</section>

<!-- Main content -->
<section class="content">

	<div class="box">
        <div class="box-header">
        	<h3 class="box-title">All custom-orders</h3>
            <div class="box-tools">
                <a class="btn btn-block btn-primary" href="{{action('CustomOrderController@create')}}">
                <i class="fa fa-plus"></i> @lang('messages.add')</a>
            </div>
        </div>

    
        <div class="box-body">
            <div class="col-md-12 no-print m-10">
               <form>

                  <div class="col-md-3">
                    <label>Date From</label>
                    <input type="text" name="start" class="form-control" id="start" value="{{request()->start ? request()->start:''}}" autocomplete="off">
                  </div>
                  <div class="col-md-3">
                    <label>Date To</label>
                    <input type="text" name="end" class="form-control" id="end" value="{{request()->end ? request()->end:''}}" autocomplete="off">
                  </div>
                  
                  <div class="col-md-3">
                    <label>Serach</label>
                    <input type="text" name="q" class="form-control" value="{{request()->q ? request()->q:''}}" autocomplete="off" placeholder="search here">
                  </div>
                  
                  
                  <div class="col-md-2">
                      <button type="submit" class="btn btn-xs btn-success" style="margin-top:26px">SUBMIT</button>
                      <a href="{{ action('CustomOrderController@index')}}" class="btn btn-xs btn-info" style="margin-top:26px">Refrsh</a>
                      <a onclick="window.print();" class="btn btn-xs btn-info" style="margin-top:26px"><i class="fa fa-print"></i></a>
                  </div>
               </form>
            </div>
            <div class="col-md-12">
                <br><div class="table-responsive">
                <table class="table table-bordered table-striped">
                    <thead>
                        <tr>
                            <th>@lang('messages.date')</th>
                            <th>Tracking Number</th>
                            <th style="width: 200px">Name</th>
                            <th>Phone</th>
                            <th style="width:300px">Address</th>
                            <th>Courier</th>
                            <th>Shipping Charge</th>
                            <th>Final Amount</th>
                            <th>After Disocunt</th>
                            <th style="width: 120px">Status</th>
                            <th class="no-print">@lang('messages.action')</th>
                        </tr>
                    </thead>
                    <tbody>
                        @php
                            $total=0;
                            $discount=0;
                        @endphp
                        @foreach($items as $item)

                        @php
                            $total +=$item->sub_total;
                            $discount +=$item->after_discount;
                        @endphp
                        <tr>
                            <td>{{ date('d.m.Y', strtotime($item->created_at))}}</td>
                            <td>{{ $item->tracking_number}}</td>
                            <td>{{ $item->name}}</td>
                            <td>{{ $item->phone}}</td>
                            <td>{{ $item->address}}</td>
                            <td>{{ $item->courier->name}}</td>
                            <td>{{ $item->shipping_charge}}</td>
                            <td>{{ number_format($item->sub_total,2)}}</td>
                            <td>{{ number_format($item->after_discount,2)}}</td>
                            <td>
                                @if(auth()->user()->can('custom_order.update'))
                                <form action="{{ action('CustomOrderController@statusUpdate',[$item->id])}}" method="post">
                                    {{ csrf_field()}}
                                    <select name="status" onchange="this.form.submit()" class="form-control">
                                        <option value="" {{ ($item->status=="") ? 'selected':'' }}>Pending</option>
                                        <option value="cancel" {{ ($item->status=="cancel") ? 'selected':''}}>Cancel</option>
                                        <option value="courier" {{ ($item->status=="courier") ? 'selected':''}}>Courier</option>
                                        <option value="complete" {{ ($item->status=="complete") ? 'selected':''}}>Complete</option>
                                    </select>
                                </form>
                                @endif
                                
                            </td>
                            <td class="no-print">
                                <a data-href="{{ action('CustomOrderController@show',[$item->id])}}" class="btn btn-primary btn-xs btn-modal" data-container=".custom_order_modal"><i class="fa fa-eye"></i>View</a>
                                
                                @if(auth()->user()->can('custom_order.update'))
                                <a class="btn btn-xs btn-success" href="{{ route('custom-orders.edit', [$item->id]) }}"><i class="fa fa-edit"></i> Edit</a>
                                @endif
                                @if(auth()->user()->can('custom_order.delete'))
                                <span>
                                    <form action="{{ route('custom-orders.destroy', [$item->id]) }}" method="POST">
                                        {{ method_field('DELETE') }}
                                        {{ csrf_field() }}
                                        <button type="submit" class="btn btn-danger btn-xs" onclick="return confirm('Are you sure you want to Delete?')"><i class="fa fa-trash" ></i> Delete</button>
                                    </form>
                                </span>
                                @endif
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr style="background-color:#ccc; font-weight: bold;">
                            <th colspan="6">  Total <b> {{  number_format($items->count(),2)}}</b></th>
                            <th>{{ number_format($items->sum('shipping_charge'),2)}}</th>
                            <th>{{ number_format($total,2)}}</th>
                            <th>{{ number_format($discount,2)}}</th>
                        </tr>
                    </tfoot>
                </table>
            </div>
            </div>
        </div>
    </div>

<div class="modal fade custom_order_modal" tabindex="-1" role="dialog" 
        aria-labelledby="gridSystemModalLabel">
</div>


</section>
<!-- /.content -->
@stop

@section('javascript')
<script type="text/javascript">
    $('#start, #end').datepicker({  format: 'yyyy-mm-dd' });
</script>
@endsection

