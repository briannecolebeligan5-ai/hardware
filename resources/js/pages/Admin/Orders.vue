<script setup lang="ts">
import { ref } from 'vue';
import { Head, Link, Form, router } from '@inertiajs/vue3';
import {
    ClipboardList,
    MapPin,
    Package,
    Phone,
    Search,
    UserRound,
} from '@lucide/vue';
import AdminLayout from '@/layouts/AdminLayout.vue';
import { update as updateOrder } from '@/actions/App/Http/Controllers/Admin/OrderController';
import { index as ordersIndex } from '@/routes/admin/orders';
import { index as productsIndex } from '@/routes/admin/products';

defineOptions({ layout: AdminLayout });

type Order = {
    id: number;
    order_number: string;
    customer: string;
    email: string;
    phone: string;
    shipping_address: string;
    date: string;
    status: string;
    fulfillment_method: 'pickup' | 'delivery';
    total: number;
    items: { product_name: string; quantity: number; unit_price: number }[];
};

type OrdersPage = {
    data: Order[];
    links: { url: string | null; label: string; active: boolean }[];
    current_page: number;
    last_page: number;
    total: number;
};

const props = defineProps<{
    orders: OrdersPage;
    filters: { search: string; status: string };
}>();

const search = ref(props.filters.search);
const status = ref(props.filters.status);
const statuses = [
    'pending',
    'confirmed',
    'completed',
    'cancelled',
];

function filterOrders() {
    router.get(
        ordersIndex().url,
        { search: search.value, status: status.value },
        { preserveState: true, preserveScroll: true, replace: true },
    );
}

const transitionOptions: Record<string, string[]> = {
    pending: ['confirmed', 'cancelled'],
    confirmed: ['completed', 'cancelled'],
    completed: [],
    cancelled: [],
};

function nextStatuses(order: Order): string[] {
    return transitionOptions[order.status] ?? [];
}

function peso(amount: number): string {
    return `₱${amount.toLocaleString('en-PH', { minimumFractionDigits: 2 })}`;
}

function statusLabel(value: string): string {
    return value === 'confirmed' ? 'Approved' : value;
}
</script>

