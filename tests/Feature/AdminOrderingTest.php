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
    Product::factory()->create([
        'stock' => 6,
        'low_stock_threshold' => 5,
    ]);
    $order = Order::factory()->for(User::factory())->create([
        'total' => 250.00,
        'status' => 'pending',
    ]);
    $order->items()->create([
        'product_id' => $product->id,
        'product_name' => $product->name,
        'product_category' => $product->category,
        'unit_price' => 250,
        'quantity' => 1,
        'line_total' => 250,
    ]);

    $this->actingAs($admin)
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Admin/Dashboard')
            ->where('stats.revenue', 250)
            ->where('stats.orders', 1)
            ->where('stats.pending', 1)
            ->where('stats.low_stock', 1)
            ->where('categorySales.0.category', $product->category)
            ->where('categorySales.0.total', 250)
            ->has('lowStockProducts', 1)
            ->where('lowStockProducts.0.id', $product->id));

    $this->actingAs($admin)
        ->get(route('admin.products.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Admin/Products')
            ->has('products', 2)
            ->where('products', fn ($products) => collect($products)->contains('id', $product->id)));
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
        'low_stock_threshold' => 6,
        'image_url' => null,
        'is_active' => true,
    ]);

    $response->assertRedirect();
    $this->assertDatabaseHas('products', [
        'sku' => 'NEW-001',
        'name' => 'Safety glasses',
        'stock' => 12,
        'low_stock_threshold' => 6,
    ]);
    $this->assertDatabaseHas('activity_logs', [
        'actor_id' => $admin->id,
        'action' => 'product.created',
    ]);
});

test('administrators can update product details and its low-stock threshold', function () {
    $admin = User::factory()->create(['is_admin' => true]);
    $product = Product::factory()->create([
        'stock' => 8,
        'low_stock_threshold' => 3,
    ]);

    $this->actingAs($admin)
        ->patch(route('admin.products.update', $product), [
            'sku' => $product->sku,
            'name' => $product->name,
            'category' => $product->category,
            'description' => $product->description,
            'price' => $product->price,
            'stock' => 8,
            'low_stock_threshold' => 9,
            'image_url' => $product->image_url,
            'is_active' => $product->is_active,
        ])
        ->assertRedirect();

    $this->assertDatabaseHas('products', [
        'id' => $product->id,
        'low_stock_threshold' => 9,
    ]);
    $this->assertDatabaseHas('activity_logs', [
        'actor_id' => $admin->id,
        'action' => 'product.updated',
    ]);
});

test('administrators can delete products while preserving historical order items', function () {
    $admin = User::factory()->create(['is_admin' => true]);
    $product = Product::factory()->create();
    $order = Order::factory()->for(User::factory())->create();
    $order->items()->create([
        'product_id' => $product->id,
        'product_name' => $product->name,
        'unit_price' => 100,
        'quantity' => 1,
        'line_total' => 100,
    ]);

    $this->actingAs($admin)
        ->delete(route('admin.products.destroy', $product))
        ->assertRedirect();

    $this->assertDatabaseMissing('products', ['id' => $product->id]);
    $this->assertDatabaseHas('order_items', [
        'order_id' => $order->id,
        'product_id' => null,
        'product_name' => $product->name,
        'unit_price' => 100,
        'quantity' => 1,
    ]);
    $this->assertDatabaseHas('activity_logs', [
        'actor_id' => $admin->id,
        'action' => 'product.deleted',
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
    $this->assertDatabaseHas('activity_logs', [
        'actor_id' => $admin->id,
        'action' => 'order.status_updated',
        'subject_id' => $order->id,
    ]);

    $response = $this->actingAs($admin)->patch(route('admin.orders.update', $order), [
        'status' => 'confirmed',
    ]);

    $response->assertSessionHasErrors('status');
    expect($product->fresh()->stock)->toBe(5);
    $this->assertDatabaseCount('activity_logs', 1);
});

test('guests are redirected to login before reaching admin routes', function () {
    $this->get(route('admin.orders.index'))
        ->assertRedirect(route('login'));
});

test('administrators can filter orders by status and customer search', function () {
    $admin = User::factory()->create(['is_admin' => true]);
    $matchingCustomer = User::factory()->create(['name' => 'Avery Customer']);
    $otherCustomer = User::factory()->create(['name' => 'Morgan Customer']);
    Order::factory()->for($matchingCustomer)->create([
        'order_number' => 'ELI-MATCH-001',
        'status' => 'pending',
    ]);
    Order::factory()->for($otherCustomer)->create([
        'order_number' => 'ELI-OTHER-001',
        'status' => 'completed',
    ]);

    $this->actingAs($admin)
        ->get(route('admin.orders.index', [
            'search' => 'Avery',
            'status' => 'pending',
        ]))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Admin/Orders')
            ->has('orders.data', 1)
            ->where('orders.data.0.order_number', 'ELI-MATCH-001')
            ->where('filters.search', 'Avery')
            ->where('filters.status', 'pending'));
});

test('new customer orders appear in admin alerts until confirmed', function () {
    $admin = User::factory()->create(['is_admin' => true]);
    $customer = User::factory()->create();
    $product = Product::factory()->create(['stock' => 3]);

    $this->actingAs($customer)
        ->post(route('orders.store'), [
            'items' => [
                ['product_id' => $product->id, 'quantity' => 1],
            ],
            'fulfillment_method' => 'pickup',
            'pickup_phone' => '09171234567',
        ])
        ->assertRedirect(route('home'))
        ->assertSessionHasNoErrors();

    $order = Order::query()->sole();

    $this->actingAs($admin)
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('adminOrderAlerts.pendingCount', 1)
            ->where('adminOrderAlerts.latestOrderId', $order->id));

    $this->actingAs($admin)
        ->patch(route('admin.orders.update', $order), ['status' => 'confirmed'])
        ->assertRedirect();

    $this->actingAs($admin)
        ->get(route('admin.orders.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('adminOrderAlerts.pendingCount', 0)
            ->where('adminOrderAlerts.latestOrderId', $order->id));
});

test('dashboard reports completed sales and month-over-month revenue growth', function () {
    $admin = User::factory()->create(['is_admin' => true]);
    $previousMonth = now()->subMonthNoOverflow()->startOfMonth()->addDays(2);
    $currentMonth = now()->startOfMonth()->addDays(2);

    Order::factory()->for(User::factory())->create([
        'status' => 'completed',
        'total' => 100,
        'created_at' => $previousMonth,
        'updated_at' => $previousMonth,
    ]);
    Order::factory()->for(User::factory())->create([
        'status' => 'completed',
        'total' => 150,
        'created_at' => $currentMonth,
        'updated_at' => $currentMonth,
    ]);

    $this->actingAs($admin)
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('stats.completed_sales', 250)
            ->where('stats.completed_orders', 2)
            ->where('stats.monthly_growth', 50));
});

test('out-of-stock products alert even when the configured threshold is zero', function () {
    $admin = User::factory()->create(['is_admin' => true]);
    $outOfStock = Product::factory()->create([
        'stock' => 0,
        'low_stock_threshold' => 0,
    ]);
    Product::factory()->create([
        'stock' => 4,
        'low_stock_threshold' => 3,
    ]);

    $this->actingAs($admin)
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('stats.low_stock', 1)
            ->where('lowStockProducts.0.id', $outOfStock->id));
});
