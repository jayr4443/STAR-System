<?php

use App\Models\Customer;

// ─── Create & Read ────────────────────────────────────────────────────────────

it('can create a customer with required fields', function () {
    $customer = Customer::create([
        'name'    => 'BUILTSAFE INC.',
        'bp_code' => 3298,
        'pillar'  => 20,
    ]);

    expect($customer->exists)->toBeTrue()
        ->and($customer->name)->toBe('BUILTSAFE INC.')
        ->and($customer->bp_code)->toBe(3298);
});

it('defaults is_active to true', function () {
    $customer = Customer::create([
        'name'   => 'TEST CUSTOMER',
        'pillar' => 20,
    ]);

    expect($customer->is_active)->toBeTrue();
});

it('can create an inactive customer', function () {
    $customer = Customer::create([
        'name'      => 'OLD ACCOUNT',
        'pillar'    => 20,
        'is_active' => false,
    ]);

    expect(Customer::find($customer->id)->is_active)->toBeFalse();
});

// ─── Search ───────────────────────────────────────────────────────────────────

it('can search customers by name', function () {
    Customer::create(['name' => 'BUILTSAFE INC.', 'pillar' => 20]);
    Customer::create(['name' => 'BUENDIA HDWE & CONSTRUCTION', 'pillar' => 20]);

    $results = Customer::where('name', 'like', '%BUILTSAFE%')->get();
    expect($results)->toHaveCount(1);
});

it('can search customers by bp_code', function () {
    Customer::create(['name' => 'SUN & RAIN TRADING', 'bp_code' => 3298, 'pillar' => 20]);
    Customer::create(['name' => 'ANOTHER CORP', 'bp_code' => 1234, 'pillar' => 70]);

    $result = Customer::where('bp_code', 3298)->first();
    expect($result->name)->toBe('SUN & RAIN TRADING');
});

it('can filter active customers only', function () {
    Customer::create(['name' => 'ACTIVE 1', 'pillar' => 20, 'is_active' => true]);
    Customer::create(['name' => 'ACTIVE 2', 'pillar' => 20, 'is_active' => true]);
    Customer::create(['name' => 'INACTIVE', 'pillar' => 20, 'is_active' => false]);

    $active = Customer::where('is_active', true)->count();
    expect($active)->toBe(2);
});

// ─── Pillar ───────────────────────────────────────────────────────────────────

it('can filter customers by pillar', function () {
    Customer::create(['name' => 'GEN TRADE CO', 'pillar' => 20]);
    Customer::create(['name' => 'GEN TRADE 2', 'pillar' => 20]);
    Customer::create(['name' => 'NEW MARKET CO', 'pillar' => 70]);

    expect(Customer::where('pillar', 20)->count())->toBe(2)
        ->and(Customer::where('pillar', 70)->count())->toBe(1);
});

// ─── Soft delete ──────────────────────────────────────────────────────────────

it('soft-deletes a customer', function () {
    $customer = Customer::create(['name' => 'TO DELETE', 'pillar' => 20]);
    $id       = $customer->id;

    $customer->delete();

    expect(Customer::find($id))->toBeNull()
        ->and(Customer::withTrashed()->find($id))->not->toBeNull();
});
