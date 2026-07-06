<?php
// app/Models/BookingItem.php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BookingItem extends Model
{
    protected $table = 'tbl_booking_items';

    protected $fillable = [
        'booking_id',
        'item_number',
        'product_id',
        'quantity',
        'unit_price',
        'discount_zds1',
        'discount_zds2',
        'discount_zds3',
        'discount_zlpm',
        'discount_zlpm_total',
        'net_price',
        'tax_amount',
        'total_amount',
        'storage_location',
        'batch_number',
    ];

    public function getMaterialDescriptionAttribute(): ?string
    {
        return $this->product?->material_description;
    }

    public function getBrandAttribute(): ?string
    {
        return $this->product?->brand;
    }

    public function getUnitOfMeasureAttribute(): ?string
    {
        return $this->product?->unit_of_measure;
    }

    public function getMaterialCodeAttribute(): ?string
    {
        return $this->product?->material_code;
    }

    public function booking()
    {
        return $this->belongsTo(Booking::class);
    }

    public function product()
    {
        return $this->belongsTo(Product::class, 'product_id');
    }
}
