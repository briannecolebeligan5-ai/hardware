<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(): Response
    {
        $sales = Order::query()->whereNotIn('status', ['cancelled']);
        $monthRevenue = (float) (clone $sales)
            ->whereBetween('created_at', [now()->startOfMonth(), now()->endOfMonth()])
            ->sum('total');
        $previousMonthRevenue = (float) (clone $sales)
            ->whereBetween('created_at', [
                now()->subMonthNoOverflow()->startOfMonth(),
                now()->subMonthNoOverflow()->endOfMonth(),
            ])
            ->sum('total');
        $monthlyGrowth = $previousMonthRevenue > 0
            ? round((($monthRevenue - $previousMonthRevenue) / $previousMonthRevenue) * 100, 1)
            : ($monthRevenue > 0 ? null : 0.0);
        $lowStock = Product::query()
            ->where('is_active', true)
            ->where(function ($query): void {
                $query->whereColumn('stock', '<=', 'low_stock_threshold')
                    ->orWhere('stock', 0);
            });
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
                'completed_sales' => (float) Order::query()->where('status', 'completed')->sum('total'),
                'completed_orders' => Order::query()->where('status', 'completed')->count(),
                'monthly_growth' => $monthlyGrowth,
                'low_stock' => (clone $lowStock)->count(),
            ],
            'categorySales' => DB::table('order_items')
                ->join('orders', 'orders.id', '=', 'order_items.order_id')
                ->leftJoin('products', 'products.id', '=', 'order_items.product_id')
                ->whereNotIn('orders.status', ['cancelled'])
                ->selectRaw("COALESCE(order_items.product_category, products.category, 'Other') as category")
                ->selectRaw('SUM(order_items.line_total) as total')
                ->groupByRaw("COALESCE(order_items.product_category, products.category, 'Other')")
                ->orderByDesc('total')
                ->get()
                ->map(fn (object $row): array => [
                    'category' => (string) $row->category,
                    'total' => (float) $row->total,
                ]),
            'lowStockProducts' => (clone $lowStock)
                ->orderBy('stock')
                ->orderBy('name')
                ->limit(8)
                ->get(['id', 'name', 'sku', 'stock', 'low_stock_threshold'])
                ->map(fn (Product $product): array => [
                    'id' => $product->id,
                    'name' => $product->name,
                    'sku' => $product->sku,
                    'stock' => $product->stock,
                    'low_stock_threshold' => $product->low_stock_threshold,
                ]),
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
