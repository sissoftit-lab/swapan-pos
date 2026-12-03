<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

use App\Models\Transaction;
use App\Models\VariationLocationDetails;
use App\Models\Currency;

use App\Utils\BusinessUtil;
use App\Utils\TransactionUtil;
use App\Models\BusinessLocation;
use Datatables;
use DB;
use App\Models\Business;
class HomeController extends Controller
{
    /**
     * All Utils instance.
     *
     */
    protected $businessUtil;
    protected $transactionUtil;

    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct(
        BusinessUtil $businessUtil,
        TransactionUtil $transactionUtil
    ) {
    
        $this->businessUtil = $businessUtil;
        $this->transactionUtil = $transactionUtil;
    }

    /**
     * Show the application dashboard.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
       
	
        $business_id = request()->session()->get('user.business_id');

        if (!auth()->user()->can('dashboard.data')) {
            return view('home.index');
        }

        $fy = $this->businessUtil->getCurrentFinancialYear($business_id);
        $date_filters['this_fy'] = $fy;
        $date_filters['this_month']['start'] = date('Y-m-01');
        $date_filters['this_month']['end'] = date('Y-m-t');
        $date_filters['this_week']['start'] = date('Y-m-d', strtotime('monday this week'));
        $date_filters['this_week']['end'] = date('Y-m-d', strtotime('sunday this week'));

        return view('home.index', compact('date_filters'));
    }

    /**
     * Returns the sells chart data (last 30 days and current financial year)
     * for the dashboard. The charts are drawn client-side from this JSON.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function getSellsChartData()
    {
        if (!request()->ajax() || !auth()->user()->can('dashboard.data')) {
            return response()->json(['error' => 'Forbidden'], 403);
        }

        $business_id = request()->session()->get('user.business_id');
        $currency = Currency::where('id', request()->session()->get('business.currency_id'))->first();
        $label = __('home.total_sells', ['currency' => $currency->code]);

        $fy = $this->businessUtil->getCurrentFinancialYear($business_id);

        //Sells for last 30 days
        $sells_last_30_days = $this->transactionUtil->getSellsLast30Days($business_id);
        $labels_30 = [];
        $values_30 = [];
        for ($i = 29; $i >= 0; $i--) {
            $date = \Carbon::now()->subDays($i)->format('Y-m-d');
            $labels_30[] = date('j M Y', strtotime($date));
            $values_30[] = !empty($sells_last_30_days[$date]) ? (float) $sells_last_30_days[$date] : 0;
        }

        //Sells for current financial year, month-wise
        $sells_this_fy = $this->transactionUtil->getSellsCurrentFy($business_id, $fy['start'], $fy['end']);
        $labels_fy = [];
        $values_fy = [];
        $date = strtotime($fy['start']);
        $last = date('m-Y', strtotime($fy['end']));
        do {
            $month_year = date('m-Y', $date);
            $labels_fy[] = \Carbon::createFromFormat('m-Y', $month_year)->format('M-Y');
            $values_fy[] = !empty($sells_this_fy[$month_year]) ? (float) $sells_this_fy[$month_year] : 0;
            $date = strtotime('+1 month', $date);
        } while ($month_year != $last && count($labels_fy) < 24);

        return response()->json([
            'sells_chart_1' => ['label' => $label, 'labels' => $labels_30, 'values' => $values_30],
            'sells_chart_2' => ['label' => $label, 'labels' => $labels_fy, 'values' => $values_fy],
        ]);
    }

    /**
     * Retrieves purchase details for a given time period.
     *
     * @return \Illuminate\Http\Response
     */
    public function getPurchaseDetails()
    {
        if (request()->ajax()) {
            $start = request()->start;
            $end = request()->end;
            $business_id = request()->session()->get('user.business_id');

            $purchase_details = $this->transactionUtil->getPurchaseTotals($business_id, $start, $end);

            return $purchase_details;
        }
    }

    /**
     * Retrieves sell details for a given time period.
     *
     * @return \Illuminate\Http\Response
     */
     
    public function getSellDetails()
    {
        if (request()->ajax()) {
            $start = request()->start;
            $end = request()->end;
            $business_id = request()->session()->get('user.business_id');

            $sell_details = $this->transactionUtil->getSellTotals($business_id, $start, $end);
            
            $total_expense = $this->transactionUtil->getTotalExpense(
                $business_id,
                $start,
                $end
            );
            
            $sell_details['total_expense']=$total_expense;
            
            return $sell_details;
        }
    }
    
