<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CustomOrderDetails extends Model
{
    protected $guarded = ['id'];


    public function product(){
   		return $this->belongsTo('App\Models\Product','product_id');
   	}
   	
   	
   	public function variation(){
   		return $this->belongsTo('App\Models\Variation','variation_id');
   	}
   	
   	

   	public function location_details(){
   		return $this->hasMany('App\Models\VariationLocationDetails','variation_id','variation_id');
   	}

}
