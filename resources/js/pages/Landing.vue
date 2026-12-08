<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { home, login, register } from '@/routes';
import { ref } from 'vue';

const aboutDialog = ref<HTMLDialogElement | null>(null);
const mainLanding = ref<HTMLElement | null>(null);
const showMainLanding = ref(false);

function openAbout() {
    aboutDialog.value?.showModal();
}

function closeAbout() {
    aboutDialog.value?.close();
}

function goToMainLanding() {
    showMainLanding.value = true;

    window.requestAnimationFrame(() => {
        mainLanding.value?.scrollIntoView({
            behavior: 'auto',
            block: 'start',
        });
    });
}
</script>

<template>
    <Head title="Build better, shop smarter">
        <meta
            name="description"
            content="Find trusted hardware and supplies for your next project."
        />
    </Head>

    <main class="landing-shell">
        <section class="landing-intro" aria-labelledby="landing-intro-title">
            <img
                class="landing-center-logo"
                src="/images/lizafe-hardware-emblem.png"
                alt="Lizafe Hardware"
            />
            <span class="landing-eyebrow">WELCOME TO LIZAFE HARDWARE</span>
            <h1 id="landing-intro-title">
                Everything for<br /><em>your next project.</em>
            </h1>
            <p class="landing-description">
                Find the hardware and supplies you need, then order with ease.
            </p>
            <button
                class="landing-get-started"
                type="button"
                @click="goToMainLanding"
            >
                Get Started
            </button>
        </section>

        <section
            v-if="showMainLanding"
            id="main-landing"
            ref="mainLanding"
            class="landing-main"
            aria-label="Lizafe Hardware home"
        >
            <span class="landing-orbit landing-orbit-one" aria-hidden="true" />
            <span class="landing-orbit landing-orbit-two" aria-hidden="true" />

            <div class="landing-hero">
                <img
                    class="landing-center-logo"
                    src="/images/lizafe-hardware-emblem.png"
                    alt="Lizafe Hardware"
                />

                <span class="landing-eyebrow">YOUR PROJECT STARTS HERE</span>
                <h1>Build better,<br /><em>shop smarter.</em></h1>
                <p class="landing-description">
                    Trusted tools and hardware for every project, from quick
                    fixes to big builds. Find what you need and order with ease.
                </p>

                <div class="landing-actions">
                    <Link
                        :href="login()"
                        class="landing-primary-action"
                        prefetch
                    >
                        Log in
                    </Link>
                    <Link
                        :href="register()"
                        class="landing-secondary-action"
                        prefetch
                    >
                        Create an account
                    </Link>
                </div>

                <p class="landing-browse-prompt">
                    Just looking?
                    <Link :href="home()" prefetch>Browse products</Link>
                </p>
                <button
                    class="landing-about-link"
                    type="button"
                    aria-haspopup="dialog"
                    @click="openAbout"
                >
                    About us
                </button>
            </div>

            <dialog
                ref="aboutDialog"
                class="landing-about-dialog"
                aria-labelledby="landing-about-title"
                @click="closeAbout"
            >
                <section class="landing-about-content" @click.stop>
                    <button
                        class="landing-about-close"
                        type="button"
                        autofocus
                        @click="closeAbout"
                    >
                        Close
                    </button>
                    <span class="landing-eyebrow">
                        ABOUT OUR HARDWARE STORE
                    </span>
                    <h2 id="landing-about-title">About Lizafe Hardware</h2>
                    <p>
                        Lizafe Hardware helps customers find dependable supplies
                        for home projects, repairs, and construction. Browse our
                        online product catalog, place your order, and choose an
                        available pickup or delivery option at checkout.
                    </p>
                    <p>
                        We aim to make it simple to find the materials you need
                        and order them with confidence.
                    </p>
                    <dl class="landing-about-details">
                        <div>
                            <dt>Address</dt>
                            <dd>
                                <address>
                                    Pinescamp, Alcate, Victoria,<br />
                                    Oriental Mindoro
                                </address>
                            </dd>
                        </div>
                        <div>
                            <dt>Contact number</dt>
                            <dd>
                                <a href="tel:09876543210">09876543210</a>
                            </dd>
                        </div>
                        <div>
                            <dt>Email</dt>
                            <dd>
                                <a href="mailto:Lizafe@gmail.com">
                                    Lizafe@gmail.com
                                </a>
                            </dd>
                        </div>
                        <div>
                            <dt>Store hours</dt>
                            <dd>Monday–Sunday, 8:00 AM–5:00 PM</dd>
                        </div>
                    </dl>
                </section>
            </dialog>

            <footer class="landing-footer">
                <span>Reliable supplies</span>
                <span>Easy online ordering</span>
                <span>Lizafe Hardware Supply</span>
            </footer>
        </section>
    </main>
</template>

<style scoped>
.landing-shell {
    position: relative;
    height: 100svh;
    overflow: hidden;
}

.landing-intro,
.landing-main {
    position: relative;
    display: flex;
    min-height: 100svh;
    flex-direction: column;
    overflow: hidden;
}

