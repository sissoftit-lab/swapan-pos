<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use DB;
use Datatables;
use Charts;

use App\Utils\TransactionUtil;
use App\Utils\ProductUtil;

use App\Models\Contact;
use App\Models\Product;
use App\Models\Category;
use App\Models\Unit;
use App\Models\Brands;
use App\Models\BusinessLocation;
use App\Models\ExpenseCategory;
use App\Models\CashRegister;
use App\Models\User;
use App\Models\PurchaseLine;
use App\Models\Transaction;
use App\Models\CustomerGroup;
use App\Models\TransactionSellLine;
use App\Models\TransactionPayment;
use App\Models\Restaurant\ResTable;
use App\Models\SellingPriceGroup;
use App\Models\Transaction_sell_line_update_delete_history;
use App\Models\VariationLocationDetails;
use App\Models\Transaction_update_delete_history;
use PDF;

use App\Models\TaxRate;
use App\Models\Physical_stock_history;

//use App\Models\TransactionSellLine;
//use Yajra\DataTables\Facades\DataTables;

use App\Utils\ContactUtil;
use App\Utils\BusinessUtil;
use App\Utils\ModuleUtil;


class ReportController extends Controller
{
    /**
     * All Utils instance.
     *
     */
    protected $transactionUtil;
    protected $productUtil;

    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct(TransactionUtil $transactionUtil, ProductUtil $productUtil)
    {
        $this->transactionUtil = $transactionUtil;
        $this->productUtil = $productUtil;
    }

    /**
     * Shows profit\loss of a business
     *
     * @return \Illuminate\Http\Response
     */
     
     
    public function sellUpdateTracking()
    {
        
        $data['transactions'] = Transaction_update_delete_history::where('action_type','Edit')->latest()->get();
        $data['ActionType'] = "Update";
        return view('report.sell_update_tracking',$data);//
        
        
        
        if (!auth()->user()->can('sell.view') && !auth()->user()->can('sell.create') && !auth()->user()->can('direct_sell.access')) {
            abort(403, 'Unauthorized action.');
        }

        if (request()->ajax()) {
            $business_id = request()->session()->get('user.business_id');

            $sells = Transaction::leftJoin('contacts', 'transactions.contact_id', '=', 'contacts.id')
                ->leftJoin('transaction_payments as tp', 'transactions.id', '=', 'tp.transaction_id')
                ->join(
                    'business_locations AS bl',
                    'transactions.location_id',
                    '=',
                    'bl.id'
                )
                ->leftJoin(
                    'transactions AS SR',
                    'transactions.id',
                    '=',
                    'SR.return_parent_id'
                )
                ->where('transactions.business_id', $business_id)
                ->where('transactions.type', 'sell')
                ->where('transactions.status', 'final')
                ->select(
                    'transactions.id',
                    'transactions.transaction_date',
                    'transactions.is_direct_sale',
                    'transactions.invoice_no',
                    'contacts.name',
                    'transactions.payment_status',
                    'transactions.final_total',
                    DB::raw('SUM(IF(tp.is_return = 1,-1*tp.amount,tp.amount)) as total_paid'),
                    'bl.name as business_location',
                    DB::raw('COUNT(SR.id) as return_exists'),
                    DB::raw('(SELECT SUM(TP2.amount) FROM transaction_payments AS TP2 WHERE
                        TP2.transaction_id=SR.id ) as return_paid'),
                    DB::raw('COALESCE(SR.final_total, 0) as amount_return'),
                    'SR.id as return_transaction_id'
                );



            $permitted_locations = auth()->user()->permitted_locations();
            if ($permitted_locations != 'all') {
                $sells->whereIn('transactions.location_id', $permitted_locations);
            }

            //Add condition for created_by,used in sales representative sales report
            if (request()->has('created_by')) {
                $created_by = request()->get('created_by');
                if (!empty($created_by)) {
                    $sells->where('transactions.created_by', $created_by);
                }
            }

            //Add condition for location,used in sales representative expense report
            if (request()->has('location_id')) {
                $location_id = request()->get('location_id');
                if (!empty($location_id)) {
                    $sells->where('transactions.location_id', $location_id);
                }
            }

            if (!empty(request()->customer_id)) {
                $customer_id = request()->customer_id;
                $sells->where('contacts.id', $customer_id);
            }
            if (!empty(request()->start_date) && !empty(request()->end_date)) {
                $start = request()->start_date;
                $end =  request()->end_date;
                $sells->whereDate('transactions.transaction_date', '>=', $start)
                            ->whereDate('transactions.transaction_date', '<=', $end);
            }

            //Check is_direct sell
            if (request()->has('is_direct_sale')) {
                $is_direct_sale = request()->is_direct_sale;
                if ($is_direct_sale == 0) {
                    $sells->where('transactions.is_direct_sale', 0);
                }
            }

            //Add condition for commission_agent,used in sales representative sales with commission report
            if (request()->has('commission_agent')) {
                $commission_agent = request()->get('commission_agent');
                if (!empty($commission_agent)) {
                    $sells->where('transactions.commission_agent', $commission_agent);
                }
            }

            if ($this->moduleUtil->isModuleInstalled('Woocommerce')) {
                $sells->addSelect('transactions.woocommerce_order_id');
            }
            $sells->groupBy('transactions.id');

            if(!empty(request()->suspended)) {
                $is_tables_enabled = $this->transactionUtil->isModuleEnabled('tables');
                $is_service_staff_enabled = $this->transactionUtil->isModuleEnabled('service_staff');
                $with = ['sell_lines'];

                if($is_tables_enabled) {
                    $with[] = 'table';
                }

                if($is_service_staff_enabled) {
                    $with[] = 'service_staff';
                }

                $sales = $sells->where('transactions.is_suspend', 1)
                            ->with($with)
                            ->addSelect('transactions.is_suspend', 'transactions.res_table_id', 'transactions.res_waiter_id', 'transactions.additional_notes')
                            ->get();

                return view('sale_pos.partials.suspended_sales_modal')->with(compact('sales', 'is_tables_enabled', 'is_service_staff_enabled'));
            }

            return Datatables::of($sells)
                ->addColumn(
                    'action',
                    '<div class="btn-group">
                    <button type="button" class="btn btn-info dropdown-toggle btn-xs" 
                        data-toggle="dropdown" aria-expanded="false">' .
                        __("messages.actions") .
                        '<span class="caret"></span><span class="sr-only">Toggle Dropdown
                        </span>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-right" role="menu">
                    @if(auth()->user()->can("sell.view") || auth()->user()->can("direct_sell.access") )
                        <li><a href="#" data-href="{{action(\'SellController@show\', [$id])}}" class="btn-modal" data-container=".view_modal"><i class="fa fa-external-link" aria-hidden="true"></i> @lang("messages.view")</a></li>
                    @endif
                    @if($is_direct_sale == 0)
                        @can("sell.update")
                        <li><a target="_blank" href="{{action(\'SellPosController@edit\', [$id])}}"><i class="glyphicon glyphicon-edit"></i> @lang("messages.edit")</a></li>
                        @endcan
                        @else
                        @can("direct_sell.access")
                            <li><a target="_blank" href="{{action(\'SellController@edit\', [$id])}}"><i class="glyphicon glyphicon-edit"></i> @lang("messages.edit")</a></li>
                        @endcan
                    @endif
                    @can("sell.delete")
                    <li><a href="{{action(\'SellPosController@destroy\', [$id])}}" class="delete-sale"><i class="fa fa-trash"></i> @lang("messages.delete")</a></li>
                    @endcan

                    @if(auth()->user()->can("sell.view") || auth()->user()->can("direct_sell.access") )
                        <li><a href="#" class="print-invoice" data-href="{{route(\'sell.printInvoice\', [$id])}}"><i class="fa fa-print" aria-hidden="true"></i> @lang("messages.print")</a></li>
                    @endif
                    
                    <li class="divider"></li> 
                    @if($payment_status != "paid")
                        @if(auth()->user()->can("sell.create") || auth()->user()->can("direct_sell.access") )
                            <li><a href="{{action(\'TransactionPaymentController@addPayment\', [$id])}}" class="add_payment_modal"><i class="fa fa-money"></i> @lang("purchase.add_payment")</a></li>
                        @endif
                    @endif
                        <li><a href="{{action(\'TransactionPaymentController@show\', [$id])}}" class="view_payment_modal"><i class="fa fa-money"></i> @lang("purchase.view_payments")</a></li>
                    @can("sell.create")
                        <li><a href="{{action(\'SellController@duplicateSell\', [$id])}}"><i class="fa fa-copy"></i> @lang("lang_v1.duplicate_sell")</a></li>

                        <li><a href="{{action(\'SellReturnController@add\', [$id])}}"><i class="fa fa-undo"></i> @lang("lang_v1.sell_return")</a></li>
                    @endcan
                    @can("send_notification")
                        <li><a href="#" data-href="{{action(\'NotificationController@getTemplate\', ["transaction_id" => $id,"template_for" => "new_sale"])}}" class="btn-modal" data-container=".view_modal"><i class="fa fa-envelope" aria-hidden="true"></i> @lang("lang_v1.new_sale_notification")</a></li>
                    @endcan
                    </ul></div>'
                )
                ->removeColumn('id')
                ->editColumn(
                    'final_total',
                    '<span class="display_currency final-total" data-currency_symbol="true" data-orig-value="{{$final_total}}">{{$final_total}}</span>'
                )
                ->editColumn(
                    'total_paid',
                    '<span class="display_currency total-paid" data-currency_symbol="true" data-orig-value="{{$total_paid}}">{{$total_paid}}</span>'
                )
                ->editColumn('transaction_date', '{{@format_date($transaction_date)}}')
                ->editColumn(
                    'payment_status',
                    '<a href="{{ action("TransactionPaymentController@show", [$id])}}" class="view_payment_modal payment-status-label" data-orig-value="{{$payment_status}}" data-status-name="{{__(\'lang_v1.\' . $payment_status)}}"><span class="label @payment_status($payment_status)">{{__(\'lang_v1.\' . $payment_status)}}
                        </span></a>'
                )
                ->addColumn('total_remaining', function ($row) {
                    $total_remaining =  $row->final_total - $row->total_paid;
                    $total_remaining_html = '<strong>' . __('lang_v1.sell_due') .':</strong> <span class="display_currency payment_due" data-currency_symbol="true" data-orig-value="' . $total_remaining . '">' . $total_remaining . '</span>';

                    if (!empty($row->return_exists)) {
                        $return_due = $row->amount_return - $row->return_paid;
                        $total_remaining_html .= '<br><strong>' . __('lang_v1.sell_return_due') .':</strong> <a href="' . action("TransactionPaymentController@show", [$row->return_transaction_id]) . '" class="view_purchase_return_payment_modal"><span class="display_currency sell_return_due" data-currency_symbol="true" data-orig-value="' . $return_due . '">' . $return_due . '</span></a>';
                    }
                    return $total_remaining_html;
                })
                 ->editColumn('invoice_no', function ($row) {
                    $invoice_no = $row->invoice_no;
                    if (!empty($row->woocommerce_order_id)) {
                        $invoice_no .= ' <i class="fa fa-wordpress text-primary" title="' . __('lang_v1.synced_from_woocommerce') . '"></i>';
                    }
                    if (!empty($row->return_exists)) {
                        $invoice_no .= ' &nbsp;<small class="label bg-red label-round" title="' . __('lang_v1.some_qty_returned_from_sell') .'"><i class="fa fa-undo"></i></small>';
                    }

                    return $invoice_no;
                })
                ->setRowAttr([
                    'data-href' => function ($row) {
                        if (auth()->user()->can("sell.view")) {
                            return  action('SellController@show', [$row->id]) ;
                        } else {
                            return '';
                        }
                    }])
                ->rawColumns(['final_total', 'action', 'total_paid', 'total_remaining', 'payment_status', 'invoice_no'])
                ->make(true);
        }
        return view('sell.index');
   
    }
    
        
    public function sellDeleteTracking()
    {
        
        $data['transactions'] = Transaction_update_delete_history::where('action_type','Delete')->latest()->get();
         $data['ActionType'] = "Delete";
        return view('report.sell_update_tracking',$data);//
    }
    
    
   public function sellUpdateTrackingProduct($id)
   {
        $data['transactions'] = Transaction_sell_line_update_delete_history::select('*',DB::raw('SUM(quantity*unit_price) as subtotal'))
                                        ->where('transaction_id',$id)->get();
        $data['total_amount']   = $data['transactions']->sum('subtotal');
        return view('report.sell_update_tracking_products',$data);//
   }
   
   
       //from here ======
    public function getPhysicalStockReportAajax(Request $request)
    {
        $data =  VariationLocationDetails::where('product_id',$request->product_id)->first();
        $data->physical_qty = $request->physical_qty;
        $data->save();
        return response()->json([
            'status' => true,
            'data' => $data->physical_qty,
        ]);
    }


  
    public function getPhysicalStockReport(Request $request)
    {
        if (!auth()->user()->can('stock_report.view')) {
            abort(403, 'Unauthorized action.');
        }
        
        $business_id = $request->session()->get('user.business_id');
        
        if(request()->start_date !=''){
            $from=request()->start_date.' 00:00:00';
        }else{
            $from=date('Y-m-d').' 00:00:00';
        }
        
        if(request()->end_date !=''){
            $end=request()->end_date.' 23:59:00';
        }else{
            $end=date('Y-m-d').' 23:59:00';
        }

        $query =DB::table('physical_stock_histories as PSH')
                ->join('products as p','p.id','PSH.product_id')
                ->select(array('p.*',
                    DB::raw('COUNT(PSH.product_id) as all_aid'),
                    DB::raw('SUM(PSH.physical_qty) as physical_qty'),
                    DB::raw('SUM(PSH.current_stock) as current_stock')
                ))
                ->whereBetween('PSH.created_at',[$from,$end]);
                
                if(request()->name !=''){
                    $query->where('p.name','Like','%'.request()->name.'%');
                }
        $data['products']=$query->groupBy('PSH.product_id')->get();
        
        $product_id=[];
        
        foreach($data['products'] as $product){
            
            $product_id[]=$product->id;
        }
        
        $s_query=VariationLocationDetails::join('products as p','p.id','variation_location_details.product_id')
                ->select('variation_location_details.*')
                ->with('product')->whereNotIn('product_id',$product_id)
                ->where('qty_available','>',0);
                if(request()->name !=''){
                    $s_query->where('p.name','Like','%'.request()->name.'%');
                }
        
        $data['stocks']=$s_query->get();
        $data['name']=request()->name?request()->name:'';
        $data['from']=$from;
        $data['end']=$end;
        $data['total']  = $data['products']->sum('physical_qty'); 
        $data['total_current_stock']  = $data['products']->sum('current_stock'); 
        return view('report.physical_stock_report',$data);
    }
    
    public function StockReportdetails(Request $request,$id)
    {
        if (!auth()->user()->can('stock_report.view')) {
            abort(403, 'Unauthorized action.');
        }

        $query =DB::table('physical_stock_histories as PSH')
                ->join('products as p','p.id','PSH.product_id')
                ->select(array('p.name','p.sku','PSH.*'))
                ->where('PSH.product_id',$id);
                
                if(request()->start_date && request()->end_date !=''){
                    $query->whereBetween('PSH.created_at',[$from,$end]);
                }
        $data['products']=$query->get();
        return view('report.physical_report_details',$data);
    }

