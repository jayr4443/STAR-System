<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProductPrice extends Model
{
    protected $table = 'tbl_product_prices';

    protected $fillable = [
        'product_id',
        'pillar_id',
        'unit_price',
        'margin_limit',
        'discount_zds1_max',
        'discount_zds2_max',
        'discount_zds3_max',
        'effective_from',
        'effective_to',
        'is_active',
        'created_by',
        'notes',
    ];

    protected $casts = [
        'effective_from'    => 'date',
        'effective_to'      => 'date',
        'is_active'         => 'boolean',
        'unit_price'        => 'decimal:2',
        'margin_limit'      => 'decimal:2',
        'discount_zds1_max' => 'decimal:2',
        'discount_zds2_max' => 'decimal:2',
        'discount_zds3_max' => 'decimal:2',
    ];

    public function product() { return $this->belongsTo(Product::class, 'product_id'); }
    public function pillar() { return $this->belongsTo(Pillar::class, 'pillar_id'); }
    public function creator() { return $this->belongsTo(User::class, 'created_by'); }

    public function getMaterialCodeAttribute(): ?string { return $this->product?->material_code; }
    public function getMaterialDescriptionAttribute(): ?string { return $this->product?->material_description; }
    public function getBrandAttribute(): ?string { return $this->product?->brand; }
    public function getUnitOfMeasureAttribute(): ?string { return $this->product?->unit_of_measure; }
    public function getPillarNumberAttribute(): ?string { return $this->pillar?->pillar_number; }
    public function getPillarNameAttribute(): ?string { return $this->pillar?->pillar_name; }

    public function validateDiscounts(float $zds1, float $zds2, float $zds3): array
    {
        $errors = [];
        if ($zds1 > $this->discount_zds1_max) $errors[] = "ZDS1 ({$zds1}%) exceeds maximum allowed ({$this->discount_zds1_max}%)";
        if ($zds2 > $this->discount_zds2_max) $errors[] = "ZDS2 ({$zds2}%) exceeds maximum allowed ({$this->discount_zds2_max}%)";
        if ($zds3 > $this->discount_zds3_max) $errors[] = "ZDS3 ({$zds3}%) exceeds maximum allowed ({$this->discount_zds3_max}%)";

        $netAfterDiscounts = $this->unit_price * (1 - $zds1 / 100) * (1 - $zds2 / 100) * (1 - $zds3 / 100);
        if ($netAfterDiscounts < ($this->unit_price * $this->margin_limit / 100)) {
            $errors[] = "Combined discounts violate margin limit of {$this->margin_limit}% for this product";
        }
        return $errors;
    }
}
