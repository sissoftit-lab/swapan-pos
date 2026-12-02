<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TransactionPayment extends Model
{
    /**
     * The attributes that aren't mass assignable.
     *
     * @var array
     */
    protected $guarded = ['id'];

    /**
     * Get the phone record associated with the user.
     */
    public function payment_account()
    {
        return $this->belongsTo('\Modules\Account\Entities\Account', 'account_id');
    }

    /**
     * Get the transaction related to this payment.
     */
    public function transaction()
    {
        return $this->belongsTo(\App\Models\Transaction::class, 'transaction_id');
    }
    
    public function contact()
    {
        return $this->belongsTo(\App\Models\Contact::class, 'payment_for');
    }
    

    /**
     * Get the user.
     */
    public function created_user()
    {
        return $this->belongsTo(\App\Models\User::class, 'created_by');
    }
}