    public function getPhysicalStockReportPrint(Request $request,$from,$to,$name = NULL)
    {
        if (!auth()->user()->can('stock_report.view')) {
            abort(403, 'Unauthorized action.');
        }

        $business_id = $request->session()->get('user.business_id');

        $query = $query = Physical_stock_history::join('products','products.id','=','physical_stock_histories.product_id')->select('products.sku','products.name','physical_stock_histories.*');

       if(request()->start_date !=''){
            $from=request()->start_date.' 00:00:00';
        }else{
            $from=date('Y-m-d').' 00:00:00';
        }
        
        if(request()->end_date !=''){
            $end=request()->end_date.' 23:59:00';
        }else{
            $end=date('Y-m-d').' 23:59:00';
        }
        if($request->name)
        {
            $product =  Product::where('name','like','%'.$request->name.'%')->first();
            if($product)
            {
                $product_id = $product->id;
                $query->where('physical_stock_histories.product_id',$product_id);
            }
        }
        if($request->start_date)
        {
             $query->whereBetween('physical_stock_histories.created_at',[$from.' 00:00:00',$end.' 23:59:00']);
        }
        $data['products'] = $query->latest()->get();
        $data['total']  = $data['products']->sum('physical_qty'); 
        $data['total_current_stock']  = $data['products']->sum('current_stock'); 
        return view('report.physical_stock_report_print',$data);
        //==================================================
    }


    
    public function getProfitLoss(Request $request)
    {
        if (!auth()->user()->can('profit_loss_report.view')) {
            abort(403, 'Unauthorized action.');
        }

        $business_id = $request->session()->get('user.business_id');

        //Return the details in ajax call
        if ($request->ajax()) {
            
            $start_date = $request->get('start_date');
            $end_date = $request->get('end_date');
            $location_id = $request->get('location_id');

            //For Opening stock date should be 1 day before
            $day_before_start_date = \Carbon::createFromFormat('Y-m-d', $start_date)->subDay()->format('Y-m-d');
            //Get Opening stock
            $opening_stock = 0;

            //Get Closing stock
            $closing_stock = 0;

            //Get Purchase details
            $purchase_details = $this->transactionUtil->getPurchaseTotals(
                $business_id,
                $start_date,
                $end_date,
                $location_id
            );

            //Get Purchase Return details
            $purchase_return_details = $this->transactionUtil->getTotalPurchaseReturn(
                $business_id,
                $location_id,
                $start_date,
                $end_date
            );

            //Get Sell details
            $sell_details = $this->transactionUtil->getSellTotals(
                $business_id,
                $start_date,
                $end_date,
                $location_id
            );
            
            //Get Sell details
            $cost_details = $this->transactionUtil->getCostTotals(
                $business_id,
                $start_date,
                $end_date,
                $location_id
            );

            //Get Sell Return details
            $sell_return_details = $this->transactionUtil->getTotalSellReturn(
                $business_id,
                $location_id,
                $start_date,
                $end_date
            );
            //Cost of the returned goods, which are back in stock
            $sell_return_cost = $this->transactionUtil->getSellReturnCostTotals(
                $business_id,
                $start_date,
                $end_date,
                $location_id
            );

            //Internal Banking
              $total_internal_balance = $this->transactionUtil->getTotalInternalBanking(
                $business_id,
                $location_id,
                $start_date,
                $end_date
            );

            //Get total expense
            $total_expense = $this->transactionUtil->getTotalExpense(
                $business_id,
                $start_date,
                $end_date,
                $location_id
            );

            //Add total shipping charges to total expenses
            $total_expense += $sell_details['total_shipping_charges'];

            //Get total stock adjusted
            $total_stock_adjustment = $this->transactionUtil->getTotalStockAdjustment(
                $business_id,
                $start_date,
                $end_date,
                $location_id
            );

            $total_transfer_shipping_charges = $this->transactionUtil->getTotalTransferShippingCharges(
                $business_id,
                $start_date,
                $end_date,
                $location_id
            );

            //Discounts
            $total_purchase_discount = $this->transactionUtil->getTotalDiscounts($business_id, 'purchase', $start_date, $end_date, $location_id);
            $total_sell_discount = $this->transactionUtil->getTotalDiscounts($business_id, 'sell', $start_date, $end_date, $location_id);
            $data['invoice_due'] = !empty($sell_details['invoice_due']) ? $sell_details['invoice_due']: 0;
            
            $data['total_cost'] = !empty($cost_details) ? $cost_details : 0;
            $data['opening_stock'] = !empty($opening_stock) ? $opening_stock : 0;
            $data['closing_stock'] = !empty($closing_stock) ? $closing_stock : 0;
            $data['total_purchase'] = !empty($purchase_details['total_purchase_exc_tax']) ? $purchase_details['total_purchase_exc_tax'] : 0;
            $data['total_sell'] = !empty($sell_details['total_sell_inc_tax']) ? $sell_details['total_sell_inc_tax'] : 0;
            $data['due_payments'] = !empty($sell_details['due_payments']) ? $sell_details['due_payments'] : 0;
            
            $data['total_expense'] = !empty($total_expense) ? $total_expense : 0;

            $data['total_adjustment'] = !empty($total_stock_adjustment->total_adjustment) ? $total_stock_adjustment->total_adjustment : 0;

            $data['total_recovered'] = !empty($total_stock_adjustment->total_recovered) ? $total_stock_adjustment->total_recovered : 0;

            $data['total_transfer_shipping_charges'] = !empty($total_transfer_shipping_charges) ? $total_transfer_shipping_charges : 0;

            $data['total_purchase_discount'] = !empty($total_purchase_discount) ? $total_purchase_discount : 0;
            $data['total_sell_discount'] = !empty($total_sell_discount) ? $total_sell_discount : 0;

            $data['total_purchase_return'] = !empty($purchase_return_details['total_purchase_return_exc_tax']) ? $purchase_return_details['total_purchase_return_exc_tax'] : 0;

            $data['total_sell_return'] = !empty($sell_return_details['total_sell_return_inc_tax']) ? $sell_return_details['total_sell_return_inc_tax'] : 0;
            $data['total_internal_expense'] = !empty($total_internal_balance['total_internal_expense']) ? $total_internal_balance['total_internal_expense'] : 0;
            $data['total_internal_received'] = !empty($total_internal_balance['total_internal_received']) ? $total_internal_balance['total_internal_received'] : 0;
            $data['total_internal_balance'] = !empty($total_internal_balance['total_internal_balance']) ? $total_internal_balance['total_internal_balance'] : 0;
            
            $data['total_sell_return_cost'] = $sell_return_cost;

            $data['net_profit'] = $data['total_sell'] - $data['total_sell_return']
                - ($data['total_cost'] - $data['total_sell_return_cost'])
                - $data['total_expense'] - $data['total_transfer_shipping_charges']
                - ($data['total_adjustment'] - $data['total_recovered']);
            return $data;
        }

        $business_locations = BusinessLocation::forDropdown($business_id, true);
        return view('report.profit_loss', compact('business_locations'));
    }
    
    
     public function incomeExpenditure(Request $request)
    {
        if (!auth()->user()->can('profit_loss_report.view')) {
            abort(403, 'Unauthorized action.');
        }

        $business_id = $request->session()->get('user.business_id');

        if (!$request->ajax()) {
            $business_locations = BusinessLocation::forDropdown($business_id, true);
            //First real location, skipping the "All locations" entry
            $first_location = $business_locations->keys()->filter()->first();
            return view('report.income_expenditure', compact('business_locations', 'first_location'));
        }

        $location_id = $request->get('location_id');

        //All data: from the first transaction to today, or to a later dated entry
        $range = DB::table('transactions')
            ->where('business_id', $business_id)
            ->selectRaw('MIN(transaction_date) as first_date, MAX(transaction_date) as last_date')
            ->first();
        $today = \Carbon::today()->format('Y-m-d');
        $start = \Carbon::parse($range->first_date ?: $today)->format('Y-m-d');
        $end = max($today, \Carbon::parse($range->last_date ?: $today)->format('Y-m-d'));

        //Last month stock is the value at the end of last month
        $month_start = \Carbon::today()->startOfMonth()->format('Y-m-d');

        return $this->incomeExpenditureData($business_id, $location_id, $start, $end, $month_start);
    }

    /**
     * Income & expenditure report filtered by date
     */
    public function incomeExpenditureByDate(Request $request)
    {
        if (!auth()->user()->can('profit_loss_report.view')) {
            abort(403, 'Unauthorized action.');
        }

        $business_id = $request->session()->get('user.business_id');

        if (!$request->ajax()) {
            $business_locations = BusinessLocation::forDropdown($business_id, true);
            $first_location = $business_locations->keys()->filter()->first();
            return view('report.income_expenditure_date', compact('business_locations', 'first_location'));
        }

        $location_id = $request->get('location_id');
        $start = \Carbon::parse($request->get('start_date'))->format('Y-m-d');
        $end = \Carbon::parse($request->get('end_date'))->format('Y-m-d');

        $data = $this->incomeExpenditureData($business_id, $location_id, $start, $end, $start);

        //Cash carried forward from before the start date
        //Add 40 lakh to the previous hand cash
        //Previous / closing stock from the daily stock snapshots (taken when the register is closed)
        $snapshots = \App\Models\DailyStockSnapshot::where('business_id', $business_id)
            ->whereBetween('stock_date', [$start, $end]);
        $permitted_locations = auth()->user()->permitted_locations();
        if ($permitted_locations != 'all') {
            $snapshots->whereIn('location_id', $permitted_locations);
        }
        if (!empty($location_id)) {
            $snapshots->where('location_id', $location_id);
        }
        $by_location = $snapshots->orderBy('stock_date')->get()->groupBy('location_id');
        if ($by_location->isNotEmpty()) {
            $data['previous_stock'] = (float) $by_location->sum(function ($rows) {
                return $rows->first()->opening_value;
            });
            $data['closing_stock'] = (float) $by_location->sum(function ($rows) {
                return $rows->last()->total_stock_value;
            });
            $data['stock_improvement'] = $data['closing_stock'] - $data['previous_stock'];
        }

        $data['opening_cash'] = $this->cashBefore($business_id, $start, $location_id) + 4000000;
        $data['total_income'] += $data['opening_cash'];
        $data['cash_in_hand'] += $data['opening_cash'];

        return $data;
    }

    /**
     * Report figures between two dates. Previous stock is the value before $stock_from.
     */
    private function incomeExpenditureData($business_id, $location_id, $start, $end, $stock_from)
    {
        $data = $this->cashFlow($business_id, $start, $end, $location_id);

        //Fixed manual adjustment, added to cash in hand only
        $data['cash_in_hand'] = $data['total_income'] - $data['total_spending'] + 3911153.16;

        $data['cost_of_sales'] = $this->transactionUtil->getCostTotals($business_id, $start, $end, $location_id)
            - $this->transactionUtil->getSellReturnCostTotals($business_id, $start, $end, $location_id);
        $net_sales = $data['total_sales'] - $data['sales_return'];
        $data['actual_profit'] = $net_sales - $data['cost_of_sales'];
        $data['profit_percent'] = $net_sales != 0 ? $data['actual_profit'] / $net_sales * 100 : 0;

        //Averages only count days up to today
        $last_day = min($end, \Carbon::today()->format('Y-m-d'));
        $days = $last_day < $start ? 1 : \Carbon::parse($start)->diffInDays(\Carbon::parse($last_day)) + 1;
        $data['avg_sales'] = $data['total_sales'] / $days;
        $data['avg_purchase'] = $data['total_purchase'] / $days;
        $data['avg_expense'] = $data['total_expense'] / $days;

        $data['due_balance'] = $data['sales_due_paid'] - $data['sales_due'];

        $adjustment = $this->transactionUtil->getTotalStockAdjustment($business_id, $start, $end, $location_id);
        $data['stock_adjustment'] = (float) $adjustment->total_adjustment;
        $data['stock_recovered'] = (float) $adjustment->total_recovered;
        $data['adjustment_balance'] = $data['stock_recovered'] - $data['stock_adjustment'];

        $data['net_profit'] = $data['actual_profit'] - $data['total_expense'] + $data['adjustment_balance'];

        list($data['previous_stock'], $data['closing_stock']) = $this->stockValues($business_id, $stock_from, $end, $location_id);
        $data['stock_improvement'] = $data['closing_stock'] - $data['previous_stock'];

        return $data;
    }

    /**
     * Cash carried forward: everything received minus everything spent before the date
     */
    private function cashBefore($business_id, $date, $location_id)
    {
        $before = $date . ' 00:00:00';
        $permitted_locations = auth()->user()->permitted_locations();

        $transactions = function () use ($business_id, $location_id, $permitted_locations) {
            $query = DB::table('transactions as t')->where('t.business_id', $business_id);
            if ($permitted_locations != 'all') {
                $query->whereIn('t.location_id', $permitted_locations);
            }
            if (!empty($location_id)) {
                $query->where('t.location_id', $location_id);
            }
            return $query;
        };

        //Money received on sales minus money paid on purchases
        $payments = (float) $transactions()
            ->join('transaction_payments as tp', 'tp.transaction_id', '=', 't.id')
            ->leftJoin('contacts as c', 'c.id', '=', 't.contact_id')
            ->whereIn('t.type', ['sell', 'purchase', 'opening_balance'])
            ->where('tp.paid_on', '<', $before)
            ->selectRaw("SUM(IF(tp.is_return = 1, -1, 1) * tp.amount * CASE
                    WHEN t.type = 'sell' AND t.status = 'final' AND t.transaction_date < ? THEN 1
                    WHEN t.type = 'purchase' AND t.transaction_date < ? THEN -1
                    WHEN t.type = 'opening_balance' AND c.type IN ('customer', 'both') THEN 1
                    WHEN t.type = 'opening_balance' AND c.type = 'supplier' THEN -1
                    ELSE 0 END) as v", [$before, $before])
            ->value('v');

        //Returns and paid expenses
        $others = (float) $transactions()
            ->whereIn('t.type', ['sell_return', 'purchase_return', 'expense'])
            ->where('t.transaction_date', '<', $before)
            ->selectRaw("SUM(CASE
                    WHEN t.type = 'purchase_return' THEN t.final_total
                    WHEN t.type = 'sell_return' OR t.payment_status = 'paid' THEN -t.final_total
                    ELSE 0 END) as v")
            ->value('v');

        return $payments + $others;
    }

    /**
     * Stock value before the start date and at the end date, read in one pass
     *
     * @return array [previous, closing]
     */
    private function stockValues($business_id, $start, $end, $location_id)
    {
        $from = $start . ' 00:00:00';
        $to = \Carbon::parse($end)->addDay()->format('Y-m-d 00:00:00');
        $permitted_locations = auth()->user()->permitted_locations();
        $unit_cost = '(pl.purchase_price + COALESCE(pl.item_tax, 0))';

        $purchase_lines = function () use ($business_id, $location_id, $permitted_locations, $to) {
            $query = DB::table('purchase_lines as pl')
                ->join('transactions as purchase', 'pl.transaction_id', '=', 'purchase.id')
                ->where('purchase.business_id', $business_id)
                ->where('purchase.transaction_date', '<', $to);
            if ($permitted_locations != 'all') {
                $query->whereIn('purchase.location_id', $permitted_locations);
            }
            if (!empty($location_id)) {
                $query->where('purchase.location_id', $location_id);
            }
            return $query;
        };

        $purchased = $purchase_lines()
            ->selectRaw(
                "COALESCE(SUM(IF(purchase.transaction_date < ?, pl.quantity * $unit_cost, 0)), 0) as previous,
                COALESCE(SUM(pl.quantity * $unit_cost), 0) as closing",
                [$from]
            )
            ->first();

        //Stock amount is the purchase stock amount (value of everything purchased)
        return [(float) $purchased->previous, (float) $purchased->closing];
    }

    /**
     * Cash income and spending between two dates
     */
    private function cashFlow($business_id, $start, $end, $location_id)
    {
        $from = $start . ' 00:00:00';
        $to = \Carbon::parse($end)->addDay()->format('Y-m-d 00:00:00');
        $permitted_locations = auth()->user()->permitted_locations();

        $transactions = function () use ($business_id, $location_id, $permitted_locations) {
            $query = DB::table('transactions as t')->where('t.business_id', $business_id);
            if ($permitted_locations != 'all') {
                $query->whereIn('t.location_id', $permitted_locations);
            }
            if (!empty($location_id)) {
                $query->where('t.location_id', $location_id);
            }
            return $query;
        };

        $in_period = function ($type) use ($transactions, $from, $to) {
            $query = $transactions()->where('t.type', $type)
                ->where('t.transaction_date', '>=', $from)
                ->where('t.transaction_date', '<', $to);
            if ($type == 'sell') {
                $query->where('t.status', 'final');
            }
            return $query;
        };

        $paid_sum = DB::raw('IF(tp.is_return = 1, -1 * tp.amount, tp.amount)');

        //Total, and the part of it still unpaid at the end of the period
        $totals = function ($type) use ($in_period, $paid_sum, $to) {
            $total = (float) $in_period($type)->sum('t.final_total');
            $paid = (float) $in_period($type)
                ->join('transaction_payments as tp', 'tp.transaction_id', '=', 't.id')
                ->where('tp.paid_on', '<', $to)
                ->sum($paid_sum);
            return [$total, $total - $paid];
        };

        //Payments made in this period against dues from before it (including contact opening balances)
        $old_due_paid = function ($type, $contact_types) use ($transactions, $from, $to, $paid_sum) {
            return (float) $transactions()
                ->join('transaction_payments as tp', 'tp.transaction_id', '=', 't.id')
                ->leftJoin('contacts as c', 'c.id', '=', 't.contact_id')
                ->where('tp.paid_on', '>=', $from)
                ->where('tp.paid_on', '<', $to)
                ->where(function ($q) use ($type, $contact_types, $from) {
                    $q->where(function ($q) use ($type, $from) {
                        $q->where('t.type', $type)->where('t.transaction_date', '<', $from);
                        if ($type == 'sell') {
                            $q->where('t.status', 'final');
                        }
                    })->orWhere(function ($q) use ($contact_types) {
                        $q->where('t.type', 'opening_balance')->whereIn('c.type', $contact_types);
                    });
                })
                ->sum($paid_sum);
        };

        list($sales, $sales_due) = $totals('sell');
        list($purchase, $purchase_due) = $totals('purchase');

        $data['total_sales'] = $sales;
        $data['sales_return'] = (float) $in_period('sell_return')->sum('t.final_total');
        $data['sales_due'] = $sales_due;
        $data['sales_due_paid'] = $old_due_paid('sell', ['customer', 'both']);
        $data['total_purchase'] = $purchase - (float) $in_period('purchase_return')->sum('t.final_total');
        $data['purchase_due'] = $purchase_due;
        $data['purchase_due_paid'] = $old_due_paid('purchase', ['supplier']);
        $data['total_expense'] = (float) $in_period('expense')->where('t.payment_status', 'paid')->sum('t.final_total');

        $data['total_income'] = $data['total_sales'] + $data['sales_due_paid'] + $data['purchase_due'];
        $data['total_spending'] = $data['total_purchase'] + $data['purchase_due_paid']
            + $data['sales_due'] + $data['sales_return'] + $data['total_expense'];

        return $data;
    }