    public function getNetProfitLoss()
    {
        if (request()->ajax()) {
            $start_date = request()->start;
            $end_date = request()->end;
            $business_id = request()->session()->get('user.business_id');

            $sell_details = $this->transactionUtil->getSellTotals($business_id, $start_date, $end_date);
            
            //Get Sell details
            $cost_details = $this->transactionUtil->getCostTotals($business_id,$start_date,$end_date);
            $total_expense = $this->transactionUtil->getTotalExpense($business_id,$start_date,$end_date);
            $total_stock_adjustment = $this->transactionUtil->getTotalStockAdjustment($business_id,$start_date,$end_date);
            
            $data['total_adjustment'] = !empty($total_stock_adjustment->total_adjustment) ? $total_stock_adjustment->total_adjustment : 0;
            $data['total_recovered'] = !empty($total_stock_adjustment->total_recovered) ? $total_stock_adjustment->total_recovered : 0;
            // Not computed by this endpoint; kept at 0 so the net profit formula below stays valid
            $data['total_transfer_shipping_charges'] = 0;
            $data['total_expense'] = !empty($total_expense) ? $total_expense : 0;
            $data['total_cost'] = !empty($cost_details) ? $cost_details : 0;
            $data['total_sell'] = !empty($sell_details['total_sell_inc_tax']) ? $sell_details['total_sell_inc_tax'] : 0;
            

            $sell_return = $this->transactionUtil->getTotalSellReturn($business_id, null, $start_date, $end_date);
            $data['total_sell_return'] = $sell_return['total_sell_return_inc_tax'];
            $data['total_sell_return_cost'] = $this->transactionUtil->getSellReturnCostTotals($business_id, $start_date, $end_date);

            $data['net_profit'] = $data['total_sell'] - $data['total_sell_return']
                - ($data['total_cost'] - $data['total_sell_return_cost'])
                - $data['total_expense'] - $data['total_transfer_shipping_charges']
                - ($data['total_adjustment'] - $data['total_recovered']);
            return $data;
        }
    }
    
    public function getOpeningClosingStock(){
        
        if (request()->ajax()) {
            $start_date = request()->start;
            $end_date = request()->end;
            $business_id = request()->session()->get('user.business_id');
            
            //For Opening stock date should be 1 day before
            $day_before_start_date = \Carbon::createFromFormat('Y-m-d', $start_date)->subDay()->format('Y-m-d');
            //Get Opening stock
            $opening_stock = $this->transactionUtil->getOpeningClosingStock($business_id, $day_before_start_date, null, true);

            //Get Closing stock
            $closing_stock = $this->transactionUtil->getOpeningClosingStock($business_id,$end_date,null);
            
            
            $data['opening_stock'] = $opening_stock;
            $data['closing_stock'] = $closing_stock;
            return $data;
        }
        
        
    }

