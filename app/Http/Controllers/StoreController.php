<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Models\UserAddress;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class StoreController extends Controller
{
    public function index(Request $request): Response
    {
        $customer = $request->user();
        $initialTab = match ($request->query('tab')) {
            'cart' => 'cart',
            'orders' => 'orders',
            'profile' => 'profile',
            default => 'shop',
        };
        $products = Product::query()
            ->where('is_active', true)
            ->orderBy('category')
            ->orderBy('name')
            ->get()
            ->map(fn (Product $product): array => [
                'id' => $product->id,
                'sku' => $product->sku,
                'name' => $product->name,
                'category' => $product->category,
                'description' => $product->description,
                'image_url' => $product->image_url,
                'price' => (float) $product->price,
                'stock' => $product->stock,
                'low_stock_threshold' => $product->low_stock_threshold,
            ]);

        $orders = $customer instanceof User
            ? $customer->orders()->with('items')->latest()->limit(20)->get()
                ->map(fn (Order $order): array => [
                    'id' => $order->id,
                    'order_number' => $order->order_number,
                    'date' => $order->created_at->format('M j, Y'),
                    'status' => $order->status,
                    'fulfillment_method' => $order->fulfillment_method,
                    'shipping_address' => $order->shipping_address,
                    'phone' => $order->phone,
                    'total' => (float) $order->total,
                    'items' => $order->items->map(fn ($item): array => [
                        'product_id' => $item->product_id,
                        'product_name' => $item->product_name,
                        'quantity' => $item->quantity,
                        'unit_price' => (float) $item->unit_price,
                    ]),
                ])
            : collect();

        $addresses = $customer instanceof User
            ? $customer->addresses()->latest()->orderByDesc('id')->get()
                ->map(fn (UserAddress $address): array => [
                    'id' => $address->id,
                    'label' => $address->label,
                    'recipient_name' => $address->recipient_name,
                    'phone' => $address->phone,
                    'address_line' => $address->address_line,
                    'city' => $address->city,
                    'province' => $address->province,
                    'postal_code' => $address->postal_code,
                    'formatted_address' => $address->formattedAddress(),
                    'is_default' => $address->is_default,
                ])
            : collect();

        return Inertia::render('Welcome', [
            'initialTab' => $initialTab,
            'products' => $products,
            'orders' => $orders,
            'addresses' => $addresses,
            'customer' => $customer instanceof User
                ? [
                    'name' => $customer->name,
                    'email' => $customer->email,
                    'is_admin' => $customer->is_admin,
                ]
                : null,
        ]);
    }
}
