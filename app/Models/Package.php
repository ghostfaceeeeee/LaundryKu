<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Package extends Model
{
    protected $fillable = ['name', 'description', 'price_per_kg', 'estimated_days', 'is_active'];

    protected $casts = ['is_active' => 'boolean', 'price_per_kg' => 'decimal:2'];

    public function transactions()
    {
        return $this->hasMany(Transaction::class);
    }
}
