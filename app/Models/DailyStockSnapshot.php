<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DailyStockSnapshot extends Model
{
    protected $guarded = ['id'];

    public function location()
    {
        return $this->belongsTo(\App\Models\BusinessLocation::class, 'location_id');
    }
}
