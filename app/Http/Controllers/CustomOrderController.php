<?php

namespace App\Http\Controllers;

use App\Models\CustomOrder;
use App\Models\Courier;
use Illuminate\Http\Request;
use App\Models\BusinessLocation;
use App\Models\CustomOrderDetails;
use App\Utils\ProductUtil;
use App\Utils\TransactionUtil;
use App\Utils\ModuleUtil;

use DB;
class CustomOrderController extends Controller
{

    protected $productUtil;
    protected $transactionUtil;
    protected $moduleUtil;


    public function __construct(ProductUtil $productUtil, TransactionUtil $transactionUtil, ModuleUtil $moduleUtil)
    {
        $this->productUtil = $productUtil;
        $this->transactionUtil = $transactionUtil;
        $this->moduleUtil = $moduleUtil;
    }


    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        $query=CustomOrder::with('courier','details');

                if (request('start') !='' and request('end') !='') {
                    $query->whereBetween('created_at',[request('start').' 00:00:00', request('end').' 23:59:00']);
                }
                
                
                if (request('q') !='') {
                    $query->where(function($q){
                        
                        $q->where('phone','Like','%'.request('q').'%');
                        $q->orwhere('name','Like','%'.request('q').'%');
                        $q->orwhere('tracking_number','Like','%'.request('q').'%');
                        
                    });
                }
                

        $items=$query->latest()->paginate(40);

            foreach ($items as $key => $value) {
                $items[$key]->sub_total=$value->details->sum('default_sell_price') + $value->shipping_charge;
                $items[$key]->after_discount=($value->details->sum('default_sell_price') - $value->details->sum('after_discount')) + $value->shipping_charge;
            }

        return view('custom_order.index', compact('items'));
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        $business_id = request()->session()->get('user.business_id');
        $business_locations = BusinessLocation::forDropdown($business_id);
        $courier=Courier::all();
        return view('custom_order.create', compact('courier','business_locations'));
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        if (!auth()->user()->can('custom_order.create')) {
            abort(403, 'Unauthorized action.');
        }
        
        $data=$this->validate($request,[
            'name' => 'required',
            'phone' => 'required',
            'address' => 'required',
            'courier_id' => 'required',
            'shipping_charge' => 'required',
            'location_id' => 'required',
            'tracking_number' => '',
            'amount' => 'required',
        ]);

        DB::beginTransaction();

        try {
            $order=CustomOrder::create($data);
            $product=request('products');
            $product_array=[];
            if(isset($product)){
                foreach ($product as $key => $value) {
                
                    $product_array[]=[

                        'custom_order_id'=>$order->id,
                        'product_id'=>$value['product_id'],
                        'variation_id'=>$value['variation_id'],
                        'price'=>$value['price'],
                        'quantity'=>$value['quantity'],
                        'discount'=>$value['discount']
                    ];
                }
            }

            if (!empty($product_array)) {
                DB::table('custom_order_details')->insert($product_array);
            }

            DB::commit();
            $output = ['success' => 1,
                            'msg' => 'CustomOrder Added !'
                    ];
        } catch (Exception $e) {
             DB::rollback();
             $output = ['success' => 0,
                            'msg' => $e->getMessage()
                    ];
        }
        
        return redirect('custom-orders')->with('status', $output);
            
    }

    /**
     * Display the specified resource.
     *
     * @param  \App\Models\CustomOrder  $customOrder
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        $order=CustomOrder::with('courier','details','details.product','details.variation','details.variation.product_variation')->find($id);
        return view('custom_order.show', compact('order'));
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  \App\Models\CustomOrder  $customOrder
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {
        if (!auth()->user()->can('custom_order.update')) {
            abort(403, 'Unauthorized action.');
        }
        
        $business_id = request()->session()->get('user.business_id');
        $business_locations = BusinessLocation::forDropdown($business_id);
        $courier=Courier::all();
        $order=CustomOrder::with('details','details.product','details.location_details')->find($id);
        return view('custom_order.edit', compact('order','courier','business_locations'));
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Models\CustomOrder  $customOrder
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, $id)
    {
        if (!auth()->user()->can('custom_order.update')) {
            abort(403, 'Unauthorized action.');
        }
        
        $data=$this->validate($request,[
            'name' => 'required',
            'phone' => 'required',
            'address' => 'required',
            'courier_id' => 'required',
            'shipping_charge' => 'required',
            'location_id' => 'required',
            'tracking_number' => '',
            'amount' => 'required',
        ]);

        DB::beginTransaction();

        try {
            $order=CustomOrder::where('id',$id)->update($data);
            $order_old=CustomOrder::find($id);

            if($order_old->details->count() >0){
               $order_old->details()->delete(); 
            }
            $product=request('products');
            $product_array=[];
            if(isset($product)){
                foreach ($product as $key => $value) {
                
                    $product_array[]=[

                        'custom_order_id'=>$id,
                        'product_id'=>$value['product_id'],
                        'variation_id'=>$value['variation_id'],
                        'price'=>$value['price'],
                        'quantity'=>$value['quantity'],
                        'discount'=>$value['discount']
                    ];
                }
            }

            if (!empty($product_array)) {
                DB::table('custom_order_details')->insert($product_array);
            }

            DB::commit();
            $output = ['success' => 1,
                            'msg' => 'CustomOrder Updated !'
                    ];
        } catch (Exception $e) {
             DB::rollback();
             $output = ['success' => 0,
                            'msg' => $e->getMessage()
                    ];
        }
        
        return redirect('custom-orders')->with('status', $output);
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  \App\Models\CustomOrder  $customOrder
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        if (!auth()->user()->can('custom_order.delete')) {
            abort(403, 'Unauthorized action.');
        }
        
        $order=CustomOrder::with('details')->find($id);
        if ($order->details->count() >0 ){
            $order->details()->delete();
        }

        $order->delete();

        $output = ['success' => 1,
                            'msg' => 'CustomOrder Deleted !'
                    ];
        return redirect('custom-orders')->with('status', $output);
    }


    public function statusUpdate($id){

        if (!auth()->user()->can('custom_order.update')) {
            abort(403, 'Unauthorized action.');
        }
        
        $order=CustomOrder::find($id);
        $order->status=request('status');
        $order->save();

        $output = ['success' => 1,
                            'msg' => 'CustomOrder Status Updated !'
                    ];
        return redirect('custom-orders')->with('status', $output);

    }




    public function getProductRow(Request $request)
    {
        if (request()->ajax()) {
            $row_index = $request->input('row_index');
            $variation_id = $request->input('variation_id');
            $location_id = $request->input('location_id');

            $business_id = $request->session()->get('user.business_id');
            $product = $this->productUtil->getDetailsFromVariation($variation_id, $business_id, $location_id);
            $product->formatted_qty_available = $this->productUtil->num_f($product->qty_available);

            //Get lot number dropdown if enabled
            $lot_numbers = [];
            if (request()->session()->get('business.enable_lot_number') == 1 || request()->session()->get('business.enable_product_expiry') == 1) {
                $lot_number_obj = $this->transactionUtil->getLotNumbersFromVariation($variation_id, $business_id, $location_id, true);
                foreach ($lot_number_obj as $lot_number) {
                    $lot_number->qty_formated = $this->productUtil->num_f($lot_number->qty_available);
                    $lot_numbers[] = $lot_number;
                }
            }
            $product->lot_numbers = $lot_numbers;
            
            return view('custom_order.partials.product_row')
            ->with(compact('product', 'row_index'));
        }
    }

}
