<?php

use App\Models\Picklist;
use App\Models\PicklistItem;
use App\Models\Booking;

beforeEach(function () {
    // Create a test booking first
    $this->booking = Booking::factory()->create();
});

it('can generate picklist number', function () {
    $picklist = Picklist::create([
        'picklist_number' => Picklist::generateNumber(),
        'booking_id' => $this->booking->id,
        'do_number' => 'DO-TEST-001',
        'status' => 'draft',
        'created_by' => 1,
    ]);
    
    expect($picklist->picklist_number)->toMatch('/^PL-\d{8}-\d{6}$/');
});

it('has many items', function () {
    $picklist = Picklist::create([
        'picklist_number' => Picklist::generateNumber(),
        'booking_id' => $this->booking->id,
        'do_number' => 'DO-TEST-002',
        'status' => 'draft',
        'created_by' => 1,
    ]);
    
    PicklistItem::create([
        'picklist_id' => $picklist->id,
        'item_number' => '001',
        'material_code' => 'TEST001',
        'material_description' => 'Test Item',
        'quantity' => 10,
        'unit_of_measure' => 'PC',
        'status' => 'pending',
    ]);
    
    expect($picklist->items)->toHaveCount(1);
});

it('belongs to a booking', function () {
    $picklist = Picklist::create([
        'picklist_number' => Picklist::generateNumber(),
        'booking_id' => $this->booking->id,
        'do_number' => 'DO-TEST-003',
        'status' => 'draft',
        'created_by' => 1,
    ]);
    
    expect($picklist->booking)->toBeInstanceOf(Booking::class);
});