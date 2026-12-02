<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use DB;
class CustomOrder extends Model
{
   protected $guarded = ['id'];


   public function courier(){
   		return $this->belongsTo('App\Models\Courier');
   }

   public function details(){
   		return $this->hasMany('App\Models\CustomOrderDetails','custom_order_id')
   				->join('variations','variations.id','=','custom_order_details.variation_id')
   				->select('custom_order_details.*',
   				
   				DB::raw("((variations.default_sell_price *custom_order_details.discount)/100) as after_discount"),
   				DB::raw("(variations.default_sell_price * custom_order_details.quantity) as default_sell_price")
   				);
   }


}
