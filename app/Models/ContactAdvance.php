<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ContactAdvance extends Model
{
    public function contact()
    {
        return $this->belongsTo(Contact::class);
    }
    
    
}
