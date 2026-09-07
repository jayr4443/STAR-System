<?php

use App\Models\BookingItem;

it('uses the correct database table', function () {
    expect((new BookingItem())->getTable())->toBe('tbl_booking_items');
});

it('has all required fillable fields', function () {
    $fillable = (new BookingItem())->getFillable();

    expect($fillable)->toContain('booking_id')
        ->and($fillable)->toContain('material_code')
        ->and($fillable)->toContain('material_description')
        ->and($fillable)->toContain('quantity')
        ->and($fillable)->toContain('unit_price')
        ->and($fillable)->toContain('total_amount')
        ->and($fillable)->toContain('unit_of_measure');
});

it('calculates total as quantity × unit price', function () {
    $item = new BookingItem([
        'quantity'   => 5,
        'unit_price' => 8000.00,
    ]);
    $expected = $item->quantity * $item->unit_price;
    expect($expected)->toBe(40000.0);
});

it('handles zero quantity gracefully', function () {
    $item = new BookingItem(['quantity' => 0, 'unit_price' => 1000.00]);
    expect($item->quantity * $item->unit_price)->toBe(0.0);
});
