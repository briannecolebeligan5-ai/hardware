<script setup lang="ts">
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import {
    ArrowRight,
    ClipboardList,
    Hammer,
    LogOut,
    Package,
    ShoppingBag,
    ShoppingCart,
    UserRound,
} from '@lucide/vue';
import { home, logout } from '@/routes';
import type { Component } from 'vue';

const user = usePage().props.auth.user;
const shortcuts: {
    label: string;
    description: string;
    tab: 'shop' | 'cart' | 'orders' | 'profile';
    icon: Component;
}[] = [
    {
        label: 'Shop now',
        description: 'Browse tools and hardware for your next project.',
        tab: 'shop',
        icon: Package,
    },
    {
        label: 'My cart',
        description: 'Review items and continue to checkout.',
        tab: 'cart',
        icon: ShoppingCart,
    },
    {
        label: 'My orders',
        description: 'View your order history and status.',
        tab: 'orders',
        icon: ClipboardList,
    },
    {
        label: 'My profile',
        description: 'Manage your contact details and addresses.',
        tab: 'profile',
        icon: UserRound,
    },
];

function tabUrl(tab: (typeof shortcuts)[number]['tab']): string {
    return `${home().url}?tab=${tab}`;
}

function confirmLogout(event: MouseEvent) {
    if (!window.confirm('Are you sure you want to log out?')) {
        event.preventDefault();

        return;
    }

    router.flushAll();
}
</script>

<template>
    <Head title="Customer home" />

    <main class="customer-dashboard">
        <section class="customer-dashboard-content">
            <header class="customer-dashboard-heading">
                <span class="customer-dashboard-mark"
                    ><Hammer :size="26"
                /></span>
                <span class="account-eyebrow">ELIZAFE HARDWARE SUPPLY</span>
                <h1>Welcome back, {{ user.name.split(' ')[0] }}.</h1>
                <p>
                    Choose where you'd like to go. Your cart and order details
                    are ready whenever you are.
                </p>
            </header>

            <nav class="customer-dashboard-actions" aria-label="Customer home">
                <Link
                    v-for="shortcut in shortcuts"
                    :key="shortcut.tab"
                    :href="tabUrl(shortcut.tab)"
                    class="customer-dashboard-action"
                >
                    <span class="customer-dashboard-action-icon">
                        <component :is="shortcut.icon" :size="19" />
                    </span>
                    <span class="customer-dashboard-action-copy">
                        <strong>{{ shortcut.label }}</strong>
                        <small>{{ shortcut.description }}</small>
                    </span>
                    <ArrowRight :size="17" />
                </Link>
            </nav>

            <Link
                :href="logout()"
                method="post"
                as="button"
                class="customer-dashboard-logout"
                @click="confirmLogout"
            >
                <LogOut :size="16" /> Log out
            </Link>
        </section>
    </main>
</template>

<style>
.customer-dashboard {
    display: grid;
    min-height: 100svh;
    place-items: center;
    background:
        radial-gradient(ellipse at 15% 15%, #fff0df 0, transparent 38%), #f8f8f6;
    padding: 28px 20px;
    color: #242a2d;
    font-family: 'Instrument Sans', ui-sans-serif, system-ui, sans-serif;
}

.customer-dashboard-content {
    display: flex;
    width: min(100%, 620px);
    flex-direction: column;
    align-items: stretch;
}

.customer-dashboard-heading {
    display: flex;
    flex-direction: column;
    align-items: center;
    text-align: center;
}

.customer-dashboard-mark {
    display: grid;
    width: 52px;
    height: 52px;
    place-items: center;
    border-radius: 15px;
    background: #f5820a;
    color: #fff;
}

.account-eyebrow {
    margin-top: 19px;
    color: #c96506;
    font-size: 9px;
    font-weight: 850;
    letter-spacing: 0.15em;
}

.customer-dashboard-heading h1 {
    margin: 9px 0 0;
    font-size: 30px;
    font-weight: 800;
    letter-spacing: -0.05em;
}

.customer-dashboard-heading p {
    max-width: 430px;
    margin: 9px 0 0;
    color: #737c76;
    font-size: 13px;
    line-height: 1.7;
}

.customer-dashboard-actions {
    display: grid;
    gap: 9px;
    margin-top: 25px;
}

.customer-dashboard-action {
    display: flex;
    min-height: 68px;
    align-items: center;
    gap: 13px;
    border: 1px solid #e8e9e5;
    border-radius: 12px;
    background: #fff;
    padding: 12px 15px;
    color: inherit;
    text-decoration: none;
    transition:
        border-color 150ms ease,
        transform 150ms ease,
        box-shadow 150ms ease;
}

.customer-dashboard-action:hover {
    transform: translateY(-1px);
    border-color: #f5b269;
    box-shadow: 0 8px 22px #25332d0b;
}

.customer-dashboard-action-icon {
    display: grid;
    width: 38px;
    height: 38px;
    flex: none;
    place-items: center;
    border-radius: 10px;
    background: #fff0df;
    color: #d66b06;
}

.customer-dashboard-action-copy {
    display: grid;
    flex: 1;
    gap: 4px;
}

.customer-dashboard-action-copy strong {
    font-size: 12px;
}

.customer-dashboard-action-copy small {
    color: #7b837e;
    font-size: 10px;
    line-height: 1.4;
}

.customer-dashboard-action > svg {
    flex: none;
    color: #9ba19d;
}

.customer-dashboard-logout {
    display: inline-flex;
    min-height: 40px;
    align-items: center;
    justify-content: center;
    gap: 7px;
    align-self: center;
    margin-top: 19px;
    border: 0;
    background: transparent;
    color: #68716b;
    font: inherit;
    font-size: 11px;
    font-weight: 700;
    cursor: pointer;
}

.customer-dashboard-logout:hover {
    color: #b43e37;
}

@media (max-width: 500px) {
    .customer-dashboard {
        padding: 22px 18px;
    }

    .customer-dashboard-heading h1 {
        font-size: 25px;
    }

    .customer-dashboard-action {
        min-height: 64px;
        gap: 10px;
        padding: 10px 11px;
    }

    .customer-dashboard-action-copy small {
        font-size: 9px;
    }
}
</style>
