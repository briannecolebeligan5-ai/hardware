<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class OrderController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Admin/Orders', [
            'orders' => Order::query()
                ->with(['user:id,name,email', 'items'])
                ->latest()
                ->paginate(15)
                ->through(fn (Order $order): array => [
                    'id' => $order->id,
                    'order_number' => $order->order_number,
                    'customer' => $order->user->name,
                    'email' => $order->user->email,
                    'phone' => $order->phone,
                    'shipping_address' => $order->shipping_address,
                    'date' => $order->created_at->format('M j, Y'),
                    'status' => $order->status,
                    'total' => (float) $order->total,
                    'items' => $order->items->map(fn ($item): array => [
                        'product_name' => $item->product_name,
                        'quantity' => $item->quantity,
                        'unit_price' => (float) $item->unit_price,
                    ]),
                ]),
        ]);
    }

    public function update(Request $request, Order $order): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:confirmed,processing,shipped,completed,cancelled'],
        ]);

        DB::transaction(function () use ($order, $validated): void {
            $lockedOrder = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();
            $nextStatus = $validated['status'];
            $allowedTransitions = [
                'pending' => ['confirmed', 'cancelled'],
                'confirmed' => ['processing', 'cancelled'],
                'processing' => ['shipped', 'cancelled'],
                'shipped' => ['completed'],
                'completed' => [],
                'cancelled' => [],
            ];

            if (! in_array($nextStatus, $allowedTransitions[$lockedOrder->status] ?? [], true)) {
                throw ValidationException::withMessages([
                    'status' => 'This order cannot move to the selected status.',
                ]);
            }

            if ($nextStatus === 'cancelled') {
                $lockedOrder->load('items');
                $productIds = $lockedOrder->items->pluck('product_id')->filter()->unique()->sort()->values();
                $products = Product::query()
                    ->whereKey($productIds)
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id');

                foreach ($lockedOrder->items as $item) {
                    if ($item->product_id !== null) {
                        $products->get($item->product_id)?->increment('stock', $item->quantity);
                    }
                }
            }

            $lockedOrder->update(['status' => $nextStatus]);
        });

        return back()->with('success', 'Order status updated.');
    }
}
