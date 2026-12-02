

<h3>Variation WIse  Stock  , location : <b>{{$location_name}}</b></h3>
<div class="table">
<table class="table table-striped table-bordered">
    <tr>
        <th>Barcode</th>
        <th>Product</th>
        @foreach($sizes as $size)
        
        
        <th>size -{{$size->name}}</th>
        @endforeach
        <th>Total stock</th>
    </tr>
    
    @foreach($products as $pro)
    <tr>
        <td>{{ $pro->sku}}</td>
        <td>{{ $pro->name}}</td>
        
        @php
        $total_stock=0;
        @endphp
        @foreach($sizes as $size)
        @php
        $stock=0;
        $variation=DB::table('variations')->where('variation_value_id', $size->id)->where('product_id', $pro->id)->select('id','sub_sku')->first();
        
        if($variation){
            $stock_query=DB::table('variation_location_details')->where('variation_id',$variation->id);
            if(request('location_id') !=''){
                $stock_query->where('location_id',request('location_id'));
            }
            $stock=$stock_query->sum('qty_available');
        }
        $total_stock +=$stock;
        @endphp
        
        <td>{{-- $variation?$variation->sub_sku.' -  ':'' --}} <b>{{ number_format($stock,2)}}</b> </td>
        @endforeach
        <td><b>{{ number_format($total_stock,2)}}</b></td>

    </tr>
    @endforeach
</table>  
</div>