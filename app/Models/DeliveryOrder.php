<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DeliveryOrder extends Model
{
    protected $fillable = ['transaction_id', 'pickup_address', 'delivery_address', 'pickup_status', 'delivery_status', 'notes'];

    public function transaction()
    {
        return $this->belongsTo(Transaction::class);
    }
}
