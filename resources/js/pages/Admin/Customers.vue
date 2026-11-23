<script setup lang="ts">
import { ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { Search, UserRound, UsersRound } from '@lucide/vue';
import AdminLayout from '@/layouts/AdminLayout.vue';
import {
    index as customersIndex,
    show as showCustomer,
} from '@/routes/admin/customers';

defineOptions({ layout: AdminLayout });

type Customer = {
    id: number;
    name: string;
    email: string;
    joined_at: string | null;
    orders_count: number;
    addresses_count: number;
    total_spent: number;
    last_order_at: string | null;
};

type CustomersPage = {
    data: Customer[];
    links: { url: string | null; label: string; active: boolean }[];
    current_page: number;
    last_page: number;
    total: number;
};

const props = defineProps<{
    customers: CustomersPage;
    filters: { search: string };
    new_customers_this_month: number;
}>();

const search = ref(props.filters.search);

function searchCustomers() {
    router.get(
        customersIndex().url,
        { search: search.value },
        { preserveState: true, preserveScroll: true, replace: true },
    );
}
</script>

<template>
    <Head title="Customer database" />

    <section class="admin-page">
        <div class="admin-page-heading">
            <div>
                <span class="admin-kicker">CUSTOMER RELATIONSHIPS</span>
                <h1>Customer database</h1>
                <p>Review customer accounts, saved addresses, and orders.</p>
            </div>
            <div class="customer-total">
                <UsersRound :size="17" />
                {{ customers.total }} customers
            </div>
        </div>
        <p class="customer-new-count">
            {{ new_customers_this_month }} new
            {{ new_customers_this_month === 1 ? 'customer' : 'customers' }}
            this month
        </p>

        <section class="customer-table-card">
            <div class="customer-table-heading">
                <div>
                    <h2>Registered customers</h2>
                    <p>Administrators are excluded from this directory.</p>
                </div>
                <form class="customer-search" @submit.prevent="searchCustomers">
                    <Search :size="16" />
                    <input
                        v-model="search"
                        type="search"
                        aria-label="Search customers"
                        placeholder="Search name or email"
                    />
                    <button type="submit">Search</button>
                </form>
            </div>

            <div class="admin-table-wrap">
                <table class="admin-table customer-table">
                    <thead>
                        <tr>
                            <th>Customer</th>
                            <th>Joined</th>
                            <th>Orders</th>
                            <th>Total spent</th>
                            <th>Last order</th>
                            <th>Addresses</th>
                            <th><span class="sr-only">Details</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="customer in customers.data"
                            :key="customer.id"
                        >
                            <td>
                                <span class="customer-table-name">
                                    <span class="customer-table-avatar">
                                        <UserRound :size="16" />
                                    </span>
                                    <span>
                                        <strong>{{ customer.name }}</strong>
                                        <small>{{ customer.email }}</small>
                                    </span>
                                </span>
                            </td>
                            <td>{{ customer.joined_at ?? '—' }}</td>
                            <td>{{ customer.orders_count }}</td>
                            <td>
                                ₱{{
                                    customer.total_spent.toLocaleString(
                                        'en-PH',
                                        { minimumFractionDigits: 2 },
                                    )
                                }}
                            </td>
                            <td>{{ customer.last_order_at ?? '—' }}</td>
                            <td>{{ customer.addresses_count }}</td>
                            <td class="customer-details-cell">
                                <Link
                                    :href="showCustomer({ user: customer.id })"
                                    class="customer-details-link"
                                >
                                    View details
                                </Link>
                            </td>
                        </tr>
                        <tr v-if="customers.data.length === 0">
                            <td colspan="7" class="customer-empty">
                                <UsersRound :size="22" />
                                No customers match this search.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>

        <nav
            v-if="customers.last_page > 1"
            class="customer-pagination"
            aria-label="Customer pages"
        >
            <template
                v-for="(link, index) in customers.links"
                :key="`${index}-${link.label}`"
            >
                <Link
                    v-if="link.url"
                    :href="link.url"
                    class="customer-page-link"
                    :class="{ 'customer-page-link-active': link.active }"
                    preserve-scroll
                >
                    {{ link.label.replace(/&laquo;|&raquo;/g, '').trim() }}
                </Link>
                <span v-else class="customer-page-link customer-page-disabled">
                    {{ link.label.replace(/&laquo;|&raquo;/g, '').trim() }}
                </span>
            </template>
        </nav>
    </section>
</template>

<style>
.customer-total {
    display: flex;
    align-items: center;
    gap: 8px;
    border: 1px solid #f4d4b1;
    border-radius: 9px;
    background: #fff8f0;
    padding: 10px 12px;
    color: #b95d06;
    font-size: 10px;
    font-weight: 750;
}

.customer-table-card {
    overflow: hidden;
    margin-top: 22px;
    border: 1px solid #e8eae6;
    border-radius: 11px;
    background: #fff;
}

.customer-new-count {
    margin: 8px 0 -12px;
    color: #858d87;
    font-size: 10px;
    text-align: right;
}

.customer-table-heading {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    border-bottom: 1px solid #eceeeb;
    padding: 15px 17px;
}

.customer-table-heading h2 {
    margin: 0;
    font-size: 12px;
    font-weight: 780;
}

.customer-table-heading p {
    margin: 4px 0 0;
    color: #87908a;
    font-size: 10px;
}

.customer-search {
    display: flex;
    width: min(310px, 48%);
    align-items: center;
    gap: 7px;
    border: 1px solid #e2e5e1;
    border-radius: 7px;
    padding-left: 9px;
    color: #919993;
}

.customer-search input {
    width: 100%;
    min-width: 0;
    border: 0;
    outline: 0;
    padding: 9px 0;
    color: #313834;
    font: inherit;
    font-size: 10px;
}

.customer-search button {
    align-self: stretch;
    border: 0;
    border-radius: 0 6px 6px 0;
    background: #f5820a;
    padding: 0 11px;
    color: #fff;
    font-size: 9px;
    font-weight: 750;
    cursor: pointer;
}

.customer-table {
    min-width: 900px;
}

.customer-table-name {
    display: flex;
    align-items: center;
    gap: 9px;
}

.customer-table-avatar {
    display: grid;
    width: 30px;
    height: 30px;
    flex: none;
    place-items: center;
    border-radius: 50%;
    background: #fff0df;
    color: #ce6809;
}

.customer-table-name strong,
.customer-table-name small {
    display: block;
}

.customer-table-name strong {
    color: #3c443e;
    font-size: 10px;
}

.customer-table-name small {
    margin-top: 4px;
    color: #89918c;
    font-size: 9px;
}

.customer-details-cell {
    text-align: right;
}

.customer-details-link {
    color: #bf6106;
    font-size: 9px;
    font-weight: 750;
    text-decoration: none;
}

.customer-details-link:hover {
    text-decoration: underline;
}

.customer-empty {
    height: 105px;
    color: #89918c !important;
    text-align: center;
}

.customer-empty svg {
    margin-right: 7px;
    vertical-align: middle;
}

.customer-pagination {
    display: flex;
    flex-wrap: wrap;
    justify-content: center;
    gap: 5px;
    margin-top: 18px;
}

.customer-page-link {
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

.customer-page-link-active {
    border-color: #f5820a;
    background: #f5820a;
    color: #fff;
}

.customer-page-disabled {
    color: #b2b8b2;
}

@media (max-width: 620px) {
    .customer-table-heading {
        align-items: flex-start;
        flex-direction: column;
    }

    .customer-search {
        width: 100%;
    }
}
</style>
