<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Booking extends Model
{
    protected $table = 'tbl_bookings';

    protected $fillable = [
        'so_number',
        'do_number',
        'sales_organization',
        'pillar_id',
        'transaction_code',
        'order_type',
        'division',
        'sales_office',
        'sales_group',
        'customer_id',              // Sold-To customer FK
        'ship_to_customer_id',       // Ship-To customer FK
        'customer_reference',
        'customer_reference_date',
        'storage_location',
        'status',
        'validation_status',
        'validation_errors',
        'upload_batch_id',
        'created_by',
        'booked_at',
        'completed_at',
        'notes',
    ];

    protected $casts = [
        'booked_at'               => 'datetime',
        'completed_at'            => 'datetime',
        'customer_reference_date' => 'date',
        'validation_errors'       => 'array',
    ];

    protected $appends = [
        'pillar',
        'sold_to',
        'sold_to_name',
        'ship_to',
        'ship_to_name',
    ];

    const STATUS_PENDING    = 'pending';
    const STATUS_VALIDATED  = 'validated';
    const STATUS_REJECTED   = 'rejected';
    const STATUS_BOOKED     = 'booked';
    const STATUS_IN_QUEUE   = 'in_queue';
    const STATUS_PICKLISTED = 'picklisted';
    const STATUS_COMPLETED  = 'completed';
    const STATUS_CANCELLED  = 'cancelled';

    public function items()
    {
        return $this->hasMany(BookingItem::class);
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class, 'customer_id', 'id');
    }

    public function soldToCustomer()
    {
        return $this->belongsTo(Customer::class, 'customer_id', 'id');
    }

    public function shipToCustomer()
    {
        return $this->belongsTo(Customer::class, 'ship_to_customer_id', 'id');
    }

    public function pillarRef()
    {
        return $this->belongsTo(Pillar::class, 'pillar_id', 'id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function picklists()
    {
        return $this->hasMany(Picklist::class);
    }

    public function documents()
    {
        return $this->hasMany(DeliveryDocument::class);
    }

    public function uploadBatch()
    {
        return $this->belongsTo(UploadBatch::class);
    }

    public function getPillarAttribute(): ?string
    {
        return $this->pillarRef?->pillar_key ?? $this->pillarRef?->pillar_number;
    }

    public function getPillarNumberAttribute(): ?string
    {
        return $this->pillarRef?->pillar_number;
    }

    public function getPillarNameAttribute(): ?string
    {
        return $this->pillarRef?->pillar_name;
    }

    public function getSoldToAttribute(): ?string
    {
        return $this->customer?->bp_code;
    }

    public function getSoldToNameAttribute(): ?string
    {
        return $this->customer?->name;
    }

    public function getShipToAttribute(): ?string
    {
        return $this->shipToCustomer?->bp_code ?? $this->customer?->bp_code;
    }

    public function getShipToNameAttribute(): ?string
    {
        return $this->shipToCustomer?->name ?? $this->customer?->name;
    }

    public function isBooked(): bool
    {
        return in_array($this->status, [
            self::STATUS_BOOKED,
            self::STATUS_IN_QUEUE,
            self::STATUS_PICKLISTED,
            self::STATUS_COMPLETED,
        ]);
    }

    public function canEdit(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    public function isStarDr(): bool
    {
        return str_starts_with((string) $this->sales_organization, '1');
    }

    public function validateDiscounts(): array
    {
        $errors = [];
        foreach ($this->items as $item) {
            $price = ProductPrice::where('product_id', $item->product_id)
                ->where('pillar_id', $this->pillar_id)
                ->where('is_active', true)
                ->first();

            if ($price) {
                $discountErrors = $price->validateDiscounts(
                    $item->discount_zds1,
                    $item->discount_zds2,
                    $item->discount_zds3
                );
                foreach ($discountErrors as $err) {
                    $errors[] = "Item {$item->item_number} ({$item->product?->material_code}): {$err}";
                }
            }
        }
        return $errors;
    }
}
