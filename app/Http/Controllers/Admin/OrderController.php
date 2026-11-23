<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Support\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class OrderController extends Controller
{
    public function __construct(private readonly AuditLogger $auditLogger) {}

    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in([
                'pending',
                'confirmed',
                'processing',
                'shipped',
                'completed',
                'cancelled',
            ])],
        ]);
        $search = trim($filters['search'] ?? '');
        $query = Order::query()->with(['user:id,name,email', 'items']);

        if ($search !== '') {
            $query->where(function ($query) use ($search): void {
                $query->where('order_number', 'like', "%{$search}%")
                    ->orWhereHas('user', fn ($userQuery) => $userQuery
                        ->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%"));
            });
        }

        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        return Inertia::render('Admin/Orders', [
            'orders' => $query
                ->latest()
                ->paginate(15)
                ->withQueryString()
                ->through(fn (Order $order): array => [
                    'id' => $order->id,
                    'order_number' => $order->order_number,
                    'customer' => $order->user->name,
                    'email' => $order->user->email,
                    'phone' => $order->phone,
                    'shipping_address' => $order->shipping_address,
                    'date' => $order->created_at->format('M j, Y'),
                    'status' => $order->status,
                    'fulfillment_method' => $order->fulfillment_method,
                    'total' => (float) $order->total,
                    'items' => $order->items->map(fn ($item): array => [
                        'product_name' => $item->product_name,
                        'quantity' => $item->quantity,
                        'unit_price' => (float) $item->unit_price,
                    ]),
                ]),
            'filters' => [
                'search' => $search,
                'status' => $filters['status'] ?? '',
            ],
        ]);
    }

    public function update(Request $request, Order $order): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:confirmed,processing,shipped,completed,cancelled'],
        ]);

        DB::transaction(function () use ($order, $validated, $request): void {
            $lockedOrder = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();
            $previousStatus = $lockedOrder->status;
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
            $actor = $request->user();
            $this->auditLogger->record(
                $actor instanceof User ? $actor : null,
                'order.status_updated',
                $lockedOrder,
                ['from' => $previousStatus, 'to' => $nextStatus],
            );
        });

        return back()->with('success', 'Order status updated.');
    }
}
