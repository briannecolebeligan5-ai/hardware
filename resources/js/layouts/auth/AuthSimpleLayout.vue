<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ArrowLeft, Hammer } from '@lucide/vue';
import { home } from '@/routes';

defineProps<{
    title?: string;
    description?: string;
}>();
</script>

<template>
    <main class="auth-page">
        <section class="auth-card">
            <header class="auth-brand-header">
                <span class="auth-decoration auth-decoration-one" />
                <span class="auth-decoration auth-decoration-two" />
                <Link
                    :href="home()"
                    class="auth-back"
                    aria-label="Back to Elizafe Hardware"
                >
                    <ArrowLeft :size="17" />
                </Link>
                <Link :href="home()" class="auth-brand-lockup">
                    <span class="auth-brand-icon"><Hammer :size="22" /></span>
                    <span class="auth-brand-name"
                        >Elizafe<span>Hardware</span></span
                    >
                </Link>
                <p class="auth-brand-tagline">Everything you need to build.</p>
            </header>

            <section class="auth-panel">
                <div class="auth-heading">
                    <span class="auth-eyebrow"
                        >ELIZAFE HARDWARE · SECURE ACCOUNT</span
                    >
                    <h1>{{ title }}</h1>
                    <p>{{ description }}</p>
                </div>
                <slot />
            </section>
        </section>
    </main>
</template>

