<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import {
    BadgeDollarSign,
    ClipboardList,
    Package,
    TrendingUp,
    Timer,
} from '@lucide/vue';
import AdminLayout from '@/layouts/AdminLayout.vue';
import { index as ordersIndex } from '@/routes/admin/orders';
import { index as productsIndex } from '@/routes/admin/products';
import type { Component } from 'vue';

defineOptions({ layout: AdminLayout });

type Order = {
    id: number;
    order_number: string;
    customer: string;
    date: string;
    status: string;
    total: number;
};

const props = defineProps<{
    stats: {
        revenue: number;
        orders: number;
        pending: number;
        completed_sales: number;
        completed_orders: number;
        monthly_growth: number | null;
        low_stock: number;
    };
    recentOrders: Order[];
    salesTrend: { label: string; total: number }[];
    categorySales: { category: string; total: number }[];
    lowStockProducts: {
        id: number;
        name: string;
        sku: string;
        stock: number;
        low_stock_threshold: number;
    }[];
}>();

const statCards: {
    label: string;
    value: (stats: typeof props.stats) => string;
    caption: string;
    icon: Component;
    tone: string;
}[] = [
    {
        label: 'Gross sales',
        value: (stats) =>
            `₱${stats.revenue.toLocaleString('en-PH', { minimumFractionDigits: 2 })}`,
        caption: 'All orders, excluding cancelled',
        icon: BadgeDollarSign,
        tone: 'orange',
    },
    {
        label: 'Orders',
        value: (stats) => stats.orders.toLocaleString(),
        caption: 'Active and completed orders',
        icon: ClipboardList,
        tone: 'blue',
    },
    {
        label: 'Needs attention',
        value: (stats) => stats.pending.toLocaleString(),
        caption: 'Orders awaiting confirmation',
        icon: Timer,
        tone: 'amber',
    },
    {
        label: 'Completed sales',
        value: (stats) =>
            `₱${stats.completed_sales.toLocaleString('en-PH', { minimumFractionDigits: 2 })}`,
        caption: `${props.stats.completed_orders.toLocaleString()} completed orders`,
        icon: BadgeDollarSign,
        tone: 'green',
    },
    {
        label: 'Monthly growth',
        value: (stats) =>
            stats.monthly_growth === null
                ? 'New sales'
                : `${stats.monthly_growth > 0 ? '+' : ''}${stats.monthly_growth.toLocaleString('en-PH')}%`,
        caption: 'Revenue compared with last month',
        icon: TrendingUp,
        tone: 'blue',
    },
    {
        label: 'Low inventory',
        value: (stats) => stats.low_stock.toLocaleString(),
        caption: 'Products at or below their alert level',
        icon: Package,
        tone: 'green',
    },
];

const peso = (amount: number) =>
    `₱${amount.toLocaleString('en-PH', { minimumFractionDigits: 2 })}`;
const maxDailySales = Math.max(...props.salesTrend.map((day) => day.total), 1);
</script>

