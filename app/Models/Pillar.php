<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pillar extends Model
{
    protected $table = 'tbl_pillars';

    protected $fillable = [
        'pillar_number',
        'pillar_name',
        'pillar_key',
        'is_active',
        'sort_order',
    ];

    protected $casts = [
        'is_active'  => 'boolean',
        'sort_order' => 'integer',
    ];

    /**
     * Get all active pillars as [number => label] for dropdowns.
     */
    public static function dropdown(): array
    {
        return static::where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('pillar_number')
            ->pluck('pillar_name', 'pillar_number')
            ->toArray();
    }
}
