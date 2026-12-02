@extends('layouts.app')
@section('title', __('Payment Method Report'))

@section('content')

<!-- Content Header (Page header) -->
<section class="content-header no-print">
    <h1>Payment Method Report</h1>
</section>

<!-- Main content -->
<section class="content">

    <div class="row">
         <div class="col-md-12 no-print">
            <div class="col-md-12">
                <form>
                    <div class="form-group col-md-3">
                        <label for="exampleInputEmail1">From:</label>
                        <input type="text" value="{{ $start_date}}" class="form-control" id="datepicker" autocomplete="off" name="start" placeholder="yyyy-mm-dd">
                    </div>
                    
                    <div class="form-group col-md-3">
                        <label for="exampleInputEmail1">To:</label>
                        <input value="{{ $end_date}}" type="text" class="form-control" id="datepicker1" autocomplete="off" name="end" placeholder="yyyy-mm-dd">
                    </div>
                    
                     <div class="form-group col-md-3">
                        <label>&nbsp;</label>
                        <br>
                        <input type="submit" class="btn btn-success btn-sm" value="Submit">
                         <input type="button" class="btn btn-info  btn-sm" value="Print" onclick='javascript:printDiv("toprint")' />
    
                        <button id="pdf" class="btn btn-sm btn-success">PDF</button>
                        <button type="button" id="exel_export" class="btn btn-sm btn-success">  Excel 
                        </button>
    
    
                         <a class="btn btn-primary btn-sm" href="{{ route('getPaymentMethodReport') }}">Refresh</a>
                    </div>
                </form>
            </div>
         </div>

        <div class="col-md-12">
            <div class="box">
                <div class="box-body"  id="toprint" >
                    <div class="table-responsive">
                        <div style="text-align: center;">
                            <h3>Swapon Shopping Report</h3> <hr/>
                            <label style="font-size: 15px;"> {{ date("d-m-Y h:i:s a")}}</label>
                        </div>

                        <div class="row">
                            <div class="col-md-2  col-sm-12"></div> 
                            <div class="col-md-8  col-sm-12">
                            <div>
                                <table class="table table-bordered table-striped" id="sell_payment_report_table">
                                    <thead>
                                        
                          
                                        
                                        <tr>
                                            <td></td>
                                            <th>Total Sell :</th>
                                            <td>{{ number_format( $results->sum('final_total') + $results->sum('discount') ,2)}}</td>
                                        </tr>
                                        
                                        <tr>
                                            <td></td>
                                            <th>Total Discount :</th>
                                            <td>{{ number_format($results->sum('discount'),2)}}</td>
                                        </tr>
                                        
                                        <tr>
                                            <td></td>
                                            <th style="background-color:#ccc">Net Sell :</th>
                                            <td>{{  number_format($results->sum('final_total'),2)}}</td> 
                                        </tr>
                                        
                                        <tr>
                                            <td></td>
                                            <th>Total Cash :</th>
                                            <td>{{ number_format($results->sum('total_cash'),2)}}</td>
                                        </tr>
                                        
                                        <tr>
                                            <td></td>
                                            <th>Total Card :</th>
                                            <td>{{ number_format($results->sum('total_card'),2)}}</td>
                                        </tr>
                                        
                                        <tr>
                                            <td></td>
                                            <th>Total Bank Pay :</th>
                                            <td>{{ number_format($results->sum('total_bank'),2)}}</td>
                                        </tr>
                                        
                                        <tr>
                                            <td></td>
                                            <th>Total Advance Pay :</th>
                                            <td>{{ number_format($results->sum('total_advance'),2)}}</td>
                                        </tr>
                                        
                                        <tr>
                                            <td></td>
                                            <th>Total Bkash :</th>
                                            <td>{{ number_format($results->sum('total_bkash'),2)}}</td>
                                        </tr>
                                        
                                        <tr>
                                            <td></td>
                                            <th>Due Sales :</th>
                                            <td>{{ number_format($results->sum('total_due'),2)}}</td>
                                        </tr>
                                        
                                        <tr>
                                            <td></td>
                                            <th>Total Due Collection Amount :</th>
                                            <td>{{ number_format($due_payments,2)}}</td>
                                        </tr>
                                        
                                        
                                    </thead>
                                   
                                   
                                </table>
                            </div>

                        </div> 
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>


</section>



@endsection

@section('javascript')
  
      <script>
        function printDiv(divID)
        {
            var divElements = document.getElementById(divID).innerHTML;
            var oldPage = document.body.innerHTML;
            
            document.body.innerHTML = 
            "<html><head><title></title></head><body>" +
            divElements + "</body></html>";

            window.print();
            document.body.innerHTML = oldPage;
        }
    </script>


        <!----------------------->
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/1.4.1/jspdf.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/2.3.5/jspdf.plugin.autotable.min.js"></script>
<!-- <script src="https://www.jqueryscript.net/demo/export-table-json-csv-txt-pdf/src/tableHTMLExport.js"></script> -->
    <!----------------------->
<script type="text/javascript" src="{{asset('plugins/pdf-js/tableHTMLExport.js')}}"></script>

    <script type="text/javascript">
        $('#pdf').on('click',function()
        {
            $("#toprint").tableHTMLExport({
                type:'pdf',filename:'daily Sell Report list.pdf'
            });
        });
    </script>


<script type="text/javascript" src="{{asset('plugins/excel-js/jquery.table2excel.js')}}"></script>
 <!-----jquery table to excel-->
    <script type="text/javascript">
        $("#exel_export").click(function(){
            $("#toprint").table2excel({
            // exclude CSS class
            exclude:".noExl",
            name:"Worksheet Name",

            filename:"SomeFile",//do not include extension

            fileext:".xls", // file extension
              preserveColors:true
        });
    });


    $('#datepicker').datepicker({  format: 'yyyy-mm-dd' });
    $('#datepicker1').datepicker({ format: 'yyyy-mm-dd' });
    </script>
@endsection
