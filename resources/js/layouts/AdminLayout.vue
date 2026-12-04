<script setup lang="ts">
import { computed, onMounted, onUnmounted, watch } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import { toast } from 'vue-sonner';
import {
    ClipboardList,
    LayoutDashboard,
    LogOut,
    Package,
    UserRound,
} from '@lucide/vue';
import { dashboard } from '@/routes/admin';
import { index as ordersIndex } from '@/routes/admin/orders';
import { index as productsIndex } from '@/routes/admin/products';
import { index as customersIndex } from '@/routes/admin/customers';
import { home, logout } from '@/routes';
import { Toaster } from '@/components/ui/sonner';

const page = usePage();
const currentUrl = computed(() => page.url);
const userName = computed(() => page.props.auth.user.name);
const adminOrderAlerts = computed(() => page.props.adminOrderAlerts);
const pendingOrdersCount = computed(() => adminOrderAlerts.value.pendingCount);
const latestOrderId = computed(() => adminOrderAlerts.value.latestOrderId);
const navItems = [
    { label: 'Overview', href: dashboard().url, icon: LayoutDashboard },
    { label: 'Orders', href: ordersIndex().url, icon: ClipboardList },
    { label: 'Inventory', href: productsIndex().url, icon: Package },
    {
        label: 'Customers',
        href: customersIndex().url,
        icon: UserRound,
    },
];

let alertPollingTimer: number | undefined;
let isPollingForAlerts = false;
let lastSeenOrderId = latestOrderId.value;

watch(latestOrderId, (currentOrderId) => {
    if (currentOrderId > lastSeenOrderId) {
        toast.info(
            'A new customer order has been placed. Check Orders to review it.',
        );
    }

    lastSeenOrderId = currentOrderId;
});

function refreshOrderAlerts() {
    if (isPollingForAlerts || document.visibilityState === 'hidden') {
        return;
    }

    isPollingForAlerts = true;
    router.reload({
        only: ['adminOrderAlerts'],
        onFinish: () => {
            isPollingForAlerts = false;
        },
    });
}

onMounted(() => {
    alertPollingTimer = window.setInterval(refreshOrderAlerts, 30_000);
});

onUnmounted(() => {
    if (alertPollingTimer !== undefined) {
        window.clearInterval(alertPollingTimer);
    }
});

function confirmLogout(event: MouseEvent) {
    if (!window.confirm('Are you sure you want to log out?')) {
        event.preventDefault();

        return;
    }

    router.flushAll();
}
</script>

<template>
    <div class="admin-shell">
        <aside class="admin-sidebar">
            <Link :href="dashboard()" class="admin-brand" prefetch>
                <img
                    class="admin-brand-logo"
                    src="/images/lizafe-hardware-emblem.png"
                    alt="Lizafe Hardware"
                />
                <span>
                    <small>STORE ADMIN</small>
                </span>
            </Link>

            <span class="admin-nav-label">WORKSPACE</span>
            <nav class="admin-nav" aria-label="Admin navigation">
                <Link
                    v-for="item in navItems"
                    :key="item.label"
                    :href="item.href"
                    class="admin-nav-link"
                    prefetch
                    :class="{
                        'admin-nav-active':
                            currentUrl === item.href ||
                            (item.label !== 'Overview' &&
                                currentUrl.startsWith(item.href)),
                    }"
                >
                    <component :is="item.icon" :size="18" />
                    <span>{{ item.label }}</span>
                    <span
                        v-if="item.label === 'Orders' && pendingOrdersCount > 0"
                        class="admin-order-count"
                        :aria-label="`${pendingOrdersCount} orders awaiting confirmation`"
                    >
                        {{
                            pendingOrdersCount > 99 ? '99+' : pendingOrdersCount
                        }}
                    </span>
                </Link>
            </nav>

            <div class="admin-sidebar-bottom">
                <Link
                    :href="home()"
                    class="admin-store-link"
                    aria-label="View storefront"
                    title="View storefront"
                    prefetch
                >
                    <Package :size="17" />
                    <span>View storefront</span>
                </Link>
                <div class="admin-user">
                    <span class="admin-user-avatar">{{
                        userName.slice(0, 1).toUpperCase()
                    }}</span>
                    <span class="admin-user-copy">
                        <strong>{{ userName }}</strong>
                        <small>Administrator</small>
                    </span>
                    <Link
                        :href="logout()"
                        method="post"
                        as="button"
                        class="admin-logout"
                        aria-label="Sign out"
                        @click="confirmLogout"
                    >
                        <LogOut :size="16" />
                    </Link>
                </div>
            </div>
        </aside>

        <div class="admin-main">
            <header class="admin-topbar">
                <div>
                    <span class="admin-live-dot" />
                    Store operations
                </div>
                <span class="admin-topbar-date">
                    {{
                        new Intl.DateTimeFormat('en-PH', {
                            dateStyle: 'full',
                        }).format(new Date())
                    }}
                </span>
            </header>
            <main class="admin-content">
                <slot />
            </main>
        </div>
        <Toaster position="top-right" />
    </div>
</template>

<style>
.admin-shell {
    display: flex;
    min-height: 100vh;
    background: #f7f8f6;
    color: #242a2d;
    font-family: 'Instrument Sans', ui-sans-serif, system-ui, sans-serif;
}

.admin-sidebar {
    position: fixed;
    z-index: 20;
    display: flex;
    width: 238px;
    height: 100vh;
    height: 100dvh;
    flex-direction: column;
    overflow-y: auto;
    border-right: 1px solid #e8eae6;
    background: #fff;
    padding: 22px 15px 15px;
}

.admin-brand {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 0 7px 28px;
    color: inherit;
    text-decoration: none;
}

