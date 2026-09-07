<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
// use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Picklist extends Model
{
    use HasFactory;
    // use SoftDeletes;
    protected $table = 'tbl_picklists';

    protected $fillable = [
        'picklist_number',
        'booking_id',
        'do_number',
        'created_by',
        'status',
        'printed_at',
        'notes',
    ];

    protected $casts = [
        'printed_at' => 'datetime',
    ];

    const STATUS_DRAFT     = 'draft';
    const STATUS_PRINTED   = 'printed';
    const STATUS_COMPLETED = 'completed';

    // Appends so_number to model when queried
    protected $appends = ['so_number'];

    public function booking()
    {
        return $this->belongsTo(Booking::class);
    }

    public function items()
    {
        // Picklist items are actually from BookingItem
        return $this->hasManyThrough(
            BookingItem::class, 
            Booking::class,
            'id', // Foreign key on bookings table
            'booking_id', // Foreign key on booking_items table
            'booking_id', // Local key on picklists table
            'id' // Local key on bookings table
        );
    }
    
    // Get items directly from booking
    public function getItemsFromBooking()
    {
        return $this->booking ? $this->booking->items : collect();
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Accessor to get SO Number via LEFT JOIN
     * Use: $picklist->so_number
     */
    public function getSoNumberAttribute()
    {
        // If already loaded via join, return it
        if (isset($this->attributes['so_number'])) {
            return $this->attributes['so_number'];
        }
        
        // Otherwise, load from relationship
        return $this->booking->so_number ?? null;
    }

    /**
     * Scope to add SO Number via LEFT JOIN
     * Use: Picklist::withSoNumber()->get()
     */
    public function scopeWithSoNumber($query)
    {
        return $query->addSelect('tbl_picklists.*', 'tbl_bookings.so_number')
            ->leftJoin('tbl_bookings', 'tbl_picklists.booking_id', '=', 'tbl_bookings.id');
    }

    public static function generateNumber(): string
    {
        $datePrefix = 'PL' . date('Ymd');

        // Prevent duplicate numbers during concurrent requests
        $lastPicklist = self::where('picklist_number', 'LIKE', $datePrefix . '%')
            ->orderByDesc('picklist_number')
            ->lockForUpdate()
            ->first();

        if ($lastPicklist) {
            $lastNumber = (int) substr($lastPicklist->picklist_number, -4);
            $newNumber = $lastNumber + 1;
        } else {
            $newNumber = 1;
        }

        // Stop when the daily series reaches 9999
        if ($newNumber > 9999) {
            throw new \RuntimeException(
                'Maximum picklist number (9999) has been reached for ' . date('Y-m-d') . '.'
            );
        }

        return $datePrefix . str_pad($newNumber, 4, '0', STR_PAD_LEFT);
    }

    public static function generateDoNumber(): string
    {
        $date  = now()->format('Ymd');
        $count = static::whereDate('created_at', today())->count() + 1;
        return 'DO-' . $date . '-' . str_pad($count, 4, '0', STR_PAD_LEFT);
    }

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($picklist) {
            if (empty($picklist->picklist_number)) {
                $picklist->picklist_number = self::generateNumber();
            }
            
            if (empty($picklist->do_number)) {
                $picklist->do_number = self::generateDoNumber();
            }
        });
    }
}