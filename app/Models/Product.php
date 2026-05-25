<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    protected $fillable = [
        'name',
        'sku',
        'price',
        'quantity',
        'supplier',
        'status',
        'low_stock_threshold',
    ];

    protected function casts(): array
    {
        return ['price' => 'decimal:2'];
    }

    public function isLowStock(): bool
    {
        return $this->quantity <= $this->low_stock_threshold;
    }
}