.admin-brand-logo {
    display: block;
    width: 82px;
    height: 55px;
    flex: none;
    object-fit: contain;
}

.admin-brand small {
    display: block;
}

.admin-brand small {
    margin-top: 0;
    color: #89908b;
    font-size: 8px;
    font-weight: 750;
    letter-spacing: 0.13em;
}

.admin-nav-label {
    margin: 0 9px 10px;
    color: #9da39e;
    font-size: 9px;
    font-weight: 800;
    letter-spacing: 0.13em;
}

.admin-nav {
    display: grid;
    gap: 4px;
}

.admin-nav-link {
    position: relative;
    display: flex;
    min-height: 44px;
    align-items: center;
    gap: 11px;
    border-radius: 9px;
    padding: 0 11px;
    color: #69716c;
    font-size: 12px;
    font-weight: 650;
    text-decoration: none;
    transition:
        background 0.15s ease,
        color 0.15s ease;
}

.admin-order-count {
    display: inline-flex;
    min-width: 18px;
    height: 18px;
    align-items: center;
    justify-content: center;
    margin-left: auto;
    border-radius: 999px;
    background: #d94c35;
    padding: 0 5px;
    color: #fff;
    font-size: 9px;
    font-weight: 800;
}

.admin-nav-link:hover,
.admin-nav-active {
    background: #fff1e2;
    color: #d66b06;
}

.admin-sidebar-bottom {
    display: grid;
    gap: 12px;
    margin-top: auto;
}

.admin-store-link {
    display: flex;
    align-items: center;
    gap: 9px;
    border: 1px solid #e7e9e5;
    border-radius: 9px;
    padding: 10px;
    color: #59615c;
    font-size: 11px;
    font-weight: 650;
    text-decoration: none;
}

.admin-user {
    display: flex;
    align-items: center;
    gap: 9px;
    border-top: 1px solid #eceeeb;
    padding: 14px 2px 0;
}

.admin-user-avatar {
    display: grid;
    width: 33px;
    height: 33px;
    flex: none;
    place-items: center;
    border-radius: 50%;
    background: #fff0df;
    color: #d66b06;
    font-size: 12px;
    font-weight: 800;
}

.admin-user-copy {
    min-width: 0;
    flex: 1;
}

.admin-user-copy strong,
.admin-user-copy small {
    display: block;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.admin-user-copy strong {
    font-size: 10px;
}

.admin-user-copy small {
    margin-top: 3px;
    color: #929993;
    font-size: 9px;
}

.admin-logout {
    display: grid;
    width: 30px;
    height: 30px;
    flex: none;
    place-items: center;
    border: 0;
    border-radius: 7px;
    background: transparent;
    color: #858d87;
    cursor: pointer;
}

.admin-main {
    min-width: 0;
    flex: 1;
    margin-left: 238px;
}

.admin-topbar {
    position: sticky;
    z-index: 10;
    top: 0;
    display: flex;
    min-height: 60px;
    align-items: center;
    justify-content: space-between;
    border-bottom: 1px solid #e8eae6;
    background: #ffffffeb;
    padding: 0 32px;
    backdrop-filter: blur(12px);
}

.admin-topbar > div {
    display: flex;
    align-items: center;
    gap: 8px;
    color: #626a65;
    font-size: 11px;
    font-weight: 700;
}

.admin-live-dot {
    width: 7px;
    height: 7px;
    border-radius: 50%;
    background: #5aae6b;
    box-shadow: 0 0 0 3px #5aae6b1f;
}

.admin-topbar-date {
    color: #909792;
    font-size: 10px;
}

.admin-content {
    width: min(1200px, 100%);
    margin: 0 auto;
    padding: 30px 32px 55px;
}

@media (max-width: 760px) {
    .admin-shell {
        flex-direction: column;
    }

    .admin-sidebar {
        position: sticky;
        top: 0;
        width: 100%;
        height: auto;
        flex-direction: row;
        flex-wrap: wrap;
        align-items: center;
        gap: 0 12px;
        overflow: visible;
        border-right: 0;
        border-bottom: 1px solid #e8eae6;
        padding: 8px 12px 0;
    }

    .admin-brand {
        min-width: 0;
        flex: 1;
        padding: 0 0 8px;
    }

    .admin-brand-logo {
        width: 50px;
        height: 34px;
    }

    .admin-nav-label,
    .admin-store-link span,
    .admin-user-copy {
        display: none;
    }

    .admin-sidebar-bottom .admin-store-link {
        display: grid;
        width: 30px;
        height: 30px;
        flex: none;
        place-items: center;
        padding: 0;
    }

    .admin-nav {
        order: 2;
        display: flex;
        width: 100%;
        flex: 0 0 100%;
        gap: 4px;
        overflow-x: auto;
        padding-bottom: 7px;
        scrollbar-width: thin;
    }

    .admin-nav-link {
        flex: none;
        padding: 0 11px;
    }

    .admin-order-count {
        position: absolute;
        top: -4px;
        right: -4px;
        min-width: 16px;
        height: 16px;
        margin: 0;
        padding: 0 4px;
    }

    .admin-user {
        gap: 0;
        border-top: 0;
        padding: 0;
    }

    .admin-sidebar-bottom {
        order: 1;
        display: flex;
        align-items: center;
        gap: 8px;
        margin-top: 0;
    }

    .admin-logout {
        width: 28px;
        height: 28px;
    }

    .admin-main {
        margin-left: 0;
    }

    .admin-topbar {
        position: relative;
        padding: 0 14px;
    }

    .admin-topbar-date {
        display: none;
    }

    .admin-content {
        padding: 22px 14px 40px;
    }
}
</style>
