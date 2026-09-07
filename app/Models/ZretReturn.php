<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ZretReturn extends Model
{
    public const STATUS_FILED = 'filed';
    public const STATUS_POA_CREATED = 'poa_created';
    public const STATUS_RECEIVED = 'received';
    public const STATUS_CANCELLED = 'cancelled';

    public const STATUS_LABELS = [
        self::STATUS_FILED => 'Return Filed',
        self::STATUS_POA_CREATED => 'Awaiting Pullout',
        self::STATUS_RECEIVED => 'Ready for Credit Memo',
        self::STATUS_CANCELLED => 'Cancelled',
    ];

    protected $table = 'tbl_zret_returns';

    protected $fillable = [
        'zret_number',
        'booking_id',
        'reference_type',
        'reference_number',
        'pull_out_reason_id',
        'status',
        'return_date',
        'customer_notes',
        'internal_notes',
        'created_by',
        'assigned_to',
        'assigned_by',
        'assigned_at',
        'filed_at',
    ];

    protected $casts = [
        'return_date' => 'date',
        'filed_at' => 'datetime',
        'assigned_at' => 'datetime',
    ];

    public static function statusLabel(?string $status): string
    {
        return self::STATUS_LABELS[$status] ?? 'Unknown Status';
    }

    public function booking()
    {
        return $this->belongsTo(Booking::class);
    }

    public function items()
    {
        return $this->hasMany(ZretReturnItem::class, 'zret_return_id');
    }
}
