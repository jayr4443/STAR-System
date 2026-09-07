<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Pillar extends Model
{
    private const ACTIVE_LIST_CACHE = 'pillars.active.list.v1';
    private const ALL_LIST_CACHE = 'pillars.all.list.v1';
    private const DROPDOWN_CACHE = 'pillars.active.dropdown.v1';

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
        return Cache::remember(self::DROPDOWN_CACHE, 3600, fn() => static::where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('pillar_number')
            ->pluck('pillar_name', 'pillar_number')
            ->toArray());
    }

    public static function activeList()
    {
        return Cache::remember(self::ACTIVE_LIST_CACHE, 3600, fn() => static::where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('pillar_number')
            ->get());
    }

    public static function allList()
    {
        return Cache::remember(self::ALL_LIST_CACHE, 3600, fn() => static::orderBy('sort_order')
            ->orderBy('pillar_number')
            ->get());
    }

    protected static function booted(): void
    {
        $forget = static function (): void {
            Cache::forget(self::ACTIVE_LIST_CACHE);
            Cache::forget(self::ALL_LIST_CACHE);
            Cache::forget(self::DROPDOWN_CACHE);
            Cache::forget('active_pillars');
        };

        static::saved($forget);
        static::deleted($forget);
    }
}
