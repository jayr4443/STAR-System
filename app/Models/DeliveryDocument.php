<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class DeliveryDocument extends Model
{
    protected $table = 'tbl_delivery_documents';

    protected $fillable = [
        'document_number',
        'booking_id',
        'picklist_id',
        'type',
        'do_number',
        'so_number',
        'sold_to',
        'ship_to',
        'total_amount',
        'generated_by',
        'printed_at',
        'exported_at',
        'status',
        'file_path',
    ];

    protected $casts = [
        'printed_at'  => 'datetime',
        'exported_at' => 'datetime',
    ];

    const TYPE_DELIVERABLE = 'deliverable';
    const TYPE_DR          = 'dr_document';

    const STATUS_GENERATED = 'generated';
    const STATUS_PRINTED   = 'printed';
    const STATUS_EXPORTED  = 'exported';
    const STATUS_COMPLETED = 'completed';

    public function booking()
    {
        return $this->belongsTo(Booking::class);
    }

    public function picklist()
    {
        return $this->belongsTo(Picklist::class);
    }

    public function generator()
    {
        return $this->belongsTo(User::class, 'generated_by');
    }

    public static function generateNumber(string $type): string
    {
        $prefix = $type === self::TYPE_DR ? 'DR' : 'SO';
        $datePrefix = $prefix . date('Ymd');

        $lastDocument = DB::table('tbl_delivery_documents')
            ->where('document_number', 'LIKE', $datePrefix . '%')
            ->where('type', $type)
            ->orderByDesc('document_number')
            ->lockForUpdate()
            ->first();

        if ($lastDocument) {
            $lastNumber = (int) substr($lastDocument->document_number, strlen($datePrefix));
            $newNumber = $lastNumber + 1;
        } else {
            $newNumber = 1;
        }

        return $datePrefix . str_pad($newNumber, 4, '0', STR_PAD_LEFT);
    }
}