<template>
    <Head title="Customer orders" />

    <section class="admin-page">
        <div class="admin-page-heading">
            <div>
                <span class="admin-kicker">FULFILLMENT</span>
                <h1>Customer orders</h1>
                <p>
                    Review delivery details and move each order through
                    fulfillment.
                </p>
            </div>
            <Link
                :href="productsIndex()"
                class="admin-button admin-button-light"
            >
                <Package :size="16" /> Inventory
            </Link>
        </div>

        <div class="order-summary-bar">
            <span><ClipboardList :size="16" /> {{ orders.total }} orders</span>
            <span
                >Page {{ orders.current_page }} of {{ orders.last_page }}</span
            >
        </div>

        <form class="order-filter-bar" @submit.prevent="filterOrders">
            <label class="order-search">
                <Search :size="16" />
                <input
                    v-model="search"
                    type="search"
                    aria-label="Search orders"
                    placeholder="Search order number or customer"
                />
            </label>
            <label class="order-status-filter">
                <span>Status</span>
                <select v-model="status" aria-label="Filter by status">
                    <option value="">All orders</option>
                    <option
                        v-for="value in statuses"
                        :key="value"
                        :value="value"
                    >
                        {{ value === 'confirmed' ? 'Approved' : value }}
                    </option>
                </select>
            </label>
            <button class="admin-button admin-button-primary" type="submit">
                Apply filters
            </button>
        </form>

        <div v-if="orders.data.length" class="admin-orders-list">
            <article
                v-for="order in orders.data"
                :key="order.id"
                class="admin-order-card"
            >
                <div class="admin-order-main">
                    <div class="admin-order-number">
                        <strong>{{ order.order_number }}</strong>
                        <span>Placed {{ order.date }}</span>
                        <span class="order-fulfillment-label">
                            {{
                                order.fulfillment_method === 'pickup'
                                    ? 'Pick up'
                                    : 'Delivery'
                            }}
                        </span>
                        <span
                            v-if="order.status === 'pending'"
                            class="admin-order-review"
                        >
                            Needs review
                        </span>
                    </div>
                    <div class="admin-order-customer">
                        <span class="admin-order-avatar"
                            ><UserRound :size="17"
                        /></span>
                        <span>
                            <strong>{{ order.customer }}</strong>
                            <small>{{ order.email }}</small>
                        </span>
                    </div>
                    <div class="admin-order-total">
                        <span>Total</span>
                        <strong>{{ peso(order.total) }}</strong>
                    </div>
                    <span
                        class="admin-status"
                        :class="`admin-status-${order.status}`"
                    >
                        {{ statusLabel(order.status) }}
                    </span>
                </div>

                <details class="order-details">
                    <summary>Order details and fulfillment</summary>
                    <div class="order-details-content">
                        <div class="order-detail-group">
                            <strong>Items</strong>
                            <span
                                v-for="item in order.items"
                                :key="`${order.id}-${item.product_name}`"
                            >
                                {{ item.quantity }} × {{ item.product_name }}
                                <small>{{
                                    peso(item.unit_price * item.quantity)
                                }}</small>
                            </span>
                        </div>
                        <div class="order-detail-group">
                            <strong><MapPin :size="14" /> Fulfillment</strong>
                            <span>
                                {{
                                    order.fulfillment_method === 'pickup'
                                        ? 'Store pickup'
                                        : 'Delivery'
                                }}
                            </span>
                            <strong
                                v-if="order.fulfillment_method === 'delivery'"
                            >
                                <MapPin :size="14" /> Delivery address
                            </strong>
                            <span>{{ order.shipping_address }}</span>
                            <strong class="delivery-phone"
                                ><Phone :size="14" /> Contact</strong
                            >
                            <span>{{ order.phone }}</span>
                        </div>
                    </div>
                </details>

                <div class="order-update-row">
                    <Form
                        v-if="nextStatuses(order).length"
                        v-bind="updateOrder.form(order.id)"
                        v-slot="{ errors, processing }"
                        class="order-status-form"
                    >
                        <label :for="`status-${order.id}`">Update status</label>
                        <select
                            :id="`status-${order.id}`"
                            name="status"
                            :value="nextStatuses(order)[0]"
                        >
                            <option
                                v-for="status in nextStatuses(order)"
                                :key="status"
                                :value="status"
                            >
                                {{ statusLabel(status) }}
                            </option>
                        </select>
                        <button
                            class="admin-button admin-button-primary"
                            :disabled="processing"
                        >
                            {{ processing ? 'Saving…' : 'Save status' }}
                        </button>
                        <span v-if="errors.status" class="order-status-error">{{
                            errors.status
                        }}</span>
                    </Form>
                    <span v-else class="order-terminal-note">
                        This order is {{ statusLabel(order.status) }} and can no longer be
                        changed.
                    </span>
                </div>
            </article>
        </div>
        <div v-else class="admin-empty admin-orders-empty">
            <ClipboardList :size="28" />
            <strong>No customer orders yet</strong>
            <span>Orders placed by customers will appear here.</span>
        </div>

        <nav
            v-if="orders.last_page > 1"
            class="order-pagination"
            aria-label="Order pages"
        >
            <template
                v-for="(link, index) in orders.links"
                :key="`${index}-${link.label}`"
            >
                <Link
                    v-if="link.url"
                    :href="link.url"
                    class="pagination-link"
                    :class="{ 'pagination-link-active': link.active }"
                    preserve-scroll
                >
                    {{ link.label.replace(/&laquo;|&raquo;/g, '').trim() }}
                </Link>
                <span v-else class="pagination-link pagination-link-disabled">
                    {{ link.label.replace(/&laquo;|&raquo;/g, '').trim() }}
                </span>
            </template>
        </nav>
    </section>
</template>

<style>
.order-summary-bar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin: 22px 0 12px;
    color: #858d87;
    font-size: 10px;
}

.order-summary-bar span:first-child {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    color: #535c56;
    font-weight: 750;
}

.order-filter-bar {
    display: grid;
    grid-template-columns: minmax(220px, 1fr) minmax(190px, 220px) auto;
    align-items: end;
    gap: 14px;
    margin-bottom: 16px;
}

.order-search {
    display: flex;
    min-width: 0;
    height: 40px;
    align-items: center;
    gap: 9px;
    border: 1px solid #e2e5e1;
    border-radius: 9px;
    background: #fff;
    padding: 0 11px;
    color: #7f8781;
}

.order-search input {
    width: 100%;
    min-width: 0;
    border: 0;
    outline: none;
    background: transparent;
    color: #38413b;
    font-size: 11px;
}

.order-search input::placeholder {
    color: #959c97;
}

.order-status-filter {
    display: flex;
    min-width: 0;
    height: 40px;
    align-items: center;
    gap: 9px;
    border: 1px solid #e2e5e1;
    border-radius: 9px;
    background: #fff;
    padding: 0 10px;
}

.order-status-filter > span {
    color: #7c847e;
    font-size: 10px;
    white-space: nowrap;
}

.order-status-filter select {
    width: 100%;
    min-width: 0;
    border: 0;
    outline: none;
    background: transparent;
    color: #38413b;
    font-size: 11px;
}

.order-filter-bar > button {
    min-height: 40px;
    padding: 0 15px;
    white-space: nowrap;
}

.admin-orders-list {
    display: grid;
    gap: 10px;
}

.admin-order-card {
    overflow: hidden;
    border: 1px solid #e8eae6;
    border-radius: 10px;
    background: #fff;
}

