<?php

namespace App\Utils;

use App\Models\BusinessLocation;
use App\Models\DailyStockSnapshot;
use Illuminate\Support\Facades\DB;

class DailyStockUtil
{
    /**
     * Record (or refresh) the stock snapshot of every location of the business for a date.
     * One row per location per day; closing the register again the same day just refreshes it.
     * Opening stock = closing stock of the latest earlier snapshot.
     */
    public function snapshotBusiness($business_id, $date = null, $user_id = null)
    {
        $date = $date ?: date('Y-m-d');

        $location_ids = BusinessLocation::where('business_id', $business_id)->pluck('id');
        foreach ($location_ids as $location_id) {
            $this->snapshotLocation($business_id, $location_id, $date, $user_id);
        }
    }

    public function snapshotLocation($business_id, $location_id, $date, $user_id = null)
    {
        $closing = (float) DB::table('variation_location_details as vld')
            ->join('products as p', 'p.id', '=', 'vld.product_id')
            ->where('vld.location_id', $location_id)
            ->where('p.business_id', $business_id)
            ->where('p.enable_stock', 1)
            ->sum('vld.qty_available');

        $start = $date . ' 00:00:00';
        $end = $date . ' 23:59:59';

        $purchase = (float) DB::table('transactions as t')
            ->join('purchase_lines as pl', 'pl.transaction_id', '=', 't.id')
            ->where('t.business_id', $business_id)
            ->where('t.location_id', $location_id)
            ->whereIn('t.type', ['purchase', 'purchase_transfer'])
            ->where('t.status', 'received')
            ->whereBetween('t.transaction_date', [$start, $end])
            ->sum('pl.quantity');

        $sell = (float) DB::table('transactions as t')
            ->join('transaction_sell_lines as sl', 'sl.transaction_id', '=', 't.id')
            ->where('t.business_id', $business_id)
            ->where('t.location_id', $location_id)
            ->where('t.type', 'sell')
            ->where('t.status', 'final')
            ->whereBetween('t.transaction_date', [$start, $end])
            ->sum(DB::raw('sl.quantity - sl.quantity_returned'));

        $adjustment = (float) DB::table('transactions as t')
            ->join('stock_adjustment_lines as sal', 'sal.transaction_id', '=', 't.id')
            ->where('t.business_id', $business_id)
            ->where('t.location_id', $location_id)
            ->where('t.type', 'stock_adjustment')
            ->whereBetween('t.transaction_date', [$start, $end])
            ->sum('sal.quantity');

        // Values: stock & purchase at purchase price, sell at sell price (inc. tax), adjustment at its unit price.
        $closing_value = (float) DB::table('variation_location_details as vld')
            ->join('products as p', 'p.id', '=', 'vld.product_id')
            ->join('variations as v', 'v.id', '=', 'vld.variation_id')
            ->where('vld.location_id', $location_id)
            ->where('p.business_id', $business_id)
            ->where('p.enable_stock', 1)
            ->sum(DB::raw('vld.qty_available * v.default_purchase_price'));

        $purchase_value = (float) DB::table('transactions as t')
            ->join('purchase_lines as pl', 'pl.transaction_id', '=', 't.id')
            ->where('t.business_id', $business_id)
            ->where('t.location_id', $location_id)
            ->whereIn('t.type', ['purchase', 'purchase_transfer'])
            ->where('t.status', 'received')
            ->whereBetween('t.transaction_date', [$start, $end])
            ->sum(DB::raw('pl.quantity * pl.purchase_price'));

        $sell_value = (float) DB::table('transactions as t')
            ->join('transaction_sell_lines as sl', 'sl.transaction_id', '=', 't.id')
            ->where('t.business_id', $business_id)
            ->where('t.location_id', $location_id)
            ->where('t.type', 'sell')
            ->where('t.status', 'final')
            ->whereBetween('t.transaction_date', [$start, $end])
            ->sum(DB::raw('(sl.quantity - sl.quantity_returned) * sl.unit_price_inc_tax'));

        $adjustment_value = (float) DB::table('transactions as t')
            ->join('stock_adjustment_lines as sal', 'sal.transaction_id', '=', 't.id')
            ->where('t.business_id', $business_id)
            ->where('t.location_id', $location_id)
            ->where('t.type', 'stock_adjustment')
            ->whereBetween('t.transaction_date', [$start, $end])
            ->sum(DB::raw('sal.quantity * sal.unit_price'));

        $previous = DailyStockSnapshot::where('business_id', $business_id)
            ->where('location_id', $location_id)
            ->where('stock_date', '<', $date)
            ->orderBy('stock_date', 'desc')
            ->first();

        // First ever snapshot (no previous day): opening = current closing stock.
        $opening = $previous ? (float) $previous->closing_stock : $closing;
        $opening_value = $previous ? (float) $previous->total_stock_value : $closing_value;

        return DailyStockSnapshot::updateOrCreate(
            ['business_id' => $business_id, 'location_id' => $location_id, 'stock_date' => $date],
            [
                'opening_stock' => $opening,
                'total_purchase' => $purchase,
                'total_sell' => $sell,
                'total_adjustment' => $adjustment,
                'closing_stock' => $closing,
                'opening_value' => $opening_value,
                'purchase_value' => $purchase_value,
                'sell_value' => $sell_value,
                'adjustment_value' => $adjustment_value,
                'total_stock_value' => $closing_value,
                'closed_by' => $user_id,
            ]
        );
    }
}
