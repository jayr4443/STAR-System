<?php

use App\Models\Booking;
use App\Models\BookingItem;
use App\Models\DeliveryDocument;
use App\Models\Role;
use App\Models\User;

// Helpers
function docUser(): User
{
    $role = Role::firstOrCreate(['slug' => 'sales_admin'], ['name' => 'Sales Admin']);
    return User::create([
        'name'     => 'Doc User',
        'username' => 'docuser_' . uniqid(),
        'email'    => 'docuser_' . uniqid() . '@cbkhi.local',
        'password' => bcrypt('password'),
        'role_id'  => $role->id,
    ]);
}

function docBooking(User $user, array $attrs = []): Booking
{
    return Booking::create(array_merge([
        'so_number'     => 'DR-DOC-' . uniqid(),
        'do_number'          => '4011008050',
        'sales_organization' => '1XXX',
        'pillar'             => 'gentrade_20',
        'sold_to'            => '165',
        'sold_to_name'       => 'BUENDIA HDWE & CONSTRUCTION',
        'storage_location'   => 'PW01',
        'status'             => Booking::STATUS_COMPLETED,
        'created_by'         => $user->id,
    ], $attrs));
}

function docDocument(Booking $booking, User $generator): DeliveryDocument
{
    return DeliveryDocument::create([
        'document_number' => 'SO-' . uniqid(),
        'booking_id'      => $booking->id,
        'type'            => 'dr_document',
        'so_number'  => $booking->so_number,
        'do_number'       => $booking->do_number,
        'sold_to'         => $booking->sold_to,
        'total_amount'    => 28000.00,
        'generated_by'    => $generator->id,
        'status'          => 'generated',
    ]);
}

// ─── Document creation ────────────────────────────────────────────────────────

it('can create a delivery document linked to a booking', function () {
    $user     = docUser();
    $booking  = docBooking($user);
    $document = docDocument($booking, $user);

    expect($document->exists)->toBeTrue()
        ->and($document->booking_id)->toBe($booking->id)
        ->and($document->total_amount)->toBe(28000.00);
});

it('stores the do_number on the document', function () {
    $user     = docUser();
    $booking  = docBooking($user);
    $document = docDocument($booking, $user);

    expect(DeliveryDocument::find($document->id)->do_number)->toBe('4011008050');
});

// ─── Print route ──────────────────────────────────────────────────────────────

it('renders the Sales Order print page with company name', function () {
    $user     = docUser();
    $booking  = docBooking($user);
    $document = docDocument($booking, $user);

    $response = $this->actingAs($user)->get("/documents/{$document->id}/print");
    $response->assertStatus(200)
             ->assertSee('Co Ban Kiat Hardware')
             ->assertSee('Sales Order No.');
});

it('shows the correct SO number on the print page', function () {
    $user     = docUser();
    $booking  = docBooking($user);
    $document = docDocument($booking, $user);

    $response = $this->actingAs($user)->get("/documents/{$document->id}/print");
    $response->assertSee('4011008050');
});

it('shows customer name on the print page', function () {
    $user     = docUser();
    $booking  = docBooking($user);
    $document = docDocument($booking, $user);

    $response = $this->actingAs($user)->get("/documents/{$document->id}/print");
    $response->assertSee('BUENDIA HDWE');
});

it('shows items table on the print page', function () {
    $user    = docUser();
    $booking = docBooking($user);

    BookingItem::create([
        'booking_id'           => $booking->id,
        'item_number'          => '10',
        'material_code'        => 'WH72715',
        'material_description' => 'STAND FAN METAL GRILL PW01 20 150W BLK/SVR',
        'quantity'             => 5,
        'unit_of_measure'      => 'UNT',
        'unit_price'           => 8000.00,
        'total_amount'         => 28000.00,
    ]);

    $document = docDocument($booking, $user);
    $response = $this->actingAs($user)->get("/documents/{$document->id}/print");
    $response->assertSee('WH72715')
             ->assertSee('STAND FAN');
});

it('returns 404 for non-existent document', function () {
    $user     = docUser();
    $response = $this->actingAs($user)->get('/documents/99999/print');
    $response->assertStatus(404);
});

// ─── Document relationship ────────────────────────────────────────────────────

it('a booking can have multiple documents', function () {
    $user    = docUser();
    $booking = docBooking($user);

    docDocument($booking, $user);
    DeliveryDocument::create([
        'document_number' => 'SO-EXTRA-' . uniqid(),
        'booking_id'      => $booking->id,
        'type'            => 'deliverable',
        'so_number'  => $booking->so_number,
        'sold_to'         => $booking->sold_to,
        'total_amount'    => 0,
        'generated_by'    => $user->id,
        'status'          => 'generated',
    ]);

    expect($booking->documents()->count())->toBe(2);
});

it('soft-deletes a document', function () {
    $user     = docUser();
    $booking  = docBooking($user);
    $document = docDocument($booking, $user);
    $id       = $document->id;

    $document->delete();

    expect(DeliveryDocument::find($id))->toBeNull()
        ->and(DeliveryDocument::withTrashed()->find($id))->not->toBeNull();
});
