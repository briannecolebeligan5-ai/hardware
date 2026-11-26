<?php

use App\Models\User;

test('guests can view the landing page and the shop catalog', function () {
    $this->get(route('landing'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('Landing'));

    $this->get(route('home'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('Welcome'));
});

test('authenticated customers are redirected away from the guest landing page', function () {
    $customer = User::factory()->create();

    $this->actingAs($customer)
        ->get(route('landing'))
        ->assertRedirect(route('dashboard'));
});
