<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Discount extends Model
{
    protected $table = 'tbl_discounts';

    protected $fillable = [
        'product_id',
        'pillar_id',
        'max_value_pct',
        'zslp',
        'valid_from',
        'valid_to',
        'is_active',
        'notes',
        'created_by',
    ];

    protected $casts = [
        'valid_from'    => 'date',
        'valid_to'      => 'date',
        'is_active'     => 'boolean',
        'max_value_pct' => 'decimal:6',
        'zslp'          => 'decimal:2',
    ];

    public static array $sortableFields = [
        'product_id',
        'pillar_id',
        'max_value_pct',
        'zslp',
        'valid_from',
        'valid_to',
        'is_active',
    ];

    public function product()
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    public function pillarRelation()
    {
        return $this->belongsTo(Pillar::class, 'pillar_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function getMaterialCodeAttribute(): ?string
    {
        return $this->product?->material_code;
    }

    public function getBrandAttribute(): ?string
    {
        return $this->product?->brand;
    }

    public function getPillarAttribute(): ?string
    {
        return $this->pillarRelation?->pillar_number;
    }

    public function getPillarNameAttribute(): ?string
    {
        return $this->pillarRelation?->pillar_name;
    }

    public function isCurrentlyValid(): bool
    {
        $today = now()->toDateString();

        return $this->is_active
            && $this->valid_from
            && $this->valid_from->toDateString() <= $today
            && ($this->valid_to === null || $this->valid_to->toDateString() >= $today);
    }

    public static function findForProduct(int $productId, int $pillarId): ?self
    {
        return static::where('product_id', $productId)
            ->where('pillar_id', $pillarId)
            ->where('is_active', true)
            ->where('valid_from', '<=', now()->toDateString())
            ->where(fn ($q) => $q->whereNull('valid_to')->orWhere('valid_to', '>=', now()->toDateString()))
            ->latest('valid_from')
            ->first();
    }

    public static function findForMaterial(string $materialCode, int $pillarNumber): ?self
    {
        $product = Product::where('material_code', strtoupper(trim($materialCode)))->first();
        $pillar = Pillar::where('pillar_number', (string) $pillarNumber)->first();

        if (!$product || !$pillar) {
            return null;
        }

        return static::findForProduct($product->id, $pillar->id);
    }
}