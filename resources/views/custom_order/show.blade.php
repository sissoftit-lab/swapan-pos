<div class="modal-dialog modal-xl no-print" role="document">
  <div class="modal-content">
    <div class="modal-header">
    <button type="button" class="close no-print" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
    <h4 class="modal-title" id="modalTitle"> Custom Order Details
    </h4>
</div>
<div class="modal-body">
    <div class="row">
      <div class="col-xs-12">
          <p class="pull-right"><b>@lang('messages.date'):</b> {{ @format_date($order->created_at) }}</p>
      </div>
    </div>
    <div class="row">
      <div class="col-sm-4">
        <b>Tracking Number:</b> #{{ $order->tracking_number }}<br>
      </div>
      <div class="col-sm-4">
        <b>Name:</b> #{{ $order->name }}<br>
      </div>
      <div class="col-sm-4">
        <b>Phone:</b> {{ $order->phone }}<br>
      </div>

      <div class="col-sm-4">
        <b>Address:</b> {{ $order->address }}<br>
      </div>

      <div class="col-sm-4">
        <b>Shipping Charge:</b> {{ $order->shipping_charge }}<br>
      </div>

      <div class="col-sm-4">
        <b>Courier:</b> {{ $order->courier->name }}<br>
      </div>

    </div>
    <br>
    <div class="row">
      <div class="col-sm-12 col-xs-12">
        <h4>{{ __('sale.products') }}:</h4>
      </div>

      <div class="col-sm-12 col-xs-12">
        <div class="table-responsive">
          <table class="table bg-gray">
            <tr class="bg-green">
              <th>#</th>
              <th>Product Name</th>
              <th>Product Variation</th>
              <th>Product Sku</th>
              <th>{{ __('sale.qty') }}</th>
              <th> Price </th>
              <th> Dicount Percent </th>
            </tr>
            @php
            $total=0;
            @endphp
            @foreach($order->details as $item)
            
            @php
            
            $v=DB::table('variations as v')->where('id',$item->variation_id)->first();
            $total +=$v->default_sell_price * $item->quantity;
            @endphp
            
              <tr>
                <td>{{ $loop->iteration }}</td>
                <td>{{ $item->product->name }}</td>
                
                <td>{{$item->variation->product_variation->name}} - {{ $item->variation->name }}</td>
                <td>{{ $item->product->sku }}  ({{ $item->variation->sub_sku }})</td>
                <td>{{ $item->quantity }}</td>
                <td>{{$v->default_sell_price }}</td>
                <td>{{ $item->discount }}(%)</td>
                
              </tr>
      
            @endforeach
            <hr>
            <tr>
                <th>Total Amount</th>
                <th>{{ number_format($total + $order->shipping_charge, 2)}}</th>
            </tr>
          </table>
        </div>
      </div>
    </div>
  </div>
  <div class="modal-footer">
      <button type="button" class="btn btn-default no-print" data-dismiss="modal">@lang( 'messages.close' )</button>
    </div>
  </div>
</div>

<script type="text/javascript">
  $(document).ready(function(){
    var element = $('div.modal-xl');
    __currency_convert_recursively(element);
  });
</script>