<style>
.auth-page {
    display: grid;
    min-height: 100svh;
    place-items: center;
    overflow-y: auto;
    background:
        radial-gradient(ellipse at 18% 20%, #f9fbfb 0, transparent 36%), #e9eded;
    padding: 26px 16px;
    color: #293236;
    font-family: 'Instrument Sans', ui-sans-serif, system-ui, sans-serif;
}

.auth-card {
    width: min(100%, 390px);
    min-height: 680px;
    overflow: hidden;
    border: 1px solid #e4e7e5;
    border-radius: 25px;
    background: #f9f9f8;
    box-shadow: 0 24px 70px #1c282b1c;
}

.auth-brand-header {
    position: relative;
    height: 190px;
    overflow: hidden;
    background: #263238;
    padding: 18px 20px;
    color: #fff;
}

.auth-decoration {
    position: absolute;
    display: block;
    border: 1px solid #f5820a30;
    border-radius: 50%;
    pointer-events: none;
}

.auth-decoration-one {
    top: -77px;
    right: -54px;
    width: 190px;
    height: 190px;
    border: 25px solid #f5820a32;
}

.auth-decoration-two {
    top: 28px;
    right: 49px;
    width: 95px;
    height: 95px;
    border-color: #ffffff14;
}

.auth-back {
    position: relative;
    z-index: 1;
    display: grid;
    width: 36px;
    height: 36px;
    place-items: center;
    border: 1px solid #ffffff24;
    border-radius: 11px;
    background: #ffffff12;
    color: #fff;
    text-decoration: none;
    transition: background 0.15s ease;
}

.auth-back:hover {
    background: #ffffff24;
}

.auth-brand-lockup {
    position: relative;
    z-index: 1;
    display: inline-flex;
    align-items: center;
    gap: 10px;
    margin-top: 20px;
    color: #fff;
    text-decoration: none;
}

.auth-brand-icon {
    display: grid;
    width: 40px;
    height: 40px;
    place-items: center;
    border-radius: 12px;
    background: #f5820a;
    color: #fff;
    box-shadow: 0 7px 18px #f5820a40;
}

.auth-brand-name {
    font-size: 17px;
    font-weight: 780;
    letter-spacing: -0.04em;
}

.auth-brand-name span {
    color: #ff9631;
}

.auth-brand-tagline {
    position: relative;
    z-index: 1;
    margin: 8px 0 0 50px;
    color: #c3ccce;
    font-size: 10px;
    letter-spacing: 0.01em;
}

.auth-panel {
    position: relative;
    min-height: 510px;
    margin-top: -19px;
    border-radius: 22px 22px 0 0;
    background: #f9f9f8;
    padding: 22px 21px 28px;
}

.auth-heading {
    margin-bottom: 20px;
}

.auth-eyebrow {
    color: #bc650f;
    font-size: 8px;
    font-weight: 850;
    letter-spacing: 0.13em;
}

.auth-heading h1 {
    margin: 13px 0 5px;
    color: #2a3336;
    font-size: 24px;
    font-weight: 560;
    letter-spacing: -0.045em;
    line-height: 1.2;
}

.auth-heading p {
    margin: 0;
    color: #858c8d;
    font-size: 11px;
    line-height: 1.55;
}

.auth-page .auth-status {
    margin-bottom: 14px;
    border: 1px solid #cfe9d5;
    border-radius: 8px;
    background: #edf8ef;
    padding: 9px 10px;
    color: #317442;
    font-size: 10px;
    text-align: center;
}

.auth-page [data-slot='input'] {
    height: 42px;
    border-color: #dfe3e1;
    border-radius: 9px;
    background: #fff;
    padding-top: 0;
    padding-bottom: 0;
    color: #303a3d;
    font-size: 11px;
    box-shadow: none;
}

.auth-page [data-slot='input']::placeholder {
    color: #a4acab;
}

.auth-page [data-slot='input']:focus-visible {
    border-color: #f5820a;
    box-shadow: 0 0 0 3px #f5820a1c;
}

.auth-page [data-slot='label'] {
    color: #424b4d;
    font-size: 10px;
    font-weight: 730;
}

.auth-page .auth-input-wrap {
    position: relative;
}

.auth-page .auth-input-icon {
    position: absolute;
    z-index: 1;
    top: 50%;
    left: 12px;
    color: #9aa3a3;
    pointer-events: none;
    transform: translateY(-50%);
}

.auth-page .auth-input-wrap [data-slot='input'] {
    padding-left: 36px;
}

.auth-page .auth-password-wrap > div > [data-slot='input'] {
    padding-right: 42px;
}

.auth-page .auth-password-wrap button {
    color: #8d9695;
}

.auth-page .auth-field-error {
    min-height: 0;
    margin: 4px 0 0;
    color: #c73b34;
    font-size: 9px;
}

.auth-page .auth-forgot {
    color: #b76516;
    font-size: 9px;
    font-weight: 700;
    text-decoration: none;
}

.auth-page .auth-forgot:hover,
.auth-page .auth-switch-link:hover {
    text-decoration: underline;
    text-underline-offset: 3px;
}

.auth-page .auth-remember {
    color: #727a7a;
    font-size: 10px;
}

.auth-page .auth-remember [data-slot='checkbox'] {
    width: 15px;
    height: 15px;
    border-color: #cfd5d3;
}

.auth-page .auth-submit {
    display: flex;
    width: 100%;
    height: 43px;
    align-items: center;
    justify-content: center;
    gap: 8px;
    border: 0;
    border-radius: 9px;
    background: #f5820a;
    color: #fff;
    font-size: 12px;
    font-weight: 780;
    box-shadow: 0 7px 15px #f5820a32;
    transition:
        background 0.15s ease,
        transform 0.15s ease;
}

.auth-page .auth-submit:hover {
    background: #e87500;
    transform: translateY(-1px);
}

.auth-page .auth-submit:disabled {
    cursor: wait;
    opacity: 0.65;
    transform: none;
}

.auth-page .auth-switch {
    margin-top: 15px;
    color: #7c8484;
    font-size: 10px;
    text-align: center;
}

.auth-page .auth-switch-link {
    color: #b76516;
    font-weight: 750;
    text-decoration: none;
}

.auth-page .auth-role-toggle {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 4px;
    margin: 0 0 16px;
    border-radius: 10px;
    background: #e9edec;
    padding: 4px;
}

.auth-page .auth-role-button {
    min-height: 34px;
    border: 0;
    border-radius: 8px;
    background: transparent;
    color: #7a8281;
    font-size: 9px;
    font-weight: 700;
    transition:
        background 0.15s ease,
        color 0.15s ease,
        box-shadow 0.15s ease;
}

.auth-page .auth-role-button-active {
    background: #fff;
    color: #313a3c;
    box-shadow: 0 1px 5px #25312c14;
}

.auth-page .auth-role-note {
    margin: -7px 0 13px;
    color: #818989;
    font-size: 9px;
    line-height: 1.5;
}

.auth-page .auth-passkey {
    margin-bottom: 2px;
}

.auth-page .auth-passkey [data-slot='button'] {
    min-height: 38px;
    border-color: #e0e4e1;
    border-radius: 8px;
    background: #fff;
    color: #53605e;
    font-size: 10px;
}

.auth-page .auth-passkey .relative {
    margin-top: 15px;
    margin-bottom: 15px;
}

.auth-page .auth-passkey .relative > div:last-child span {
    background: #f9f9f8;
    color: #89918f;
    font-size: 8px;
}

@media (max-width: 430px) {
    .auth-page {
        display: block;
        min-height: 100svh;
        padding: 12px;
    }

    .auth-card {
        width: 100%;
        min-height: min(720px, calc(100svh - 24px));
        margin: 0 auto;
        border-radius: 21px;
    }

    .auth-brand-header {
        height: 175px;
        padding: 15px 17px;
    }

    .auth-panel {
        min-height: calc(100svh - 210px);
        padding: 20px 19px 25px;
    }
}

@media (max-height: 700px) {
    .auth-page {
        place-items: start center;
    }

    .auth-card {
        min-height: auto;
    }
}
</style>
