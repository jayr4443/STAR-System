<?php

use App\Models\Booking;
use App\Models\Role;
use App\Models\User;

// Helper: create role
function makeRole(string $name): Role
{
    return Role::firstOrCreate(
        ['slug' => $name],
        ['name' => ucwords(str_replace('_', ' ', $name))]
    );
}

// Helper: create authenticated user with a role
function makeAuthUser(string $roleName = 'sales_admin'): User
{
    $role = makeRole($roleName);
    $user = User::create([
        'name'     => 'Test User',
        'username' => 'user_' . uniqid(),
        'email'    => 'user_' . uniqid() . '@cbkhi.local',
        'password' => bcrypt('password'),
        'role_id'  => $role->id,
    ]);
    return $user;
}

// ─── Guest redirects ──────────────────────────────────────────────────────────

it('redirects unauthenticated users from dashboard to login', function () {
    $response = $this->get('/dashboard');
    $response->assertRedirect('/login');
});

it('redirects unauthenticated users from bookings to login', function () {
    $response = $this->get('/bookings');
    $response->assertRedirect('/login');
});

it('redirects unauthenticated users from picklists to login', function () {
    $response = $this->get('/picklists');
    $response->assertRedirect('/login');
});

// ─── Login page ───────────────────────────────────────────────────────────────

it('shows login page for guests', function () {
    $response = $this->get('/login');
    $response->assertStatus(200);
});

it('redirects authenticated users away from login', function () {
    $user = makeAuthUser();
    $response = $this->actingAs($user)->get('/login');
    $response->assertRedirect();
});

// ─── Dashboard ────────────────────────────────────────────────────────────────

it('shows dashboard to authenticated users', function () {
    $user     = makeAuthUser();
    $response = $this->actingAs($user)->get('/dashboard');
    $response->assertStatus(200);
});

// ─── Print DR route ───────────────────────────────────────────────────────────

it('renders print DR page for an existing booking', function () {
    $user    = makeAuthUser();
    $booking = Booking::create([
        'so_number'     => 'DR-PRINT-001',
        'sales_organization' => '1XXX',
        'pillar'             => 'gentrade_20',
        'sold_to'            => '3298',
        'sold_to_name'       => 'SUN & RAIN TRADING',
        'storage_location'   => '1001',
        'status'             => Booking::STATUS_BOOKED,
        'created_by'         => $user->id,
    ]);

    $response = $this->actingAs($user)->get("/bookings/{$booking->id}/print-dr");
    $response->assertStatus(200)
             ->assertSee('CO BAN KIAT HARDWARE, INC.')
             ->assertSee('DELIVERY ORDER');
});

it('returns 404 for a non-existent booking print', function () {
    $user     = makeAuthUser();
    $response = $this->actingAs($user)->get('/bookings/99999/print-dr');
    $response->assertStatus(404);
});

// ─── Logout ───────────────────────────────────────────────────────────────────

it('logs out an authenticated user', function () {
    $user     = makeAuthUser();
    $response = $this->actingAs($user)->post('/logout');
    $response->assertRedirect('/login');
    $this->assertGuest();
});