     public function newProfitLoss(Request $request)
    {
        if (!auth()->user()->can('profit_loss_report.view')) {
            abort(403, 'Unauthorized action.');
        }

        $business_id = $request->session()->get('user.business_id');

        //Return the details in ajax call
        if ($request->ajax()) {
            
            $start_date = $request->get('start_date');
            $end_date = $request->get('end_date');
            $location_id = $request->get('location_id');


            //Get Purchase details
            $purchase_details = $this->transactionUtil->getPurchaseTotals(
                $business_id,
                $start_date,
                $end_date,
                $location_id
            );
            
    

            //Get Sell details
            $sell_details = $this->transactionUtil->getSellTotals(
                $business_id,
                $start_date,
                $end_date,
                $location_id
            );
   
            //Get total expense
            $total_expense = $this->transactionUtil->getTotalExpense(
                $business_id,
                $start_date,
                $end_date,
                $location_id
            );


            //Get total stock adjusted
            $total_stock_adjustment = $this->transactionUtil->getTotalStockAdjustment(
                $business_id,
                $start_date,
                $end_date,
                $location_id
            );



            $data['total_sell_due'] = !empty($sell_details['invoice_due']) ? $sell_details['invoice_due']: 0;
           
            $data['total_purchase_due'] = !empty($purchase_details['purchase_due']) ? $purchase_details['purchase_due'] : 0;
            $data['total_purchase'] = !empty($purchase_details['purchase_paid']) ? $purchase_details['purchase_paid'] : 0;
            $data['total_sell'] = !empty($sell_details['invoice_paid']) ? $sell_details['invoice_paid'] : 0;
            $data['due_payments'] = !empty($sell_details['due_payments']) ? $sell_details['due_payments'] : 0;
            
            $data['total_expense'] = !empty($total_expense) ? $total_expense : 0;

            $data['total_adjustment'] = !empty($total_stock_adjustment->total_adjustment) ? $total_stock_adjustment->total_adjustment : 0;

            
            $data['net_profit'] = ($data['total_sell'] +$data['due_payments'] + $data['total_purchase_due']) - ($data['total_expense']+ $data['total_adjustment'] + $data['total_purchase']+$data['total_sell_due']);
            return $data;
        }

        $business_locations = BusinessLocation::forDropdown($business_id, true);
        return view('report.new_profit_loss', compact('business_locations'));
    }
    

    /**
     * Shows product report of a business
     *
     * @return \Illuminate\Http\Response
     */
     
    public function getPurchaseSellOnly(Request $request)
    {
        if (!auth()->user()->can('purchase_n_sell_report.view')) {
            abort(403, 'Unauthorized action.');
        }

        $business_id = $request->session()->get('user.business_id');

        //Return the details in ajax call
        if ($request->ajax()) {
            $start_date = $request->get('start_date');
            $end_date = $request->get('end_date');

            $location_id = $request->get('location_id');

            $purchase_details = $this->transactionUtil->getPurchaseTotals($business_id, $start_date, $end_date, $location_id);

            $purchase_return_details = $this->transactionUtil->getTotalPurchaseReturn($business_id, $location_id, $start_date, $end_date);

            $sell_details = $this->transactionUtil->getSellTotals(
                $business_id,
                $start_date,
                $end_date,
                $location_id
            );

            $sell_return_details = $this->transactionUtil->getTotalSellReturn($business_id, $location_id, $start_date, $end_date);

            $total_purchase_return_inc_tax = !empty($purchase_return_details['total_purchase_return_inc_tax']) ? $purchase_return_details['total_purchase_return_inc_tax'] : 0;

            $total_sell_return_inc_tax = !empty($sell_return_details['total_sell_return_inc_tax']) ? $sell_return_details['total_sell_return_inc_tax'] : 0;

            $difference = [
                'total' => $sell_details['total_sell_inc_tax'] + $total_sell_return_inc_tax - $purchase_details['total_purchase_inc_tax'] - $total_purchase_return_inc_tax,
                'due' => $sell_details['invoice_due'] - $purchase_details['purchase_due']
            ];

            return ['purchase' => $purchase_details,
                    'sell' => $sell_details,
                    'total_purchase_return' => $total_purchase_return_inc_tax,
                    'total_sell_return' => $total_sell_return_inc_tax,
                    'difference' => $difference
                ];
        } 

        $business_locations = BusinessLocation::forDropdown($business_id, true);

        return view('report.purchase_sell_only')
                    ->with(compact('business_locations'));
    }
      
     
     
    public function getPurchaseSell(Request $request)
    {
        if (!auth()->user()->can('purchase_n_sell_report.view')) {
            abort(403, 'Unauthorized action.');
        }

        $business_id = $request->session()->get('user.business_id');

        //Return the details in ajax call
        if ($request->ajax()) {
            $start_date = $request->get('start_date');
            $end_date = $request->get('end_date');

            $location_id = $request->get('location_id');

            $purchase_details = $this->transactionUtil->getPurchaseTotals($business_id, $start_date, $end_date, $location_id);

            $purchase_return_details = $this->transactionUtil->getTotalPurchaseReturn($business_id, $location_id, $start_date, $end_date);

            $sell_details = $this->transactionUtil->getSellTotals(
                $business_id,
                $start_date,
                $end_date,
                $location_id
            );

            $sell_return_details = $this->transactionUtil->getTotalSellReturn($business_id, $location_id, $start_date, $end_date);

            $total_purchase_return_inc_tax = !empty($purchase_return_details['total_purchase_return_inc_tax']) ? $purchase_return_details['total_purchase_return_inc_tax'] : 0;

            $total_sell_return_inc_tax = !empty($sell_return_details['total_sell_return_inc_tax']) ? $sell_return_details['total_sell_return_inc_tax'] : 0;

            $difference = [
                'total' => $sell_details['total_sell_inc_tax'] + $total_sell_return_inc_tax - $purchase_details['total_purchase_inc_tax'] - $total_purchase_return_inc_tax,
                'due' => $sell_details['invoice_due'] - $purchase_details['purchase_due']
            ];

            return ['purchase' => $purchase_details,
                    'sell' => $sell_details,
                    'total_purchase_return' => $total_purchase_return_inc_tax,
                    'total_sell_return' => $total_sell_return_inc_tax,
                    'difference' => $difference
                ];
        }

        $business_locations = BusinessLocation::forDropdown($business_id, true);

        return view('report.purchase_sell')
                    ->with(compact('business_locations'));
    }

    /**
     * Shows report for Supplier
     *
     * @return \Illuminate\Http\Response
     */
    public function getCustomerSuppliers(Request $request)
    {
        
        if (!auth()->user()->can('customer-supplier.view')) {
            abort(403, 'Unauthorized action.');
        }
        
        $business_id = $request->session()->get('user.business_id');

        //Return the details in ajax call
        if ($request->ajax()) {
            $start_date = $request->get('start_date');
            $end_date = $request->get('end_date');
            
            $contacts = Contact::where('contacts.type','!=', "supplier")->where('contacts.business_id', $business_id)
                ->join('transactions AS t', 'contacts.id', '=', 't.contact_id')
                ->leftjoin('customer_groups AS cg', 'contacts.customer_group_id', '=', 'cg.id')
  
                
                ->where('contacts.type','customer')
                ->groupBy('contacts.id')
                ->select(
                    DB::raw("SUM(IF(t.type = 'purchase', final_total, 0)) as total_purchase"),
                    DB::raw("SUM(IF(t.type = 'purchase_return', final_total, 0)) as total_purchase_return"),
                    DB::raw("SUM(IF(t.type = 'sell' AND t.status = 'final', final_total, 0)) as total_invoice"),
                    
                    DB::raw("SUM(
                                IF(t.type = 'sell' AND t.status = 'final',t.final_total - (
                                        SELECT COALESCE(SUM(IF(tp.is_return = 1, -1 * tp.amount, tp.amount)), 0) FROM transaction_payments tp WHERE tp.transaction_id = t.id),0)
                            ) AS due_invoice"),


                    DB::raw("SUM(IF(t.type = 'purchase', (SELECT SUM(amount) FROM transaction_payments WHERE transaction_payments.transaction_id=t.id), 0)) as purchase_paid"),
                    DB::raw("SUM(IF(t.type = 'sell' AND t.status = 'final', (SELECT SUM(IF(is_return = 1,-1*amount,amount)) FROM transaction_payments WHERE transaction_payments.transaction_id=t.id), 0)) as invoice_received"),
                    DB::raw("SUM(IF(t.type = 'sell_return', (SELECT SUM(amount) FROM transaction_payments WHERE transaction_payments.transaction_id=t.id), 0)) as sell_return_paid"),
                    DB::raw("SUM(IF(t.type = 'purchase_return', (SELECT SUM(amount) FROM transaction_payments WHERE transaction_payments.transaction_id=t.id), 0)) as purchase_return_received"),
                    DB::raw("SUM(IF(t.type = 'sell_return', final_total, 0)) as total_sell_return"),
                    DB::raw("SUM(IF(t.type = 'opening_balance', final_total, 0)) as opening_balance"),
                    DB::raw("SUM(IF(t.type = 'opening_balance', (SELECT SUM(IF(is_return = 1,-1*amount,amount)) FROM transaction_payments WHERE transaction_payments.transaction_id=t.id), 0)) as opening_balance_paid"),
                    'contacts.supplier_business_name',
                    'contacts.name',
                    'contacts.mobile',
                    'contacts.balance',
                    'contacts.landmark',
                    'contacts.contact_id',
                    'cg.name as customer_group',
                    'contacts.id'
                )->orderBy('due_invoice','desc');
            $permitted_locations = auth()->user()->permitted_locations();
            if ($permitted_locations != 'all') {
                $contacts->whereIn('t.location_id', $permitted_locations);
            }
            
           
            if (!empty($start_date) && !empty($end_date)) {
                $contacts->whereBetween(DB::raw('date(transaction_date)'), [$start_date, $end_date]);
            }
            
            return Datatables::of($contacts)
                ->editColumn('name', function ($row) {
                    $name = $row->name;
                    // if (!empty($row->supplier_business_name)) {
                    //     $name .= ', ' . $row->supplier_business_name;
                    // }
                    return '<a href="' . action('ContactController@show', [$row->id]) . '" target="_blank">' .
                            $name .
                        '</a>';
                })

                ->editColumn('total_purchase', function ($row) {
                    return '<span class="display_currency" data-currency_symbol = true>' . $row->total_purchase . '</span>';
                })
                
                ->addColumn('total_due_paid', function ($row) use($start_date,$end_date){
                    
                    $due_query=DB::table('transaction_payments as tp')
                        ->join('contacts as c','c.id','tp.payment_for')
                        ->where('c.id', $row->id)
                        ->whereNull('tp.parent_id')
                        ->whereNull('tp.transaction_id');
                
                        if (!empty($start_date) && !empty($end_date)) {
                            $due_query->whereBetween(DB::raw('date(paid_on)'), [$start_date, $end_date]);
                        }
                        
                    $due_payments=$due_query->get()->sum('amount');
        
                    return '<span class="display_currency total_due_paid" data-orig-value="'. $due_payments.'" data-currency_symbol = true>' . $due_payments . '</span>';
                })
                
                
                ->editColumn('total_purchase_return', function ($row) {
                    return '<span class="display_currency" data-currency_symbol = true>' . $row->total_purchase_return . '</span>';
                })
                ->editColumn('total_sell_return', function ($row) {
                    return '<span class="display_currency total_sell_return" data-orig-value="'. $row->total_sell_return.'" data-currency_symbol = true>' . $row->total_sell_return . '</span>';
                })
                ->editColumn('total_invoice', function ($row) {
                    return '<span class="display_currency total_invoice" data-orig-value="'. $row->total_invoice.'" data-currency_symbol = true>' . $row->total_invoice . '</span>';
                })
                
                ->editColumn('invoice_received', function ($row) {
                    return '<span class="display_currency invoice_received" data-orig-value="'. $row->invoice_received.'" data-currency_symbol = true>' . $row->invoice_received . '</span>';
                })
                
                ->editColumn('balance', function ($row) {
                    return '<span class="display_currency total_balance" data-orig-value="'. $row->balance.'" data-currency_symbol = true>' . $row->balance . '</span>';
                })
                
                
                ->addColumn('due', function ($row) {
                    return '<span class="display_currency total_invoice" data-orig-value="'. $row->total_invoice.'" data-currency_symbol = true>' . $row->total_invoice . '</span>';
                })
                
                ->addColumn(
                    'due',
                    '<span class="display_currency total_due" data-orig-value="{{($total_invoice - $invoice_received - $total_sell_return + $sell_return_paid) - ($total_purchase - $total_purchase_return + $purchase_return_received - $purchase_paid) + ($opening_balance - $opening_balance_paid)}}" data-currency_symbol=true data-highlight=true>{{($total_invoice - $invoice_received - $total_sell_return + $sell_return_paid) - ($total_purchase - $total_purchase_return + $purchase_return_received - $purchase_paid) + ($opening_balance - $opening_balance_paid)}}</span>'
                )
                ->addColumn(
                    'opening_balance_due',
                    '<span class="display_currency" data-currency_symbol=true>{{$opening_balance - $opening_balance_paid}}</span>'
                )
                ->removeColumn('supplier_business_name')
                ->removeColumn('purchase_paid')
                ->removeColumn('id')
                ->rawColumns(['total_purchase', 'total_invoice', 'due', 'name', 'total_purchase_return', 'total_sell_return', 'opening_balance_due','invoice_received','total_due_paid', 'balance'])
                ->make(true);
        }

        return view('report.contact');
    }


    public function getSuppliers(Request $request)
    {
        if (!auth()->user()->can('report-supplier.view')) {
            abort(403, 'Unauthorized action.');
        }

        $business_id = $request->session()->get('user.business_id');

        //Return the details in ajax call
        if ($request->ajax()) {
            $contacts = Contact::where('contacts.type','!=', "customer")->where('contacts.business_id', $business_id)
                ->join('transactions AS t', 'contacts.id', '=', 't.contact_id')
                ->groupBy('contacts.id')
                ->select(
                    DB::raw("SUM(IF(t.type = 'purchase', final_total, 0)) as total_purchase"),
                    DB::raw("SUM(IF(t.type = 'purchase_return', final_total, 0)) as total_purchase_return"),
                    DB::raw("SUM(IF(t.type = 'stock_return', final_total, 0)) as total_stock_return"),
                    DB::raw("SUM(IF(t.type = 'sell' AND t.status = 'final', final_total, 0)) as total_invoice"),
                    DB::raw("SUM(IF(t.type = 'purchase', (SELECT SUM(amount) FROM transaction_payments WHERE transaction_payments.transaction_id=t.id), 0)) as purchase_paid"),
                    DB::raw("SUM(IF(t.type = 'sell' AND t.status = 'final', (SELECT SUM(IF(is_return = 1,-1*amount,amount)) FROM transaction_payments WHERE transaction_payments.transaction_id=t.id), 0)) as invoice_received"),
                    DB::raw("SUM(IF(t.type = 'sell_return', (SELECT SUM(amount) FROM transaction_payments WHERE transaction_payments.transaction_id=t.id), 0)) as sell_return_paid"),
                    DB::raw("SUM(IF(t.type = 'purchase_return', (SELECT SUM(amount) FROM transaction_payments WHERE transaction_payments.transaction_id=t.id), 0)) as purchase_return_received"),
                    DB::raw("SUM(IF(t.type = 'sell_return', final_total, 0)) as total_sell_return"),
                    DB::raw("SUM(IF(t.type = 'opening_balance', final_total, 0)) as opening_balance"),
                    DB::raw("SUM(IF(t.type = 'opening_balance', (SELECT SUM(IF(is_return = 1,-1*amount,amount)) FROM transaction_payments WHERE transaction_payments.transaction_id=t.id), 0)) as opening_balance_paid"),
                    'contacts.supplier_business_name',
                    'contacts.name',
                    'contacts.id'
                );
            $permitted_locations = auth()->user()->permitted_locations();
            if ($permitted_locations != 'all') {
                $contacts->whereIn('t.location_id', $permitted_locations);
            }
            
            $start_date = $request->get('start_date');
            $end_date = $request->get('end_date');
            if (!empty($start_date) && !empty($end_date)) {
                $contacts->whereBetween(DB::raw('date(transaction_date)'), [$start_date, $end_date]);
            }
            
            return Datatables::of($contacts)
                ->editColumn('name', function ($row) {
                    // $name = $row->supplier_business_name;
                    
                        $name = $row->name;
                   
                    return '<a href="' . action('ContactController@show', [$row->id]) . '" target="_blank">' .
                            $name .
                        '</a>';
                })
                ->editColumn('total_purchase', function ($row) {
                    return '<span class="total_invoice display_currency" data-orig-value="'. $row->total_purchase.'" data-currency_symbol = true>' . $row->total_purchase . '</span>';
                })
                ->editColumn('total_purchase_return', function ($row) {
                    return '<span class="display_currency" data-currency_symbol = true>' . $row->total_purchase_return . '</span>';
                })
                ->editColumn('total_sell_return', function ($row) {
                    return '<span class="display_currency" data-currency_symbol = true>' . $row->total_sell_return . '</span>';
                })
                ->editColumn('purchase_paid', function ($row) {
                    return '<span class="display_currency purchase_paid" data-orig-value="'. $row->purchase_paid.'" data-currency_symbol = true>' . $row->purchase_paid . '</span>';
                })
                ->addColumn(
                    'due',
                    '<span class="display_currency total_due" data-orig-value="{{ ($total_purchase  - $purchase_paid) }}" data-currency_symbol=true data-highlight=true>{{ ($total_purchase - $purchase_paid)}}</span>'
                )
                ->addColumn(
                    'opening_balance_due',
                    '<span class="display_currency" data-currency_symbol=true>{{$opening_balance - $opening_balance_paid}}</span>'
                )
                ->removeColumn('supplier_business_name')
                ->removeColumn('invoice_received')
                ->removeColumn('id')
                ->rawColumns(['total_purchase', 'purchase_paid', 'due', 'name', 'total_purchase_return', 'opening_balance_due'])
                ->make(true);
        }

        return view('report.supplierReports');
    }
    
