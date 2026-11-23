<script setup lang="ts">
import { computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import {
    ClipboardList,
    Hammer,
    LayoutDashboard,
    LogOut,
    Package,
} from '@lucide/vue';
import { dashboard } from '@/routes/admin';
import { index as ordersIndex } from '@/routes/admin/orders';
import { index as productsIndex } from '@/routes/admin/products';
import { logout } from '@/routes';

const page = usePage();
const currentUrl = computed(() => page.url);
const userName = computed(() => page.props.auth.user.name);
const navItems = [
    { label: 'Overview', href: dashboard().url, icon: LayoutDashboard },
    { label: 'Orders', href: ordersIndex().url, icon: ClipboardList },
    { label: 'Inventory', href: productsIndex().url, icon: Package },
];
</script>

<template>
    <div class="admin-shell">
        <aside class="admin-sidebar">
            <Link :href="dashboard()" class="admin-brand">
                <span class="admin-brand-mark"><Hammer :size="21" /></span>
                <span>
                    <strong>ELIZAFE</strong>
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
                    :class="{
                        'admin-nav-active':
                            currentUrl === item.href ||
                            (item.label !== 'Overview' &&
                                currentUrl.startsWith(item.href)),
                    }"
                >
                    <component :is="item.icon" :size="18" />
                    <span>{{ item.label }}</span>
                </Link>
            </nav>

            <div class="admin-sidebar-bottom">
                <Link href="/" class="admin-store-link">
                    <Package :size="17" /> View storefront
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
    flex-direction: column;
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

.admin-brand-mark {
    display: grid;
    width: 39px;
    height: 39px;
    place-items: center;
    border-radius: 12px;
    background: #f5820a;
    color: white;
}

.admin-brand strong,
.admin-brand small {
    display: block;
}

.admin-brand strong {
    font-size: 13px;
    font-weight: 850;
    letter-spacing: 0.13em;
}

.admin-brand small {
    margin-top: 3px;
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
    display: flex;
    min-height: 42px;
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
    border: 0;
    background: transparent;
    color: #858d87;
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
    .admin-sidebar {
        position: static;
        width: 66px;
        flex: none;
        padding: 14px 8px;
    }

    .admin-brand {
        justify-content: center;
        padding: 0 0 22px;
    }

    .admin-brand > span:last-child,
    .admin-nav-label,
    .admin-nav-link span,
    .admin-sidebar-bottom .admin-store-link,
    .admin-user-copy,
    .admin-logout {
        display: none;
    }

    .admin-nav-link {
        justify-content: center;
        padding: 0;
    }

    .admin-user {
        justify-content: center;
    }

    .admin-main {
        margin-left: 0;
    }

    .admin-topbar {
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
