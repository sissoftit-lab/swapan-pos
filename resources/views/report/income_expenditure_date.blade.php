@extends('layouts.app')
@section('title', 'Income & Expenditure (Date Wise)')

@section('content')
<style>
    .ie-report { max-width: 460px; margin: 0 auto; background: #fff; padding: 10px; font-size: 12.5px; line-height: 1.35; color: #1f2937; border-radius: 6px; box-shadow: 0 1px 4px rgba(0,0,0,.15); }
    .ie-report h4 { text-align: center; font-weight: 700; margin: 0; font-size: 17px; text-transform: uppercase; letter-spacing: .5px; }
    .ie-report .ie-title { text-align: center; font-size: 11px; color: #6b7280; }
    .ie-report .ie-range { text-align: center; font-weight: 600; margin: 2px 0 6px; padding-bottom: 5px; border-bottom: 2px solid #1f2937; }
    .ie-report table { width: 100%; border-collapse: collapse; margin-bottom: 6px; border: 1px solid #6b7280; }
    .ie-report th, .ie-report td { border: 1px solid #cbd0d8; padding: 2px 8px; }
    .ie-report td:last-child { text-align: right; width: 38%; white-space: nowrap; font-variant-numeric: tabular-nums; }
    .ie-report .title th { text-align: center; color: #fff; font-size: 13px; padding: 3px 8px; }
    .ie-report .income th { background: #1d4ed8; }
    .ie-report .spend th { background: #b91c1c; }
    .ie-report .stock th { background: #b45f06; }
    .ie-report .sub th { background: #eef0f4; }
    .ie-report .sub th:last-child { text-align: right; }
    .ie-report .bold td { font-weight: 700; background: #eef0f4; }
    .ie-report .hero td { font-weight: 700; font-size: 15px; color: #fff; background: #6b2fa0; border-color: #6b2fa0; padding: 4px 8px; }
    .ie-report .green td { color: #047857; }
    .ie-report .red td { color: #b91c1c; }
    .ie-report .navy td { color: #002060; }
    .ie-report, .ie-report * { -webkit-print-color-adjust: exact; print-color-adjust: exact; }

    @media print {
        @page { margin: 0; }
        html, body, .wrapper, .content-wrapper, .content { margin: 0 !important; padding: 0 !important; min-height: 0 !important; height: auto !important; background: #fff !important; border: 0 !important; }
        .main-header, .main-sidebar, .main-footer, .content-header, .no-print { display: none !important; }
        .ie-report { width: 100%; max-width: 560px; margin: 0 auto !important; padding: 0 !important; border-radius: 0; box-shadow: none; }
        .ie-report table:last-child { margin-bottom: 0; }
    }
</style>

<section class="content-header no-print">
    <h1>Income &amp; Expenditure (Date Wise)</h1>
</section>

<section class="content">
    <div class="no-print" style="max-width:460px;margin:0 auto 6px;display:flex;justify-content:flex-end;gap:4px;">
        <select class="form-control input-sm" id="ie_location">
            @foreach($business_locations as $key => $value)
                <option value="{{ $key }}" {{ (string) $key === (string) $first_location ? 'selected' : '' }}>{{ $value }}</option>
            @endforeach
        </select>
        <button type="button" class="btn btn-primary btn-sm" id="ie_date"><i class="fa fa-calendar"></i> {{ __('messages.filter_by_date') }}</button>
        <button type="button" class="btn btn-default btn-sm" onclick="window.print();"><i class="fa fa-print"></i> @lang('messages.print')</button>
        <button type="button" class="btn btn-success btn-sm" id="ie_excel" disabled><i class="fa fa-file-excel-o"></i> Excel</button>
    </div>

    <div class="ie-report">
        <h4>{{ session()->get('business.name') }}</h4>
        <div class="ie-title">Income &amp; Expenditure Report</div>
        <div class="ie-range">Date Range : <span id="ie_range"></span></div>

        <table>
            <tr class="hero"><td>Current Cash In Hand</td><td data-ie="cash_in_hand"></td></tr>
        </table>

        <table>
            <tr class="title income"><th colspan="2">Total Cash Incomes</th></tr>
            <tr class="sub"><th>Described</th><th>Amount</th></tr>
            <tr><td>Previous Hand Cash</td><td data-ie="opening_cash"></td></tr>
            <tr><td>Total Sales</td><td data-ie="total_sales"></td></tr>
            <tr><td>Total Sales Due Paid</td><td data-ie="sales_due_paid"></td></tr>
            <tr><td>Total Purchase Due</td><td data-ie="purchase_due"></td></tr>
            <tr class="bold"><td>Total Cash Income</td><td data-ie="total_income"></td></tr>
        </table>

        <table>
            <tr class="bold"><td>Average Sales Per Day</td><td data-ie="avg_sales"></td></tr>
        </table>

        <table>
            <tr class="bold green"><td>Total Cost for Sales</td><td data-ie="cost_of_sales"></td></tr>
            <tr class="bold"><td>Total Actual Profit</td><td data-ie="actual_profit"></td></tr>
            <tr class="bold"><td>Total Profit %</td><td data-ie="profit_percent"></td></tr>
        </table>

        <table>
            <tr class="title spend"><th colspan="2">Cash Spending</th></tr>
            <tr class="sub"><th>Described</th><th>Amount</th></tr>
            <tr><td>Total Purchase</td><td data-ie="total_purchase"></td></tr>
            <tr><td>Purchase Due Paid</td><td data-ie="purchase_due_paid"></td></tr>
            <tr><td>Total Due Sales</td><td data-ie="sales_due"></td></tr>
            <tr><td>Total Sales Return</td><td data-ie="sales_return"></td></tr>
            <tr class="red"><td>Total Expense</td><td data-ie="total_expense"></td></tr>
            <tr class="bold"><td>Total Cash Spending</td><td data-ie="total_spending"></td></tr>
        </table>

        <table>
            <tr class="bold"><td>Average Purchase Per Day</td><td data-ie="avg_purchase"></td></tr>
            <tr class="bold"><td>Average Expense Per Day</td><td data-ie="avg_expense"></td></tr>
            <tr class="bold"><td>Due ( Paid - Sale ) Balance</td><td data-ie="due_balance"></td></tr>
        </table>

        <table>
            <tr class="bold navy"><td>Net Profit / Loss</td><td data-ie="net_profit"></td></tr>
        </table>

        <table>
            <tr class="title stock"><th colspan="2">Stock Report</th></tr>
            <tr class="sub"><th>Described</th><th>Amount</th></tr>
            <tr><td>Total Stock Adjustment</td><td data-ie="stock_adjustment"></td></tr>
            <tr><td>Total Stock Recovered</td><td data-ie="stock_recovered"></td></tr>
            <tr class="bold red"><td>Recovered - Adjustment</td><td data-ie="adjustment_balance"></td></tr>
        </table>

        <table>
            <tr><td>Closing Stock</td><td data-ie="closing_stock"></td></tr>
            <tr class="red"><td>Previous Stock</td><td data-ie="previous_stock"></td></tr>
            <tr class="bold navy"><td>Stock Improvement</td><td data-ie="stock_improvement"></td></tr>
        </table>
    </div>
</section>
@stop

@section('javascript')
<script>
$(function () {
    var request, report, start = moment().startOf('month'), end = moment().endOf('month');

    function load() {
        $('#ie_range').text(start.format(moment_date_format) + ' ~ ' + end.format(moment_date_format));
        report = null;
        $('[data-ie]').html('<i class="fa fa-refresh fa-spin"></i>');
        $('#ie_excel').prop('disabled', true);
        if (request) {
            request.abort();
        }
        request = $.ajax({
            url: '/reports/income-expenditure-date',
            dataType: 'json',
            data: {
                start_date: start.format('YYYY-MM-DD'),
                end_date: end.format('YYYY-MM-DD'),
                location_id: $('#ie_location').val()
            },
            success: function (data) {
                report = data;
                render();
                $('#ie_excel').prop('disabled', false);
            },
            error: function (xhr, status) {
                if (status !== 'abort') {
                    $('[data-ie]').text('-');
                    toastr.error('Could not load the report');
                }
            }
        });
    }

    $('#ie_location').change(load);
    $('#ie_date').daterangepicker($.extend({}, dateRangeSettings, { startDate: start, endDate: end }), function (s, e) {
        start = s;
        end = e;
        load();
    });

    //Fill the table
    function render() {
        if (!report) {
            return;
        }
        $('[data-ie]').each(function () {
            var value = parseFloat(report[$(this).data('ie')]) || 0;
            $(this).text(value.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }));
        });
    }

    //Excel opens an HTML table saved as .xls; styles have to be inline
    $('#ie_excel').click(function () {
        function cell(text, style, attrs) {
            return '<td ' + (attrs || '') + ' style="border:.5pt solid #999;' + style + '">' + $('<div>').text(text).html() + '</td>';
        }

        var $report = $('.ie-report');
        var rows = '';
        $report.children('h4, .ie-title, .ie-range').each(function () {
            var style = 'text-align:center;font-weight:bold;' + ($(this).is('h4') ? 'font-size:14pt;' : '');
            rows += '<tr>' + cell($(this).text().trim(), style, 'colspan="2"') + '</tr>';
        });

        $report.children('table').each(function () {
            rows += '<tr><td colspan="2"></td></tr>';
            $(this).find('tr').each(function () {
                rows += '<tr>';
                $(this).children().each(function () {
                    var css = window.getComputedStyle(this);
                    var style = 'color:' + css.color + ';font-weight:' + css.fontWeight + ';';
                    if (css.backgroundColor !== 'rgba(0, 0, 0, 0)') {
                        style += 'background:' + css.backgroundColor + ';';
                    }
                    style += 'text-align:' + (this.colSpan > 1 ? 'center' : css.textAlign) + ';';
                    if ($(this).is('[data-ie]')) {
                        style += "mso-number-format:'\\#\\,\\#\\#0\\.00';";
                    }
                    rows += cell($(this).text().trim(), style, 'colspan="' + this.colSpan + '"');
                });
                rows += '</tr>';
            });
        });

        var html = '<html xmlns:x="urn:schemas-microsoft-com:office:excel"><head><meta charset="UTF-8"></head><body>'
            + '<table><col width="220"><col width="140">' + rows + '</table></body></html>';

        var link = document.createElement('a');
        link.href = URL.createObjectURL(new Blob(['﻿', html], { type: 'application/vnd.ms-excel' }));
        link.download = 'income-expenditure-' + start.format('YYYY-MM-DD') + '-to-' + end.format('YYYY-MM-DD') + '.xls';
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
        setTimeout(function () { URL.revokeObjectURL(link.href); }, 1000);
    });

    load();
});
</script>
@endsection
