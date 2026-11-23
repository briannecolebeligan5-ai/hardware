<?php

use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Models\UserAddress;

test('administrators can browse customers and inspect their order and address details', function () {
    $admin = User::factory()->create(['is_admin' => true]);
    $customer = User::factory()->create(['name' => 'Hardware Customer']);
    User::factory()->create(['is_admin' => true]);
    UserAddress::factory()->for($customer)->create();
    $order = Order::factory()->for($customer)->create([
        'status' => 'completed',
        'total' => 160,
    ]);
    $product = Product::factory()->create();
    $order->items()->create([
        'product_id' => $product->id,
        'product_name' => $product->name,
        'unit_price' => 80,
        'quantity' => 2,
        'line_total' => 160,
    ]);

    $this->actingAs($admin)
        ->get(route('admin.customers.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Admin/Customers')
            ->has('customers.data', 1)
            ->where('customers.data.0.id', $customer->id)
            ->where('customers.data.0.orders_count', 1)
            ->where('customers.data.0.addresses_count', 1)
            ->where('customers.data.0.total_spent', 160)
            ->where('new_customers_this_month', 1));

    $this->actingAs($admin)
        ->get(route('admin.customers.show', $customer))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Admin/Customer')
            ->where('customer.id', $customer->id)
            ->has('customer.addresses', 1)
            ->has('customer.orders', 1)
            ->where('customer.orders_count', 1)
            ->where('customer.total_spent', 160)
            ->where('customer.last_order_at', $order->created_at->format('M j, Y'))
            ->where('customer.orders.0.items.0.product_name', $product->name));
});

test('customers cannot access the admin customer database', function () {
    $customer = User::factory()->create();

    $this->actingAs($customer)
        ->get(route('admin.customers.index'))
        ->assertForbidden();
});
