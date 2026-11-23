<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ArrowRight, Hammer, Package, ShoppingBag } from '@lucide/vue';
import { home, login, register } from '@/routes';
</script>

<template>
    <Head title="Build better, shop smarter">
        <meta
            name="description"
            content="Find trusted hardware and supplies for your next project."
        />
    </Head>

    <main class="landing-shell">
        <span class="landing-orbit landing-orbit-one" aria-hidden="true" />
        <span class="landing-orbit landing-orbit-two" aria-hidden="true" />

        <header class="landing-header">
            <Link href="/" class="landing-brand" aria-label="Elizafe Hardware">
                <span class="landing-brand-mark"><Hammer :size="20" /></span>
                <span>
                    <strong>ELIZAFE</strong>
                    <small>HARDWARE SUPPLY</small>
                </span>
            </Link>
        </header>

        <section class="landing-hero">
            <div class="landing-emblem" aria-hidden="true">
                <span class="landing-emblem-halo" />
                <Hammer :size="46" :stroke-width="1.5" />
                <span class="landing-emblem-spark landing-emblem-spark-one" />
                <span class="landing-emblem-spark landing-emblem-spark-two" />
            </div>

            <span class="landing-eyebrow">YOUR PROJECT STARTS HERE</span>
            <h1>Build better,<br /><em>shop smarter.</em></h1>
            <p class="landing-description">
                Trusted tools and hardware for every project, from quick fixes
                to big builds. Find what you need and order with ease.
            </p>

            <div class="landing-actions">
                <Link :href="login()" class="landing-primary-action">
                    Log in <ArrowRight :size="17" />
                </Link>
                <Link :href="register()" class="landing-secondary-action">
                    Create an account
                </Link>
            </div>

            <p class="landing-browse-prompt">
                Just looking?
                <Link :href="home()">Browse products</Link>
            </p>
        </section>

        <footer class="landing-footer">
            <span><Package :size="15" /> Reliable supplies</span>
            <span><ShoppingBag :size="15" /> Easy online ordering</span>
            <span>Elizafe Hardware Supply</span>
        </footer>
    </main>
</template>

<style scoped>
.landing-shell {
    position: relative;
    display: flex;
    min-height: 100svh;
    flex-direction: column;
    overflow: hidden;
    background:
        radial-gradient(ellipse at 51% 42%, #fff 0, #fff 15%, transparent 53%),
        #f7f8f6;
    padding: 28px clamp(22px, 6vw, 88px) 20px;
    color: #263238;
    font-family: 'Instrument Sans', ui-sans-serif, system-ui, sans-serif;
}

.landing-orbit {
    position: absolute;
    z-index: 0;
    width: 290px;
    height: 290px;
    border: 1px solid #f5820a12;
    border-radius: 50%;
    pointer-events: none;
}

.landing-orbit-one {
    top: 13%;
    left: -205px;
    box-shadow:
        0 0 0 24px #f5820a08,
        0 0 0 48px #f5820a05;
}

.landing-orbit-two {
    right: -210px;
    bottom: 8%;
    width: 370px;
    height: 370px;
    border-color: #2632380a;
    box-shadow:
        0 0 0 26px #26323806,
        0 0 0 52px #26323804;
}

.landing-header,
.landing-hero,
.landing-footer {
    position: relative;
    z-index: 1;
}

.landing-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
}

.landing-brand {
    display: inline-flex;
    align-items: center;
    gap: 10px;
    color: inherit;
    text-decoration: none;
}

.landing-brand-mark {
    display: grid;
    width: 38px;
    height: 38px;
    place-items: center;
    border-radius: 11px;
    background: #f5820a;
    color: #fff;
}

.landing-brand > span:last-child {
    display: grid;
    gap: 2px;
}

.landing-brand strong {
    font-size: 13px;
    font-weight: 850;
    letter-spacing: 0.1em;
}

.landing-brand small {
    color: #7d8580;
    font-size: 8px;
    font-weight: 700;
    letter-spacing: 0.13em;
}

.landing-browse-prompt a:hover {
    color: #c96506;
}

