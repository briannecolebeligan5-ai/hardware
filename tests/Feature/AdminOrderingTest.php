<?php

use App\Models\Order;
use App\Models\Product;
use App\Models\User;

test('customers cannot access the admin panel', function () {
    $customer = User::factory()->create();

    $this->actingAs($customer)
        ->get(route('admin.dashboard'))
        ->assertForbidden();
});

test('the admin command can grant access to an existing account', function () {
    $customer = User::factory()->create();

    $this->artisan('app:make-admin', ['email' => $customer->email])
        ->assertExitCode(0);

    expect($customer->fresh()->is_admin)->toBeTrue();
});

test('administrators can view sales and manage inventory', function () {
    $admin = User::factory()->create(['is_admin' => true]);
    $product = Product::factory()->create(['stock' => 4]);
    $order = Order::factory()->for(User::factory())->create([
        'total' => 250.00,
        'status' => 'pending',
    ]);

    $this->actingAs($admin)
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Admin/Dashboard')
            ->where('stats.revenue', 250)
            ->where('stats.orders', 1)
            ->where('stats.pending', 1)
            ->where('stats.low_stock', 1));

    $this->actingAs($admin)
        ->get(route('admin.products.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Admin/Products')
            ->has('products', 1)
            ->where('products.0.id', $product->id));
});

test('administrators can add products to inventory', function () {
    $admin = User::factory()->create(['is_admin' => true]);

    $response = $this->actingAs($admin)->post(route('admin.products.store'), [
        'sku' => 'NEW-001',
        'name' => 'Safety glasses',
        'category' => 'Safety',
        'description' => 'Impact-resistant clear safety glasses.',
        'price' => 180,
        'stock' => 12,
        'image_url' => null,
        'is_active' => true,
    ]);

    $response->assertRedirect();
    $this->assertDatabaseHas('products', [
        'sku' => 'NEW-001',
        'name' => 'Safety glasses',
        'stock' => 12,
    ]);
});

test('cancelling an order restores stock once and cancelled orders cannot be reopened', function () {
    $admin = User::factory()->create(['is_admin' => true]);
    $product = Product::factory()->create(['stock' => 3]);
    $order = Order::factory()->for(User::factory())->create(['status' => 'pending']);
    $order->items()->create([
        'product_id' => $product->id,
        'product_name' => $product->name,
        'unit_price' => 100,
        'quantity' => 2,
        'line_total' => 200,
    ]);

    $response = $this->actingAs($admin)->patch(route('admin.orders.update', $order), [
        'status' => 'cancelled',
    ]);

    $response->assertRedirect();
    expect($product->fresh()->stock)->toBe(5);
    expect($order->fresh()->status)->toBe('cancelled');

    $response = $this->actingAs($admin)->patch(route('admin.orders.update', $order), [
        'status' => 'confirmed',
    ]);

    $response->assertSessionHasErrors('status');
    expect($product->fresh()->stock)->toBe(5);
});

test('guests are redirected to login before reaching admin routes', function () {
    $this->get(route('admin.orders.index'))
        ->assertRedirect(route('login'));
});
