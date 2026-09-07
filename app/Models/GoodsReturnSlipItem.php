<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GoodsReturnSlipItem extends Model
{
    protected $table = 'tbl_goods_return_slip_items';

    protected $fillable = [
        'goods_return_slip_id',
        'poa_item_id',
        'product_id',
        'expected_quantity',
        'received_quantity',
        'item_condition',
        'disposition',
        'remarks',
    ];

    protected $casts = [
        'expected_quantity' => 'decimal:3',
        'received_quantity' => 'decimal:3',
    ];
}
