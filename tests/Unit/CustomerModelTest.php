<?php

use App\Models\Customer;

it('uses the correct database table', function () {
    expect((new Customer())->getTable())->toBe('tbl_customers');
});

it('casts is_active as boolean', function () {
    $casts = (new Customer())->getCasts();
    expect($casts)->toHaveKey('is_active')
        ->and($casts['is_active'])->toBe('boolean');
});

it('casts pillar as integer', function () {
    $casts = (new Customer())->getCasts();
    expect($casts)->toHaveKey('pillar')
        ->and($casts['pillar'])->toBe('integer');
});

it('has expected sortable fields', function () {
    expect(Customer::$sortableFields)->toContain('bp_code')
        ->and(Customer::$sortableFields)->toContain('name')
        ->and(Customer::$sortableFields)->toContain('pillar');
});

it('requires a name in fillable', function () {
    expect((new Customer())->getFillable())->toContain('name');
});
