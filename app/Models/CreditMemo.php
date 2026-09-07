<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CreditMemo extends Model
{
    public const STATUS_DRAFT = 'draft';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_VOIDED = 'voided';

    protected $table = 'tbl_credit_memos';

    protected $fillable = [
        'credit_memo_number', 'zret_return_id', 'grs_id', 'booking_id', 'status',
        'memo_date', 'sap_reference_number', 'total_amount', 'notes', 'created_by',
        'completed_by', 'completed_at',
    ];

    protected $casts = [
        'memo_date' => 'date',
        'completed_at' => 'datetime',
    ];

    public function items()
    {
        return $this->hasMany(CreditMemoItem::class, 'credit_memo_id');
    }
}
