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

/* ---------------------------------------------------------------
 * Dashboard sells charts: data comes from /home/sells-chart-data
 * and bars are drawn as inline SVG (no chart library needed).
 * --------------------------------------------------------------- */
var sells_chart_data = null;
var sells_chart_resize_timer = null;

$(function () {
	loadSellsCharts();

	$(window).on('resize', function () {
		clearTimeout(sells_chart_resize_timer);
		sells_chart_resize_timer = setTimeout(function () {
			if (sells_chart_data) {
				drawSellsChart('sells_chart_1', sells_chart_data.sells_chart_1);
				drawSellsChart('sells_chart_2', sells_chart_data.sells_chart_2);
			}
		}, 200);
	});
});

function loadSellsCharts() {
	$.ajax({
		method: 'GET',
		url: '/home/sells-chart-data',
		dataType: 'json',
		success: function (data) {
			sells_chart_data = data;
			drawSellsChart('sells_chart_1', data.sells_chart_1);
			drawSellsChart('sells_chart_2', data.sells_chart_2);
		},
		error: function () {
			$('#sells_chart_1, #sells_chart_2').html('<p class="text-muted text-center">Unable to load chart.</p>');
		}
	});
}

function svgNode(name, attrs) {
	var node = document.createElementNS('http://www.w3.org/2000/svg', name);
	Object.keys(attrs || {}).forEach(function (key) {
		node.setAttribute(key, attrs[key]);
	});
	return node;
}

function drawSellsChart(container_id, chart) {
	var el = document.getElementById(container_id);
	if (!el || !chart) {
		return;
	}

	var width = el.clientWidth || 600;
	var height = 300;
	var pad = { top: 15, right: 15, bottom: 70, left: 75 };
	var plot_w = width - pad.left - pad.right;
	var plot_h = height - pad.top - pad.bottom;
	var values = chart.values || [];
	var labels = chart.labels || [];
	var max = Math.max.apply(null, values.concat([0]));
	if (max <= 0) {
		max = 1;
	}
	var slot = plot_w / Math.max(values.length, 1);
	var bar_w = Math.max(2, slot * 0.7);
	var svg = svgNode('svg', { width: width, height: height, viewBox: '0 0 ' + width + ' ' + height });

	// Horizontal grid lines and y-axis labels (5 steps)
	for (var i = 0; i <= 4; i++) {
		var y = pad.top + plot_h - (plot_h * i / 4);
		var grid_value = max * i / 4;
		svg.appendChild(svgNode('line', { x1: pad.left, x2: width - pad.right, y1: y, y2: y, stroke: '#e5e5e5' }));
		var tick = svgNode('text', { x: pad.left - 8, y: y + 4, 'text-anchor': 'end', 'font-size': 11, fill: '#666' });
		tick.textContent = __currency_trans_from_en(grid_value, false);
		svg.appendChild(tick);
	}

	// Bars with a native tooltip per bar
	values.forEach(function (value, index) {
		var bar_h = plot_h * (value / max);
		var x = pad.left + index * slot + (slot - bar_w) / 2;
		var bar = svgNode('rect', {
			x: x,
			y: pad.top + plot_h - bar_h,
			width: bar_w,
			height: Math.max(bar_h, 0),
			fill: '#3c8dbc'
		});
		var title = svgNode('title', {});
		title.textContent = (labels[index] || '') + ': ' + (chart.label || '') + ' ' + __currency_trans_from_en(value, false);
		bar.appendChild(title);
		svg.appendChild(bar);
	});

	// X-axis labels, thinned out so they do not overlap
	var step = Math.ceil(values.length / 10) || 1;
	labels.forEach(function (label, index) {
		if (index % step !== 0) {
			return;
		}
		var x = pad.left + index * slot + slot / 2;
		var y = pad.top + plot_h + 14;
		var text = svgNode('text', {
			x: x,
			y: y,
			'text-anchor': 'end',
			'font-size': 11,
			fill: '#666',
			transform: 'rotate(-35 ' + x + ' ' + y + ')'
		});
		text.textContent = label;
		svg.appendChild(text);
	});

	el.innerHTML = '';
	el.appendChild(svg);
}
