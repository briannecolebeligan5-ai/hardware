<?php

use App\Models\Order;
use App\Models\Product;
use App\Models\User;

test('customers can place an order and inventory is reduced', function () {
    $customer = User::factory()->create();
    $address = $customer->addresses()->create([
        'label' => 'Home',
        'recipient_name' => 'Avery Customer',
        'phone' => '09171234567',
        'address_line' => '12 Orange Street',
        'city' => 'Quezon City',
        'province' => 'Metro Manila',
        'postal_code' => '1100',
        'is_default' => true,
    ]);
    $product = Product::factory()->create([
        'price' => 125.50,
        'stock' => 5,
    ]);

    $response = $this->actingAs($customer)->post(route('orders.store'), [
        'items' => [
            ['product_id' => $product->id, 'quantity' => 2],
        ],
        'address_id' => $address->id,
        'fulfillment_method' => 'delivery',
    ]);

    $response->assertRedirect(route('home'));
    $response->assertSessionHasNoErrors();
    $this->assertDatabaseHas('orders', [
        'user_id' => $customer->id,
        'status' => 'pending',
        'total' => '251.00',
        'shipping_address' => '12 Orange Street, Quezon City, Metro Manila 1100',
        'phone' => '09171234567',
    ]);
    $this->assertDatabaseHas('order_items', [
        'product_id' => $product->id,
        'product_name' => $product->name,
        'quantity' => 2,
        'line_total' => '251.00',
    ]);
    expect($product->fresh()->stock)->toBe(3);
});

test('customers cannot order more than the available stock', function () {
    $customer = User::factory()->create();
    $address = $customer->addresses()->create([
        'label' => 'Home',
        'recipient_name' => 'Avery Customer',
        'phone' => '09171234567',
        'address_line' => '12 Orange Street',
        'city' => 'Quezon City',
        'province' => 'Metro Manila',
        'postal_code' => '1100',
        'is_default' => true,
    ]);
    $product = Product::factory()->create(['stock' => 1]);

    $response = $this->actingAs($customer)->post(route('orders.store'), [
        'items' => [
            ['product_id' => $product->id, 'quantity' => 2],
        ],
        'address_id' => $address->id,
        'fulfillment_method' => 'delivery',
    ]);

    $response->assertSessionHasErrors('items');
    $this->assertDatabaseCount('orders', 0);
    expect($product->fresh()->stock)->toBe(1);
});

test('customers cannot place an order using another customers address', function () {
    $customer = User::factory()->create();
    $otherCustomer = User::factory()->create();
    $otherAddress = $otherCustomer->addresses()->create([
        'label' => 'Home',
        'recipient_name' => 'Other Customer',
        'phone' => '09179876543',
        'address_line' => '88 Other Street',
        'city' => 'Manila',
        'province' => 'Metro Manila',
        'postal_code' => '1000',
        'is_default' => true,
    ]);
    $product = Product::factory()->create(['stock' => 3]);

    $response = $this->actingAs($customer)->post(route('orders.store'), [
        'items' => [
            ['product_id' => $product->id, 'quantity' => 1],
        ],
        'address_id' => $otherAddress->id,
        'fulfillment_method' => 'delivery',
    ]);

    $response->assertSessionHasErrors('address_id');
    $this->assertDatabaseCount('orders', 0);
    expect($product->fresh()->stock)->toBe(3);
});

test('guests must sign in before placing orders', function () {
    $response = $this->post(route('orders.store'), [
        'items' => [],
        'address_id' => 1,
        'fulfillment_method' => 'delivery',
    ]);

    $response->assertRedirect(route('login'));
});

test('customers can place pickup orders without a delivery address', function () {
    $customer = User::factory()->create();
    $product = Product::factory()->create([
        'price' => 125.50,
        'stock' => 5,
    ]);

    $response = $this->actingAs($customer)->post(route('orders.store'), [
        'items' => [
            ['product_id' => $product->id, 'quantity' => 2],
        ],
        'fulfillment_method' => 'pickup',
        'pickup_phone' => '09171234567',
        'address_id' => null,
    ]);

    $response->assertRedirect(route('home'));
    $response->assertSessionHasNoErrors();
    $this->assertDatabaseHas('orders', [
        'user_id' => $customer->id,
        'fulfillment_method' => 'pickup',
        'shipping_address' => 'Store pickup',
        'phone' => '09171234567',
    ]);
    $this->assertDatabaseHas('order_items', [
        'product_id' => $product->id,
        'product_category' => $product->category,
    ]);
    $this->assertDatabaseHas('activity_logs', [
        'actor_id' => $customer->id,
        'action' => 'order.placed',
    ]);
});

test('pickup orders require a contact number', function () {
    $customer = User::factory()->create();
    $product = Product::factory()->create(['stock' => 2]);

    $this->actingAs($customer)
        ->post(route('orders.store'), [
            'items' => [
                ['product_id' => $product->id, 'quantity' => 1],
            ],
            'fulfillment_method' => 'pickup',
            'pickup_phone' => '',
            'address_id' => null,
        ])
        ->assertSessionHasErrors('pickup_phone');

    $this->assertDatabaseCount('orders', 0);
    expect($product->fresh()->stock)->toBe(2);
});

test('delivery orders require a saved delivery address', function () {
    $customer = User::factory()->create();
    $product = Product::factory()->create(['stock' => 2]);

    $this->actingAs($customer)
        ->post(route('orders.store'), [
            'items' => [
                ['product_id' => $product->id, 'quantity' => 1],
            ],
            'fulfillment_method' => 'delivery',
            'address_id' => null,
        ])
        ->assertSessionHasErrors('address_id');

    $this->assertDatabaseCount('orders', 0);
    expect($product->fresh()->stock)->toBe(2);
});

test('customers only see their own order history', function () {
    $customer = User::factory()->create();
    $otherCustomer = User::factory()->create();
    $ownOrder = Order::factory()->for($customer)->create();
    Order::factory()->for($otherCustomer)->create();
    $ownAddress = $customer->addresses()->create([
        'label' => 'Home',
        'recipient_name' => 'Avery Customer',
        'phone' => '09171234567',
        'address_line' => '12 Orange Street',
        'city' => 'Quezon City',
        'province' => 'Metro Manila',
        'postal_code' => '1100',
        'is_default' => true,
    ]);
    $otherCustomer->addresses()->create([
        'label' => 'Work',
        'recipient_name' => 'Other Customer',
        'phone' => '09179876543',
        'address_line' => '88 Other Street',
        'city' => 'Manila',
        'province' => 'Metro Manila',
        'postal_code' => '1000',
        'is_default' => true,
    ]);

    $response = $this->actingAs($customer)->get(route('home'));

    $response->assertOk();
    $response->assertInertia(fn ($page) => $page
        ->component('Welcome')
        ->has('orders', 1)
        ->where('orders.0.id', $ownOrder->id)
        ->has('addresses', 1)
        ->where('addresses.0.id', $ownAddress->id));
});

test('customer dashboard shortcuts open the requested shop section', function () {
    $customer = User::factory()->create();

    $this->actingAs($customer)
        ->get(route('home', ['tab' => 'orders']))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Welcome')
            ->where('initialTab', 'orders'));

    $this->actingAs($customer)
        ->get(route('home', ['tab' => 'invalid']))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Welcome')
            ->where('initialTab', 'shop'));
});