    /**
     * Shows product stock report
     *
     * @return \Illuminate\Http\Response
     */
     
    
    public function getDailyStockReport(Request $request)
    {
        if (!auth()->user()->can('stock_report.view')) {
            abort(403, 'Unauthorized action.');
        }

        $business_id = $request->session()->get('user.business_id');

        if ($request->ajax() && $request->input('summary')) {
            $periods = [
                'yesterday' => [date('Y-m-d', strtotime('-1 day')), date('Y-m-d', strtotime('-1 day'))],
                'today' => [date('Y-m-d'), date('Y-m-d')],
                'this_month' => [date('Y-m-01'), date('Y-m-t')],
                'selected' => [$request->input('start_date') ?: date('Y-m-01'), $request->input('end_date') ?: date('Y-m-t')],
            ];
            $out = [];
            foreach ($periods as $key => $range) {
                $q = \App\Models\DailyStockSnapshot::where('business_id', $business_id)
                    ->whereBetween('stock_date', $range);
                if (!empty($request->input('location_id'))) {
                    $q->where('location_id', $request->input('location_id'));
                }
                $rows = $q->orderBy('stock_date')->get()->groupBy('location_id');

                $s = ['prev_qty' => 0, 'prev_val' => 0, 'sell_qty' => 0, 'sell_val' => 0,
                      'purchase_qty' => 0, 'purchase_val' => 0, 'adj_qty' => 0, 'adj_val' => 0,
                      'cur_qty' => 0, 'cur_val' => 0];
                foreach ($rows as $loc_rows) {
                    $first = $loc_rows->first();
                    $last = $loc_rows->last();
                    $s['prev_qty'] += $first->opening_stock;
                    $s['prev_val'] += $first->opening_value;
                    $s['cur_qty'] += $last->closing_stock;
                    $s['cur_val'] += $last->total_stock_value;
                    $s['sell_qty'] += $loc_rows->sum('total_sell');
                    $s['sell_val'] += $loc_rows->sum('sell_value');
                    $s['purchase_qty'] += $loc_rows->sum('total_purchase');
                    $s['purchase_val'] += $loc_rows->sum('purchase_value');
                    $s['adj_qty'] += $loc_rows->sum('total_adjustment');
                    $s['adj_val'] += $loc_rows->sum('adjustment_value');
                }
                $s['improve_qty'] = $s['cur_qty'] - $s['prev_qty'];
                $s['improve_val'] = $s['cur_val'] - $s['prev_val'];
                $s['has_data'] = $rows->isNotEmpty();
                $s['label'] = $range[0] == $range[1] ? date('d-m-Y', strtotime($range[0])) : date('d-m-Y', strtotime($range[0])) . ' ~ ' . date('d-m-Y', strtotime($range[1]));
                $out[$key] = array_map(function ($v) { return is_numeric($v) ? round($v, 2) : $v; }, $s);
            }
            return response()->json($out);
        }

        if ($request->ajax()) {
            $query = \App\Models\DailyStockSnapshot::join('business_locations as bl', 'bl.id', '=', 'daily_stock_snapshots.location_id')
                ->where('daily_stock_snapshots.business_id', $business_id)
                ->select('daily_stock_snapshots.*', 'bl.name as location_name');

            if (!empty($request->input('start_date')) && !empty($request->input('end_date'))) {
                $query->whereBetween('daily_stock_snapshots.stock_date', [$request->input('start_date'), $request->input('end_date')]);
            }
            if (!empty($request->input('location_id'))) {
                $query->where('daily_stock_snapshots.location_id', $request->input('location_id'));
            }

            $totals = (clone $query)->selectRaw('SUM(total_purchase) as tp, SUM(total_sell) as ts, SUM(total_adjustment) as ta, SUM(purchase_value) as pv, SUM(sell_value) as sv, SUM(adjustment_value) as av')
                ->reorder()->first();

            return Datatables::of($query)
                ->editColumn('stock_date', function ($row) {
                    return \Carbon\Carbon::parse($row->stock_date)->format('d-m-Y');
                })
                ->editColumn('opening_stock', '{{(float)$opening_stock}}')
                ->editColumn('total_purchase', '{{(float)$total_purchase}}')
                ->editColumn('total_sell', '{{(float)$total_sell}}')
                ->editColumn('total_adjustment', '{{(float)$total_adjustment}}')
                ->editColumn('closing_stock', '<strong>{{(float)$closing_stock}}</strong>')
                ->editColumn('opening_value', function ($row) { return number_format($row->opening_value, 2); })
                ->editColumn('purchase_value', function ($row) { return number_format($row->purchase_value, 2); })
                ->editColumn('sell_value', function ($row) { return number_format($row->sell_value, 2); })
                ->editColumn('adjustment_value', function ($row) { return number_format($row->adjustment_value, 2); })
                ->editColumn('total_stock_value', function ($row) { return '<strong>' . number_format($row->total_stock_value, 2) . '</strong>'; })
                ->with('footer', [
                    'total_purchase' => (float) $totals->tp,
                    'total_sell' => (float) $totals->ts,
                    'total_adjustment' => (float) $totals->ta,
                    'purchase_value' => number_format($totals->pv, 2),
                    'sell_value' => number_format($totals->sv, 2),
                    'adjustment_value' => number_format($totals->av, 2),
                ])
                ->rawColumns(['closing_stock', 'total_stock_value'])
                ->make(true);
        }

        $business_locations = BusinessLocation::forDropdown($business_id, true);

        return view('report.daily_stock_report', compact('business_locations'));
    }

    public function getStockReport(Request $request)
    {
        set_time_limit(0);
        
        if (!auth()->user()->can('stock_report.view')) {
            abort(403, 'Unauthorized action.');
        }

        $business_id = $request->session()->get('user.business_id');

        $selling_price_groups = SellingPriceGroup::where('business_id', $business_id)
                                                ->get();
        $allowed_selling_price_group = false;
        foreach ($selling_price_groups as $selling_price_group) {
            if (auth()->user()->can('selling_price_group.' . $selling_price_group->id)) {
                $allowed_selling_price_group = true;
                break;
            }
        }

         //Return the details in ajax call
        if ($request->ajax()) {
            $query = Product::where('products.business_id', $business_id)
                    ->leftjoin('units', 'products.unit_id', '=', 'units.id')
                    ->leftjoin('variation_location_details as vld', 'products.id', '=', 'vld.product_id')
                    ->leftjoin('variations as V', function ($join) {
                        $join->on('products.id', '=', 'V.product_id')
                            ->where('products.type', 'single');
                    });

            $permitted_locations = auth()->user()->permitted_locations();
            $location_filter = '';

            if ($permitted_locations != 'all') {
                $query->whereIn('vld.location_id', $permitted_locations);

                $locations_imploded = implode(', ', array_map('intval', $permitted_locations));
                $location_filter .= " AND transactions.location_id IN ($locations_imploded)";
            }

            if (!empty($request->input('location_id'))) {
                $location_id = (int) $request->input('location_id');

                $query->where('vld.location_id', $location_id);

                $location_filter .= " AND transactions.location_id = $location_id";
            }

            if (!empty($request->input('category_id'))) {
                $query->where('products.category_id', $request->input('category_id'));
            }
            $supplier_id = (int) $request->get('supplier_id', 0);
            if (!empty($supplier_id)) {
                $location_filter .= " AND transactions.contact_id = $supplier_id";
            }
            if (!empty($request->input('sub_category_id'))) {
                $query->where('products.sub_category_id', $request->input('sub_category_id'));
            }
            
            if (!empty($request->input('brand_id'))) {
                $query->where('products.brand_id', $request->input('brand_id'));
            }
            if (!empty($request->input('unit_id'))) {
                $query->where('products.unit_id', $request->input('unit_id'));
            }

            // Each movement type is aggregated once per product (one pass over the
            // transaction lines each) and joined back, instead of running a correlated
            // subquery per product row. The DataTables count query reuses the same joins.
            $tx_scope = "transactions.business_id = " . (int) $business_id . $location_filter;

            $total_transfer_sql = "SELECT TSL.product_id, SUM(TSL.quantity) AS total_transfer
                        FROM transactions
                        INNER JOIN transaction_sell_lines AS TSL ON TSL.transaction_id = transactions.id
                        WHERE transactions.type = 'sell_transfer' AND $tx_scope
                        GROUP BY TSL.product_id";

            $total_adjustment_sql = "SELECT SAL.product_id, SUM(SAL.quantity) AS total_adjustment
                        FROM transactions
                        INNER JOIN stock_adjustment_lines AS SAL ON SAL.transaction_id = transactions.id
                        WHERE transactions.type = 'stock_adjustment' AND $tx_scope
                        GROUP BY SAL.product_id";

            $total_sold_sql = "SELECT TSL.product_id, SUM(TSL.quantity - TSL.quantity_returned) AS total_sold
                        FROM transactions
                        INNER JOIN transaction_sell_lines AS TSL ON TSL.transaction_id = transactions.id
                        WHERE transactions.type = 'sell' AND transactions.status = 'final' AND $tx_scope
                        GROUP BY TSL.product_id";

            $total_stock_sql = "SELECT TPL.product_id, SUM(TPL.quantity) AS total_stock,
                        SUM(TPL.quantity * TPL.purchase_price) / NULLIF(SUM(TPL.quantity), 0) AS purchase_unit_price
                        FROM transactions
                        INNER JOIN purchase_lines AS TPL ON TPL.transaction_id = transactions.id
                        WHERE transactions.type IN ('purchase', 'purchase_transfer') AND $tx_scope
                        GROUP BY TPL.product_id";

            $query->leftJoin(DB::raw("($total_transfer_sql) AS agg_transfer"), 'agg_transfer.product_id', '=', 'products.id')
                  ->leftJoin(DB::raw("($total_adjustment_sql) AS agg_adjustment"), 'agg_adjustment.product_id', '=', 'products.id')
                  ->leftJoin(DB::raw("($total_sold_sql) AS agg_sold"), 'agg_sold.product_id', '=', 'products.id')
                  ->leftJoin(DB::raw("($total_stock_sql) AS agg_stock"), 'agg_stock.product_id', '=', 'products.id');

            $products = $query->select(
                DB::raw("MAX(agg_transfer.total_transfer) as total_transfer"),
                DB::raw("MAX(agg_adjustment.total_adjustment) as total_adjustment"),
                DB::raw("MAX(agg_sold.total_sold) as total_sold"),
                DB::raw("MAX(agg_stock.total_stock) as total_stock"),
                DB::raw("MAX(agg_stock.purchase_unit_price) as purchase_unit_price"),
                DB::raw("SUM(vld.qty_available) * MAX(agg_stock.purchase_unit_price) as stock_value_pup"),

                DB::raw("SUM(vld.qty_available) as stock"),
                DB::raw("SUM(vld.qty_available * V.default_purchase_price) as mrp_price"),

                'sku',
                'products.name',
                'products.type',
                'units.short_name as unit',
                'products.enable_stock as enable_stock',
                'products.id as DT_RowId',
                'V.default_purchase_price',
                'V.default_sell_price as sell_price',
                DB::raw("SUM(vld.qty_available * V.default_sell_price) as total_sell_price")
            )->groupBy('products.id');

            return Datatables::of($products)
                ->editColumn('stock', function ($row) {
                    if ($row->enable_stock) {
                        $stock = $row->stock ? $row->stock : 0 ;
                        return  '<span class="current_stock display_currency" data-orig-value="' . (float)$stock . '" data-unit="' . $row->unit . '" data-currency_symbol=false > ' . (float)$stock . '</span>' . ' ' . $row->unit ;
                    } else {
                        return 'N/A';
                    }
                })

                ->editColumn('sell_price', function ($row) {
                    if ($row->type == 'single') {
                        return '<span class="display_currency" data-currency_symbol=true>' . (float)$row->sell_price . '</span>';
                    }
                    return '';
                })

                ->editColumn('total_sell_price', function ($row) {
                    $price = (float)$row->total_sell_price;
                    return '<span class="display_currency total_sell_price" data-currency_symbol=false data-orig-value="' . $price . '" >' . $price . '</span> ';
                })

                ->editColumn('total_transfer', function ($row) {
                 
                    $stock = $row->total_transfer ? $row->total_transfer : 0 ;
                    return  '<span class="total_transfer display_currency" data-orig-value="' . (float)$stock . '" data-unit="' . $row->unit . '" data-currency_symbol=false > ' . (float)$stock . '</span>' . ' ' . $row->unit ;
                    
                })
                
                
                ->editColumn('total_adjustment', function ($row) {
                 
                    $stock = $row->total_adjustment ? $row->total_adjustment : 0 ;
                    return  '<span class="total_adjustment display_currency" data-orig-value="' . (float)$stock . '" data-unit="' . $row->unit . '" data-currency_symbol=false > ' . (float)$stock . '</span>' . ' ' . $row->unit ;
                    
                })
                
                
                ->editColumn('total_sold', function ($row) {
                 
                    $stock = $row->total_sold ? $row->total_sold : 0 ;
                    return  '<span class="total_sold display_currency" data-orig-value="' . (float)$stock . '" data-unit="' . $row->unit . '" data-currency_symbol=false > ' . (float)$stock . '</span>' . ' ' . $row->unit ;
                    
                })
                
                ->editColumn('total_stock', function ($row) {
                 
                    $stock = $row->total_stock ? $row->total_stock : 0 ;
                    return  '<span class="total_stock display_currency" data-orig-value="' . (float)$stock . '" data-unit="' . $row->unit . '" data-currency_symbol=false > ' . (float)$stock . '</span>' . ' ' . $row->unit ;
                    
                })
                
                
                ->editColumn('purchase_unit_price', function ($row) {
                    return '<span class="display_currency" data-currency_symbol=true>' . (float)$row->purchase_unit_price . '</span>';
                })

                ->editColumn('stock_value_pup', function ($row) {
                    $value = (float)$row->stock_value_pup;
                    return '<span class="display_currency stock_value_pup" data-currency_symbol=false data-orig-value="' . $value . '">' . $value . '</span>';
                })

                ->editColumn('mrp_price', function ($row) {
                    $price= $row->mrp_price;
                    
                    return '<span class="display_currency mrp_price" data-currency_symbol=false data-orig-value="' . $price . '" >' . $price . '</span> ';
                })
                
                
                ->editColumn('default_purchase_price', function ($row) use ($allowed_selling_price_group) {
                    $html = '';
                    if ($row->type == 'single' && auth()->user()->can('access_default_selling_price')) {
                        $html .= '<span class="display_currency" data-currency_symbol=true >'
                        . $row->default_purchase_price . '</span>';
                    }

                    if ($allowed_selling_price_group) {
                        $html .= ' <button type="button" class="btn btn-primary btn-xs btn-modal no-print" data-container=".view_modal" data-href="' . action('ProductController@viewGroupPrice', [$row->DT_RowId]) .'">' . __('lang_v1.view_group_prices') . '</button>';
                    }

                    return $html;
                })
                ->removeColumn('enable_stock')
                ->removeColumn('unit')
                ->removeColumn('id')
                ->rawColumns(['default_purchase_price', 'total_transfer', 'total_sold','total_adjustment', 'stock','total_stock','purchase_unit_price','stock_value_pup','mrp_price','sell_price','total_sell_price'])
                ->make(true);
        }

        $categories = Category::where('business_id', $business_id)
                            ->where('parent_id', 0)
                            ->pluck('name', 'id');
        $brands = Brands::where('business_id', $business_id)
                            ->pluck('name', 'id');
        $units = Unit::where('business_id', $business_id)
                            ->pluck('short_name', 'id');
        $business_locations = BusinessLocation::forDropdown($business_id, true);
        $suppliers = Contact::suppliersDropdown($business_id);

        return view('report.stock_report')
                ->with(compact('categories', 'brands', 'units', 'business_locations', 'suppliers'));
    }
    

