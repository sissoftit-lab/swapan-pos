<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Transaction extends Model
{
    /**
     * The attributes that aren't mass assignable.
     *
     * @var array
     */
    protected $guarded = ['id'];
    
    public function purchase_lines()
    {
        return $this->hasMany(\App\Models\PurchaseLine::class);
    }

    public function sell_lines()
    {
        return $this->hasMany(\App\Models\TransactionSellLine::class);
    }

    public function contact()
    {
        return $this->belongsTo(\App\Models\Contact::class, 'contact_id');
    }

    public function payment_lines()
    {
        return $this->hasMany(\App\Models\TransactionPayment::class);
    }

    public function location()
    {
        return $this->belongsTo(\App\Models\BusinessLocation::class, 'location_id');
    }

    public function business()
    {
        return $this->belongsTo(\App\Models\Business::class, 'business_id');
    }

    public function tax()
    {
        return $this->belongsTo(\App\Models\TaxRate::class, 'tax_id');
    }

    public function stock_adjustment_lines()
    {
        return $this->hasMany(\App\Models\StockAdjustmentLine::class);
    }

    public function sales_person()
    {
        return $this->belongsTo(\App\Models\User::class, 'created_by');
    }

    public function return_parent()
    {
        return $this->hasOne(\App\Models\Transaction::class, 'return_parent_id');
    }

    public function table()
    {
        return $this->belongsTo(\App\Models\Restaurant\ResTable::class, 'res_table_id');
    }

    public function service_staff()
    {
        return $this->belongsTo(\App\Models\User::class, 'res_waiter_id');
    }

    public function createUser()
    {
        return $this->belongsTo(\App\Models\User::class, 'created_by');
    }
}
