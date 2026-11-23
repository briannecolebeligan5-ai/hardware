<?php

use App\Models\User;
use App\Models\UserAddress;

test('customers can save multiple delivery addresses and the first becomes default', function () {
    $customer = User::factory()->create();
    $addressData = [
        'label' => 'Home',
        'recipient_name' => 'Avery Customer',
        'phone' => '09171234567',
        'address_line' => '12 Orange Street',
        'city' => 'Quezon City',
        'province' => 'Metro Manila',
        'postal_code' => '1100',
        'is_default' => false,
    ];

    $this->from(route('home'))
        ->actingAs($customer)
        ->post(route('addresses.store'), $addressData)
        ->assertRedirect(route('home'))
        ->assertSessionHasNoErrors();

    $this->assertDatabaseHas('user_addresses', [
        'user_id' => $customer->id,
        'label' => 'Home',
        'is_default' => true,
    ]);
    $this->assertDatabaseHas('activity_logs', [
        'actor_id' => $customer->id,
        'action' => 'address.created',
    ]);

    $this->from(route('home'))
        ->actingAs($customer)
        ->post(route('addresses.store'), [
            ...$addressData,
            'label' => 'Work',
            'address_line' => '88 Market Street',
            'is_default' => false,
        ])
        ->assertRedirect(route('home'))
        ->assertSessionHasNoErrors();

    expect($customer->addresses()->count())->toBe(2);
});

test('customers can edit an address and make it the default', function () {
    $customer = User::factory()->create();
    $homeAddress = UserAddress::factory()->for($customer)->create([
        'label' => 'Home',
        'is_default' => true,
    ]);
    $workAddress = UserAddress::factory()->for($customer)->create([
        'label' => 'Work',
        'is_default' => false,
    ]);

    $this->from(route('home'))
        ->actingAs($customer)
        ->patch(route('addresses.update', $workAddress), [
            'label' => 'Office',
            'recipient_name' => 'Avery Customer',
            'phone' => '09171234567',
            'address_line' => '88 Market Street',
            'city' => 'Makati',
            'province' => 'Metro Manila',
            'postal_code' => '1200',
            'is_default' => true,
        ])
        ->assertRedirect(route('home'))
        ->assertSessionHasNoErrors();

    $this->assertDatabaseHas('user_addresses', [
        'id' => $workAddress->id,
        'label' => 'Office',
        'city' => 'Makati',
        'is_default' => true,
    ]);
    expect($homeAddress->fresh()->is_default)->toBeFalse();
    $this->assertDatabaseHas('activity_logs', [
        'actor_id' => $customer->id,
        'action' => 'address.updated',
    ]);
});

test('removing the default address promotes another saved address', function () {
    $customer = User::factory()->create();
    $defaultAddress = UserAddress::factory()->for($customer)->create([
        'is_default' => true,
    ]);
    $otherAddress = UserAddress::factory()->for($customer)->create([
        'is_default' => false,
    ]);

    $this->from(route('home'))
        ->actingAs($customer)
        ->delete(route('addresses.destroy', $defaultAddress))
        ->assertRedirect(route('home'));

    $this->assertDatabaseMissing('user_addresses', ['id' => $defaultAddress->id]);
    expect($otherAddress->fresh()->is_default)->toBeTrue();
    $this->assertDatabaseHas('activity_logs', [
        'actor_id' => $customer->id,
        'action' => 'address.deleted',
    ]);
});

test('customers cannot edit another customers address', function () {
    $customer = User::factory()->create();
    $otherAddress = UserAddress::factory()->create();

    $this->actingAs($customer)
        ->patch(route('addresses.update', $otherAddress), [
            'label' => 'Stolen',
            'recipient_name' => 'Avery Customer',
            'phone' => '09171234567',
            'address_line' => '12 Orange Street',
            'city' => 'Quezon City',
            'province' => 'Metro Manila',
            'postal_code' => '1100',
            'is_default' => true,
        ])
        ->assertNotFound();

    $this->assertDatabaseHas('user_addresses', [
        'id' => $otherAddress->id,
        'label' => $otherAddress->label,
    ]);
});

test('customers cannot remove another customers address', function () {
    $customer = User::factory()->create();
    $otherAddress = UserAddress::factory()->create();

    $this->actingAs($customer)
        ->delete(route('addresses.destroy', $otherAddress))
        ->assertNotFound();

    $this->assertDatabaseHas('user_addresses', ['id' => $otherAddress->id]);
});

test('guests must sign in before saving a delivery address', function () {
    $this->post(route('addresses.store'), [])
        ->assertRedirect(route('login'));
});

test('customers must provide the required delivery details', function () {
    $customer = User::factory()->create();

    $this->from(route('home'))
        ->actingAs($customer)
        ->post(route('addresses.store'), [
            'label' => 'Home',
            'recipient_name' => '',
            'phone' => '',
            'address_line' => '',
            'city' => '',
            'province' => '',
        ])
        ->assertSessionHasErrors([
            'recipient_name',
            'phone',
            'address_line',
            'city',
            'province',
        ]);

    $this->assertDatabaseCount('user_addresses', 0);
});
