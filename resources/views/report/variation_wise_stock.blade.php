@extends('layouts.app')
@section('title', __( 'Variation Stock' ))

@section('content')

<!-- Content Header (Page header) -->
<section class="content-header">
    <h1>Variation WIse  Stock</h1>
</section>
<!-- Main content -->
<section class="content">
    <div class="row">
       <div class="col-md-12 no-print">
           <form>
               <div class="col-md-4">
                    <input type="text" class="form-control" name="q" value="{{ request('q') ?? ''}}" placeholder="search here ..">
               </div>
               
                <div class="col-md-4">
                    <select class="form-control" onchange="this.form.submit()" name='location_id'>
                        @foreach($business_locations as $key => $item)
                            <option value="{{ $key}}" {{ request('location_id') == $key ? 'selected' :''}}>{{ $item}}</option>
                        @endforeach
                    </select>
               </div>
               
                <div class="col-md-4">
                    <input type="submit" class="btn btn-sm btn-info" name="button" value="PDF"/>   
                    <butto type="button" class="btn btn-sm btn-primary" onclick="exportReportToExcel(this)">Excel</butto>  
                    <input type="submit" class="btn btn-sm btn-success" name="button" value="submit"/>   
                </div>
               
               <br>
           </form>
       </div>
       <div class="col-md-12">
           <br><div class="box box-solid">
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
                
                <p>{{ $products->render()}}</p>
            </div>
       </div>
    </div>
</section>
@stop


@section('javascript')
<script src="https://cdn.jsdelivr.net/gh/linways/table-to-excel@v1.0.4/dist/tableToExcel.js"></script>

<script type="text/javascript">
    $('#start, #end').datepicker({  format: 'yyyy-mm-dd' });
    
    function exportReportToExcel() {
      let table = document.getElementsByTagName("table"); // you can use document.getElementById('tableId') as well by providing id to the table tag
      TableToExcel.convert(table[0], { // html code may contain multiple tables so here we are refering to 1st table tag
        name: `export.xlsx`, // fileName you could use any name
        sheet: {
          name: 'Sheet 1' // sheetName
        }
      });
    }

</script>
@endsection