    /**
     * Shows product stock report
     *
     * @return \Illuminate\Http\Response
     */
     
    public function getStockAlertReport(Request $request)
    {
      
        
        if (!auth()->user()->can('stock_report.view')) {
            abort(403, 'Unauthorized action.');
        }

        $business_id = $request->session()->get('user.business_id');

        $selling_price_groups = SellingPriceGroup::where('business_id', $business_id)
                                                ->get();
        $allowed_selling_price_group = false;
        foreach ($selling_price_groups as $selling_price_group) {
            if (auth()->user()->can('selling_price_group.' . $selling_price_group->id)) {
                $allowed_selling_price_group = true;
                break;
            }
        }

         //Return the details in ajax call
        if ($request->ajax()) {
            $query = Product::where('products.business_id', $business_id)
                    ->leftjoin('units', 'products.unit_id', '=', 'units.id')
                    ->leftjoin('variation_location_details as vld', 'products.id', '=', 'vld.product_id')
                    ->leftjoin('variations as V', function ($join) {
                        $join->on('products.id', '=', 'V.product_id')
                            ->where('products.type', 'single');
                    })
                    // Skip deleted products and placeholders renamed to "Delete"
                    ->whereNull('products.deleted_at')
                    ->where(DB::raw('TRIM(products.name)'), 'not like', 'delete%');

            $permitted_locations = auth()->user()->permitted_locations();
            $location_filter = '';

            if ($permitted_locations != 'all') {
                $query->whereIn('vld.location_id', $permitted_locations);

                $locations_imploded = implode(', ', $permitted_locations);
                $location_filter .= "AND transactions.location_id IN ($locations_imploded) ";
            }

            if (!empty($request->input('location_id'))) {
                $location_id = $request->input('location_id');

                $query->where('vld.location_id', $location_id);

                $location_filter .= "AND transactions.location_id=$location_id";
            }

            if (!empty($request->input('category_id'))) {
                $query->where('products.category_id', $request->input('category_id'));
            }
            if (!empty($request->input('sub_category_id'))) {
                $query->where('products.sub_category_id', $request->input('sub_category_id'));
            }
            if (!empty($request->input('brand_id'))) {
                $query->where('products.brand_id', $request->input('brand_id'));
            }
            if (!empty($request->input('unit_id'))) {
                $query->where('products.unit_id', $request->input('unit_id'));
            }

            $products = $query->select(



                DB::raw("SUM(vld.qty_available) as stock"),
                'sku',
                'products.name as product',
                'products.type',
                'units.short_name as unit',
                'products.enable_stock as enable_stock',
                'products.id as DT_RowId',
                'V.default_purchase_price as unit_price',
                'products.alert_quantity'
            )->groupBy('products.id');
            
            $query->havingRaw('stock <=  alert_quantity');

            return Datatables::of($products)
                ->editColumn('stock', function ($row) {
                    if ($row->enable_stock) {
                        $stock = $row->stock && $row->stock >-1? $row->stock : 0 ;
                        return  '<span class="current_stock display_currency" data-orig-value="' . (float)$stock . '" data-unit="' . $row->unit . '" data-currency_symbol=false > ' . (float)$stock . '</span>' . ' ' . $row->unit ;
                    } else {
                        return 'N/A';
                    }
                })

                ->editColumn('unit_price', function ($row) use ($allowed_selling_price_group) {
                    $html = '';
                    if ($row->type == 'single' && auth()->user()->can('access_default_selling_price')) {
                        $html .= '<span class="display_currency" data-currency_symbol=true >'
                        . $row->unit_price . '</span>';
                    }

                    if ($allowed_selling_price_group) {
                        $html .= ' <button type="button" class="btn btn-primary btn-xs btn-modal no-print" data-container=".view_modal" data-href="' . action('ProductController@viewGroupPrice', [$row->DT_RowId]) .'">' . __('lang_v1.view_group_prices') . '</button>';
                    }

                    return $html;
                })
                ->removeColumn('enable_stock')
                ->removeColumn('unit')
                ->removeColumn('id')
                ->rawColumns(['stock'])
                ->make(true);
        }

        $categories = Category::where('business_id', $business_id)
                            ->where('parent_id', 0)
                            ->pluck('name', 'id');
        $brands = Brands::where('business_id', $business_id)
                            ->pluck('name', 'id');
        $units = Unit::where('business_id', $business_id)
                            ->pluck('short_name', 'id');
        $business_locations = BusinessLocation::forDropdown($business_id, true);

        return view('report.stock_alert_report')
                ->with(compact('categories', 'brands', 'units', 'business_locations'));
    }
    

    /**
     * Shows product stock details
     *
     * @return \Illuminate\Http\Response
     */
    public function getStockDetails(Request $request)
    {
         //Return the details in ajax call
        if ($request->ajax()) {
            $business_id = $request->session()->get('user.business_id');
            $product_id = $request->input('product_id');
            $query = Product::leftjoin('units as u', 'products.unit_id', '=', 'u.id')
                ->join('variations as v', 'products.id', '=', 'v.product_id')
                ->join('product_variations as pv', 'pv.id', '=', 'v.product_variation_id')
                ->leftjoin('variation_location_details as vld', 'v.id', '=', 'vld.variation_id')
                ->where('products.business_id', $business_id)
                ->where('products.id', $product_id);

            $permitted_locations = auth()->user()->permitted_locations();
            $location_filter = '';
            if ($permitted_locations != 'all') {
                $query->whereIn('vld.location_id', $permitted_locations);
                $locations_imploded = implode(', ', $permitted_locations);
                $location_filter .= "AND transactions.location_id IN ($locations_imploded) ";
            }

            if (!empty($request->input('location_id'))) {
                $location_id = $request->input('location_id');

                $query->where('vld.location_id', $location_id);

                $location_filter .= "AND transactions.location_id=$location_id";
            }

            $product_details =  $query->select(
                'products.name as product',
                'u.short_name as unit',
                'pv.name as product_variation',
                'v.name as variation',
                'v.sub_sku as sub_sku',
                'v.default_purchase_price as sell_price_inc_tax',
                DB::raw("SUM(vld.qty_available) as stock"),
                DB::raw("(SELECT SUM(IF(transactions.type='sell', TSL.quantity - TSL.quantity_returned, -1* TPL.quantity) ) FROM transactions 
                        LEFT JOIN transaction_sell_lines AS TSL ON transactions.id=TSL.transaction_id

                        LEFT JOIN purchase_lines AS TPL ON transactions.id=TPL.transaction_id

                        WHERE transactions.status='final' AND transactions.type='sell' $location_filter 
                        AND (TSL.variation_id=v.id OR TPL.variation_id=v.id)) as total_sold"),
                DB::raw("(SELECT SUM(IF(transactions.type='sell_transfer', TSL.quantity, 0) ) FROM transactions 
                        LEFT JOIN transaction_sell_lines AS TSL ON transactions.id=TSL.transaction_id
                        WHERE transactions.status='final' AND transactions.type='sell_transfer' $location_filter 
                        AND (TSL.variation_id=v.id)) as total_transfered"),
                DB::raw("(SELECT SUM(IF(transactions.type='stock_adjustment', SAL.quantity, 0) ) FROM transactions 
                        LEFT JOIN stock_adjustment_lines AS SAL ON transactions.id=SAL.transaction_id
                        WHERE transactions.status='received' AND transactions.type='stock_adjustment' $location_filter 
                        AND (SAL.variation_id=v.id)) as total_adjusted")
                // DB::raw("(SELECT SUM(quantity) FROM transaction_sell_lines LEFT JOIN transactions ON transaction_sell_lines.transaction_id=transactions.id WHERE transactions.status='final' $location_filter AND
                //     transaction_sell_lines.variation_id=v.id) as total_sold")
            )
                        ->groupBy('v.id')
                        ->get();
            //$initial_stock=$product_details->stock+$product_details->total_sold;
            //dd($initial_stock);
            return view('report.stock_details')
                        ->with(compact('product_details'));
        }
    }

    /**
     * Shows tax report of a business
     *
     * @return \Illuminate\Http\Response
     */
    public function getTaxReport(Request $request)
    {
        if (!auth()->user()->can('tax_report.view')) {
            abort(403, 'Unauthorized action.');
        }

        $business_id = $request->session()->get('user.business_id');

        //Return the details in ajax call
        if ($request->ajax()) {
            $start_date = $request->get('start_date');
            $end_date = $request->get('end_date');
            $location_id = $request->get('location_id');

            $input_tax_details = $this->transactionUtil->getInputTax($business_id, $start_date, $end_date, $location_id);

            $input_tax = view('report.partials.tax_details')->with(['tax_details' => $input_tax_details])->render();

            $output_tax_details = $this->transactionUtil->getOutputTax($business_id, $start_date, $end_date, $location_id);

            $output_tax = view('report.partials.tax_details')->with(['tax_details' => $output_tax_details])->render();

            return ['input_tax' => $input_tax,
                    'output_tax' => $output_tax,
                    'tax_diff' => $output_tax_details['total_tax'] - $input_tax_details['total_tax']
                ];
        }

        $business_locations = BusinessLocation::forDropdown($business_id, true);

        return view('report.tax_report')
                    ->with(compact('business_locations'));
    }

    /**
     * Shows trending products
     *
     * @return \Illuminate\Http\Response
     */
    public function getTrendingProducts(Request $request)
    {
        if (!auth()->user()->can('trending_product_report.view')) {
            abort(403, 'Unauthorized action.');
        }
        
        $business_id = $request->session()->get('user.business_id');
        $filters = $request->only(['category', 'sub_category', 'brand', 'unit', 'limit', 'location_id']);

        $date_range = $request->input('date_range');
        
        if (!empty($date_range)) {
            $date_range_array = explode('~', $date_range);
            $filters['start_date'] = $this->transactionUtil->uf_date(trim($date_range_array[0]));
            $filters['end_date'] = $this->transactionUtil->uf_date(trim($date_range_array[1]));
        }

        $products = $this->productUtil->getTrendingProducts($business_id, $filters);

        $values = [];
        $labels = [];
        foreach ($products as $product) {
            $values[] = $product->total_unit_sold;
            $labels[] = $product->product . ' (' . $product->unit . ')';
        }
        
        $chart = Charts::create('bar', 'highcharts')
            ->title(" ")
            ->dimensions(0, 400)
            ->template("material")
            ->values($values)
            ->labels($labels)
            ->elementLabel(__('report.total_unit_sold'));

        $categories = Category::where('business_id', $business_id)
                            ->where('parent_id', 0)
                            ->pluck('name', 'id');
        $brands = Brands::where('business_id', $business_id)
                            ->pluck('name', 'id');
        $units = Unit::where('business_id', $business_id)
                            ->pluck('short_name', 'id');
        $business_locations = BusinessLocation::forDropdown($business_id, true);

        return view('report.trending_products')
                    ->with(compact('chart', 'categories', 'brands', 'units', 'business_locations'));
    }

    /**
     * Shows expense report of a business
     *
     * @return \Illuminate\Http\Response
     */
    public function getExpenseReport(Request $request)
    {
        if (!auth()->user()->can('expense_report.view')) {
            abort(403, 'Unauthorized action.');
        }

        $business_id = $request->session()->get('user.business_id');
        $filters = $request->only(['category', 'location_id']);

        $date_range = $request->input('date_range');
        
        $date_range_array = explode('~', (string) $date_range);
        if (count($date_range_array) == 2) {
            $filters['start_date'] = $this->transactionUtil->uf_date(trim($date_range_array[0]));
            $filters['end_date'] = $this->transactionUtil->uf_date(trim($date_range_array[1]));
        } else {
            $date_range = null;
            $filters['start_date'] = \Carbon::now()->startOfMonth()->format('Y-m-d');
            $filters['end_date'] = \Carbon::now()->endOfMonth()->format('Y-m-d');
        }

        $expenses = $this->transactionUtil->getExpenseReport($business_id, $filters);

        $values = [];
        $labels = [];
        foreach ($expenses as $expense) {
            $values[] = $expense->total_expense;
            $labels[] = !empty($expense->category) ? $expense->category.' : '.number_format($expense->total_expense,2) : __('report.others');
        }
        
        $total_amount = array_sum($values);

        $chart = Charts::create('bar', 'highcharts')
            ->title(__('report.expense_report').' : '.number_format($total_amount, 2))
            ->dimensions(0, 300)
            ->template("material")
            ->values($values)
            ->labels($labels)
            ->elementLabel(__('report.total_expense'));

        $categories = ExpenseCategory::where('business_id', $business_id)
                            ->pluck('name', 'id');
        
        $business_locations = BusinessLocation::forDropdown($business_id, true);

        return view('report.expense_report')
                    ->with(compact('chart', 'categories', 'business_locations', 'total_amount', 'expenses', 'filters', 'date_range'));
    }

    /**
     * Shows stock adjustment report
     *
     * @return \Illuminate\Http\Response
     */
    public function getStockAdjustmentReport(Request $request)
    {

        if (!auth()->user()->can('stock_report.view')) {
            abort(403, 'Unauthorized action.');
        }

        $business_id = $request->session()->get('user.business_id');

        //Return the details in ajax call
        if ($request->ajax()) {
            $query =  Transaction::where('business_id', $business_id)
                            ->where('type', 'stock_adjustment');

            //Check for permitted locations of a user
            $permitted_locations = auth()->user()->permitted_locations();
            if ($permitted_locations != 'all') {
                $query->whereIn('location_id', $permitted_locations);
            }

            $start_date = $request->get('start_date');
            $end_date = $request->get('end_date');
            if (!empty($start_date) && !empty($end_date)) {
                $query->whereBetween(DB::raw('date(transaction_date)'), [$start_date, $end_date]);
            }
            $location_id = $request->get('location_id');
            if (!empty($location_id)) {
                $query->where('location_id', $location_id);
            }

            $stock_adjustment_details = $query->select(
                DB::raw("SUM(final_total) as total_amount"),
                DB::raw("SUM(total_amount_recovered) as total_recovered"),
                DB::raw("SUM(IF(adjustment_type = 'normal', final_total, 0)) as total_normal"),
                DB::raw("SUM(IF(adjustment_type = 'abnormal', final_total, 0)) as total_abnormal")
            )->first();
            return $stock_adjustment_details;
        }
        $business_locations = BusinessLocation::forDropdown($business_id, true);

        return view('report.stock_adjustment_report')
                    ->with(compact('business_locations'));
    }

