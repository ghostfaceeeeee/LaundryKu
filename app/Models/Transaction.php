<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Transaction extends Model
{
    public const STATUS_FLOW = ['menunggu', 'diproses', 'selesai', 'diambil'];

    protected $fillable = [
        'transaction_code', 'user_id', 'customer_id', 'package_id', 'weight',
        'price_per_kg', 'total_price', 'service_type', 'status',
        'payment_method', 'payment_status', 'payment_proof', 'notes',
    ];

    protected $casts = [
        'weight' => 'decimal:2',
        'price_per_kg' => 'decimal:2',
        'total_price' => 'decimal:2',
    ];

    public function nextStatus(): ?string
    {
        $i = array_search($this->status, self::STATUS_FLOW, true);

        return self::STATUS_FLOW[$i + 1] ?? null;
    }

    public function user()          { return $this->belongsTo(User::class); }
    public function customer()      { return $this->belongsTo(Customer::class); }
    public function package()       { return $this->belongsTo(Package::class); }
    public function deliveryOrder() { return $this->hasOne(DeliveryOrder::class); }
}