.admin-order-main {
    display: grid;
    grid-template-columns:
        minmax(110px, 1fr) minmax(140px, 1.2fr) minmax(95px, 0.7fr)
        auto;
    align-items: center;
    gap: 16px;
    padding: 14px 16px;
}

.admin-order-number strong,
.admin-order-number span,
.admin-order-customer strong,
.admin-order-customer small,
.admin-order-total span,
.admin-order-total strong {
    display: block;
}

.admin-order-number strong,
.admin-order-customer strong {
    color: #333a36;
    font-size: 10px;
    font-weight: 800;
}

.admin-order-number span,
.admin-order-customer small,
.admin-order-total span {
    margin-top: 5px;
    color: #8c938e;
    font-size: 9px;
}

.admin-order-number .admin-order-review {
    display: inline-flex;
    width: fit-content;
    margin-top: 8px;
    border-radius: 999px;
    background: #fff1e2;
    padding: 4px 7px;
    color: #b85905;
    font-size: 8px;
    font-weight: 800;
}

.admin-order-customer {
    display: flex;
    align-items: center;
    gap: 8px;
}

.admin-order-avatar {
    display: grid;
    width: 30px;
    height: 30px;
    flex: none;
    place-items: center;
    border-radius: 50%;
    background: #fff0df;
    color: #ce6809;
}

.admin-order-total {
    text-align: right;
}

.admin-order-total strong {
    margin-top: 4px;
    color: #323a35;
    font-size: 12px;
    font-weight: 800;
}

.order-details {
    border-top: 1px solid #edf0ec;
    border-bottom: 1px solid #edf0ec;
    background: #fcfcfb;
}

.order-details summary {
    padding: 10px 16px;
    color: #626b65;
    font-size: 10px;
    font-weight: 700;
    cursor: pointer;
}

.order-details-content {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 20px;
    padding: 0 16px 14px;
}

.order-detail-group {
    display: grid;
    align-content: start;
    gap: 7px;
    color: #606963;
    font-size: 10px;
}

.order-detail-group > strong {
    display: flex;
    align-items: center;
    gap: 5px;
    margin-top: 4px;
    color: #3e4741;
    font-size: 9px;
}

.order-detail-group > span {
    display: flex;
    justify-content: space-between;
    gap: 10px;
    line-height: 1.5;
}

.order-detail-group small {
    flex: none;
    color: #59615b;
    font-size: 9px;
    font-weight: 700;
}

.delivery-phone {
    margin-top: 5px !important;
}

.order-update-row {
    padding: 11px 16px;
}

.order-status-form {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 8px;
}

.order-status-form label {
    margin-right: 2px;
    color: #777f79;
    font-size: 9px;
    font-weight: 700;
}

.order-status-form select {
    min-width: 130px;
    height: 34px;
    border: 1px solid #e0e4df;
    border-radius: 7px;
    background: #fff;
    padding: 0 9px;
    color: #4b544e;
    font-size: 10px;
    text-transform: capitalize;
}

.order-status-form .admin-button {
    min-height: 34px;
    cursor: pointer;
}

.order-status-form button:disabled {
    opacity: 0.6;
}

.order-status-error {
    flex-basis: 100%;
    color: #bd3434;
    font-size: 9px;
}

.order-terminal-note {
    color: #8b938d;
    font-size: 9px;
}

.admin-orders-empty {
    min-height: 220px;
    border: 1px dashed #dfe2de;
    border-radius: 11px;
    background: #fff;
}

.order-pagination {
    display: flex;
    flex-wrap: wrap;
    justify-content: center;
    gap: 5px;
    margin-top: 18px;
}

.pagination-link {
    min-width: 31px;
    border: 1px solid #e2e5e1;
    border-radius: 6px;
    background: #fff;
    padding: 7px 9px;
    color: #5d665f;
    font-size: 9px;
    text-align: center;
    text-decoration: none;
}

.pagination-link-active {
    border-color: #f5820a;
    background: #f5820a;
    color: #fff;
}

.pagination-link-disabled {
    color: #b2b8b2;
}

@media (max-width: 850px) {
    .order-filter-bar {
        grid-template-columns: minmax(0, 1fr) minmax(0, 1fr);
        gap: 12px;
    }

    .order-search {
        grid-column: 1 / -1;
    }

    .order-filter-bar > button {
        width: 100%;
    }
}

@media (max-width: 700px) {
    .admin-order-main {
        grid-template-columns: 1fr auto;
        gap: 13px;
    }

    .admin-order-customer {
        grid-column: 1;
        grid-row: 2;
    }

    .admin-order-total {
        grid-column: 2;
        grid-row: 2;
    }

    .admin-order-main > .admin-status {
        grid-column: 2;
        grid-row: 1;
    }

    .order-details-content {
        grid-template-columns: 1fr;
        gap: 13px;
    }
}
</style>
