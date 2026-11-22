<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import { ArrowRight, Hammer, Package, ShoppingBag } from '@lucide/vue';
import { home } from '@/routes';

const user = usePage().props.auth.user;
</script>

<template>
    <Head title="Your account" />

    <main class="account-landing">
        <section class="account-card">
            <span class="account-mark"><Hammer :size="28" /></span>
            <span class="account-eyebrow">ELIZAFE HARDWARE SUPPLY</span>
            <h1>Welcome back, {{ user.name.split(' ')[0] }}.</h1>
            <p>
                Your account is ready. Browse quality hardware, keep an eye on
                your order status, and get back to your next project.
            </p>
            <Link :href="home()" class="account-primary">
                <ShoppingBag :size="17" /> Browse the shop
                <ArrowRight :size="17" />
            </Link>
            <div class="account-perks">
                <span
                    ><Package :size="16" /> Order updates in your account</span
                >
                <span
                    ><Hammer :size="16" /> Trusted supplies for every
                    project</span
                >
            </div>
        </section>
    </main>
</template>

<style>
.account-landing {
    display: grid;
    min-height: 100vh;
    place-items: center;
    background:
        radial-gradient(ellipse at 15% 15%, #fff0df 0, transparent 38%), #f8f8f6;
    padding: 24px;
    color: #242a2d;
    font-family: 'Instrument Sans', ui-sans-serif, system-ui, sans-serif;
}

.account-card {
    display: flex;
    width: min(100%, 520px);
    flex-direction: column;
    align-items: flex-start;
    border: 1px solid #e8e9e5;
    border-radius: 20px;
    background: #fff;
    padding: 38px;
    box-shadow: 0 20px 60px #25332d0d;
}

.account-mark {
    display: grid;
    width: 52px;
    height: 52px;
    place-items: center;
    border-radius: 15px;
    background: #f5820a;
    color: #fff;
}

.account-eyebrow {
    margin-top: 23px;
    color: #c96506;
    font-size: 9px;
    font-weight: 850;
    letter-spacing: 0.15em;
}

.account-card h1 {
    margin: 10px 0 0;
    font-size: 30px;
    font-weight: 800;
    letter-spacing: -0.05em;
}

.account-card > p {
    margin: 10px 0 0;
    color: #737c76;
    font-size: 13px;
    line-height: 1.7;
}

.account-primary {
    display: inline-flex;
    min-height: 44px;
    align-items: center;
    gap: 9px;
    margin-top: 22px;
    border-radius: 9px;
    background: #f5820a;
    padding: 0 15px;
    color: #fff;
    font-size: 12px;
    font-weight: 800;
    text-decoration: none;
}

.account-perks {
    display: grid;
    width: 100%;
    gap: 12px;
    margin-top: 27px;
    border-top: 1px solid #eceeeb;
    padding-top: 18px;
    color: #727b75;
    font-size: 10px;
}

.account-perks span {
    display: flex;
    align-items: center;
    gap: 8px;
}

.account-perks svg {
    color: #d66b06;
}

@media (max-width: 500px) {
    .account-card {
        padding: 27px 22px;
    }

    .account-card h1 {
        font-size: 25px;
    }
}
</style>