    /**
     * Shows register report of a business
     *
     * @return \Illuminate\Http\Response
     */
    public function getRegisterReport(Request $request)
    {
        if (!auth()->user()->can('register_report.view')) {
            abort(403, 'Unauthorized action.');
        }
        $business_id = $request->session()->get('user.business_id');

        //Return the details in ajax call
        if ($request->ajax()) {
            $registers = CashRegister::join(
                'users as u',
                'u.id',
                '=',
                'cash_registers.user_id'
            )
            ->where('cash_registers.business_id', $business_id)
            ->select(
                'cash_registers.*',
                DB::raw("CONCAT(COALESCE(surname, ''), ' ', COALESCE(first_name, ''), ' ', COALESCE(last_name, ''), '<br>', COALESCE(email, '')) as user_name")
            )->orderby('closed_at','desc');

            if (!empty($request->input('user_id'))) {
                $registers->where('cash_registers.user_id', $request->input('user_id'));
            }
            if (!empty($request->input('status'))) {
                $registers->where('cash_registers.status', $request->input('status'));
            }
            return Datatables::of($registers)
                ->editColumn('total_card_slips', function ($row) {
                    if ($row->status == 'close') {
                        return $row->total_card_slips;
                    } else {
                        return '';
                    }
                })
                ->editColumn('total_cheques', function ($row) {
                    if ($row->status == 'close') {
                        return $row->total_cheques;
                    } else {
                        return '';
                    }
                })
                ->editColumn('closed_at', function ($row) {
                    if ($row->status == 'close') {
                        return $this->productUtil->format_date($row->closed_at, true);
                    } else {
                        return '';
                    }
                })
                ->editColumn('created_at', function ($row) {
                     return $this->productUtil->format_date($row->created_at, true);
                })
                ->editColumn('closing_amount', function ($row) {
                    if ($row->status == 'close') {
                        return '<span class="display_currency" data-currency_symbol="true">' .
                        $row->closing_amount . '</span>';
                    } else {
                        return '';
                    }
                })
                ->addColumn('action', '<button type="button" data-href="{{action(\'CashRegisterController@show\', [$id])}}" class="btn btn-xs btn-info btn-modal" 
                    data-container=".view_register"><i class="fa fa-external-link" aria-hidden="true"></i> @lang("messages.view")</button>')
                ->filterColumn('user_name', function ($query, $keyword) {
                    $query->whereRaw("CONCAT(COALESCE(surname, ''), ' ', COALESCE(first_name, ''), ' ', COALESCE(last_name, ''), '<br>', COALESCE(email, '')) like ?", ["%{$keyword}%"]);
                })
                ->rawColumns(['action', 'user_name', 'closing_amount'])
                ->make(true);
        }

        $users = User::forDropdown($business_id, false);

        return view('report.register_report')
                    ->with(compact('users'));
    }

    /**
     * Shows sales representative report
     *
     * @return \Illuminate\Http\Response
     */
    public function getSalesRepresentativeReport(Request $request)
    {

        if (!auth()->user()->can('sales_representative.view')) {
            abort(403, 'Unauthorized action.');
        }

        $business_id = $request->session()->get('user.business_id');

        $users = User::allUsersDropdown($business_id, false);
        $business_locations = BusinessLocation::forDropdown($business_id, true);

        return view('report.sales_representative')
                ->with(compact('users', 'business_locations'));
    }

    /**
     * Shows sales representative total expense
     *
     * @return json
     */
    public function getSalesRepresentativeTotalExpense(Request $request)
    {

        if (!auth()->user()->can('sales_representative.view')) {
            abort(403, 'Unauthorized action.');
        }

        if ($request->ajax()) {
            $business_id = $request->session()->get('user.business_id');

            $filters = $request->only(['expense_for', 'location_id', 'start_date', 'end_date']);

            $total_expense = $this->transactionUtil->getExpenseReport($business_id, $filters, 'total');

            return $total_expense;
        }
    }

    /**
     * Shows sales representative total sales
     *
     * @return json
     */
    public function getSalesRepresentativeTotalSell(Request $request)
    {
        if (!auth()->user()->can('sales_representative.view')) {
            abort(403, 'Unauthorized action.');
        }

        $business_id = $request->session()->get('user.business_id');

        //Return the details in ajax call
        if ($request->ajax()) {
            $start_date = $request->get('start_date');
            $end_date = $request->get('end_date');

            $location_id = $request->get('location_id');
            $created_by = $request->get('created_by');

            $sell_details = $this->transactionUtil->getSellTotals($business_id, $start_date, $end_date, $location_id, $created_by);

            return ['total_sell_exc_tax' => $sell_details['total_sell_exc_tax']];
        }
    }

    /**
     * Shows sales representative total commission
     *
     * @return json
     */
    public function getSalesRepresentativeTotalCommission(Request $request)
    {
        if (!auth()->user()->can('sales_representative.view')) {
            abort(403, 'Unauthorized action.');
        }

        $business_id = $request->session()->get('user.business_id');

        //Return the details in ajax call
        if ($request->ajax()) {
            $start_date = $request->get('start_date');
            $end_date = $request->get('end_date');

            $location_id = $request->get('location_id');
            $commission_agent = $request->get('commission_agent');

            $sell_details = $this->transactionUtil->getTotalSellCommission($business_id, $start_date, $end_date, $location_id, $commission_agent);

            //Get Commision
            $commission_percentage = User::find($commission_agent)->cmmsn_percent;
            $total_commission = $commission_percentage * $sell_details['total_sales_with_commission'] / 100;

            return ['total_sales_with_commission' =>
                        $sell_details['total_sales_with_commission'],
                    'total_commission' => $total_commission,
                    'commission_percentage' => $commission_percentage
                ];
        }
    }

    /**
     * Shows product stock expiry report
     *
     * @return \Illuminate\Http\Response
     */
    public function getStockExpiryReport(Request $request)
    {
        if (!auth()->user()->can('stock_report.view')) {
            abort(403, 'Unauthorized action.');
        }

        $business_id = $request->session()->get('user.business_id');

        //Return the details in ajax call
        if ($request->ajax()) {
            $query = PurchaseLine::leftjoin(
                'transactions as t',
                'purchase_lines.transaction_id',
                '=',
                't.id'
            )
                            ->leftjoin(
                                'products as p',
                                'purchase_lines.product_id',
                                '=',
                                'p.id'
                            )
                            ->leftjoin(
                                'variations as v',
                                'purchase_lines.variation_id',
                                '=',
                                'v.id'
                            )
                            ->leftjoin(
                                'product_variations as pv',
                                'v.product_variation_id',
                                '=',
                                'pv.id'
                            )
                            ->leftjoin('business_locations as l', 't.location_id', '=', 'l.id')
                            ->leftjoin('units as u', 'p.unit_id', '=', 'u.id')
                            ->where('t.business_id', $business_id)
                            //->whereNotNull('p.expiry_period')
                            //->whereNotNull('p.expiry_period_type')
                            ->whereNotNull('exp_date')
                            ->where('p.enable_stock', 1)
                            ->whereRaw('purchase_lines.quantity > purchase_lines.quantity_sold + quantity_adjusted + quantity_returned');
                            
            $permitted_locations = auth()->user()->permitted_locations();

            if ($permitted_locations != 'all') {
                $query->whereIn('t.location_id', $permitted_locations);
            }

            if (!empty($request->input('location_id'))) {
                $location_id = $request->input('location_id');
                $query->where('t.location_id', $location_id);
            }

            if (!empty($request->input('category_id'))) {
                $query->where('p.category_id', $request->input('category_id'));
            }
            if (!empty($request->input('sub_category_id'))) {
                $query->where('p.sub_category_id', $request->input('sub_category_id'));
            }
            if (!empty($request->input('brand_id'))) {
                $query->where('p.brand_id', $request->input('brand_id'));
            }
            if (!empty($request->input('unit_id'))) {
                $query->where('p.unit_id', $request->input('unit_id'));
            }
            if (!empty($request->input('exp_date_filter'))) {
                $query->whereDate('exp_date', '<=', $request->input('exp_date_filter'));
            }

            $report = $query->select(
                'p.name as product',
                'p.sku',
                'p.type as product_type',
                'v.name as variation',
                'pv.name as product_variation',
                'l.name as location',
                'mfg_date',
                'exp_date',
                'u.short_name as unit',
                DB::raw("SUM(COALESCE(quantity, 0) - COALESCE(quantity_sold, 0) - COALESCE(quantity_adjusted, 0) - COALESCE(quantity_returned, 0)) as stock_left"),
                't.ref_no',
                't.id as transaction_id',
                'purchase_lines.id as purchase_line_id',
                'purchase_lines.lot_number'
            )
                                    ->groupBy('purchase_lines.id');

            return Datatables::of($report)
                ->editColumn('name', function ($row) {
                    if ($row->product_type == 'variable') {
                        return $row->product . ' - ' .
                        $row->product_variation . ' - ' . $row->variation;
                    } else {
                        return $row->product;
                    }
                })
                ->editColumn('mfg_date', function ($row) {
                    if (!empty($row->mfg_date)) {
                        return $this->productUtil->format_date($row->mfg_date);
                    } else {
                        return '--';
                    }
                })
                ->editColumn('exp_date', function ($row) {
                    if (!empty($row->exp_date)) {
                        $carbon_exp = \Carbon::createFromFormat('Y-m-d', $row->exp_date);
                        $carbon_now = \Carbon::now();
                        if ($carbon_now->diffInDays($carbon_exp, false) >= 0) {
                            return $this->productUtil->format_date($row->exp_date) . '<br><small>( <span class="time-to-now">' . $row->exp_date . '</span> )</small>';
                        } else {
                            return $this->productUtil->format_date($row->exp_date) . ' &nbsp; <span class="label label-danger">' . __('report.expired') . '</span><br><small>( <span class="time-from-now">' . $row->exp_date . '</span> )</small>';
                        }
                    } else {
                        return '--';
                    }
                })
                ->editColumn('ref_no', function ($row) {
                    return '<button type="button" data-href="' . action('PurchaseController@show', [$row->transaction_id])
                            . '" class="btn btn-link btn-modal" data-container=".view_modal"  >' . $row->ref_no . '</button>';
                })
                ->editColumn('stock_left', function ($row) {
                    return '<span class="display_currency stock_left" data-currency_symbol=false data-orig-value="' . $row->stock_left . '" data-unit="' . $row->unit . '" >' . $row->stock_left . '</span> ' . $row->unit;
                })
                ->addColumn('edit', function ($row) {
                    $html =  '<button type="button" class="btn btn-primary btn-xs stock_expiry_edit_btn" data-transaction_id="' . $row->transaction_id . '" data-purchase_line_id="' . $row->purchase_line_id . '"> <i class="fa fa-edit"></i> ' . __("messages.edit") .
                    '</button>';

                    if (!empty($row->exp_date)) {
                        $carbon_exp = \Carbon::createFromFormat('Y-m-d', $row->exp_date);
                        $carbon_now = \Carbon::now();
                        if ($carbon_now->diffInDays($carbon_exp, false) < 0) {
                             $html .=  ' <button type="button" class="btn btn-warning btn-xs remove_from_stock_btn" data-href="' . action('StockAdjustmentController@removeExpiredStock', [$row->purchase_line_id]) . '"> <i class="fa fa-trash"></i> ' . __("lang_v1.remove_from_stock") .
                            '</button>';
                        }
                    }

                    return $html;
                })
                ->rawColumns(['exp_date', 'ref_no', 'edit', 'stock_left'])
                ->make(true);
        }

        $categories = Category::where('business_id', $business_id)
                            ->where('parent_id', 0)
                            ->pluck('name', 'id');
        $brands = Brands::where('business_id', $business_id)
                            ->pluck('name', 'id');
        $units = Unit::where('business_id', $business_id)
                            ->pluck('short_name', 'id');
        $business_locations = BusinessLocation::forDropdown($business_id, true);
        $view_stock_filter = [
            \Carbon::now()->subDay()->format('Y-m-d') => __('report.expired'),
            \Carbon::now()->addWeek()->format('Y-m-d') => __('report.expiring_in_1_week'),
            \Carbon::now()->addDays(15)->format('Y-m-d') => __('report.expiring_in_15_days'),
            \Carbon::now()->addMonth()->format('Y-m-d') => __('report.expiring_in_1_month'),
            \Carbon::now()->addMonths(3)->format('Y-m-d') => __('report.expiring_in_3_months'),
            \Carbon::now()->addMonths(6)->format('Y-m-d') => __('report.expiring_in_6_months'),
            \Carbon::now()->addYear()->format('Y-m-d') => __('report.expiring_in_1_year')
        ];

        return view('report.stock_expiry_report')
                ->with(compact('categories', 'brands', 'units', 'business_locations', 'view_stock_filter'));
    }

    /**
     * Shows product stock expiry report
     *
     * @return \Illuminate\Http\Response
     */
    public function getStockExpiryReportEditModal(Request $request, $purchase_line_id)
    {

        if (!auth()->user()->can('stock_report.view')) {
            abort(403, 'Unauthorized action.');
        }

        $business_id = $request->session()->get('user.business_id');

        //Return the details in ajax call
        if ($request->ajax()) {
            $purchase_line = PurchaseLine::join(
                'transactions as t',
                'purchase_lines.transaction_id',
                '=',
                't.id'
            )
                                ->join(
                                    'products as p',
                                    'purchase_lines.product_id',
                                    '=',
                                    'p.id'
                                )
                                ->where('purchase_lines.id', $purchase_line_id)
                                ->where('t.business_id', $business_id)
                                ->select(['purchase_lines.*', 'p.name', 't.ref_no'])
                                ->first();

            if (!empty($purchase_line)) {
                if (!empty($purchase_line->exp_date)) {
                    $purchase_line->exp_date = date('m/d/Y', strtotime($purchase_line->exp_date));
                }
            }

            return view('report.partials.stock_expiry_edit_modal')
                ->with(compact('purchase_line'));
        }
    }

    /**
     * Update product stock expiry report
     *
     * @return \Illuminate\Http\Response
     */
    public function updateStockExpiryReport(Request $request)
    {

        if (!auth()->user()->can('stock_report.view')) {
            abort(403, 'Unauthorized action.');
        }

        try {
            $business_id = $request->session()->get('user.business_id');

            //Return the details in ajax call
            if ($request->ajax()) {
                DB::beginTransaction();

                $input = $request->only(['purchase_line_id', 'exp_date']);

                $purchase_line = PurchaseLine::join(
                    'transactions as t',
                    'purchase_lines.transaction_id',
                    '=',
                    't.id'
                )
                                    ->join(
                                        'products as p',
                                        'purchase_lines.product_id',
                                        '=',
                                        'p.id'
                                    )
                                    ->where('purchase_lines.id', $input['purchase_line_id'])
                                    ->where('t.business_id', $business_id)
                                    ->select(['purchase_lines.*', 'p.name', 't.ref_no'])
                                    ->first();

                if (!empty($purchase_line) && !empty($input['exp_date'])) {
                    $purchase_line->exp_date = $this->productUtil->uf_date($input['exp_date']);
                    $purchase_line->save();
                }

                DB::commit();

                $output = ['success' => 1,
                            'msg' => __('lang_v1.updated_succesfully')
                        ];
            }
        } catch (\Exception $e) {
            DB::rollBack();
            \Log::emergency("File:" . $e->getFile(). "Line:" . $e->getLine(). "Message:" . $e->getMessage());
            
            $output = ['success' => 0,
                            'msg' => __('messages.something_went_wrong')
                        ];
        }

        return $output;
    }

    /**
     * Shows product stock expiry report
     *
     * @return \Illuminate\Http\Response
     */
    public function getCustomerGroup(Request $request)
    {
        if (!auth()->user()->can('contacts_report.view')) {
            abort(403, 'Unauthorized action.');
        }

        $business_id = $request->session()->get('user.business_id');

        if ($request->ajax()) {
            $query = Transaction::leftjoin('customer_groups AS CG', 'transactions.customer_group_id', '=', 'CG.id')
                        ->where('transactions.business_id', $business_id)
                        ->where('transactions.type', 'sell')
                        ->where('transactions.status', 'final')
                        ->groupBy('transactions.customer_group_id')
                        ->select(DB::raw("SUM(final_total) as total_sell"), 'CG.name');

            $group_id = $request->get('customer_group_id', null);
            if (!empty($group_id)) {
                $query->where('transactions.customer_group_id', $group_id);
            }

            $permitted_locations = auth()->user()->permitted_locations();

            if ($permitted_locations != 'all') {
                $query->whereIn('transactions.location_id', $permitted_locations);
            }

            $location_id = $request->get('location_id', null);
            if (!empty($location_id)) {
                $query->where('transactions.location_id', $location_id);
            }

            $start_date = $request->get('start_date');
            $end_date = $request->get('end_date');
            
            if (!empty($start_date) && !empty($end_date)) {
                $query->whereBetween(DB::raw('date(transaction_date)'), [$start_date, $end_date]);
            }
            

            return Datatables::of($query)
                ->editColumn('total_sell', function ($row) {
                    return '<span class="display_currency" data-currency_symbol = true>' . $row->total_sell . '</span>';
                })
                ->rawColumns(['total_sell'])
                ->make(true);
        }

        $customer_group = CustomerGroup::forDropdown($business_id, false, true);
        $business_locations = BusinessLocation::forDropdown($business_id, true);

        return view('report.customer_group')
            ->with(compact('customer_group', 'business_locations'));
    }

    /**
     * Shows product purchase report
     *
     * @return \Illuminate\Http\Response
     */
    public function getproductPurchaseReport(Request $request)
    {

        if (!auth()->user()->can('purchase_n_sell_report.view')) {
            abort(403, 'Unauthorized action.');
        }

        $business_id = $request->session()->get('user.business_id');
        if ($request->ajax()) {
            $variation_id = $request->get('variation_id', null);
            $query = PurchaseLine::join(
                'transactions as t',
                'purchase_lines.transaction_id',
                '=',
                't.id'
            )->join('variations as v',
                    'purchase_lines.variation_id',
                    '=',
                    'v.id'
                )
                ->join('product_variations as pv', 'v.product_variation_id', '=', 'pv.id')
                ->join('contacts as c', 't.contact_id', '=', 'c.id')
                ->join('products as p', 'pv.product_id', '=', 'p.id')
                ->leftjoin('units as u', 'p.unit_id', '=', 'u.id')
                ->where('t.business_id', $business_id)
                ->where('t.type', 'purchase')
                ->select(
                    'p.name as product_name',
                    'p.type as product_type',
                    'pv.name as product_variation',
                    'v.name as variation_name',
                    'c.name as supplier',
                    't.id as transaction_id',
                    't.ref_no',
                    't.transaction_date as transaction_date',
                    'purchase_lines.purchase_price_inc_tax as unit_purchase_price',
                    'purchase_lines.quantity as purchase_qty',
                    'u.short_name as unit',
                    DB::raw('purchase_lines.quantity * purchase_lines.purchase_price_inc_tax as subtotal')
                )->groupBy('purchase_lines.id');
            if (!empty($variation_id)) {
                $query->where('purchase_lines.variation_id', $variation_id);
            }
            $start_date = $request->get('start_date');
            $end_date = $request->get('end_date');
            if (!empty($start_date) && !empty($end_date)) {
                $query->whereBetween(DB::raw('date(transaction_date)'), [$start_date, $end_date]);
            }

            $location_id = $request->get('location_id', null);
            if (!empty($location_id)) {
                $query->where('t.location_id', $location_id);
            }

            $supplier_id = $request->get('supplier_id', null);
            if (!empty($supplier_id)) {
                $query->where('t.contact_id', $supplier_id);
            }
            $category_id = $request->get('category_id', null);
            //dd($category_id);
            if (!empty($category_id)) {
                $query->where('p.category_id', $category_id);
            }
            $sub_category_id = $request->get('sub_category_id', null);
            if (!empty($sub_category_id)) {
                $query->where('p.sub_category_id', $sub_category_id);
            }
            $brand_id = $request->get('brand_id', null);
            if (!empty($brand_id)) {
                $query->where('p.brand_id', $brand_id);
            }
            return Datatables::of($query)
                ->editColumn('product_name', function ($row) {
                    $product_name = $row->product_name;
                    if ($row->product_type == 'variable') {
                        $product_name .= ' - ' . $row->product_variation . ' - ' . $row->variation_name;
                    }
                    return $product_name;
                })
                 ->editColumn('ref_no', function ($row) {
                    return '<a data-href="' . action('PurchaseController@show', [$row->transaction_id])
                            . '" href="#" data-container=".view_modal" class="btn-modal">' . $row->ref_no . '</a>';
                 })
                 ->editColumn('purchase_qty', function ($row) {
                    return '<span class="display_currency purchase_qty" data-currency_symbol=false data-orig-value="' . (float)$row->purchase_qty . '" data-unit="' . $row->unit . '" >' . (float) $row->purchase_qty . '</span> ' . $row->unit;
                 })
                 ->editColumn('subtotal', function ($row) {
                    return '<span class="display_currency row_subtotal" data-currency_symbol=true data-orig-value="' . $row->subtotal . '">' . $row->subtotal . '</span>';
                 })
                ->editColumn('transaction_date', '{{@format_date($transaction_date)}}')
                ->editColumn('unit_purchase_price', function ($row) {
                    return '<span class="display_currency" data-currency_symbol = true>' . $row->unit_purchase_price . '</span>';
                })
                ->rawColumns(['ref_no', 'unit_purchase_price', 'subtotal', 'purchase_qty'])
                ->make(true);
        }
        $business_locations = BusinessLocation::forDropdown($business_id);
        $suppliers = Contact::suppliersDropdown($business_id);
        $categories = Category::where('business_id', $business_id)
        ->where('parent_id', 0)
        ->pluck('name', 'id');
        $brands = Brands::where('business_id', $business_id)
        ->pluck('name', 'id');
        return view('report.product_purchase_report')
            ->with(compact('business_locations', 'suppliers','categories','brands'));
    }

    /**
     * Shows product purchase report
     *
     * @return \Illuminate\Http\Response
     */
    public function getproductSellReport(Request $request)
    {

        if (!auth()->user()->can('purchase_n_sell_report.view')) {
            abort(403, 'Unauthorized action.');
        }

        $business_id = $request->session()->get('user.business_id');
        if ($request->ajax()) {
            $variation_id = $request->get('variation_id', null);
            $query = TransactionSellLine::join(
                'transactions as t',
                'transaction_sell_lines.transaction_id',
                '=',
                't.id'
            )
                ->join(
                    'variations as v',
                    'transaction_sell_lines.variation_id',
                    '=',
                    'v.id'
                )
                ->join('product_variations as pv', 'v.product_variation_id', '=', 'pv.id')
                ->join('contacts as c', 't.contact_id', '=', 'c.id')
                ->join('products as p', 'pv.product_id', '=', 'p.id')
                ->leftjoin('units as u', 'p.unit_id', '=', 'u.id')
                ->where('t.business_id', $business_id)
                ->where('t.type', 'sell')
                ->select(
                    'p.name as product_name',
                    'p.type as product_type',
                    'pv.name as product_variation',
                    'v.name as variation_name',
                    'c.name as customer',
                    't.id as transaction_id',
                    't.invoice_no',
                    'v.default_purchase_price',
                    't.transaction_date as transaction_date',
                    'transaction_sell_lines.unit_price_inc_tax as unit_sale_price',
                    'transaction_sell_lines.quantity as sell_qty',
                    'u.short_name as unit',
                    DB::raw('transaction_sell_lines.quantity * transaction_sell_lines.unit_price_inc_tax as subtotal')
                )
                ->groupBy('transaction_sell_lines.id');

            if (!empty($variation_id)) {
                $query->where('transaction_sell_lines.variation_id', $variation_id);
            }
            $start_date = $request->get('start_date');
            $end_date = $request->get('end_date');
            if (!empty($start_date) && !empty($end_date)) {
                $query->whereBetween(DB::raw('date(transaction_date)'), [$start_date, $end_date]);
            }

            $location_id = $request->get('location_id', null);
            if (!empty($location_id)) {
                $query->where('t.location_id', $location_id);
            }

            $customer_id = $request->get('customer_id', null);
            if (!empty($customer_id)) {
                $query->where('t.contact_id', $customer_id);
            }
            $category_id = $request->get('category_id', null);
            //dd($category_id);
            if (!empty($category_id)) {
                $query->where('p.category_id', $category_id);
            }
            $sub_category_id = $request->get('sub_category_id', null);
            if (!empty($sub_category_id)) {
                $query->where('p.sub_category_id', $sub_category_id);
            }
            $brand_id = $request->get('brand_id', null);
            if (!empty($brand_id)) {
                $query->where('p.brand_id', $brand_id);
            }
            return Datatables::of($query)
                ->editColumn('product_name', function ($row) {
                    $product_name = $row->product_name;
                    if ($row->product_type == 'variable') {
                        $product_name .= ' - ' . $row->product_variation . ' - ' . $row->variation_name;
                    }

                    return $product_name;
                })
                 ->editColumn('invoice_no', function ($row) {
                    return '<a data-href="' . action('SellController@show', [$row->transaction_id])
                            . '" href="#" data-container=".view_modal" class="btn-modal">' . $row->invoice_no . '</a>';
                 })
                ->editColumn('transaction_date', '{{@format_date($transaction_date)}}')
                ->editColumn('unit_sale_price', function ($row) {
                    return '<span class="display_currency" data-currency_symbol = true>' . $row->unit_sale_price . '</span>';
                })
                ->editColumn('sell_qty', function ($row) {
                    return '<span class="display_currency sell_qty" data-currency_symbol=false data-orig-value="' . (float)$row->sell_qty . '" data-unit="' . $row->unit . '" >' . (float) $row->sell_qty . '</span> ' .$row->unit;
                })
                 ->editColumn('subtotal', function ($row) {
                    return '<span class="display_currency row_subtotal" data-currency_symbol = true data-orig-value="' . $row->subtotal . '">' . $row->subtotal . '</span>';
                 })
                ->rawColumns(['invoice_no', 'unit_sale_price', 'subtotal', 'sell_qty'])
                ->make(true);
        }

        $business_locations = BusinessLocation::forDropdown($business_id);
        $customers = Contact::customersDropdown($business_id);
        $categories = Category::where('business_id', $business_id)
        ->where('parent_id', 0)
        ->pluck('name', 'id');
        $brands = Brands::where('business_id', $business_id)
        ->pluck('name', 'id');
        return view('report.product_sell_report')
            ->with(compact('business_locations', 'customers','categories','brands'));
    }

    /**
     * Shows product lot report
     *
     * @return \Illuminate\Http\Response
     */
    public function getLotReport(Request $request)
    {
        if (!auth()->user()->can('stock_report.view')) {
            abort(403, 'Unauthorized action.');
        }

        $business_id = $request->session()->get('user.business_id');

         //Return the details in ajax call
        if ($request->ajax()) {
            $query = Product::where('products.business_id', $business_id)
                    ->leftjoin('units', 'products.unit_id', '=', 'units.id')
                    ->join('variations as v', 'products.id', '=', 'v.product_id')
                    ->join('purchase_lines as pl', 'v.id', '=', 'pl.variation_id')
                    ->leftjoin(
                        'transaction_sell_lines_purchase_lines as tspl',
                        'pl.id',
                        '=',
                        'tspl.purchase_line_id'
                    )
                    ->join('transactions as t', 'pl.transaction_id', '=', 't.id');

            $permitted_locations = auth()->user()->permitted_locations();
            $location_filter = 'WHERE ';

            if ($permitted_locations != 'all') {
                $query->whereIn('t.location_id', $permitted_locations);

                $locations_imploded = implode(', ', $permitted_locations);
                $location_filter = " LEFT JOIN transactions as t2 on pls.transaction_id=t2.id WHERE t2.location_id IN ($locations_imploded) AND ";
            }

            if (!empty($request->input('location_id'))) {
                $location_id = $request->input('location_id');
                $query->where('t.location_id', $location_id);

                $location_filter = "LEFT JOIN transactions as t2 on pls.transaction_id=t2.id WHERE t2.location_id=$location_id AND ";
            }

            if (!empty($request->input('category_id'))) {
                $query->where('products.category_id', $request->input('category_id'));
            }

            if (!empty($request->input('sub_category_id'))) {
                $query->where('products.sub_category_id', $request->input('sub_category_id'));
            }

            if (!empty($request->input('brand_id'))) {
                $query->where('products.brand_id', $request->input('brand_id'));
            }

            if (!empty($request->input('unit_id'))) {
                $query->where('products.unit_id', $request->input('unit_id'));
            }

            $products = $query->select(
                'products.name as product',
                'v.name as variation_name',
                'sub_sku',
                'pl.lot_number',
                'pl.exp_date as exp_date',
                DB::raw(" (SUM(COALESCE(pl.quantity, 0)) - SUM(COALESCE(tspl.quantity, 0))) as stock"),

                DB::raw("COALESCE(SUM(IF(tspl.sell_line_id IS NULL, 0, tspl.quantity ) ), 0) as total_sold"),
                'products.type',
                'units.short_name as unit'
            )
            ->whereNotNull('pl.lot_number')
            ->groupBy('v.id')
            ->groupBy('pl.lot_number');
            
            return Datatables::of($products)
                ->editColumn('stock', function ($row) {
                    $stock = $row->stock ? $row->stock : 0 ;
                    return '<span class="display_currency total_stock" data-currency_symbol=false data-orig-value="' . (float)$stock . '" data-unit="' . $row->unit . '" >' . (float)$stock . '</span> ' . $row->unit;
                })
                ->editColumn('product', function ($row) {
                    if ($row->variation_name != 'DUMMY') {
                        return $row->product . ' (' . $row->variation_name . ')';
                    } else {
                        return $row->product;
                    }
                })
                ->editColumn('total_sold', function ($row) {
                    if ($row->total_sold) {
                        return '<span class="display_currency total_sold" data-currency_symbol=false data-orig-value="' . (float)$row->total_sold . '" data-unit="' . $row->unit . '" >' . (float)$row->total_sold . '</span> ' . $row->unit;
                    } else {
                        return '0' . ' ' . $row->unit;
                    }
                })
                ->editColumn('exp_date', function ($row) {
                    if (!empty($row->exp_date)) {
                        $carbon_exp = \Carbon::createFromFormat('Y-m-d', $row->exp_date);
                        $carbon_now = \Carbon::now();
                        if ($carbon_now->diffInDays($carbon_exp, false) >= 0) {
                            return $this->productUtil->format_date($row->exp_date) . '<br><small>( <span class="time-to-now">' . $row->exp_date . '</span> )</small>';
                        } else {
                            return $this->productUtil->format_date($row->exp_date) . ' &nbsp; <span class="label label-danger">' . __('report.expired') . '</span><br><small>( <span class="time-from-now">' . $row->exp_date . '</span> )</small>';
                        }
                    } else {
                        return '--';
                    }
                })
                ->removeColumn('unit')
                ->removeColumn('id')
                ->removeColumn('variation_name')
                ->rawColumns(['exp_date', 'stock', 'total_sold'])
                ->make(true);
        }

        $categories = Category::where('business_id', $business_id)
                            ->where('parent_id', 0)
                            ->pluck('name', 'id');
        $brands = Brands::where('business_id', $business_id)
                            ->pluck('name', 'id');
        $units = Unit::where('business_id', $business_id)
                            ->pluck('short_name', 'id');
        $business_locations = BusinessLocation::forDropdown($business_id, true);

        return view('report.lot_report')
            ->with(compact('categories', 'brands', 'units', 'business_locations'));
    }

    /**
     * Shows purchase payment report
     *
     * @return \Illuminate\Http\Response
     */
     
    public function purchasePaymentReport(Request $request)
    {

        if (!auth()->user()->can('purchase_n_sell_report.view')) {
            abort(403, 'Unauthorized action.');
        }

        $business_id = $request->session()->get('user.business_id');
        if ($request->ajax()) {
            $supplier_id = $request->get('supplier_id', null);

            $query = TransactionPayment::leftjoin('transactions as t', function ($join) use ($business_id) {
                    $join->on('transaction_payments.transaction_id', '=', 't.id')
                    ->where('t.business_id', $business_id)
                    ->where('t.type', 'purchase');
                })
                ->join('contacts as c', 't.contact_id', '=', 'c.id')
                ->where('transaction_payments.business_id', $business_id)
                              
                ->select('transaction_payments.amount',
                    'method',
                    'paid_on',
                    'c.name as supplier',
                    'transaction_payments.payment_ref_no',
                    't.ref_no',
                    't.id as transaction_id',
                    'cheque_number',
                    'card_transaction_number',
                    'bank_account_number',
                    'transaction_no',
                    'transaction_payments.id as DT_RowId'
                )
                ->groupBy('transaction_payments.id');

            $start_date = $request->get('start_date');
            $end_date = $request->get('end_date');
            if (!empty($start_date) && !empty($end_date)) {
                $query->whereBetween(DB::raw('date(paid_on)'), [$start_date, $end_date]);
            }
            

            $permitted_locations = auth()->user()->permitted_locations();

            if ($permitted_locations != 'all') {
                $query->whereIn('t.location_id', $permitted_locations);
            }

            $location_id = $request->get('location_id', null);
            if (!empty($location_id)) {
                $query->where('t.location_id', $location_id);
            }
            
            $supplier_id = $request->get('supplier_id', null);
            if (!empty($supplier_id)) {
                $query->where('t.contact_id', $supplier_id);
            }

            
            return Datatables::of($query)
                 ->editColumn('ref_no', function ($row) {
                    if (!empty($row->ref_no)) {
                        return '<a data-href="' . action('PurchaseController@show', [$row->transaction_id])
                            . '" href="#" data-container=".view_modal" class="btn-modal">' . $row->ref_no . '</a>';
                    } else {
                        return '';
                    }
                 })
                ->editColumn('paid_on', '{{@format_date($paid_on)}}')
                ->editColumn('method', function ($row) {
                    $method = __('lang_v1.' . $row->method);
                    if ($row->method == 'cheque') {
                        $method .= '<br>(' . __('lang_v1.cheque_no') . ': ' . $row->cheque_number . ')';
                    } elseif ($row->method == 'card') {
                        $method .= '<br>(' . __('lang_v1.card_transaction_no') . ': ' . $row->card_transaction_number . ')';
                    } elseif ($row->method == 'bank_transfer') {
                        $method .= '<br>(' . __('lang_v1.bank_account_no') . ': ' . $row->bank_account_number . ')';
                    } elseif ($row->method == 'custom_pay_1') {
                        $method = __('lang_v1.custom_payment_1') . '<br>(' . __('lang_v1.transaction_no') . ': ' . $row->transaction_no . ')';
                    } elseif ($row->method == 'custom_pay_2') {
                        $method = __('lang_v1.custom_payment_2') . '<br>(' . __('lang_v1.transaction_no') . ': ' . $row->transaction_no . ')';
                    } elseif ($row->method == 'custom_pay_3') {
                        $method = __('lang_v1.custom_payment_3') . '<br>(' . __('lang_v1.transaction_no') . ': ' . $row->transaction_no . ')';
                    }
                    return $method;
                })
                ->editColumn('amount', function ($row) {
                    return '<span class="display_currency paid-amount" data-currency_symbol = true data-orig-value="' . $row->amount . '">' . $row->amount . '</span>';
                })
                ->addColumn('action', '<button type="button" class="btn btn-primary btn-xs view_payment" data-href="{{ action("TransactionPaymentController@viewPayment", [$DT_RowId]) }}">@lang("messages.view")
                    </button>')
                ->rawColumns(['ref_no', 'amount', 'method', 'action'])
                ->make(true);
        }
        $business_locations = BusinessLocation::forDropdown($business_id);
        $suppliers = Contact::suppliersDropdown($business_id, false);

        return view('report.purchase_payment_report')
            ->with(compact('business_locations', 'suppliers'));
    }

    /**
     * Shows sell payment report
     *
     * @return \Illuminate\Http\Response
     */
    public function sellPaymentReport(Request $request)
    {

        if (!auth()->user()->can('purchase_n_sell_report.view')) {
            abort(403, 'Unauthorized action.');
        }

        $business_id = $request->session()->get('user.business_id');
        if ($request->ajax()) {
            $customer_id = $request->get('supplier_id', null);
            
            $query = TransactionPayment::join('transactions as t', 't.id','transaction_payments.transaction_id')
                ->leftjoin('contacts as c', 't.contact_id', '=', 'c.id')
                ->where('t.type', 'sell')
                ->select('transaction_payments.amount',
                    'method',
                    'paid_on',
                    'transaction_payments.payment_ref_no',
                    'c.name as customer',
                    't.invoice_no',
                    't.id as transaction_id',
                    'cheque_number',
                    'card_transaction_number',
                    'bank_account_number',
                    'transaction_payments.id as DT_RowId'
                )->orderBy('transaction_payments.paid_on','desc');

            
            $start_date = $request->get('start_date');
            $end_date = $request->get('end_date');
            if (!empty($start_date) && !empty($end_date)) {
                $query->whereBetween(DB::raw('date(paid_on)'), [$start_date, $end_date]);
            }
            

            $location_id = $request->get('location_id', null);
            if (!empty($location_id)) {
                $query->where('t.location_id', $location_id);
            }
            
            return Datatables::of($query)
                 ->editColumn('invoice_no', function ($row) {
                    if (!empty($row->transaction_id)) {
                        return '<a data-href="' . action('SellController@show', [$row->transaction_id])
                            . '" href="#" data-container=".view_modal" class="btn-modal">' . $row->invoice_no . '</a>';
                    } else {
                        return '';
                    }
                 })
                ->editColumn('paid_on', '{{@format_date($paid_on)}}')
                ->editColumn('method', function ($row) {
                    $method = __('lang_v1.' . $row->method);
                    if ($row->method == 'cheque') {
                        $method .= '<br>(' . __('lang_v1.cheque_no') . ': ' . $row->cheque_number . ')';
                    } elseif ($row->method == 'card') {
                        $method .= '<br>(' . __('lang_v1.card_transaction_no') . ': ' . $row->card_transaction_number . ')';
                    } elseif ($row->method == 'bank_transfer') {
                        $method .= '<br>(' . __('lang_v1.bank_account_no') . ': ' . $row->bank_account_number . ')';
                    } elseif ($row->method == 'custom_pay_1') {
                        $method = __('lang_v1.custom_payment_1') . '<br>(' . __('lang_v1.transaction_no') . ': ' . $row->transaction_no . ')';
                    } elseif ($row->method == 'custom_pay_2') {
                        $method = __('lang_v1.custom_payment_2') . '<br>(' . __('lang_v1.transaction_no') . ': ' . $row->transaction_no . ')';
                    } elseif ($row->method == 'custom_pay_3') {
                        $method = __('lang_v1.custom_payment_3') . '<br>(' . __('lang_v1.transaction_no') . ': ' . $row->transaction_no . ')';
                    }
                    return $method;
                })
                ->editColumn('amount', function ($row) {
                    return '<span class="display_currency paid-amount" data-orig-value="' . $row->amount . '" data-currency_symbol = true>' . $row->amount . '</span>';
                })
                ->addColumn('action', '<button type="button" class="btn btn-primary btn-xs view_payment" data-href="{{ action("TransactionPaymentController@viewPayment", [$DT_RowId]) }}">@lang("messages.view")
                    </button>')
                ->rawColumns(['invoice_no', 'amount', 'method', 'action'])
                ->make(true);
        }
        $business_locations = BusinessLocation::forDropdown($business_id);
        $customers = Contact::customersDropdown($business_id, false);

        return view('report.sell_payment_report')
            ->with(compact('business_locations', 'customers'));
    }
    
    
    
    public function duePaymentReport(Request $request){
        
        if (!auth()->user()->can('purchase_n_sell_report.view')) {
            abort(403, 'Unauthorized action.');
        }

        $business_id = $request->session()->get('user.business_id');
        if ($request->ajax()) {
            $customer_id = $request->get('supplier_id', null);
            $contact_filter1 = !empty($customer_id) ? "AND t.contact_id=$customer_id" : '';
            $contact_filter2 = !empty($customer_id) ? "AND transactions.contact_id=$customer_id" : '';

            $query = TransactionPayment::join('contacts as c', 'transaction_payments.payment_for', '=', 'c.id')
                ->leftjoin('transactions AS t', 'c.id', '=', 't.contact_id')
                ->where('transaction_payments.business_id', $business_id)
                ->whereNotNUll('transaction_payments.parent_id')
    
                ->select(
                   'c.name', 'city', 'state', 'country', 'landmark', 'c.mobile',
                    'transaction_payments.amount',
                    'method',
                    'paid_on',
                    'transaction_payments.payment_ref_no',
                    'cheque_number',
                    'card_transaction_number',
                    'bank_account_number',
                    'transaction_payments.id as DT_RowId',
                        DB::raw("SUM(IF(t.type = 'sell' AND t.status = 'final', final_total, 0)) as total_invoice"),
                        DB::raw("SUM(IF(t.type = 'sell' AND t.status = 'final', (SELECT SUM(IF(is_return = 1,-1*amount,amount)) FROM transaction_payments WHERE transaction_payments.transaction_id=t.id), 0)) as invoice_received")
                )
                ->groupBy('transaction_payments.id');

            $start_date = $request->get('start_date');
            $end_date = $request->get('end_date');
            if (!empty($start_date) && !empty($end_date)) {
                $query->whereBetween(DB::raw('date(paid_on)'), [$start_date, $end_date]);
            }

            $location_id = $request->get('location_id', null);
            if (!empty($location_id)) {
                $query->where('t.location_id', $location_id);
            }
            
            $cus_id = $request->get('supplier_id', null);
            if (!empty($cus_id)) {
                $query->where('c.id', $cus_id);
            }
            
            return Datatables::of($query)
                ->editColumn(
                    'landmark',
                    '{{implode(" ",[$landmark, $city, $state, $country])}}'
                )
                ->editColumn('paid_on', '{{@format_date($paid_on)}}')
                ->editColumn('method', function ($row) {
                    $method = __('lang_v1.' . $row->method);
                    if ($row->method == 'cheque') {
                        $method .= '<br>(' . __('lang_v1.cheque_no') . ': ' . $row->cheque_number . ')';
                    } elseif ($row->method == 'card') {
                        $method .= '<br>(' . __('lang_v1.card_transaction_no') . ': ' . $row->card_transaction_number . ')';
                    } elseif ($row->method == 'bank_transfer') {
                        $method .= '<br>(' . __('lang_v1.bank_account_no') . ': ' . $row->bank_account_number . ')';
                    } elseif ($row->method == 'custom_pay_1') {
                        $method = __('lang_v1.custom_payment_1') . '<br>(' . __('lang_v1.transaction_no') . ': ' . $row->transaction_no . ')';
                    } elseif ($row->method == 'custom_pay_2') {
                        $method = __('lang_v1.custom_payment_2') . '<br>(' . __('lang_v1.transaction_no') . ': ' . $row->transaction_no . ')';
                    } elseif ($row->method == 'custom_pay_3') {
                        $method = __('lang_v1.custom_payment_3') . '<br>(' . __('lang_v1.transaction_no') . ': ' . $row->transaction_no . ')';
                    }
                    return $method;
                })
                
                ->addColumn(
                    'due',
                    '<span class="display_currency contact_due" data-orig-value="{{$total_invoice - $invoice_received}}" data-currency_symbol=true data-highlight=true>{{($total_invoice - $invoice_received)}}</span>'
                )
            
                ->editColumn('amount', function ($row) {
                    return '<span class="display_currency paid-amount" data-orig-value="' . $row->amount . '" data-currency_symbol = true>' . $row->amount . '</span>';
                })
                ->addColumn('action', '<button type="button" class="btn btn-primary btn-xs view_payment" data-href="{{ action("TransactionPaymentController@viewPayment", [$DT_RowId]) }}">@lang("messages.view")
                    </button>')
                ->rawColumns(['invoice_no', 'amount', 'method', 'action', 'due'])
                ->make(true);
        }
        $business_locations = BusinessLocation::forDropdown($business_id);
        $customers = Contact::customersDropdown($business_id, false);

        return view('report.due_payment_report')
            ->with(compact('business_locations', 'customers'));
            
        
    }




    /**
     * Shows tables report
     *
     * @return \Illuminate\Http\Response
     */
    public function getTableReport(Request $request)
    {
        if (!auth()->user()->can('purchase_n_sell_report.view')) {
            abort(403, 'Unauthorized action.');
        }

        $business_id = $request->session()->get('user.business_id');

        if ($request->ajax()) {
            $query = ResTable::leftjoin('transactions AS T', 'T.res_table_id', '=', 'res_tables.id')
                        ->where('T.business_id', $business_id)
                        ->where('T.type', 'sell')
                        ->where('T.status', 'final')
                        ->groupBy('res_tables.id')
                        ->select(DB::raw("SUM(final_total) as total_sell"), 'res_tables.name as table');

            $location_id = $request->get('location_id', null);
            if (!empty($location_id)) {
                $query->where('T.location_id', $location_id);
            }

            $start_date = $request->get('start_date');
            $end_date = $request->get('end_date');
            
            if (!empty($start_date) && !empty($end_date)) {
                $query->whereBetween(DB::raw('date(transaction_date)'), [$start_date, $end_date]);
            }

            return Datatables::of($query)
                ->editColumn('total_sell', function ($row) {
                    return '<span class="display_currency" data-currency_symbol="true">' . $row->total_sell . '</span>';
                })
                ->rawColumns(['total_sell'])
                ->make(true);
        }

        $business_locations = BusinessLocation::forDropdown($business_id, true);

        return view('report.table_report')
            ->with(compact('business_locations'));
    }

    /**
     * Shows service staff report
     *
     * @return \Illuminate\Http\Response
     */
    public function getServiceStaffReport(Request $request)
    {
        if (!auth()->user()->can('sales_representative.view')) {
            abort(403, 'Unauthorized action.');
        }

        $business_id = $request->session()->get('user.business_id');

        if ($request->ajax()) {
            $query = User::leftjoin('transactions AS T', 'T.res_waiter_id', '=', 'users.id')
                        ->where('T.business_id', $business_id)
                        ->where('T.type', 'sell')
                        ->where('T.status', 'final')
                        ->groupBy('users.id')
                        ->select(DB::raw("SUM(final_total) as total_sell"), DB::raw("CONCAT(COALESCE(surname, ''), ' ', COALESCE(first_name, ''), ' ', COALESCE(last_name, '')) as service_staff_name"));

            $location_id = $request->get('location_id', null);
            if (!empty($location_id)) {
                $query->where('T.location_id', $location_id);
            }

            $start_date = $request->get('start_date');
            $end_date = $request->get('end_date');
            
            if (!empty($start_date) && !empty($end_date)) {
                $query->whereBetween(DB::raw('date(transaction_date)'), [$start_date, $end_date]);
            }

            return Datatables::of($query)
                ->editColumn('total_sell', function ($row) {
                    return '<span class="display_currency" data-currency_symbol="true">' . $row->total_sell . '</span>';
                })
                ->rawColumns(['total_sell'])
                ->filterColumn('service_staff_name', function ($query, $keyword) {
                    $query->whereRaw("CONCAT(COALESCE(surname, ''), ' ', COALESCE(first_name, ''), ' ', COALESCE(last_name, '')) like ?", ["%{$keyword}%"]);
                })
                ->make(true);
        }

        $business_locations = BusinessLocation::forDropdown($business_id, true);

        return view('report.service_staff_report')
            ->with(compact('business_locations'));
    }
    
    public function productDownload(){
        $business_id = request()->session()->get('user.business_id');
        $products = Product::join('variations', 'products.id', '=', 'variations.product_id')
                ->leftJoin('categories as c1', 'products.category_id', '=', 'c1.id')
                ->join('variation_location_details as VLD', 'products.id', '=', 'VLD.product_id')
                ->where('products.business_id', $business_id)
                ->where('products.type', '!=', 'modifier')
                ->select(
                    'products.id',
                    'products.name as product',
                    'products.type',
                    'VLD.qty_available',
                    'c1.name as category',
                    'variations.default_purchase_price',
                    'variations.sell_price_inc_tax'
                )->paginate(50);
                
        return view('report.product_download')
            ->with(compact('products'));
    }
    
    public function productReview(){
        $business_id = request()->session()->get('user.business_id');
        $products = Product::LeftJoin('categories as c1', 'products.category_id', '=', 'c1.id')
                ->select(
                    'products.id',
                    'products.name as product',
                    'c1.name as category',
                    'products.type'
                )->paginate(50);
                
        return view('report.product_review')
            ->with(compact('products'));
    }
    
    public function supplierProductStock(){

        $business_id = request()->session()->get('user.business_id');
        $suppliers=Contact::suppliersDropdown($business_id);
        $sup='';
        $query= DB::table('purchase_lines as pl')
            ->join('products as p','pl.product_id','=','p.id')
            ->Leftjoin('variations as v','v.product_id','=','p.id')
            ->join('transactions as t','t.id','=','pl.transaction_id')
            ->select('p.id','p.name','p.sku','v.default_purchase_price','v.sell_price_inc_tax',
                DB::raw("SUM(pl.quantity) as purchase_qty"),
                DB::raw("(SELECT sum(tsl.quantity - tsl.quantity) FROM transaction_sell_lines as tsl 
                          where (tsl.product_id=pl.product_id)) as sell_qty")
            )->where('t.business_id',$business_id);
            
            if (request()->supplier_id !='') {
                    $query->where('t.contact_id',request()->supplier_id);
                    $sup=Contact::find(request()->supplier_id)->name;
            }
        
                
        $results=$query->groupBy('p.id')->orderBy('p.name')
            ->get();

        return view('report.supplier_product_stock', compact('results','suppliers','sup'));

    }
    
    public function variationWiseStock(){
        
        $business_id = request()->session()->get('user.business_id');
        $business_locations = BusinessLocation::forDropdown($business_id, true);
        $sizes=DB::table('variation_value_templates')->whereIn('variation_template_id',[28])->get();
        
        
        $query=Product::where('type','variable');
                if(request('q') !=''){
                    $query->where('name','Like','%'.request('q').'%')
                    ->orwhere('sku','Like','%'.request('q').'%');
                }
        $location_name='';
        if(request('button') =='PDF'){
            
            if(request('location_id')){
                 $location_name=BusinessLocation::where('id',request('location_id'))->first()->name;
            }
           
            $products=$query->get();
            $pdf = PDF::loadView('report.pdf.variation_wise_stock', compact('products','sizes','business_locations','location_name'));
            return $pdf->download('invoice.pdf');
    
        }
        $products=$query->paginate(120);

        return view('report.variation_wise_stock', compact('products','sizes','business_locations'));
        
        
    }
    
    public function getPaymentMethodReport(){
        
        
        $start_date=request('start') ??date('Y-m-d');
        $end_date=request('end') ??date('Y-m-d');
        $user_id = request()->session()->get('user.id');
        
   
        $query=Transaction::leftJoin('transaction_payments as tp', 'transactions.id', '=', 'tp.transaction_id')
            ->select('transactions.*',
                DB::raw("IF(transactions.payment_status='due',(transactions.final_total), 0) as total_due"),
                
                DB::raw('SUM(IF(tp.is_return = 1,-1*tp.amount,tp.amount)) as total_paid'),
                
                DB::raw("SUM(IF(tp.method='cash', IF(tp.is_return = 1,-1*tp.amount,tp.amount), 0)) as total_cash"),
                DB::raw("SUM(IF(tp.method='card', IF(tp.is_return = 1,-1*tp.amount,tp.amount), 0)) as total_card"),
                DB::raw("SUM(IF(tp.method='bkash', IF(tp.is_return = 1,-1*tp.amount,tp.amount), 0)) as total_bkash"),
                DB::raw("SUM(IF(tp.method='advance', IF(tp.is_return = 1,-1*tp.amount,tp.amount), 0)) as total_advance"),
                DB::raw("SUM(IF(tp.method='bank_transfer', IF(tp.is_return = 1,-1*tp.amount,tp.amount), 0)) as total_bank"),
                
                DB::raw("IF(transactions.discount_type = 'percentage', COALESCE(transactions.discount_amount, 0)*total_before_tax/100, COALESCE(transactions.discount_amount, 0)) as discount"))
            ->where(['transactions.type'=>'sell','transactions.status'=>'final']);
            
        
            
            
            $query->whereDate('transactions.transaction_date', '>=', $start_date)
                            ->whereDate('transactions.transaction_date', '<=', $end_date);
            

            
        $results=$query->groupBy('transactions.id')
                    ->get();
        
        $due_payments = $this->transactionUtil->getDuePuyments($start_date,$end_date);
        
        return view('report.payment_method_wise', compact('results','end_date','start_date','due_payments'));
    
    }
    
    
}
