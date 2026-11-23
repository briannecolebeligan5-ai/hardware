<?php

use App\Models\User;
use Laravel\Fortify\Features;

beforeEach(function () {
    $this->skipUnlessFortifyHas(Features::registration());
});

test('registration screen can be rendered', function () {
    $response = $this->get(route('register'));

    $response->assertOk();
});

test('new users can register', function () {
    $response = $this->post(route('register.store'), [
        'name' => 'Test User',
        'email' => 'test@example.com',
        'phone' => '09171234567',
        'address_line' => '12 Orange Street',
        'city' => 'Quezon City',
        'province' => 'Metro Manila',
        'postal_code' => '1100',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $user = User::query()->where('email', 'test@example.com')->firstOrFail();

    $this->assertAuthenticatedAs($user);
    $this->assertDatabaseHas('user_addresses', [
        'user_id' => $user->id,
        'phone' => '09171234567',
        'address_line' => '12 Orange Street',
        'is_default' => true,
    ]);
    $this->assertDatabaseHas('activity_logs', [
        'actor_id' => $user->id,
        'action' => 'customer.registered',
    ]);
    $response->assertRedirect(route('dashboard', absolute: false));
});

test('registration requires customer contact and delivery details', function () {
    $this->post(route('register.store'), [
        'name' => 'Incomplete Customer',
        'email' => 'incomplete@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ])->assertSessionHasErrors([
        'phone',
        'address_line',
        'city',
        'province',
    ]);

    $this->assertDatabaseMissing('users', ['email' => 'incomplete@example.com']);
});