<template>
    <Head title="Sales dashboard" />

    <section class="admin-page">
        <div class="admin-page-heading">
            <div>
                <span class="admin-kicker">STORE OVERVIEW</span>
                <h1>Sales dashboard</h1>
                <p>Track order activity and keep inventory moving.</p>
            </div>
            <div class="admin-heading-actions">
                <Link
                    :href="ordersIndex()"
                    class="admin-button admin-button-light"
                >
                    <ClipboardList :size="16" /> View orders
                </Link>
                <Link
                    :href="productsIndex()"
                    class="admin-button admin-button-primary"
                >
                    <Package :size="16" /> Manage inventory
                </Link>
            </div>
        </div>

        <div class="stat-grid">
            <article
                v-for="stat in statCards"
                :key="stat.label"
                class="stat-card"
            >
                <div class="stat-card-top">
                    <span>{{ stat.label }}</span>
                    <span class="stat-icon" :class="`stat-icon-${stat.tone}`">
                        <component :is="stat.icon" :size="18" />
                    </span>
                </div>
                <strong>{{ stat.value(stats) }}</strong>
                <small>{{ stat.caption }}</small>
            </article>
        </div>

        <section class="admin-panel sales-chart-panel">
            <div class="admin-panel-heading">
                <div>
                    <h2>Sales trend</h2>
                    <p>
                        Daily order value for the last seven days, excluding
                        cancellations.
                    </p>
                </div>
                <span class="chart-period">LAST 7 DAYS</span>
            </div>
            <div class="sales-chart">
                <div
                    v-for="day in salesTrend"
                    :key="day.label"
                    class="sales-chart-column"
                >
                    <strong>{{ day.total ? peso(day.total) : '—' }}</strong>
                    <div class="sales-chart-track">
                        <span
                            class="sales-chart-bar"
                            :style="{
                                height: `${Math.max((day.total / maxDailySales) * 100, day.total ? 8 : 2)}%`,
                            }"
                        />
                    </div>
                    <small>{{ day.label }}</small>
                </div>
            </div>
        </section>

        <div class="dashboard-report-grid">
            <section class="admin-panel">
                <div class="admin-panel-heading">
                    <div>
                        <h2>Sales by category</h2>
                        <p>Non-cancelled order totals by product category.</p>
                    </div>
                </div>
                <div v-if="categorySales.length" class="category-sales-list">
                    <div
                        v-for="category in categorySales"
                        :key="category.category"
                        class="category-sales-row"
                    >
                        <strong>{{ category.category }}</strong>
                        <span>{{ peso(category.total) }}</span>
                    </div>
                </div>
                <div v-else class="dashboard-panel-empty">
                    Sales by category will appear after orders are placed.
                </div>
            </section>

            <section class="admin-panel">
                <div class="admin-panel-heading">
                    <div>
                        <h2>Low-stock alerts</h2>
                        <p>
                            {{ stats.low_stock }} active products need
                            attention.
                        </p>
                    </div>
                    <Link :href="productsIndex()" class="admin-inline-link">
                        Inventory <span aria-hidden="true">→</span>
                    </Link>
                </div>
                <div
                    v-if="lowStockProducts.length"
                    class="dashboard-low-stock-list"
                >
                    <div
                        v-for="product in lowStockProducts"
                        :key="product.id"
                        class="dashboard-low-stock-row"
                    >
                        <span>
                            <strong>{{ product.name }}</strong>
                            <small>{{ product.sku }}</small>
                        </span>
                        <span class="dashboard-stock-value">
                            {{ product.stock }} left
                            <small
                                >Alert at
                                {{ product.low_stock_threshold }}</small
                            >
                        </span>
                    </div>
                </div>
                <div v-else class="dashboard-panel-empty">
                    No active products are below their alert level.
                </div>
            </section>
        </div>

        <section class="admin-panel">
            <div class="admin-panel-heading">
                <div>
                    <h2>Recent orders</h2>
                    <p>The latest customer orders from your store.</p>
                </div>
                <Link :href="ordersIndex()" class="admin-inline-link">
                    All orders <span aria-hidden="true">→</span>
                </Link>
            </div>

            <div v-if="recentOrders.length" class="admin-table-wrap">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Order</th>
                            <th>Customer</th>
                            <th>Date</th>
                            <th>Status</th>
                            <th class="table-number">Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="order in recentOrders" :key="order.id">
                            <td class="table-emphasis">
                                {{ order.order_number }}
                            </td>
                            <td>{{ order.customer }}</td>
                            <td class="table-muted">{{ order.date }}</td>
                            <td>
                                <span
                                    class="admin-status"
                                    :class="`admin-status-${order.status}`"
                                >
                                    {{ order.status }}
                                </span>
                            </td>
                            <td class="table-number table-emphasis">
                                {{ peso(order.total) }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div v-else class="admin-empty">
                <ClipboardList :size="26" />
                <strong>No orders yet</strong>
                <span>New customer orders will show up here.</span>
            </div>
        </section>
    </section>
</template>

<style>
.admin-page-heading,
.admin-panel-heading {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 20px;
}

.admin-kicker {
    color: #ce6809;
    font-size: 9px;
    font-weight: 850;
    letter-spacing: 0.15em;
}

.admin-page-heading h1 {
    margin: 7px 0 0;
    font-size: 25px;
    font-weight: 780;
    letter-spacing: -0.04em;
}

.admin-page-heading p,
.admin-panel-heading p {
    margin: 6px 0 0;
    color: #818984;
    font-size: 11px;
}

.admin-heading-actions {
    display: flex;
    gap: 8px;
}

.admin-button {
    display: inline-flex;
    min-height: 38px;
    align-items: center;
    justify-content: center;
    gap: 7px;
    border: 1px solid transparent;
    border-radius: 8px;
    padding: 0 12px;
    font-size: 10px;
    font-weight: 750;
    text-decoration: none;
}

.admin-button-light {
    border-color: #e2e5e1;
    background: #fff;
    color: #555e59;
}

.admin-button-primary {
    background: #f5820a;
    color: #fff;
}

.stat-grid {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 13px;
    margin: 25px 0 20px;
}

.stat-card {
    min-width: 0;
    border: 1px solid #e8eae6;
    border-radius: 11px;
    background: #fff;
    padding: 15px;
}

.stat-card-top {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    color: #747c77;
    font-size: 10px;
    font-weight: 700;
}

.stat-icon {
    display: grid;
    width: 31px;
    height: 31px;
    flex: none;
    place-items: center;
    border-radius: 9px;
}

.stat-icon-orange {
    background: #fff0df;
    color: #d66b06;
}
.stat-icon-blue {
    background: #e9f2fc;
    color: #4b79a5;
}
.stat-icon-amber {
    background: #fff5dc;
    color: #bc850b;
}
.stat-icon-green {
    background: #e7f4e9;
    color: #418551;
}

.stat-card > strong {
    display: block;
    overflow: hidden;
    margin-top: 12px;
    font-size: 22px;
    font-weight: 800;
    letter-spacing: -0.04em;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.stat-card > small {
    display: block;
    margin-top: 5px;
    color: #909792;
    font-size: 9px;
}

.admin-panel {
    overflow: hidden;
    border: 1px solid #e8eae6;
    border-radius: 11px;
    background: #fff;
}

.sales-chart-panel {
    margin-bottom: 16px;
}

.dashboard-report-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 14px;
    margin-bottom: 16px;
}

.category-sales-list,
.dashboard-low-stock-list {
    display: grid;
}

.category-sales-row,
.dashboard-low-stock-row {
    display: flex;
    min-height: 48px;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    border-top: 1px solid #eef0ed;
    padding: 10px 16px;
    color: #555e59;
    font-size: 10px;
}

.category-sales-row strong,
.dashboard-low-stock-row strong {
    color: #37403a;
    font-weight: 720;
}

.dashboard-low-stock-row small {
    display: block;
    margin-top: 4px;
    color: #89918c;
    font-size: 8px;
}

.dashboard-stock-value {
    color: #b95d06;
    font-weight: 750;
    text-align: right;
}

.dashboard-panel-empty {
    display: grid;
    min-height: 90px;
    place-items: center;
    border-top: 1px solid #eef0ed;
    padding: 14px;
    color: #89918c;
    font-size: 9px;
    text-align: center;
}

.chart-period {
    border-radius: 20px;
    background: #fff1e2;
    padding: 7px 10px;
    color: #c76100;
    font-size: 8px;
    font-weight: 850;
    letter-spacing: 0.08em;
}

.sales-chart {
    display: grid;
    height: 190px;
    grid-template-columns: repeat(7, minmax(0, 1fr));
    gap: 12px;
    border-top: 1px solid #eef0ed;
    padding: 14px 18px 12px;
}

.sales-chart-column {
    display: grid;
    min-width: 0;
    grid-template-rows: 15px 1fr 15px;
    justify-items: center;
    gap: 7px;
}

.sales-chart-column > strong {
    overflow: hidden;
    max-width: 100%;
    color: #7d8580;
    font-size: 8px;
    font-weight: 650;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.sales-chart-track {
    display: flex;
    width: min(100%, 52px);
    height: 100%;
    align-items: end;
    overflow: hidden;
    border-radius: 6px 6px 3px 3px;
    background: #f5f6f3;
}

.sales-chart-bar {
    width: 100%;
    min-height: 2px;
    border-radius: 6px 6px 3px 3px;
    background: linear-gradient(180deg, #ffae4e, #f5820a);
}

.sales-chart-column small {
    color: #7d8580;
    font-size: 9px;
}

.admin-panel-heading {
    min-height: 71px;
    padding: 15px 18px;
}

.admin-panel-heading h2 {
    margin: 0;
    font-size: 13px;
    font-weight: 780;
}

.admin-inline-link {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    color: #ce6809;
    font-size: 10px;
    font-weight: 750;
    text-decoration: none;
}

.admin-table-wrap {
    overflow-x: auto;
}

.admin-table {
    width: 100%;
    border-collapse: collapse;
    text-align: left;
}

.admin-table th {
    border-top: 1px solid #eef0ed;
    border-bottom: 1px solid #eef0ed;
    background: #fafbf9;
    padding: 11px 15px;
    color: #858d87;
    font-size: 9px;
    font-weight: 800;
    letter-spacing: 0.05em;
    text-transform: uppercase;
}

.admin-table td {
    border-bottom: 1px solid #f0f1ee;
    padding: 13px 15px;
    color: #555e59;
    font-size: 10px;
}

.admin-table tbody tr:last-child td {
    border-bottom: 0;
}

.table-number {
    text-align: right;
}

.table-emphasis {
    color: #303733 !important;
    font-weight: 750;
}

.table-muted {
    color: #8b928d !important;
}

.admin-status {
    display: inline-flex;
    border-radius: 20px;
    background: #fff3e5;
    padding: 5px 8px;
    color: #b75a00;
    font-size: 9px;
    font-weight: 750;
    text-transform: capitalize;
}

.admin-status-processing,
.admin-status-confirmed {
    background: #e8f1fb;
    color: #406f99;
}

.admin-status-shipped {
    background: #eee8ff;
    color: #6949a0;
}

.admin-status-completed {
    background: #e5f4e8;
    color: #38804a;
}

.admin-status-cancelled {
    background: #fbe9e8;
    color: #ae423d;
}

.admin-empty {
    display: grid;
    min-height: 170px;
    justify-items: center;
    align-content: center;
    gap: 7px;
    border-top: 1px solid #eef0ed;
    color: #a1a7a3;
}

.admin-empty strong {
    color: #48504b;
    font-size: 12px;
}

.admin-empty span {
    font-size: 10px;
}

@media (max-width: 1000px) {
    .stat-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}

@media (max-width: 640px) {
    .admin-page-heading {
        align-items: flex-start;
        flex-direction: column;
    }

    .admin-heading-actions {
        width: 100%;
    }

    .admin-button {
        flex: 1;
    }

    .dashboard-report-grid {
        grid-template-columns: 1fr;
    }
}
</style>
