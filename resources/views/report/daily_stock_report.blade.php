@extends('layouts.app')
@section('title', 'Daily Stock Report')

@section('content')
<section class="content-header">
    <h1>Daily Stock Report <small>recorded when the register is closed</small></h1>
</section>

<section class="content">
    <div class="row" id="daily_stock_summary">
        @foreach(['yesterday' => 'Yesterday', 'today' => 'Today', 'this_month' => 'This Month', 'selected' => 'Selected Range'] as $k => $title)
        <div class="col-md-3 col-sm-6">
            <div class="box box-solid ds-card" data-key="{{ $k }}" style="margin-bottom:10px;">
                <div class="box-header with-border" style="padding:5px 10px;">
                    <strong>{{ $title }}</strong> <small class="ds-label text-muted"></small>
                </div>
                <div class="box-body" style="padding:5px 10px;">
                    <table class="table table-condensed" style="margin:0;font-size:12px;">
                        <thead><tr><th></th><th class="text-right">Qty</th><th class="text-right">Value</th></tr></thead>
                        <tbody>
                            <tr><td>Previous stock</td><td class="text-right" data-f="prev_qty"></td><td class="text-right" data-f="prev_val"></td></tr>
                            <tr><td>Sale <b>-</b></td><td class="text-right" data-f="sell_qty"></td><td class="text-right" data-f="sell_val"></td></tr>
                            <tr><td>Purchase <b>+</b></td><td class="text-right" data-f="purchase_qty"></td><td class="text-right" data-f="purchase_val"></td></tr>
                            <tr><td>Adjustment</td><td class="text-right" data-f="adj_qty"></td><td class="text-right" data-f="adj_val"></td></tr>
                            <tr><td><strong>Current stock</strong></td><td class="text-right" data-f="cur_qty"></td><td class="text-right" data-f="cur_val"></td></tr>
                            <tr class="ds-improve"><td><strong>Improve stock</strong></td><td class="text-right" data-f="improve_qty"></td><td class="text-right" data-f="improve_val"></td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        @endforeach
    </div>

    <div class="box box-primary">
        <div class="box-body">
            <div class="row">
                <div class="col-md-3">
                    <div class="form-group">
                        {!! Form::label('daily_stock_location_id', __('purchase.business_location') . ':') !!}
                        {!! Form::select('location_id', $business_locations, null, ['class' => 'form-control select2', 'style' => 'width:100%', 'id' => 'daily_stock_location_id']) !!}
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="form-group">
                        {!! Form::label('daily_stock_date_range', __('report.date_range') . ':') !!}
                        {!! Form::text('date_range', null, ['placeholder' => __('lang_v1.select_a_date_range'), 'class' => 'form-control', 'id' => 'daily_stock_date_range', 'readonly']) !!}
                    </div>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table table-bordered table-striped table-condensed" id="daily_stock_table" style="width:100%">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Location</th>
                            <th>Opening Stock</th>
                            <th>Total Purchase</th>
                            <th>Total Sell</th>
                            <th>Total Adjustment</th>
                            <th>Closing Stock</th>
                            <th>Opening Value</th>
                            <th>Purchase Value</th>
                            <th>Sell Value</th>
                            <th>Adjustment Value</th>
                            <th>Total Stock Value</th>
                        </tr>
                    </thead>
                    <tfoot>
                        <tr class="bg-gray font-17 footer-total">
                            <td colspan="3"><strong>@lang('sale.total'):</strong></td>
                            <td id="ds_total_purchase"></td>
                            <td id="ds_total_sell"></td>
                            <td id="ds_total_adjustment"></td>
                            <td></td>
                            <td></td>
                            <td id="ds_purchase_value"></td>
                            <td id="ds_sell_value"></td>
                            <td id="ds_adjustment_value"></td>
                            <td></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>
</section>
@endsection

@section('javascript')
<script type="text/javascript">
$(document).ready(function () {
    var picker_settings = $.extend({}, dateRangeSettings, {
        startDate: moment().startOf('month'),
        endDate: moment().endOf('month')
    });

    function dateParam(key) {
        var p = $('#daily_stock_date_range').data('daterangepicker');
        return p ? p[key].format('YYYY-MM-DD') : '';
    }

    function fmt(n) { return Number(n).toLocaleString(undefined, {maximumFractionDigits: 2}); }
    function loadSummary() {
        $.get('/reports/daily-stock-report', {
            summary: 1,
            start_date: dateParam('startDate'),
            end_date: dateParam('endDate'),
            location_id: $('#daily_stock_location_id').val()
        }, function (data) {
            $('.ds-card').each(function () {
                var d = data[$(this).data('key')], $c = $(this);
                $c.find('.ds-label').text(d.label);
                $c.find('[data-f]').each(function () {
                    var k = $(this).data('f'), v = d[k];
                    var txt = d.has_data ? fmt(v) : '-';
                    if (d.has_data && k.indexOf('improve') === 0 && v > 0) { txt = '+' + txt; }
                    $(this).text(txt);
                });
                var up = d.improve_qty >= 0;
                $c.find('.ds-improve').css('color', !d.has_data ? '' : (up ? '#00a65a' : '#dd4b39'));
            });
        });
    }
    var daily_stock_table = $('#daily_stock_table').DataTable({
        processing: true,
        serverSide: true,
        aaSorting: [[0, 'desc']],
        ajax: {
            url: '/reports/daily-stock-report',
            data: function (d) {
                d.start_date = dateParam('startDate');
                d.end_date = dateParam('endDate');
                d.location_id = $('#daily_stock_location_id').val();
            }
        },
        columns: [
            {data: 'stock_date', name: 'stock_date'},
            {data: 'location_name', name: 'bl.name'},
            {data: 'opening_stock', name: 'opening_stock'},
            {data: 'total_purchase', name: 'total_purchase'},
            {data: 'total_sell', name: 'total_sell'},
            {data: 'total_adjustment', name: 'total_adjustment'},
            {data: 'closing_stock', name: 'closing_stock'},
            {data: 'opening_value', name: 'opening_value'},
            {data: 'purchase_value', name: 'purchase_value'},
            {data: 'sell_value', name: 'sell_value'},
            {data: 'adjustment_value', name: 'adjustment_value'},
            {data: 'total_stock_value', name: 'total_stock_value'}
        ],
        drawCallback: function () {
            var f = (this.api().ajax.json() || {}).footer || {};
            $('#ds_total_purchase').text(f.total_purchase);
            $('#ds_total_sell').text(f.total_sell);
            $('#ds_total_adjustment').text(f.total_adjustment);
            $('#ds_purchase_value').text(f.purchase_value);
            $('#ds_sell_value').text(f.sell_value);
            $('#ds_adjustment_value').text(f.adjustment_value);
        }
    });

    $('#daily_stock_date_range').daterangepicker(picker_settings, function (start, end) {
        $('#daily_stock_date_range').val(start.format(moment_date_format) + ' ~ ' + end.format(moment_date_format));
        daily_stock_table.ajax.reload(); loadSummary();
    });
    $('#daily_stock_date_range').val(moment().startOf('month').format(moment_date_format) + ' ~ ' + moment().endOf('month').format(moment_date_format));

    loadSummary();
    $('#daily_stock_location_id').change(function () {
        daily_stock_table.ajax.reload(); loadSummary();
    });
});
</script>
@endsection
