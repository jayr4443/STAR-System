<?php
// app/Models/PicklistItem.php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PicklistItem extends Model
{
    protected $table = 'tbl_picklist_items';
    protected $fillable = [
        'picklist_id',
        'booking_item_id',
        'item_number',
        'product_id',
        'quantity',
        'storage_location',
        'picked_quantity',
        'status', // pending | picked | short
    ];

    public function getMaterialDescriptionAttribute(): ?string
    {
        return $this->product?->material_description ?? $this->bookingItem?->product?->material_description;
    }

    public function getUnitOfMeasureAttribute(): ?string
    {
        return $this->product?->unit_of_measure ?? $this->bookingItem?->product?->unit_of_measure;
    }

    public function getMaterialCodeAttribute(): ?string
    {
        return $this->product?->material_code;
    }

    public function picklist()
    {
        return $this->belongsTo(Picklist::class);
    }

    public function bookingItem()
    {
        return $this->belongsTo(BookingItem::class, 'booking_item_id');
    }

    public function product()
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    /**
     * Get brand from product master data.
     */
    public function getBrandAttribute(): ?string
    {
        return $this->product?->brand ?? $this->bookingItem?->product?->brand;
    }
}
