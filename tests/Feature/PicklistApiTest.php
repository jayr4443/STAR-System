<?php

use App\Models\Picklist;
use App\Models\Booking;
use App\Models\User;

beforeEach(function () {
    // Create a test user and authenticate
    $this->user = User::factory()->create(['role' => 'dpc']);
    $this->actingAs($this->user);
});

it('can list picklists', function () {
    Picklist::factory()->count(3)->create();
    
    $response = $this->getJson('/api/picklists');
    
    $response->assertStatus(200)
             ->assertJsonStructure([
                 'data' => [
                     '*' => ['id', 'picklist_number', 'status']
                 ]
             ]);
});

it('can create a picklist from a booking', function () {
    $booking = Booking::factory()->create(['status' => 'booked']);
    
    $response = $this->postJson('/api/picklists', [
        'do_number' => $booking->do_number,
        'notes' => 'Test picklist'
    ]);
    
    $response->assertStatus(201)
             ->assertJsonPath('data.status', 'draft');
});

it('can view a picklist', function () {
    $picklist = Picklist::factory()->create();
    
    $response = $this->getJson("/api/picklists/{$picklist->id}");
    
    $response->assertStatus(200)
             ->assertJsonPath('data.id', $picklist->id);
});

it('can mark picklist as printed', function () {
    $picklist = Picklist::factory()->create(['status' => 'draft']);
    
    $response = $this->patchJson("/api/picklists/{$picklist->id}/print");
    
    $response->assertStatus(200)
             ->assertJsonPath('data.status', 'printed');
});