.landing-hero {
    display: flex;
    width: min(100%, 560px);
    flex: 1;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    align-self: center;
    padding: 50px 0 56px;
    text-align: center;
}

.landing-emblem {
    position: relative;
    display: grid;
    width: 104px;
    height: 104px;
    place-items: center;
    margin-bottom: 27px;
    color: #263238;
}

.landing-emblem-halo {
    position: absolute;
    inset: 0;
    border-radius: 50%;
    background: #fff0df;
}

.landing-emblem > svg {
    position: relative;
    z-index: 1;
    transform: rotate(-15deg);
}

.landing-emblem-spark {
    position: absolute;
    z-index: 2;
    width: 8px;
    height: 8px;
    border-radius: 50%;
    background: #f5820a;
}

.landing-emblem-spark-one {
    top: 12px;
    right: 3px;
}

.landing-emblem-spark-two {
    bottom: 9px;
    left: 3px;
    width: 5px;
    height: 5px;
    background: #95a29a;
}

.landing-eyebrow {
    color: #c96506;
    font-size: 10px;
    font-weight: 850;
    letter-spacing: 0.19em;
}

.landing-hero h1 {
    margin: 15px 0 0;
    font-size: clamp(42px, 7vw, 66px);
    font-weight: 780;
    letter-spacing: -0.07em;
    line-height: 1.02;
}

.landing-hero h1 em {
    color: #e8790a;
    font-style: normal;
}

.landing-description {
    max-width: 420px;
    margin: 18px 0 0;
    color: #737c76;
    font-size: 14px;
    line-height: 1.75;
}

.landing-actions {
    display: grid;
    width: min(100%, 300px);
    gap: 9px;
    margin-top: 26px;
}

.landing-primary-action,
.landing-secondary-action {
    display: flex;
    min-height: 46px;
    align-items: center;
    justify-content: center;
    gap: 8px;
    border-radius: 9px;
    font-size: 12px;
    font-weight: 750;
    text-decoration: none;
    transition:
        transform 150ms ease,
        box-shadow 150ms ease,
        background 150ms ease;
}

.landing-primary-action {
    background: #f5820a;
    color: #fff;
    box-shadow: 0 8px 18px #f5820a2b;
}

.landing-primary-action:hover {
    transform: translateY(-1px);
    background: #df7005;
    box-shadow: 0 10px 22px #f5820a38;
}

.landing-secondary-action {
    border: 1px solid #e4e7e2;
    background: #fff;
    color: #343d38;
}

.landing-secondary-action:hover {
    border-color: #f5b269;
    background: #fffaf4;
}

.landing-browse-prompt {
    margin: 15px 0 0;
    color: #858c87;
    font-size: 11px;
}

.landing-browse-prompt a {
    color: #46534b;
    font-weight: 700;
    text-decoration: underline;
    text-decoration-color: #c7cdc8;
    text-underline-offset: 3px;
}

.landing-footer {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: clamp(16px, 4vw, 46px);
    border-top: 1px solid #e8ebe6;
    padding-top: 17px;
    color: #7d8580;
    font-size: 10px;
}

.landing-footer span {
    display: inline-flex;
    align-items: center;
    gap: 6px;
}

.landing-footer svg {
    color: #d6750a;
}

@media (max-width: 560px) {
    .landing-shell {
        padding: 19px 19px 16px;
    }

    .landing-brand-mark {
        width: 35px;
        height: 35px;
    }

    .landing-hero {
        padding: 34px 0 38px;
    }

    .landing-emblem {
        width: 92px;
        height: 92px;
        margin-bottom: 23px;
    }

    .landing-hero h1 {
        font-size: clamp(40px, 12vw, 54px);
    }

    .landing-description {
        max-width: 330px;
        font-size: 13px;
    }

    .landing-footer {
        flex-wrap: wrap;
        gap: 9px 16px;
        font-size: 9px;
    }

    .landing-footer span:last-child {
        width: 100%;
        justify-content: center;
        padding-top: 3px;
    }
}

@media (prefers-reduced-motion: reduce) {
    .landing-primary-action,
    .landing-secondary-action {
        transition: none;
    }
}
</style>
