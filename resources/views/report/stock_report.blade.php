@extends('layouts.app')
@section('title', __('report.stock_report'))

@section('content')

<!-- Content Header (Page header) -->
<section class="content-header">
    <h1>{{ __('report.stock_report')}}</h1>
</section>

<!-- Main content -->
<section class="content">
    <div class="row">
        <div class="col-md-12">
            <div class="box box-primary" id="accordion">
              <div class="box-header with-border">
                <h3 class="box-title">
                  <a data-toggle="collapse" data-parent="#accordion" href="#collapseFilter">
                    <i class="fa fa-filter" aria-hidden="true"></i> @lang('report.filters')
                  </a>
                </h3>
              </div>
              <div id="collapseFilter" class="panel-collapse active collapse in" aria-expanded="true">
                <div class="box-body">
                  {!! Form::open(['url' => action('ReportController@getStockReport'), 'method' => 'get', 'id' => 'stock_report_filter_form' ]) !!}
                    <div class="col-md-3">
                        <div class="form-group">
                            {!! Form::label('location_id',  __('purchase.business_location') . ':') !!}
                            {!! Form::select('location_id', $business_locations, null, ['class' => 'form-control select2', 'style' => 'width:100%']); !!}
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group">
                            {!! Form::label('category_id', __('category.category') . ':') !!}
                            {!! Form::select('category_id', $categories, null, ['placeholder' => __('messages.all'), 'class' => 'form-control select2', 'style' => 'width:100%', 'id' => 'category_id']); !!}
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group">
                            {!! Form::label('sub_category_id', __('product.sub_category') . ':') !!}
                            {!! Form::select('sub_category', array(), null, ['placeholder' => __('messages.all'), 'class' => 'form-control select2', 'style' => 'width:100%', 'id' => 'sub_category_id']); !!}
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group">
                            {!! Form::label('brand', __('product.brand') . ':') !!}
                            {!! Form::select('brand', $brands, null, ['placeholder' => __('messages.all'), 'class' => 'form-control select2', 'style' => 'width:100%']); !!}
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group">
                            {!! Form::label('unit',__('product.unit') . ':') !!}
                            {!! Form::select('unit', $units, null, ['placeholder' => __('messages.all'), 'class' => 'form-control select2', 'style' => 'width:100%']); !!}
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group">
                            {!! Form::label('supplier_id', __('purchase.supplier') . ':') !!}
                            {!! Form::select('supplier_id', $suppliers, null, ['class' => 'form-control select2', 'placeholder' => __('messages.please_select'), 'required']); !!}
                        </div>
                    </div>
                    
                    <div class="col-md-3">
                        <br><a class="btn btn-info btn-sm" id="print_section">Print</a>
                    </div>
                    
                    {!! Form::close() !!}
                </div>
              </div>
            </div>
        </div>
    </div>
    <div class="row" id="section">
        <div class="col-md-12">
            <div class="box">
                <div class="box-body">
                    <div class="table-responsive">
                    <table class="table table-bordered table-striped" id="stock_report_table">
                        <thead class="no-print">
                            <tr>
                               
                                <th>SKU</th>
                                <th>@lang('business.product')</th>
                                <th>@lang('sale.unit_price')</th>
                                <th>@lang('report.current_stock')</th>
                                
                                <th> Total Unit Sold</th>
                                <th> Total Unit Transfer</th>
                                <th> Total Unit Adjustment</th>
                                <th> Total Unit Stock</th>
                                <th>Purchase Unit Price</th>
                                <th>Stock Value (Purchase Unit Price)</th>
                                <th>Total Purcahse Amount</th>
                                <th>Sell Price</th>
                                <th>Total Sell Amount</th>
                            </tr>
                        </thead>
                        <tfoot>
                            <tr class="bg-gray font-17 text-center footer-total">
                                <td colspan="3"><strong>@lang('sale.total'):</strong></td>
                                <td id="footer_current_total_stock"></td>
                                
                                <td id="footer_total_sold"></td>
                                <td id="footer_total_transfer"></td>
                                <td id="footer_total_adjustment"></td>
                                <td id="footer_total_stock"></td>
                                <td></td>
                                <td><span class="display_currency" id="footer_stock_value_pup" data-currency_symbol="true"></span></td>
                                <td><span class="display_currency" id="footer_total_amount" data-currency_symbol ="true"></span></td>
                                <td></td>
                                <td><span class="display_currency" id="footer_total_sell_price" data-currency_symbol ="true"></span></td>
                            </tr>
                        </tfoot>
                    </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
<!-- /.content -->

@endsection

@section('javascript')
    <script src="{{ asset('js/report.js?v=' . $asset_v) }}"></script>
    
    <script type="text/javascript">
        $('#print_section').click(function(){
           var divToPrint=document.getElementById('section');

              var newWin=window.open('','Print-Window');
            
              newWin.document.open();
            
              newWin.document.write('<html><body onload="window.print()">'+divToPrint.innerHTML+'</body></html>');
            
              newWin.document.close();
            
              setTimeout(function(){newWin.close();},10);
            
        });
        
        
         $(document).on('click','a#variatiom_print',function(){
           var divToPrint=document.getElementById('print_data');

              var newWin=window.open('','Print-Window');
            
              newWin.document.open();
            
              newWin.document.write('<html><body onload="window.print()">'+divToPrint.innerHTML+'</body></html>');
            
              newWin.document.close();
            
              setTimeout(function(){newWin.close();},10);
            
        });
    </script>


@endsection