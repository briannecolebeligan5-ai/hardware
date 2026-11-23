<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use Inertia\Response;

class CustomerController extends Controller
{
    public function index(Request $request): Response
    {
        $search = trim((string) $request->input('search', ''));
        $query = User::query()
            ->where('is_admin', false)
            ->withCount([
                'orders as orders_count' => fn (Builder $orders) => $orders->whereNotIn('status', ['cancelled']),
                'addresses as addresses_count',
            ])
            ->withSum([
                'orders as total_spent' => fn (Builder $orders) => $orders->whereNotIn('status', ['cancelled']),
            ], 'total')
            ->withMax([
                'orders as last_order_at' => fn (Builder $orders) => $orders->whereNotIn('status', ['cancelled']),
            ], 'created_at');

        if ($search !== '') {
            $query->where(fn (Builder $query) => $query
                ->where('name', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%"));
        }

        return Inertia::render('Admin/Customers', [
            'customers' => $query
                ->latest()
                ->paginate(15)
                ->withQueryString()
                ->through(fn (User $user): array => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'joined_at' => $user->created_at?->format('M j, Y'),
                    'orders_count' => $user->orders_count,
                    'addresses_count' => $user->addresses_count,
                    'total_spent' => (float) ($user->total_spent ?? 0),
                    'last_order_at' => $user->getAttribute('last_order_at') === null
                        ? null
                        : Carbon::parse((string) $user->getAttribute('last_order_at'))->format('M j, Y'),
                ]),
            'filters' => ['search' => $search],
            'new_customers_this_month' => User::query()
                ->where('is_admin', false)
                ->whereBetween('created_at', [now()->startOfMonth(), now()->endOfMonth()])
                ->count(),
        ]);
    }

    public function show(User $user): Response
    {
        abort_if($user->is_admin, 404);

        $addresses = $user->addresses()
            ->orderByDesc('is_default')
            ->orderBy('label')
            ->get()
            ->map(fn ($address): array => [
                'id' => $address->id,
                'label' => $address->label,
                'recipient_name' => $address->recipient_name,
                'phone' => $address->phone,
                'formatted_address' => $address->formattedAddress(),
                'is_default' => $address->is_default,
            ]);

        $orders = $user->orders()
            ->with('items')
            ->latest()
            ->get()
            ->map(fn ($order): array => [
                'id' => $order->id,
                'order_number' => $order->order_number,
                'date' => $order->created_at?->format('M j, Y'),
                'status' => $order->status,
                'total' => (float) $order->total,
                'shipping_address' => $order->shipping_address,
                'phone' => $order->phone,
                'items' => $order->items->map(fn ($item): array => [
                    'product_name' => $item->product_name,
                    'quantity' => $item->quantity,
                    'unit_price' => (float) $item->unit_price,
                ]),
            ]);
        $spendingOrders = $user->orders()->whereNotIn('status', ['cancelled']);
        $lastOrderAt = (clone $spendingOrders)->latest('created_at')->value('created_at');

        return Inertia::render('Admin/Customer', [
            'customer' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'joined_at' => $user->created_at?->format('M j, Y'),
                'orders_count' => (clone $spendingOrders)->count(),
                'total_spent' => (float) $spendingOrders->sum('total'),
                'last_order_at' => $lastOrderAt === null
                    ? null
                    : Carbon::parse($lastOrderAt)->format('M j, Y'),
                'addresses' => $addresses,
                'orders' => $orders,
            ],
        ]);
    }
}
