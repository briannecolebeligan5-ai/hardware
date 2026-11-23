<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Product;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(): Response
    {
        $sales = Order::query()->whereNotIn('status', ['cancelled']);
        $dailySales = Order::query()
            ->whereNotIn('status', ['cancelled'])
            ->where('created_at', '>=', now()->subDays(6)->startOfDay())
            ->selectRaw('DATE(created_at) as sales_date, SUM(total) as sales_total')
            ->groupBy('sales_date')
            ->pluck('sales_total', 'sales_date');

        return Inertia::render('Admin/Dashboard', [
            'stats' => [
                'revenue' => (float) (clone $sales)->sum('total'),
                'orders' => (clone $sales)->count(),
                'pending' => Order::query()->where('status', 'pending')->count(),
                'low_stock' => Product::query()->where('is_active', true)->where('stock', '<=', 5)->count(),
            ],
            'salesTrend' => collect(range(6, 0))
                ->map(fn (int $daysAgo): array => [
                    'label' => now()->subDays($daysAgo)->format('D'),
                    'total' => (float) $dailySales->get(now()->subDays($daysAgo)->toDateString(), 0),
                ]),
            'recentOrders' => Order::query()
                ->with('user:id,name,email')
                ->latest()
                ->limit(8)
                ->get()
                ->map(fn (Order $order): array => [
                    'id' => $order->id,
                    'order_number' => $order->order_number,
                    'customer' => $order->user->name,
                    'date' => $order->created_at->format('M j, Y'),
                    'status' => $order->status,
                    'total' => (float) $order->total,
                ]),
        ]);
    }
}
