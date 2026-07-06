<?php

use App\Models\Picklist;
use App\Models\PicklistItem;

it('can generate picklist number', function () {
    $picklist = Picklist::factory()->create();
    
    expect($picklist->picklist_number)->toMatch('/^PL-\d{8}-\d{6}$/');
});

it('has many items', function () {
    $picklist = Picklist::factory()->create();
    PicklistItem::factory()->count(3)->create(['picklist_id' => $picklist->id]);
    
    expect($picklist->items)->toHaveCount(3);
});

it('belongs to a booking', function () {
    $picklist = Picklist::factory()->create();
    
    expect($picklist->booking)->not->toBeNull();
});