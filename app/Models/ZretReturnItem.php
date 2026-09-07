<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ZretReturnItem extends Model
{
    protected $table = 'tbl_zret_return_items';

    protected $fillable = [
        'zret_return_id',
        'booking_item_id',
        'product_id',
        'original_quantity',
        'return_quantity',
        'unit_price',
        'total_amount',
        'remarks',
    ];

    protected $casts = [
        'original_quantity' => 'decimal:3',
        'return_quantity' => 'decimal:3',
        'unit_price' => 'decimal:2',
        'total_amount' => 'decimal:2',
    ];
}
