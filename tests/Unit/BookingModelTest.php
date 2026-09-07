<?php

use App\Models\Booking;

// ─── Status helpers ────────────────────────────────────────────────────────────

it('returns true for isBooked when status is booked', function () {
    $booking = new Booking(['status' => Booking::STATUS_BOOKED]);
    expect($booking->isBooked())->toBeTrue();
});

it('returns true for isBooked when status is in_queue', function () {
    $booking = new Booking(['status' => Booking::STATUS_IN_QUEUE]);
    expect($booking->isBooked())->toBeTrue();
});

it('returns true for isBooked when status is picklisted', function () {
    $booking = new Booking(['status' => Booking::STATUS_PICKLISTED]);
    expect($booking->isBooked())->toBeTrue();
});

it('returns true for isBooked when status is completed', function () {
    $booking = new Booking(['status' => Booking::STATUS_COMPLETED]);
    expect($booking->isBooked())->toBeTrue();
});

it('returns false for isBooked when status is pending', function () {
    $booking = new Booking(['status' => Booking::STATUS_PENDING]);
    expect($booking->isBooked())->toBeFalse();
});

it('returns false for isBooked when status is cancelled', function () {
    $booking = new Booking(['status' => Booking::STATUS_CANCELLED]);
    expect($booking->isBooked())->toBeFalse();
});

// ─── canEdit ──────────────────────────────────────────────────────────────────

it('can be edited only when status is pending', function () {
    $pending   = new Booking(['status' => Booking::STATUS_PENDING]);
    $booked    = new Booking(['status' => Booking::STATUS_BOOKED]);
    $cancelled = new Booking(['status' => Booking::STATUS_CANCELLED]);

    expect($pending->canEdit())->toBeTrue()
        ->and($booked->canEdit())->toBeFalse()
        ->and($cancelled->canEdit())->toBeFalse();
});

// ─── isStarDr ─────────────────────────────────────────────────────────────────

it('identifies STAR DR by sales organization starting with 1', function () {
    $star    = new Booking(['sales_organization' => '1XXX']);
    $nonStar = new Booking(['sales_organization' => '2XXX']);

    expect($star->isStarDr())->toBeTrue()
        ->and($nonStar->isStarDr())->toBeFalse();
});

// ─── Status constants ─────────────────────────────────────────────────────────

it('has all expected status constants defined', function () {
    expect(Booking::STATUS_PENDING)->toBe('pending')
        ->and(Booking::STATUS_BOOKED)->toBe('booked')
        ->and(Booking::STATUS_IN_QUEUE)->toBe('in_queue')
        ->and(Booking::STATUS_COMPLETED)->toBe('completed')
        ->and(Booking::STATUS_CANCELLED)->toBe('cancelled');
});

// ─── Table name ───────────────────────────────────────────────────────────────

it('uses the correct database table', function () {
    expect((new Booking())->getTable())->toBe('tbl_bookings');
});

// ─── Fillable fields ──────────────────────────────────────────────────────────

it('has all required fillable fields', function () {
    $fillable = (new Booking())->getFillable();

    expect($fillable)->toContain('so_number')
        ->and($fillable)->toContain('do_number')
        ->and($fillable)->toContain('sold_to')
        ->and($fillable)->toContain('status')
        ->and($fillable)->toContain('notes')
        ->and($fillable)->toContain('storage_location');
});
