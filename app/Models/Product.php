<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    protected $table = 'tbl_products';

    protected $fillable = [
        'material_code',
        'material_description',
        'brand',
        'category',
        'unit_of_measure',
        'storage_location',
        'is_active',
        'notes',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function prices()
    {
        return $this->hasMany(ProductPrice::class);
    }

    public function activePrice()
    {
        return $this->hasOne(ProductPrice::class)
            ->where('is_active', true)
            ->latest();
    }

    public function bookingItems()
    {
        return $this->hasMany(BookingItem::class, 'product_id');
    }
}
