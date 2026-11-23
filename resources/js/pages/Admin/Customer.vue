<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ArrowLeft, MapPin, Package, Phone, UserRound } from '@lucide/vue';
import AdminLayout from '@/layouts/AdminLayout.vue';
import { index as customersIndex } from '@/routes/admin/customers';

defineOptions({ layout: AdminLayout });

type Customer = {
    id: number;
    name: string;
    email: string;
    joined_at: string | null;
    orders_count: number;
    total_spent: number;
    last_order_at: string | null;
    addresses: {
        id: number;
        label: string;
        recipient_name: string;
        phone: string;
        formatted_address: string;
        is_default: boolean;
    }[];
    orders: {
        id: number;
        order_number: string;
        date: string | null;
        status: string;
        total: number;
        shipping_address: string;
        phone: string;
        items: { product_name: string; quantity: number; unit_price: number }[];
    }[];
};

defineProps<{ customer: Customer }>();

function peso(amount: number): string {
    return `₱${amount.toLocaleString('en-PH', { minimumFractionDigits: 2 })}`;
}
</script>

<template>
    <Head :title="`${customer.name} | Customer details`" />

    <section class="admin-page">
        <div class="admin-page-heading customer-detail-heading">
            <div>
                <span class="admin-kicker">CUSTOMER DATABASE</span>
                <h1>Customer details</h1>
                <p>Account, saved delivery addresses, and order history.</p>
            </div>
            <Link
                :href="customersIndex()"
                class="admin-button admin-button-light"
            >
                <ArrowLeft :size="15" /> Back to customers
            </Link>
        </div>

        <section class="customer-profile-summary">
            <span class="customer-profile-avatar"
                ><UserRound :size="24"
            /></span>
            <div>
                <h2>{{ customer.name }}</h2>
                <p>{{ customer.email }}</p>
            </div>
            <span class="customer-joined">
                Customer since {{ customer.joined_at ?? '—' }}
            </span>
            <div class="customer-spending-summary">
                <span>
                    <strong>{{ customer.orders_count }}</strong>
                    orders
                </span>
                <span>
                    <strong>{{ peso(customer.total_spent) }}</strong>
                    total spent
                </span>
                <span>
                    <strong>{{ customer.last_order_at ?? '—' }}</strong>
                    last order
                </span>
            </div>
        </section>

        <div class="customer-detail-grid">
            <section class="customer-detail-card">
                <div class="customer-detail-card-heading">
                    <h2><MapPin :size="16" /> Saved addresses</h2>
                    <span>{{ customer.addresses.length }}</span>
                </div>
                <div
                    v-if="customer.addresses.length"
                    class="customer-address-list"
                >
                    <article
                        v-for="address in customer.addresses"
                        :key="address.id"
                        class="customer-address-item"
                    >
                        <div>
                            <strong>{{ address.label }}</strong>
                            <span
                                v-if="address.is_default"
                                class="customer-default"
                            >
                                DEFAULT
                            </span>
                        </div>
                        <p>{{ address.recipient_name }}</p>
                        <p>{{ address.formatted_address }}</p>
                        <small><Phone :size="12" /> {{ address.phone }}</small>
                    </article>
                </div>
                <p v-else class="customer-detail-empty">
                    No saved addresses for this customer.
                </p>
            </section>

            <section class="customer-detail-card customer-orders-card">
                <div class="customer-detail-card-heading">
                    <h2><Package :size="16" /> Order history</h2>
                    <span>{{ customer.orders.length }}</span>
                </div>
                <div
                    v-if="customer.orders.length"
                    class="customer-detail-orders"
                >
                    <article
                        v-for="order in customer.orders"
                        :key="order.id"
                        class="customer-detail-order"
                    >
                        <div class="customer-detail-order-heading">
                            <div>
                                <strong>{{ order.order_number }}</strong>
                                <small>Placed {{ order.date ?? '—' }}</small>
                            </div>
                            <span
                                class="admin-status"
                                :class="`admin-status-${order.status}`"
                            >
                                {{ order.status }}
                            </span>
                        </div>
                        <div class="customer-detail-order-items">
                            <span
                                v-for="(item, index) in order.items"
                                :key="`${order.id}-${index}`"
                            >
                                {{ item.quantity }} × {{ item.product_name }}
                                <small>{{
                                    peso(item.unit_price * item.quantity)
                                }}</small>
                            </span>
                        </div>
                        <div class="customer-order-delivery">
                            <span
                                ><MapPin :size="13" />
                                {{ order.shipping_address }}</span
                            >
                            <span><Phone :size="13" /> {{ order.phone }}</span>
                        </div>
                        <div class="customer-detail-order-total">
                            <span>Total</span>
                            <strong>{{ peso(order.total) }}</strong>
                        </div>
                    </article>
                </div>
                <p v-else class="customer-detail-empty">
                    This customer has not placed an order yet.
                </p>
            </section>
        </div>
    </section>
