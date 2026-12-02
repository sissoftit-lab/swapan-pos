$(document).ready(function(){
    
    
    $('#home_date_filter').daterangepicker(
        dateRangeSettingsToday,
        function (start, end) {
            $('#home_date_filter span').html(start.format(moment_date_format) + ' ~ ' + end.format(moment_date_format));
            getHomeData();
        }
    );
    
    getHomeData();

    $('#home_date_filter').on('cancel.daterangepicker', function(ev, picker) {
        $('#home_date_filter').html('<i class="fa fa-calendar"></i> {{ __("messages.filter_by_date") }}');
        getHomeData();
    });
    
    function getHomeData(){
        var start = $('#home_date_filter').data('daterangepicker').startDate.format('YYYY-MM-DD');
        var end = $('#home_date_filter').data('daterangepicker').endDate.format('YYYY-MM-DD');
        update_statistics(start, end);
        
    }
    

	//atock alert datatables
	var stock_alert_table = $('#stock_alert_table').DataTable({
					processing: true,
					serverSide: true,
					ordering: false,
					searching: false,
					"bJQueryUI":true,
					"bSort":false,
					"bPaginate":true,
					"sPaginationType":"full_numbers",
					 "iDisplayLength": 5,
					dom: 'tirp',
					buttons:[],
					ajax: '/home/product-stock-alert',
					"fnDrawCallback": function (oSettings) {
			            __currency_convert_recursively($('#stock_alert_table'));
			        }
			    });
	//payment dues datatables
	var purchase_payment_dues_table = $('#purchase_payment_dues_table').DataTable({
					processing: true,
					serverSide: true,
					ordering: false,
					searching: false,
					"bJQueryUI":true,
					"bSort":false,
					"bPaginate":true,
					"sPaginationType":"full_numbers",
					 "iDisplayLength": 5,
					dom: 'tirp',
					buttons:[],
					ajax: '/home/purchase-payment-dues',
					"fnDrawCallback": function (oSettings) {
			            __currency_convert_recursively($('#purchase_payment_dues_table'));
			        }
			    });

	//Sales dues datatables
	var sales_payment_dues_table = $('#sales_payment_dues_table').DataTable({
					processing: true,
					serverSide: true,
					ordering: false,
					searching: false,
					"bJQueryUI":true,
					"bSort":false,
					"bPaginate":true,
					"sPaginationType":"full_numbers",
					 "iDisplayLength": 5,
					dom: 'tirp',
					buttons:[],
					ajax: '/home/sales-payment-dues',
					"fnDrawCallback": function (oSettings) {
			            __currency_convert_recursively($('#sales_payment_dues_table'));
			        }
			    });

	//Stock expiry report table
    stock_expiry_alert_table = $('#stock_expiry_alert_table').DataTable({
                    processing: true,
					serverSide: true,
					searching: false,
					"bJQueryUI":true,
					"bSort":false,
					"bPaginate":true,
					"sPaginationType":"full_numbers",
					 "iDisplayLength": 5,
					dom: 'tirp',
                    "ajax": {
                        "url": "/reports/stock-expiry",
                        "data": function ( d ) {
                            d.exp_date_filter = $('#stock_expiry_alert_days').val();
                        }
                    },
                    "order": [[ 3, "asc" ]],
                    columns: [
                        {data: 'product', name: 'p.name'},
                        {data: 'location', name: 'l.name'},
                        {data: 'stock_left', name: 'stock_left'},
                        {data: 'exp_date', name: 'exp_date'},
                    ],
                    "fnDrawCallback": function (oSettings) {
                        __show_date_diff_for_human($('#stock_expiry_alert_table'));
                        __currency_convert_recursively($('#stock_expiry_alert_table'));
                    }
                });
});

var statistics_xhr = null;

function update_statistics( start, end ){
	var loader = '<i class="fa fa-refresh fa-spin fa-fw margin-bottom"></i>';
	$('.total_purchase, .purchase_due, .total_sell, .invoice_due, .net_profit_loss, .total_due_paid, .total_expense, .opening_stock, .closing_stock')
		.html(loader);

	// Drop any in-flight request so a slow earlier response can't overwrite a newer date range
	if (statistics_xhr) {
		statistics_xhr.abort();
	}

	statistics_xhr = $.ajax({
		method: "POST",
		url: '/home/get-statistics',
		dataType: "json",
		data: { start: start, end: end },
		success: function(data){
			$('.total_purchase').html(__currency_trans_from_en(data.total_purchase_inc_tax, true));
			$('.purchase_due').html(__currency_trans_from_en(data.purchase_due, true));
			$('.total_sell').html(__currency_trans_from_en(data.total_sell_inc_tax, true));
			$('.invoice_due').html(__currency_trans_from_en(data.invoice_due, true));
			$('.total_due_paid').html(__currency_trans_from_en(data.due_payments, true));
			$('.total_expense').html(__currency_trans_from_en(data.total_expense, true));
			$('.net_profit_loss').html(__currency_trans_from_en(data.net_profit, true));
			$('.opening_stock').html(__currency_trans_from_en(data.opening_stock, true));
			$('.closing_stock').html(__currency_trans_from_en(data.closing_stock, true));
		}
	});
}