@forelse ($products as $product)
    <tr>
        <td>
            {{$product->product_name}}

            @if($product->variation_name != "DUMMY")
                <b>{{$product->variation_name}}</b>
            @endif
            <input type="hidden" name="products[{{$loop->index + $index}}][product_id]" value="{{$product->product_id}}">
            <input type="hidden" name="products[{{$loop->index + $index}}][variation_id]" value="{{$product->variation_id}}">
        </td>
        <td>
            <input type="number" class="form-control input-sm label-qty" min=1
            name="products[{{$loop->index + $index}}][quantity]" value="@if(isset($product->quantity)){{$product->quantity}}@else{{1}}@endif">
        </td>
        <td class="text-center">
            <button type="button" class="btn btn-xs btn-danger remove_label_row"><i class="fa fa-times"></i></button>
        </td>
    </tr>
@empty

@endforelse