</template>

<style>
.customer-profile-summary,
.customer-detail-card {
    border: 1px solid #e8eae6;
    border-radius: 11px;
    background: #fff;
}

.customer-profile-summary {
    display: flex;
    align-items: center;
    gap: 12px;
    margin-top: 20px;
    padding: 16px;
}

.customer-profile-avatar {
    display: grid;
    width: 48px;
    height: 48px;
    flex: none;
    place-items: center;
    border-radius: 50%;
    background: #fff0df;
    color: #ce6809;
}

.customer-profile-summary h2 {
    margin: 0;
    color: #333a36;
    font-size: 14px;
}

.customer-profile-summary p {
    margin: 5px 0 0;
    color: #858d87;
    font-size: 10px;
}

.customer-joined {
    margin-left: auto;
    color: #858d87;
    font-size: 10px;
}

.customer-spending-summary {
    display: flex;
    flex-wrap: wrap;
    gap: 16px;
    margin-left: auto;
}

.customer-spending-summary span {
    display: grid;
    gap: 4px;
    color: #858d87;
    font-size: 8px;
    text-align: right;
}

.customer-spending-summary strong {
    color: #37403a;
    font-size: 10px;
}

.customer-detail-grid {
    display: grid;
    grid-template-columns: minmax(240px, 0.75fr) minmax(0, 1.6fr);
    align-items: start;
    gap: 14px;
    margin-top: 14px;
}

.customer-detail-card {
    overflow: hidden;
}

.customer-detail-card-heading {
    display: flex;
    align-items: center;
    justify-content: space-between;
    border-bottom: 1px solid #eceeeb;
    padding: 14px 15px;
}

.customer-detail-card-heading h2 {
    display: flex;
    align-items: center;
    gap: 7px;
    margin: 0;
    color: #3f4742;
    font-size: 11px;
    font-weight: 780;
}

.customer-detail-card-heading > span {
    display: grid;
    min-width: 21px;
    height: 21px;
    place-items: center;
    border-radius: 11px;
    background: #fff0df;
    color: #b95d06;
    font-size: 9px;
    font-weight: 750;
}

.customer-address-list,
.customer-detail-orders {
    display: grid;
}

.customer-address-item,
.customer-detail-order {
    border-bottom: 1px solid #edf0ec;
    padding: 14px 15px;
}

.customer-address-item:last-child,
.customer-detail-order:last-child {
    border-bottom: 0;
}

.customer-address-item > div,
.customer-detail-order-heading,
.customer-detail-order-items span,
.customer-order-delivery span,
.customer-detail-order-total {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
}

.customer-address-item strong,
.customer-detail-order-heading strong {
    color: #3e4741;
    font-size: 10px;
}

.customer-default {
    border-radius: 10px;
    background: #fff0df;
    padding: 4px 6px;
    color: #b95d06;
    font-size: 7px;
    font-weight: 800;
}

.customer-address-item p {
    margin: 7px 0 0;
    color: #6f7771;
    font-size: 9px;
    line-height: 1.5;
}

.customer-address-item small {
    display: flex;
    align-items: center;
    gap: 5px;
    margin-top: 8px;
    color: #858d87;
    font-size: 9px;
}

.customer-detail-order-heading small {
    display: block;
    margin-top: 4px;
    color: #858d87;
    font-size: 9px;
}

.customer-detail-order-items {
    display: grid;
    gap: 6px;
    margin-top: 12px;
    color: #626b65;
    font-size: 9px;
}

.customer-detail-order-items small {
    flex: none;
    color: #59615b;
    font-size: 9px;
    font-weight: 700;
}

.customer-order-delivery {
    display: grid;
    gap: 6px;
    margin-top: 10px;
    color: #858d87;
    font-size: 9px;
}

.customer-order-delivery span {
    justify-content: flex-start;
    line-height: 1.5;
}

.customer-order-delivery svg {
    flex: none;
}

.customer-detail-order-total {
    margin-top: 10px;
    border-top: 1px solid #edf0ec;
    padding-top: 9px;
    color: #747c77;
    font-size: 9px;
}

.customer-detail-order-total strong {
    color: #333a36;
    font-size: 11px;
}

.customer-detail-empty {
    margin: 0;
    padding: 18px 15px;
    color: #858d87;
    font-size: 9px;
}

@media (max-width: 760px) {
    .customer-detail-grid {
        grid-template-columns: 1fr;
    }
}

@media (max-width: 500px) {
    .customer-detail-heading {
        align-items: flex-start;
        flex-direction: column;
    }

    .customer-profile-summary {
        flex-wrap: wrap;
    }

    .customer-joined {
        width: 100%;
        margin-left: 60px;
    }

    .customer-spending-summary {
        width: 100%;
        justify-content: space-between;
        margin-left: 60px;
    }

    .customer-spending-summary span {
        text-align: left;
    }
}
</style>
