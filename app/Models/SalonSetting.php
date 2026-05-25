<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SalonSetting extends Model
{
    protected $fillable = [
        'name',
        'phone',
        'email',
        'address',
        'currency',
        'loyalty_points_per_visit',
        'low_stock_threshold',
    ];

    public static function current(): self
    {
        return static::query()->firstOrCreate([], [
            'name' => 'Beauty Salon',
            'currency' => 'USD',
            'loyalty_points_per_visit' => 10,
            'low_stock_threshold' => 5,
        ]);
    }
}
