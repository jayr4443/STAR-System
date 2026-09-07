<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GoodsReturnSlip extends Model
{
    public const STATUS_DRAFT = 'draft';
    public const STATUS_COMPLETED = 'completed';

    protected $table = 'tbl_goods_return_slips';

    protected $fillable = [
        'grs_number',
        'poa_id',
        'status',
        'receipt_outcome',
        'has_exceptions',
        'exception_summary',
        'warehouse',
        'warehouse_reference',
        'received_by',
        'received_at',
        'remarks',
        'created_by',
        'approved_by',
        'completed_at',
    ];

    protected $casts = [
        'received_at' => 'datetime',
        'completed_at' => 'datetime',
        'has_exceptions' => 'boolean',
    ];

    public function items()
    {
        return $this->hasMany(GoodsReturnSlipItem::class, 'goods_return_slip_id');
    }
}
