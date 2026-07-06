<?php

use App\Models\Booking;
use App\Models\BookingItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

// Helper: create a persisted user (required FK for bookings.created_by)
function makeUser(array $attrs = []): User
{
    return User::create(array_merge([
        'name'     => 'Test User',
        'username' => 'testuser_' . uniqid(),
        'email'    => 'test_' . uniqid() . '@cbkhi.local',
        'password' => bcrypt('password'),
    ], $attrs));
}

// Helper: create a minimal booking
function makeBooking(User $user, array $attrs = []): Booking
{
    return Booking::create(array_merge([
        'so_number'    => 'DR-' . uniqid(),
        'sales_organization' => '1XXX',
        'pillar'            => 'gentrade_20',
        'sold_to'           => '1001',
        'storage_location'  => '1001',
        'status'            => Booking::STATUS_PENDING,
        'created_by'        => $user->id,
    ], $attrs));
}

// ─── Create ───────────────────────────────────────────────────────────────────

it('can create a booking with minimum required fields', function () {
    $user    = makeUser();
    $booking = makeBooking($user);

    expect($booking->exists)->toBeTrue()
        ->and($booking->status)->toBe(Booking::STATUS_PENDING)
        ->and($booking->sales_organization)->toBe('1XXX');
});

it('persists notes on a booking', function () {
    $user    = makeUser();
    $booking = makeBooking($user, ['notes' => 'RUSH ORDER']);

    expect(Booking::find($booking->id)->notes)->toBe('RUSH ORDER');
});

it('stores do_number separately from so_number', function () {
    $user    = makeUser();
    $booking = makeBooking($user, [
        'do_number' => '5610013929',
    ]);

    $fresh = Booking::find($booking->id);
    expect($fresh->do_number)->toBe('5610013929')
        ->and($fresh->so_number)->not->toBe('5610013929');
});

// ─── Status transitions ───────────────────────────────────────────────────────

it('can transition from pending to booked', function () {
    $user    = makeUser();
    $booking = makeBooking($user);

    $booking->update(['status' => Booking::STATUS_BOOKED]);
    expect(Booking::find($booking->id)->status)->toBe(Booking::STATUS_BOOKED);
});

it('can transition to cancelled', function () {
    $user    = makeUser();
    $booking = makeBooking($user, ['status' => Booking::STATUS_BOOKED]);

    $booking->update(['status' => Booking::STATUS_CANCELLED]);
    expect(Booking::find($booking->id)->status)->toBe(Booking::STATUS_CANCELLED);
});

it('cannot be edited once booked (canEdit returns false)', function () {
    $user    = makeUser();
    $booking = makeBooking($user, ['status' => Booking::STATUS_BOOKED]);

    expect($booking->canEdit())->toBeFalse();
});

// ─── Items relationship ───────────────────────────────────────────────────────

it('can attach items to a booking', function () {
    $user    = makeUser();
    $booking = makeBooking($user);

    BookingItem::create([
        'booking_id'           => $booking->id,
        'item_number'          => '10',
        'material_code'        => 'WH72715',
        'material_description' => 'STAND FAN METAL GRILL PW01',
        'quantity'             => 5,
        'unit_of_measure'      => 'UNT',
        'unit_price'           => 8000.00,
        'total_amount'         => 40000.00,
    ]);

    expect($booking->items()->count())->toBe(1)
        ->and($booking->items()->first()->material_code)->toBe('WH72715');
});

it('calculates grand total from items', function () {
    $user    = makeUser();
    $booking = makeBooking($user);

    BookingItem::create([
        'booking_id'           => $booking->id,
        'item_number'          => '10',
        'material_code'        => 'MAT001',
        'material_description' => 'Item A',
        'quantity'             => 2,
        'unit_of_measure'      => 'PC',
        'unit_price'           => 343.00,
        'total_amount'         => 686.00,
    ]);
    BookingItem::create([
        'booking_id'           => $booking->id,
        'item_number'          => '20',
        'material_code'        => 'MAT002',
        'material_description' => 'Item B',
        'quantity'             => 2,
        'unit_of_measure'      => 'PC',
        'unit_price'           => 343.00,
        'total_amount'         => 686.00,
    ]);

    $grandTotal = $booking->items->sum('total_amount');
    expect($grandTotal)->toBe(1372.00);
});

// ─── Soft delete ──────────────────────────────────────────────────────────────

it('soft-deletes a booking and hides it from normal queries', function () {
    $user    = makeUser();
    $booking = makeBooking($user);
    $id      = $booking->id;

    $booking->delete();

    expect(Booking::find($id))->toBeNull()
        ->and(Booking::withTrashed()->find($id))->not->toBeNull();
});

// ─── Scoping ──────────────────────────────────────────────────────────────────

it('can filter bookings by status', function () {
    $user = makeUser();
    makeBooking($user, ['so_number' => 'DR-PEND-1', 'status' => Booking::STATUS_PENDING]);
    makeBooking($user, ['so_number' => 'DR-BOOK-1', 'status' => Booking::STATUS_BOOKED]);
    makeBooking($user, ['so_number' => 'DR-BOOK-2', 'status' => Booking::STATUS_BOOKED]);

    $pending = Booking::where('status', Booking::STATUS_PENDING)->count();
    $booked  = Booking::where('status', Booking::STATUS_BOOKED)->count();

    expect($pending)->toBe(1)
        ->and($booked)->toBe(2);
});

it('can search bookings by sold_to_name', function () {
    $user = makeUser();
    makeBooking($user, ['so_number' => 'DR-S1', 'sold_to_name' => 'BUILTSAFE INC.']);
    makeBooking($user, ['so_number' => 'DR-S2', 'sold_to_name' => 'BUENDIA HDWE']);

    $results = Booking::where('sold_to_name', 'like', '%BUILTSAFE%')->get();
    expect($results)->toHaveCount(1)
        ->and($results->first()->sold_to_name)->toBe('BUILTSAFE INC.');
});

it('can search bookings by do_number (SO#)', function () {
    $user = makeUser();
    makeBooking($user, ['so_number' => 'DR-X1', 'do_number' => '4011008050']);
    makeBooking($user, ['so_number' => 'DR-X2', 'do_number' => '5610013929']);

    $result = Booking::where('do_number', '4011008050')->first();
    expect($result)->not->toBeNull()
        ->and($result->do_number)->toBe('4011008050');
});