    /**
     * Returns every dashboard statistic for a date range in a single response.
     * Each figure is computed once and aggregated in SQL, so no rows are
     * loaded into PHP just to be summed.
     *
     * @return array
     */
    public function getStatistics()
    {
        if (!request()->ajax()) {
            return;
        }

        $start = request()->start;
        $end = request()->end;

        if (empty($start) || empty($end)) {
            return response()->json(['error' => 'start and end are required'], 422);
        }

        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $start) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $end)) {
            return response()->json(['error' => 'start and end must be YYYY-MM-DD'], 422);
        }

        $business_id = request()->session()->get('user.business_id');
        $permitted_locations = auth()->user()->permitted_locations();

        // Purchases: total, and paid amount summed across the matching transactions
        $purchase_query = Transaction::where('transactions.business_id', $business_id)
            ->where('transactions.type', 'purchase');
        $this->applyDashboardFilters($purchase_query, $permitted_locations, $start, $end);
        $purchase = $purchase_query->selectRaw(
            'COALESCE(SUM(transactions.final_total), 0) as total_inc_tax,
             COALESCE(SUM((SELECT COALESCE(SUM(tp.amount), 0) FROM transaction_payments as tp
                           WHERE tp.transaction_id = transactions.id)), 0) as total_paid'
        )->first();

        // Sells: total, and paid amount (returns subtracted)
        $sell_query = Transaction::where('transactions.business_id', $business_id)
            ->where('transactions.type', 'sell')
            ->where('transactions.status', 'final');
        $this->applyDashboardFilters($sell_query, $permitted_locations, $start, $end);
        $sell = $sell_query->selectRaw(
            'COALESCE(SUM(transactions.final_total), 0) as total_inc_tax,
             COALESCE(SUM((SELECT COALESCE(SUM(IF(tp.is_return = 1, -1 * tp.amount, tp.amount)), 0)
                           FROM transaction_payments as tp
                           WHERE tp.transaction_id = transactions.id)), 0) as total_paid'
        )->first();

        // Customer payments made against no invoice (on-account payments)
        $due_payments = DB::table('transaction_payments as tp')
            ->join('contacts as c', 'c.id', 'tp.payment_for')
            ->where('c.business_id', $business_id)
            ->where('c.type', 'customer')
            ->whereNull('tp.parent_id')
            ->whereNull('tp.transaction_id')
            ->whereBetween(DB::raw('date(tp.paid_on)'), [$start, $end])
            ->sum('tp.amount');

        // Cost of goods sold
        $total_cost = $this->transactionUtil->getCostTotals($business_id, $start, $end);

        // Sell returns: the refund is lost income, but the goods are back in stock
        $sell_return = $this->transactionUtil->getTotalSellReturn($business_id, null, $start, $end);
        $sell_return_cost = $this->transactionUtil->getSellReturnCostTotals($business_id, $start, $end);

        // Expenses
        $expense_query = Transaction::where('transactions.business_id', $business_id)
            ->where('transactions.type', 'expense')
            ->where('transactions.payment_status', 'paid');
        $this->applyDashboardFilters($expense_query, $permitted_locations, $start, $end);
        $total_expense = $expense_query->sum('transactions.final_total');

        // Stock adjustments
        $adjustment = $this->transactionUtil->getTotalStockAdjustment($business_id, $start, $end);

        // Opening stock is taken as of the day before the range start
        $day_before_start = \Carbon::createFromFormat('Y-m-d', $start)->subDay()->format('Y-m-d');
        $opening_stock = $this->transactionUtil->getOpeningClosingStock($business_id, $day_before_start, null, true);
        $closing_stock = $this->transactionUtil->getOpeningClosingStock($business_id, $end, null);

        $total_sell_inc_tax = (float) $sell->total_inc_tax;
        $total_cost = (float) $total_cost;
        $total_expense = (float) $total_expense;

        return [
            'total_purchase_inc_tax' => (float) $purchase->total_inc_tax,
            'purchase_due' => (float) $purchase->total_inc_tax - (float) $purchase->total_paid,
            'total_sell_inc_tax' => $total_sell_inc_tax,
            'invoice_due' => (float) $sell->total_inc_tax - (float) $sell->total_paid,
            'due_payments' => (float) $due_payments,
            'total_expense' => $total_expense,
            'net_profit' => $total_sell_inc_tax - $sell_return['total_sell_return_inc_tax']
                - ($total_cost - $sell_return_cost) - $total_expense
                - ($adjustment->total_adjustment - $adjustment->total_recovered),
            'opening_stock' => $opening_stock,
            'closing_stock' => $closing_stock,
        ];
    }

    /**
     * Applies the user's permitted locations and the date range to a transactions query.
     */
    private function applyDashboardFilters($query, $permitted_locations, $start, $end)
    {
        if ($permitted_locations != 'all') {
            $query->whereIn('transactions.location_id', $permitted_locations);
        }

        // Range on the raw column (not date(...)) so the transaction_date index can be used
        $query->where('transactions.transaction_date', '>=', $start . ' 00:00:00')
            ->where('transactions.transaction_date', '<', \Carbon::createFromFormat('Y-m-d', $end)->addDay()->format('Y-m-d') . ' 00:00:00');
    }

    /**
     * Retrieves sell products whose available quntity is less than alert quntity.
     *
     * @return \Illuminate\Http\Response
     */
    public function getProductStockAlert()
    {
        if (request()->ajax()) {
            
            $business_id = request()->session()->get('user.business_id');

            // One row per variation and location. Skips deleted products/variations,
            // products without stock management and those with no alert quantity set.
            $query = VariationLocationDetails::query()
                ->join('products as p', 'variation_location_details.product_id', '=', 'p.id')
                ->join('variations as v', 'variation_location_details.variation_id', '=', 'v.id')
                ->join('product_variations as pv', 'v.product_variation_id', '=', 'pv.id')
                ->join('business_locations as l', 'variation_location_details.location_id', '=', 'l.id')
                ->leftJoin('units as u', 'p.unit_id', '=', 'u.id')
                ->where('p.business_id', $business_id)
                ->where('p.enable_stock', 1)
                ->where('p.alert_quantity', '>', 0)
                ->whereNull('p.deleted_at')
                ->whereNull('v.deleted_at')
                // Placeholder products renamed to "Delete" instead of being removed
                ->where(DB::raw('TRIM(p.name)'), 'not like', 'delete%');

            $permitted_locations = auth()->user()->permitted_locations();
            if ($permitted_locations != 'all') {
                $query->whereIn('variation_location_details.location_id', $permitted_locations);
            }
            
            $products = $query->select(
                    'p.name as product',
                    'p.type',
                    'pv.name as product_variation',
                    'v.name as variation',
                    'l.name as location',
                    DB::raw('SUM(variation_location_details.qty_available) as stock'),
                    'u.short_name as unit'
                )
                ->groupBy(
                    'variation_location_details.variation_id',
                    'variation_location_details.location_id',
                    'p.name',
                    'p.type',
                    'p.alert_quantity',
                    'pv.name',
                    'v.name',
                    'l.name',
                    'u.short_name'
                )
                ->havingRaw('SUM(variation_location_details.qty_available) <= p.alert_quantity')
                ->orderBy('stock', 'asc')
                ->orderBy('p.name', 'asc');

            return Datatables::of($products)
                ->editColumn('product', function ($row) {
                    $name = $row->product;
                    if ($row->type != 'single') {
                        $name .= ' - ' . $row->product_variation . ' - ' . $row->variation;
                    }
                    $url = action('PurchaseController@create') . '?p_name=' . urlencode($row->product);

                    return '<a href="' . $url . '" target="_blank">' . e($name) . '</a>';
                })
                ->editColumn('location', function ($row) {
                    return e($row->location);
                })
                ->editColumn('stock', function ($row) {
                    return '<span class="display_currency" data-currency_symbol=false>' . (float) $row->stock . '</span> ' . e($row->unit);
                })
                ->removeColumn('unit')
                ->removeColumn('type')
                ->removeColumn('product_variation')
                ->removeColumn('variation')
                ->escapeColumns([])
                ->make(false);
        }
    }

    /**
     * Retrieves payment dues for the purchases.
     *
     * @return \Illuminate\Http\Response
     */
    public function getPurchasePaymentDues()
    {
        if (request()->ajax()) {
            $business_id = request()->session()->get('user.business_id');
            $today = \Carbon::now()->format("Y-m-d H:i:s");

            $query = Transaction::join(
                'contacts as c',
                'transactions.contact_id',
                '=',
                'c.id'
            )
                    ->leftJoin(
                        'transaction_payments as tp',
                        'transactions.id',
                        '=',
                        'tp.transaction_id'
                    )
                    ->where('transactions.business_id', $business_id)
                    ->where('transactions.type', 'purchase')
                    ->where('transactions.payment_status', '!=', 'paid')
                    // ->whereRaw("DATEDIFF( DATE_ADD( transaction_date, INTERVAL IF(c.pay_term_type = 'days', c.pay_term_number, 30 * c.pay_term_number) DAY), '$today') <= 7")
                    ;

            //Check for permitted locations of a user
            $permitted_locations = auth()->user()->permitted_locations();
            if ($permitted_locations != 'all') {
                $query->whereIn('transactions.location_id', $permitted_locations);
            }

            $dues =  $query->select(
                'transactions.id as id',
                'c.name as supplier',
                'ref_no',
                'final_total',
                DB::raw('SUM(tp.amount) as total_paid')
            )
                        ->groupBy('transactions.id');

            return Datatables::of($dues)
                ->addColumn('due', function ($row) {
                    $total_paid = !empty($row->total_paid) ? $row->total_paid : 0;
                    $due = $row->final_total - $total_paid;
                    return '<span class="display_currency" data-currency_symbol="true">' .
                    $due . '</span>';
                })
                ->editColumn('ref_no', function ($row) {
                    if (auth()->user()->can('purchase.view')) {
                        return  '<a href="#" data-href="' . action('PurchaseController@show', [$row->id]) . '"
                                    class="btn-modal" data-container=".view_modal">' . $row->ref_no . '</a>';
                    }
                    return $row->ref_no;
                })
                ->removeColumn('id')
                ->removeColumn('final_total')
                ->removeColumn('total_paid')
                ->rawColumns([1, 2])
                ->make(false);
        }
    }

    /**
     * Retrieves payment dues for the purchases.
     *
     * @return \Illuminate\Http\Response
     */
    public function getSalesPaymentDues()
    {
        if (request()->ajax()) {
            $business_id = request()->session()->get('user.business_id');
            $today = \Carbon::now()->format("Y-m-d H:i:s");

            $query = Transaction::join(
                'contacts as c',
                'transactions.contact_id',
                '=',
                'c.id'
            )
                    ->leftJoin(
                        'transaction_payments as tp',
                        'transactions.id',
                        '=',
                        'tp.transaction_id'
                    )
                    ->where('transactions.business_id', $business_id)
                    ->where('transactions.type', 'sell')
                    ->where('transactions.payment_status', '!=', 'paid')
                    // ->whereNotNull('transactions.pay_term_number')
                    // ->whereNotNull('transactions.pay_term_type')
                    // ->whereRaw("DATEDIFF( DATE_ADD( transaction_date, INTERVAL IF(transactions.pay_term_type = 'days', transactions.pay_term_number, 30 * transactions.pay_term_number) DAY), '$today') <= 7")
                    ;

            //Check for permitted locations of a user
            $permitted_locations = auth()->user()->permitted_locations();
            if ($permitted_locations != 'all') {
                $query->whereIn('transactions.location_id', $permitted_locations);
            }

            $dues =  $query->select(
                'transactions.id as id',
                'c.name as customer',
                'transactions.invoice_no',
                'final_total',
                DB::raw('SUM(tp.amount) as total_paid')
            )
                        ->groupBy('transactions.id');

            return Datatables::of($dues)
                ->addColumn('due', function ($row) {
                    $total_paid = !empty($row->total_paid) ? $row->total_paid : 0;
                    $due = $row->final_total - $total_paid;
                    return '<span class="display_currency" data-currency_symbol="true">' .
                    $due . '</span>';
                })
                ->editColumn('invoice_no', function ($row) {
                    if (auth()->user()->can('sell.view')) {
                        return  '<a href="#" data-href="' . action('SellController@show', [$row->id]) . '"
                                    class="btn-modal" data-container=".view_modal">' . $row->invoice_no . '</a>';
                    }
                    return $row->invoice_no;
                })
                ->removeColumn('id')
                ->removeColumn('final_total')
                ->removeColumn('total_paid')
                ->rawColumns([1, 2])
                ->make(false);
        }
    }
    public function printHeaderFooter(Request $request){
        $business_id = $request->session()->get('user.business_id');
        $business_info = BusinessLocation::where('business_id', $business_id)->select(
            'name as business_name',
            'landmark as business_landmark',
            'city as business_city',
            'country as business_country',
            'zip_code as business_zip_code',
            'mobile as business_mobile',
            'alternate_number as business_alternate_number'
        )->get();
        $business_logo = DB::table('business')->select('logo as logo')->get();
        $header = "<div style='text-align: center;'><p>Bismillahir Rahmanir Rahim</p><div class='text-center' style='display: flex;'><img src=".asset('storage/'.$business_logo[0]->logo) . " "."class='product-thumbnail-small'></div><h1 style='color: #16a021;'>". $business_info[0]->business_name . "</h1><h5 style='color: #1626a0;'>Office: ". $business_info[0]->business_landmark . " ". $business_info[0]->business_city . " ". $business_info[0]->business_zip_code . " ". $business_info[0]->business_country . "</h5><h4 style='color: #e20a0a;'> ". $business_info[0]->business_mobile . "  ". $business_info[0]->business_alternate_number . "</h4></div><hr/><div>";
        $footer = "</div><div style='text-align: right;'><h5  style='margin-right: 9%;'>". $business_info[0]->business_name . "<br/>".date('Y-m-d H:i:s')."</h5><p style='width: 12%;height: 2px;background: #000;float: right;margin-right: 9%;'></p><h5  style='margin-right: -11%;float: right;'>Authorized by</h5></div>";
        $output  = ['header' => $header,
        'footer' => $footer,
    ];
    return $output;
    }
}