.landing-intro {
    align-items: center;
    justify-content: center;
    padding: 40px clamp(22px, 6vw, 88px);
    background:
        radial-gradient(ellipse at 51% 42%, #31464f 0, #263238 42%, #1d292e 100%),
        #263238;
    color: #fff;
    text-align: center;
}

.landing-intro::before,
.landing-intro::after {
    position: absolute;
    z-index: 0;
    width: 290px;
    height: 290px;
    border: 1px solid #f5820a12;
    border-radius: 50%;
    content: '';
    pointer-events: none;
}

.landing-intro::before {
    top: 13%;
    left: -205px;
    box-shadow:
        0 0 0 24px #f5820a08,
        0 0 0 48px #f5820a05;
}

.landing-intro::after {
    right: -210px;
    bottom: 8%;
    width: 370px;
    height: 370px;
    border-color: #2632380a;
    box-shadow:
        0 0 0 26px #26323806,
        0 0 0 52px #26323804;
}

.landing-intro > * {
    position: relative;
    z-index: 1;
}

.landing-intro .landing-center-logo {
    margin-bottom: 20px;
}

.landing-intro h1 {
    margin: 15px 0 0;
    font-size: clamp(42px, 7vw, 66px);
    font-weight: 780;
    letter-spacing: -0.07em;
    line-height: 1.02;
}

.landing-intro .landing-eyebrow {
    color: #ffb35c;
}

.landing-intro .landing-description {
    color: #dfe7e9;
}

.landing-intro h1 em {
    color: #fb923c;
}

.landing-intro h1 em {
    color: #e8790a;
    font-style: normal;
}

.landing-intro .landing-description {
    margin-top: 18px;
}

.landing-get-started {
    display: flex;
    min-width: 180px;
    min-height: 46px;
    align-items: center;
    justify-content: center;
    margin-top: 28px;
    border: 0;
    border-radius: 9px;
    background: #f5820a;
    color: #fff;
    box-shadow: 0 8px 18px #f5820a2b;
    cursor: pointer;
    font: inherit;
    font-size: 12px;
    font-weight: 750;
    transition:
        transform 150ms ease,
        box-shadow 150ms ease,
        background 150ms ease;
}

.landing-get-started:hover {
    transform: translateY(-1px);
    background: #df7005;
    box-shadow: 0 10px 22px #f5820a38;
}

.landing-main {
    padding: 28px clamp(22px, 6vw, 88px) 20px;
    background:
        radial-gradient(ellipse at 51% 42%, #fff 0, #fff 15%, transparent 53%),
        #f7f8f6;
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

.landing-hero,
.landing-footer {
    position: relative;
    z-index: 1;
}

.landing-center-logo {
    display: block;
    width: 190px;
    height: 127px;
    margin-bottom: 16px;
    object-fit: contain;
}

.landing-browse-prompt a:hover {
    color: #c96506;
}

.landing-about-link {
    margin-top: 9px;
    border: 0;
    padding: 0;
    background: transparent;
    color: #46534b;
    cursor: pointer;
    font: inherit;
    font-size: 11px;
    font-weight: 700;
    text-decoration: underline;
    text-decoration-color: #c7cdc8;
    text-underline-offset: 3px;
}

.landing-about-link:hover {
    color: #c96506;
}

.landing-about-dialog {
    width: min(100% - 32px, 520px);
    max-width: 520px;
    border: 1px solid #e8ebe6;
    border-radius: 16px;
    padding: 0;
    color: #263238;
    box-shadow: 0 24px 80px #2632382b;
}

.landing-about-dialog::backdrop {
    background: #18211dcc;
    backdrop-filter: blur(3px);
}

.landing-about-content {
    position: relative;
    padding: 40px clamp(24px, 6vw, 42px);
    text-align: left;
}

.landing-about-close {
    position: absolute;
    top: 16px;
    right: 18px;
    border: 0;
    padding: 5px;
    background: transparent;
    color: #737c76;
    cursor: pointer;
    font: inherit;
    font-size: 12px;
}

.landing-about-content h2 {
    margin: 12px 0;
    font-size: clamp(24px, 5vw, 30px);
    letter-spacing: -0.04em;
}

.landing-about-content p {
    margin: 12px 0 0;
    color: #737c76;
    font-size: 14px;
    line-height: 1.75;
}

.landing-about-details {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 18px 24px;
    margin: 24px 0 0;
    border-top: 1px solid #e8ebe6;
    padding-top: 20px;
}

.landing-about-details dt {
    color: #737c76;
    font-size: 11px;
    font-weight: 700;
}

.landing-about-details dd {
    margin: 5px 0 0;
    color: #263238;
    font-size: 13px;
    line-height: 1.6;
    overflow-wrap: anywhere;
}

.landing-about-details address {
    font-style: normal;
}

.landing-about-details a {
    color: inherit;
    text-decoration-color: #c7cdc8;
    text-underline-offset: 3px;
}

.landing-about-details a:hover {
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
    .landing-main {
        padding: 19px 19px 16px;
    }

    .landing-hero {
        padding: 34px 0 38px;
    }

    .landing-intro {
        padding: 34px 19px;
    }

    .landing-center-logo {
        width: 150px;
        height: 100px;
        margin-bottom: 14px;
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

    .landing-about-details {
        grid-template-columns: 1fr;
        gap: 14px;
    }
}

@media (prefers-reduced-motion: reduce) {
    .landing-get-started,
    .landing-primary-action,
    .landing-secondary-action {
        transition: none;
    }
}
</style>
