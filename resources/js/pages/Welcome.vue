<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import {
    Check,
    ChevronRight,
    ClipboardList,
    Drill,
    FileText,
    Hammer,
    House,
    LogIn,
    LogOut,
    Minus,
    Package,
    Plus,
    Pencil,
    Search,
    ShoppingBag,
    ShoppingCart,
    Store,
    UserRound,
    Wrench,
} from '@lucide/vue';
import { store as createOrder } from '@/actions/App/Http/Controllers/OrderController';
import {
    destroy as deleteAddress,
    store as storeAddress,
    update as updateAddress,
} from '@/actions/App/Http/Controllers/CustomerAddressController';
import { dashboard as adminDashboard } from '@/routes/admin';
import { home, login, logout, register } from '@/routes';
import { edit as editProfile } from '@/routes/profile';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import type { Component } from 'vue';

type Product = {
    id: number;
    sku: string;
    name: string;
    category: string;
    description: string | null;
    image_url: string | null;
    price: number;
    stock: number;
    low_stock_threshold: number;
};

type Order = {
    id: number;
    order_number: string;
    date: string;
    status: string;
    total: number;
    fulfillment_method: 'pickup' | 'delivery';
    shipping_address: string;
    phone: string;
    items: {
        product_id: number | null;
        product_name: string;
        quantity: number;
        unit_price: number;
    }[];
};

type Customer = {
    name: string;
    email: string;
    is_admin: boolean;
} | null;

type CustomerAddress = {
    id: number;
    label: string;
    recipient_name: string;
    phone: string;
    address_line: string;
    city: string;
    province: string;
    postal_code: string | null;
    formatted_address: string;
    is_default: boolean;
};

const props = defineProps<{
    initialTab: 'shop' | 'cart' | 'orders' | 'profile';
    products: Product[];
    orders: Order[];
    addresses: CustomerAddress[];
    customer: Customer;
}>();

const cartStorageKey = 'elizafe-hardware-cart';
const legacyCartStorageKey = 'japchi-cart';

function restoreCart(): Record<number, number> {
    if (typeof window === 'undefined') {
        return {};
    }

    const storedCart =
        window.sessionStorage.getItem(cartStorageKey) ??
        window.sessionStorage.getItem(legacyCartStorageKey);

    if (!storedCart) {
        return {};
    }

    try {
        const parsedCart: unknown = JSON.parse(storedCart);

        if (
            typeof parsedCart !== 'object' ||
            parsedCart === null ||
            Array.isArray(parsedCart)
        ) {
            return {};
        }

        const restoredCart: Record<number, number> = {};

        for (const [productIdValue, quantity] of Object.entries(parsedCart)) {
            const productId = Number(productIdValue);
            const product = props.products.find(
                (item) => item.id === productId,
            );

            if (
                product &&
                typeof quantity === 'number' &&
                Number.isInteger(quantity) &&
                quantity > 0
            ) {
                restoredCart[productId] = Math.min(quantity, product.stock);
            }
        }

        window.sessionStorage.setItem(
            cartStorageKey,
            JSON.stringify(restoredCart),
        );
        window.sessionStorage.removeItem(legacyCartStorageKey);

        return restoredCart;
    } catch (error) {
        if (!(error instanceof SyntaxError)) {
            throw error;
        }

        console.error('Unable to restore the saved cart.', error);
        window.sessionStorage.removeItem(cartStorageKey);
        window.sessionStorage.removeItem(legacyCartStorageKey);

        return {};
    }
}

const tabs = [
    { id: 'shop', label: 'Shop', icon: Store },
    { id: 'cart', label: 'Cart', icon: ShoppingCart },
    { id: 'orders', label: 'My orders', icon: ClipboardList },
] as const;

const mobileTabs = [
    { id: 'home', label: 'Home', icon: House },
    { id: 'shop', label: 'Shop', icon: Store },
    { id: 'cart', label: 'Cart', icon: ShoppingCart },
    { id: 'orders', label: 'My Orders', icon: FileText },
    { id: 'profile', label: 'Profile', icon: UserRound },
] as const;

const activeTab = ref(props.initialTab);
const productDetailsOpen = ref(false);
const selectedProduct = ref<Product | null>(null);
const mobileHomeSelected = ref(false);
const activeCategory = ref('All');
const search = ref('');
const searchInput = ref('');
const cart = ref<Record<number, number>>(restoreCart());
const selectedQuantities = ref<Record<number, number>>({});
const form = useForm({
    items: [] as { product_id: number; quantity: number }[],
    address_id: null as number | null,
    fulfillment_method: 'delivery' as 'pickup' | 'delivery',
    pickup_phone: '',
});
const addressForm = useForm({
    label: '',
    recipient_name: '',
    phone: '',
    address_line: '',
    city: '',
    province: '',
    postal_code: '',
    is_default: false,
});
const selectedAddressId = ref<number | null>(null);
const addressFormMode = ref<'profile' | 'checkout'>('profile');
const editingAddressId = ref<number | null>(null);
const showAddressForm = ref(false);

const categories = computed(() => [
    'All',
    ...new Set(props.products.map((product) => product.category)),
]);
const visibleProducts = computed(() =>
    props.products.filter((product) => {
        const matchesCategory =
            activeCategory.value === 'All' ||
            product.category === activeCategory.value;
        const query = search.value.trim().toLowerCase();
        const matchesSearch =
            product.name.toLowerCase().includes(query) ||
            product.sku.toLowerCase().includes(query);

        return matchesCategory && matchesSearch;
    }),
);
const cartItems = computed(() =>
    props.products
        .filter((product) => (cart.value[product.id] ?? 0) > 0)
        .map((product) => ({
            product,
            quantity: cart.value[product.id] ?? 0,
        })),
);
const cartCount = computed(() =>
    cartItems.value.reduce((sum, item) => sum + item.quantity, 0),
);
const cartTotal = computed(() =>
    cartItems.value.reduce(
        (sum, item) => sum + item.product.price * item.quantity,
        0,
    ),
);
const peso = (amount: number) =>
    `₱${amount.toLocaleString('en-PH', { minimumFractionDigits: 2 })}`;
const mobilePeso = (amount: number) => `₱${amount.toLocaleString('en-PH')}`;

watch(
    () => props.addresses,
    (addresses) => {
        if (
            !addresses.some((address) => address.id === selectedAddressId.value)
        ) {
            selectedAddressId.value =
                addresses.find((address) => address.is_default)?.id ??
                addresses[0]?.id ??
                null;
        }

        if (!form.pickup_phone) {
            form.pickup_phone =
                addresses.find((address) => address.is_default)?.phone ??
                addresses[0]?.phone ??
                '';
        }
    },
    { immediate: true },
);

watch(
    () => form.fulfillment_method,
    (method) => {
        form.clearErrors('address_id', 'pickup_phone');

        if (method === 'pickup' && !form.pickup_phone) {
            form.pickup_phone =
                props.addresses.find((address) => address.is_default)?.phone ??
                props.addresses[0]?.phone ??
                '';
        }
    },
);

function selectMobileTab(tab: (typeof mobileTabs)[number]['id']) {
    if (tab === 'home') {
        activeTab.value = 'shop';
        activeCategory.value = 'All';
        search.value = '';
        searchInput.value = '';
        mobileHomeSelected.value = true;

        return;
    }

    activeTab.value = tab;
    mobileHomeSelected.value = false;
}

function applySearch() {
    search.value = searchInput.value.trim();
}

function showProductDetails(product: Product) {
    selectedProduct.value = product;
    productDetailsOpen.value = true;
}

function confirmLogout(event: MouseEvent) {
    if (!window.confirm('Are you sure you want to log out?')) {
        event.preventDefault();

        return;
    }

    router.flushAll();
}

watch(
    cart,
    (value) => {
        try {
            window.sessionStorage.setItem(
                cartStorageKey,
                JSON.stringify(value),
            );
        } catch (error) {
            console.error('Unable to save the current cart.', error);
        }

        for (const product of props.products) {
            const selectedQuantity = selectedQuantities.value[product.id] ?? 0;
            const remainingQuantity = Math.max(
                0,
                product.stock - (value[product.id] ?? 0),
            );

            if (selectedQuantity > remainingQuantity) {
                selectedQuantities.value = {
                    ...selectedQuantities.value,
                    [product.id]: remainingQuantity,
                };
            }
        }
    },
    { deep: true },
);

function iconFor(category: string): Component {
    if (category.toLowerCase().includes('power')) {
        return Drill;
    }

    if (category.toLowerCase().includes('hand')) {
        return Hammer;
    }

    if (category.toLowerCase().includes('plumb')) {
        return Wrench;
    }

    return Package;
}

function changeQuantity(product: Product, amount: number) {
    const quantity = cart.value[product.id] ?? 0;
    const nextQuantity = Math.max(
        0,
        Math.min(product.stock, quantity + amount),
    );

    cart.value = { ...cart.value, [product.id]: nextQuantity };
}

function selectedQuantity(product: Product): number {
    return selectedQuantities.value[product.id] ?? 0;
}

function remainingStock(product: Product): number {
    return Math.max(0, product.stock - (cart.value[product.id] ?? 0));
}

function changeSelectedQuantity(product: Product, amount: number) {
    const currentQuantity = selectedQuantity(product);
    const nextQuantity = Math.max(
        0,
        Math.min(remainingStock(product), currentQuantity + amount),
    );

    selectedQuantities.value = {
        ...selectedQuantities.value,
        [product.id]: nextQuantity,
    };
}

function addSelectedQuantityToCart(product: Product) {
    const quantity = Math.min(
        selectedQuantity(product),
        remainingStock(product),
    );

    if (quantity === 0) {
        return;
    }

    changeQuantity(product, quantity);
    selectedQuantities.value = {
        ...selectedQuantities.value,
        [product.id]: 0,
    };
}

function placeOrder() {
    if (
        form.fulfillment_method === 'delivery' &&
        selectedAddressId.value === null
    ) {
        form.setError('address_id', 'Select a delivery address to continue.');

        return;
    }

    if (
        form.fulfillment_method === 'pickup' &&
        form.pickup_phone.trim() === ''
    ) {
        form.setError(
            'pickup_phone',
            'Enter a contact number for your pickup.',
        );

        return;
    }

    form.items = cartItems.value.map(({ product, quantity }) => ({
        product_id: product.id,
        quantity,
    }));
    form.address_id =
        form.fulfillment_method === 'delivery' ? selectedAddressId.value : null;

    form.post(createOrder.url(), {
        preserveScroll: true,
        onSuccess: () => {
            cart.value = {};
            window.sessionStorage.removeItem(cartStorageKey);
            window.sessionStorage.removeItem(legacyCartStorageKey);
            activeTab.value = 'orders';
            form.reset();
        },
    });
}

function openAddressForm(
    mode: 'profile' | 'checkout',
    address?: CustomerAddress,
) {
    addressForm.clearErrors();
    addressFormMode.value = mode;
    editingAddressId.value = address?.id ?? null;
    addressForm.label = address?.label ?? '';
    addressForm.recipient_name =
        address?.recipient_name ?? props.customer?.name ?? '';
    addressForm.phone = address?.phone ?? '';
    addressForm.address_line = address?.address_line ?? '';
    addressForm.city = address?.city ?? '';
    addressForm.province = address?.province ?? '';
    addressForm.postal_code = address?.postal_code ?? '';
    addressForm.is_default =
        address?.is_default ?? props.addresses.length === 0;
    showAddressForm.value = true;
}

function saveAddress() {
    const previousAddressIds = new Set(
        props.addresses.map((address) => address.id),
    );
    const mode = addressFormMode.value;

    const onSuccess = () => {
        if (mode === 'checkout' && editingAddressId.value === null) {
            selectedAddressId.value =
                props.addresses.find(
                    (address) => !previousAddressIds.has(address.id),
                )?.id ?? selectedAddressId.value;
        }

        showAddressForm.value = false;
        editingAddressId.value = null;
        addressForm.reset();
    };

    if (editingAddressId.value !== null) {
        addressForm.patch(updateAddress.url(editingAddressId.value), {
            preserveScroll: true,
            onSuccess,
        });

        return;
    }

    addressForm.post(storeAddress.url(), {
        preserveScroll: true,
        onSuccess,
    });
}

function removeAddress(address: CustomerAddress) {
    if (!window.confirm(`Remove the ${address.label} delivery address?`)) {
        return;
    }

    router.delete(deleteAddress.url(address.id), {
        preserveScroll: true,
    });
}

function cancelAddressForm() {
    showAddressForm.value = false;
    editingAddressId.value = null;
    addressForm.reset();
    addressForm.clearErrors();
}

function setDefaultAddress(address: CustomerAddress) {
    showAddressForm.value = false;
    editingAddressId.value = null;
    addressForm.clearErrors();
    addressForm.label = address.label;
    addressForm.recipient_name = address.recipient_name;
    addressForm.phone = address.phone;
    addressForm.address_line = address.address_line;
    addressForm.city = address.city;
    addressForm.province = address.province;
    addressForm.postal_code = address.postal_code ?? '';
    addressForm.is_default = true;

    addressForm.patch(updateAddress.url(address.id), {
        preserveScroll: true,
        onSuccess: () => addressForm.reset(),
    });
}
</script>

<template>
    <Head title="Elizafe Hardware" />

    <main class="store-shell">
        <header class="mobile-app-header">
            <div class="mobile-brand-lockup">
                <span class="mobile-brand-mark"><Hammer :size="19" /></span>
                <span>
                    <strong>
                        {{
                            activeTab === 'shop'
                                ? 'Shop'
                                : activeTab === 'cart'
                                  ? 'Cart'
                                  : activeTab === 'orders'
                                    ? 'My Orders'
                                    : 'Profile'
                        }}
                    </strong>
                    <small>
                        CUSTOMER ·
                        {{ String(products.length).padStart(2, '0') }} CATALOG
                    </small>
                </span>
            </div>
            <button
                class="mobile-header-cart"
                aria-label="Open cart"
                @click="selectMobileTab('cart')"
            >
                <ShoppingCart :size="19" />
                <span v-if="cartCount" class="mobile-cart-count">
                    {{ cartCount > 9 ? '9+' : cartCount }}
                </span>
            </button>
        </header>

        <header class="store-header">
            <Link :href="home()" class="brand">
                <span class="brand-mark"><Hammer :size="21" /></span>
                <span>
                    <strong>ELIZAFE</strong>
                    <small>HARDWARE SUPPLY</small>
                </span>
            </Link>

            <nav class="desktop-nav" aria-label="Store navigation">
                <button
                    v-for="tab in tabs"
                    :key="tab.id"
                    class="nav-link"
                    :class="{ 'nav-link-active': activeTab === tab.id }"
                    @click="activeTab = tab.id"
                >
                    {{ tab.label }}
                    <span
                        v-if="tab.id === 'cart' && cartCount"
                        class="cart-indicator"
                        >{{ cartCount }}</span
                    >
                </button>
            </nav>

            <div class="account-actions">
                <template v-if="customer">
                    <button
                        class="account-button"
                        @click="activeTab = 'profile'"
                    >
                        <UserRound :size="17" />
                        <span>{{ customer.name }}</span>
                    </button>
                    <Link
                        v-if="customer.is_admin"
                        :href="adminDashboard()"
                        class="admin-link"
                    >
                        Admin
                    </Link>
                </template>
                <template v-else>
                    <Link :href="login()" class="sign-in-link">Sign in</Link>
                    <Link :href="register()" class="register-link"
                        >Create account</Link
                    >
                </template>
            </div>
        </header>

        <section class="store-content">
            <div v-if="activeTab === 'shop'" class="shop-view">
                <section class="hero">
                    <div class="hero-copy">
                        <span class="hero-kicker"
                            >YOUR PROJECT STARTS HERE</span
                        >
                        <h1>
                            Build it right.<br /><em>Build it with Elizafe.</em>
                        </h1>
                        <p>
                            Quality tools and trusted supplies for every job,
                            from quick fixes to big builds.
                        </p>
                        <button class="hero-button" @click="activeTab = 'cart'">
                            View your cart <ChevronRight :size="18" />
                        </button>
                    </div>
                    <div class="hero-art" aria-hidden="true">
                        <span class="hero-circle hero-circle-one" />
                        <span class="hero-circle hero-circle-two" />
                        <Hammer
                            class="hero-hammer"
                            :size="130"
                            :stroke-width="1.2"
                        />
                        <Drill
                            class="hero-drill"
                            :size="96"
                            :stroke-width="1.3"
                        />
                        <span class="hero-sticker"
                            >TOOLS<br />FOR THE<br />JOB</span
                        >
                    </div>
                    <div class="hero-footnote">
                        <span>01</span>
                        <span class="hero-line" />
                        <span>HARDWARE MADE EASY</span>
                    </div>
                </section>

                <section class="catalog">
                    <div class="catalog-heading">
                        <div>
                            <span class="section-kicker">THE CATALOG</span>
                            <h2>Find what you need</h2>
                        </div>
                        <form class="search-box" @submit.prevent="applySearch">
                            <Search :size="18" />
                            <input
                                v-model="searchInput"
                                type="search"
                                placeholder="Search products or SKU"
                                aria-label="Search products"
                            />
                            <button class="search-submit" type="submit">
                                Search
                            </button>
                        </form>
                    </div>

                    <div class="category-row" aria-label="Filter by category">
                        <button
                            v-for="category in categories"
                            :key="category"
                            class="category-chip"
                            :class="{
                                'category-chip-active':
                                    activeCategory === category,
                            }"
                            @click="activeCategory = category"
                        >
                            {{ category }}
                        </button>
                    </div>

                    <div class="catalog-count">
                        <span>{{
                            activeCategory === 'All'
                                ? 'All products'
                                : activeCategory
                        }}</span>
                        <span>
                            {{ visibleProducts.length }}
                            {{
                                visibleProducts.length === 1 ? 'item' : 'items'
                            }}
                        </span>
                    </div>

                    <div v-if="visibleProducts.length" class="product-grid">
                        <article
                            v-for="(product, index) in visibleProducts"
                            :key="product.id"
                            class="product-card"
                        >
                            <div
                                class="product-art"
                                :class="`product-art-${index % 5}`"
                            >
                                <span class="product-art-orb" />
                                <img
                                    v-if="product.image_url"
                                    :src="product.image_url"
                                    :alt="product.name"
                                    loading="lazy"
                                />
                                <component
                                    v-else
                                    :is="iconFor(product.category)"
                                    :size="52"
                                    :stroke-width="1.35"
                                />
                                <span class="sku-label">{{ product.sku }}</span>
                            </div>
                            <div class="product-details">
                                <span class="product-category">{{
                                    product.category
                                }}</span>
                                <span class="mobile-stock-label">
                                    {{
                                        product.stock > 0
                                            ? 'IN STOCK'
                                            : 'OUT OF STOCK'
                                    }}
                                </span>
                                <h3>{{ product.name }}</h3>
                                <p>
                                    {{
                                        product.description ||
                                        'Reliable quality for everyday projects.'
                                    }}
                                </p>
                                <button
                                    class="product-detail-trigger"
                                    @click="showProductDetails(product)"
                                >
                                    View product details
                                    <ChevronRight :size="13" />
                                </button>
                                <div class="product-footer">
                                    <div>
                                        <strong class="desktop-price">{{
                                            peso(product.price)
                                        }}</strong>
                                        <strong class="mobile-price">{{
                                            mobilePeso(product.price)
                                        }}</strong>
                                        <small class="stock-count"
                                            >{{ product.stock }} in stock</small
                                        >
                                        <small
                                            v-if="cart[product.id]"
                                            class="product-cart-count"
                                        >
                                            {{ cart[product.id] }} in cart
                                        </small>
                                    </div>
                                    <div class="shop-order-controls">
                                        <div
                                            class="quantity-stepper"
                                            :aria-label="`${selectedQuantity(product)} selected to add`"
                                        >
                                            <button
                                                :aria-label="`Remove one selected ${product.name}`"
                                                :disabled="
                                                    selectedQuantity(
                                                        product,
                                                    ) === 0
                                                "
                                                @click="
                                                    changeSelectedQuantity(
                                                        product,
                                                        -1,
                                                    )
                                                "
                                            >
                                                <Minus :size="15" />
                                            </button>
                                            <span>{{
                                                selectedQuantity(product)
                                            }}</span>
                                            <button
                                                :aria-label="`Select one more ${product.name} to add`"
                                                :disabled="
                                                    selectedQuantity(product) >=
                                                    remainingStock(product)
                                                "
                                                @click="
                                                    changeSelectedQuantity(
                                                        product,
                                                        1,
                                                    )
                                                "
                                            >
                                                <Plus :size="15" />
                                            </button>
                                        </div>
                                        <button
                                            class="add-button"
                                            :disabled="
                                                selectedQuantity(product) === 0
                                            "
                                            :aria-label="`Add selected ${product.name} to cart`"
                                            @click="
                                                addSelectedQuantityToCart(
                                                    product,
                                                )
                                            "
                                        >
                                            <ShoppingCart :size="16" />
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </article>
                    </div>
                    <div v-else class="empty-state">
                        <Search :size="28" />
                        <h3>No matching supplies</h3>
                        <p>Try a different product name or category.</p>
                    </div>
                </section>
            </div>

            <section v-else-if="activeTab === 'cart'" class="page-section">
                <div class="page-heading">
                    <div>
                        <span class="section-kicker">READY WHEN YOU ARE</span>
                        <h1>Your shopping cart</h1>
                    </div>
                    <span class="item-count">{{ cartCount }} items</span>
                </div>

                <div v-if="cartItems.length" class="cart-layout">
                    <div class="cart-list">
                        <article
                            v-for="item in cartItems"
                            :key="item.product.id"
                            class="cart-row"
                        >
                            <div class="cart-product-icon">
                                <component
                                    :is="iconFor(item.product.category)"
                                    :size="27"
                                />
                            </div>
                            <div class="cart-product-copy">
                                <span>{{ item.product.category }}</span>
                                <h3>{{ item.product.name }}</h3>
                                <p>{{ peso(item.product.price) }} each</p>
                            </div>
                            <div class="quantity-stepper">
                                <button
                                    :aria-label="`Remove one ${item.product.name}`"
                                    @click="changeQuantity(item.product, -1)"
                                >
                                    <Minus :size="15" />
                                </button>
                                <span>{{ item.quantity }}</span>
                                <button
                                    :aria-label="`Add one ${item.product.name}`"
                                    :disabled="
                                        item.quantity >= item.product.stock
                                    "
                                    @click="changeQuantity(item.product, 1)"
                                >
                                    <Plus :size="15" />
                                </button>
                            </div>
                            <strong class="cart-line-total">
                                {{ peso(item.product.price * item.quantity) }}
                            </strong>
                        </article>
                        <button
                            class="back-to-shop"
                            @click="activeTab = 'shop'"
                        >
                            <ChevronRight :size="16" class="back-chevron" />
                            Continue shopping
                        </button>
                    </div>

                    <aside class="checkout-panel">
                        <div class="checkout-title">
                            <ShoppingBag :size="19" />
                            <h2>Order summary</h2>
                        </div>
                        <div
                            class="fulfillment-choice"
                            aria-label="Choose pickup or delivery"
                        >
                            <label
                                :class="{
                                    'fulfillment-choice-selected':
                                        form.fulfillment_method === 'pickup',
                                }"
                            >
                                <input
                                    v-model="form.fulfillment_method"
                                    type="radio"
                                    value="pickup"
                                />
                                <span>
                                    <strong>Pick up</strong>
                                    <small>Collect from the store</small>
                                </span>
                            </label>
                            <label
                                :class="{
                                    'fulfillment-choice-selected':
                                        form.fulfillment_method === 'delivery',
                                }"
                            >
                                <input
                                    v-model="form.fulfillment_method"
                                    type="radio"
                                    value="delivery"
                                />
                                <span>
                                    <strong>Delivery</strong>
                                    <small>Deliver to a saved address</small>
                                </span>
                            </label>
                        </div>
                        <div class="summary-row">
                            <span>Subtotal ({{ cartCount }} items)</span>
                            <strong>{{ peso(cartTotal) }}</strong>
                        </div>
                        <div class="summary-row summary-muted">
                            <span>Fulfillment</span>
                            <span>{{
                                form.fulfillment_method === 'pickup'
                                    ? 'Pick up at store'
                                    : 'Delivery'
                            }}</span>
                        </div>
                        <div class="summary-total">
                            <span>Estimated total</span>
                            <strong>{{ peso(cartTotal) }}</strong>
                        </div>

                        <template v-if="customer">
                            <p class="checkout-customer">
                                Order for
                                <strong>{{ customer.name }}</strong> ({{
                                    customer.email
                                }})
                            </p>
                            <template
                                v-if="form.fulfillment_method === 'delivery'"
                            >
                                <span class="field-label">Deliver to</span>
                                <div
                                    v-if="addresses.length"
                                    class="checkout-address-list"
                                >
                                    <label
                                        v-for="address in addresses"
                                        :key="address.id"
                                        class="checkout-address-option"
                                        :class="{
                                            'checkout-address-option-selected':
                                                selectedAddressId ===
                                                address.id,
                                        }"
                                    >
                                        <input
                                            v-model.number="selectedAddressId"
                                            type="radio"
                                            name="delivery-address"
                                            :value="address.id"
                                        />
                                        <span class="address-option-copy">
                                            <span
                                                class="address-option-heading"
                                            >
                                                <strong>{{
                                                    address.label
                                                }}</strong>
                                                <small v-if="address.is_default"
                                                    >DEFAULT</small
                                                >
                                            </span>
                                            <span>{{
                                                address.recipient_name
                                            }}</span>
                                            <span>{{
                                                address.formatted_address
                                            }}</span>
                                            <span>{{ address.phone }}</span>
                                        </span>
                                    </label>
                                </div>
                                <p v-else class="address-empty-hint">
                                    Add a delivery address before placing your
                                    order.
                                </p>
                                <button
                                    class="address-add-button"
                                    type="button"
                                    v-if="
                                        !showAddressForm ||
                                        addressFormMode !== 'checkout'
                                    "
                                    @click="openAddressForm('checkout')"
                                >
                                    <Plus :size="15" />
                                    Add a new address
                                </button>
                                <div
                                    v-if="
                                        showAddressForm &&
                                        addressFormMode === 'checkout'
                                    "
                                    class="address-editor checkout-address-editor"
                                >
                                    <strong>New delivery address</strong>
                                    <label
                                        class="field-label"
                                        for="checkout-label"
                                        >Address label</label
                                    >
                                    <input
                                        id="checkout-label"
                                        v-model="addressForm.label"
                                        placeholder="Home, Work, etc."
                                    />
                                    <p
                                        v-if="addressForm.errors.label"
                                        class="field-error"
                                    >
                                        {{ addressForm.errors.label }}
                                    </p>
                                    <label
                                        class="field-label"
                                        for="checkout-recipient"
                                        >Recipient name</label
                                    >
                                    <input
                                        id="checkout-recipient"
                                        v-model="addressForm.recipient_name"
                                        autocomplete="name"
                                        placeholder="Name of recipient"
                                    />
                                    <p
                                        v-if="addressForm.errors.recipient_name"
                                        class="field-error"
                                    >
                                        {{ addressForm.errors.recipient_name }}
                                    </p>
                                    <label
                                        class="field-label"
                                        for="checkout-phone"
                                        >Contact number</label
                                    >
                                    <input
                                        id="checkout-phone"
                                        v-model="addressForm.phone"
                                        type="tel"
                                        autocomplete="tel"
                                        placeholder="09xx xxx xxxx"
                                    />
                                    <p
                                        v-if="addressForm.errors.phone"
                                        class="field-error"
                                    >
                                        {{ addressForm.errors.phone }}
                                    </p>
                                    <label
                                        class="field-label"
                                        for="checkout-address-line"
                                        >Street address</label
                                    >
                                    <textarea
                                        id="checkout-address-line"
                                        v-model="addressForm.address_line"
                                        rows="2"
                                        autocomplete="street-address"
                                        placeholder="House number, street, barangay"
                                    />
                                    <p
                                        v-if="addressForm.errors.address_line"
                                        class="field-error"
                                    >
                                        {{ addressForm.errors.address_line }}
                                    </p>
                                    <div class="address-location-fields">
                                        <div>
                                            <label
                                                class="field-label"
                                                for="checkout-city"
                                                >City / Municipality</label
                                            >
                                            <input
                                                id="checkout-city"
                                                v-model="addressForm.city"
                                                autocomplete="address-level2"
                                            />
                                            <p
                                                v-if="addressForm.errors.city"
                                                class="field-error"
                                            >
                                                {{ addressForm.errors.city }}
                                            </p>
                                        </div>
                                        <div>
                                            <label
                                                class="field-label"
                                                for="checkout-province"
                                                >Province</label
                                            >
                                            <input
                                                id="checkout-province"
                                                v-model="addressForm.province"
                                                autocomplete="address-level1"
                                            />
                                            <p
                                                v-if="
                                                    addressForm.errors.province
                                                "
                                                class="field-error"
                                            >
                                                {{
                                                    addressForm.errors.province
                                                }}
                                            </p>
                                        </div>
                                    </div>
                                    <label
                                        class="field-label"
                                        for="checkout-postal"
                                        >Postal code (optional)</label
                                    >
                                    <input
                                        id="checkout-postal"
                                        v-model="addressForm.postal_code"
                                        autocomplete="postal-code"
                                    />
                                    <label class="address-default-choice">
                                        <input
                                            v-model="addressForm.is_default"
                                            type="checkbox"
                                        />
                                        Set as my default address
                                    </label>
                                    <div class="address-editor-actions">
                                        <button
                                            class="address-secondary-button"
                                            type="button"
                                            @click="cancelAddressForm"
                                        >
                                            Cancel
                                        </button>
                                        <button
                                            class="address-save-button"
                                            type="button"
                                            :disabled="addressForm.processing"
                                            @click="saveAddress"
                                        >
                                            {{
                                                addressForm.processing
                                                    ? 'Saving…'
                                                    : 'Save address'
                                            }}
                                        </button>
                                    </div>
                                </div>
                            </template>
                            <div v-else class="pickup-contact-fields">
                                <strong>Pickup contact</strong>
                                <p>
                                    We’ll use this number if the store needs to
                                    contact you about the order.
                                </p>
                                <label class="field-label" for="pickup-phone">
                                    Contact number
                                </label>
                                <input
                                    id="pickup-phone"
                                    v-model="form.pickup_phone"
                                    type="tel"
                                    autocomplete="tel"
                                    placeholder="09xx xxx xxxx"
                                />
                                <p
                                    v-if="form.errors.pickup_phone"
                                    class="field-error"
                                >
                                    {{ form.errors.pickup_phone }}
                                </p>
                            </div>
                            <p
                                v-if="form.errors.address_id"
                                class="field-error"
                            >
                                {{ form.errors.address_id }}
                            </p>
                            <p v-if="form.errors.items" class="field-error">
                                {{ form.errors.items }}
                            </p>
                            <button
                                class="checkout-button"
                                :disabled="
                                    form.processing ||
                                    (form.fulfillment_method === 'delivery' &&
                                        (!selectedAddressId ||
                                            !addresses.length)) ||
                                    (form.fulfillment_method === 'pickup' &&
                                        !form.pickup_phone.trim())
                                "
                                @click="placeOrder"
                            >
                                {{
                                    form.processing
                                        ? 'Placing order…'
                                        : 'Place order'
                                }}
                                <ChevronRight :size="18" />
                            </button>
                        </template>
                        <div v-else class="sign-in-prompt">
                            <p>
                                Sign in or create an account to place your
                                order.
                            </p>
                            <Link :href="login()" class="checkout-button">
                                Sign in to checkout <LogIn :size="17" />
                            </Link>
                            <Link
                                :href="register()"
                                class="create-account-link"
                            >
                                New here? Create an account
                            </Link>
                        </div>
                        <p class="checkout-note">
                            <Check :size="15" /> Your order will be confirmed by
                            our team.
                        </p>
                    </aside>
                </div>
                <div v-else class="empty-state empty-cart">
                    <ShoppingCart :size="32" />
                    <h3>Your cart is ready for a project</h3>
                    <p>
                        Add tools and supplies from our catalog to get started.
                    </p>
                    <button class="primary-button" @click="activeTab = 'shop'">
                        Browse supplies <ChevronRight :size="17" />
                    </button>
                </div>
            </section>

            <section v-else-if="activeTab === 'orders'" class="page-section">
                <div class="page-heading">
                    <div>
                        <span class="section-kicker">PURCHASE HISTORY</span>
                        <h1>My orders</h1>
                    </div>
                    <span class="item-count">{{ orders.length }} recent</span>
                </div>
                <div v-if="customer && orders.length" class="orders-list">
                    <article
                        v-for="order in orders"
                        :key="order.id"
                        class="order-card"
                    >
                        <div class="order-header">
                            <div>
                                <span class="order-number">{{
                                    order.order_number
                                }}</span>
                                <p>Placed {{ order.date }}</p>
                                <span class="order-method-label">
                                    {{
                                        order.fulfillment_method === 'pickup'
                                            ? 'Store pickup'
                                            : 'Delivery'
                                    }}
                                </span>
                            </div>
                            <span
                                class="status-pill"
                                :class="`status-${order.status}`"
                            >
                                {{ order.status }}
                            </span>
                        </div>
                        <div class="order-items">
                            <span
                                v-for="item in order.items"
                                :key="`${order.id}-${item.product_name}`"
                            >
                                {{ item.quantity }} × {{ item.product_name }}
                            </span>
                        </div>
                        <div class="order-delivery-summary">
                            <span>{{ order.shipping_address }}</span>
                            <span>{{ order.phone }}</span>
                        </div>
                        <div class="order-total">
                            <span>Total</span>
                            <strong>{{ peso(order.total) }}</strong>
                        </div>
                    </article>
                </div>
                <div v-else class="empty-state">
                    <ClipboardList :size="30" />
                    <h3>
                        {{
                            customer
                                ? 'No orders yet'
                                : 'Sign in to view your orders'
                        }}
                    </h3>
                    <p>
                        {{
                            customer
                                ? 'Your purchases will appear here after checkout.'
                                : 'Your order history is saved to your account.'
                        }}
                    </p>
                    <Link
                        v-if="!customer"
                        :href="login()"
                        class="primary-button"
                    >
                        Sign in <LogIn :size="17" />
                    </Link>
                    <button
                        v-else
                        class="primary-button"
                        @click="activeTab = 'shop'"
                    >
                        Browse the shop <ChevronRight :size="17" />
                    </button>
                </div>
            </section>

            <section v-else class="page-section profile-section">
                <div class="page-heading">
                    <div>
                        <span class="section-kicker">YOUR ACCOUNT</span>
                        <h1>Profile</h1>
                    </div>
                </div>
                <div v-if="customer" class="profile-card">
                    <span class="profile-avatar"><UserRound :size="28" /></span>
                    <div>
                        <h2>{{ customer.name }}</h2>
                        <p>{{ customer.email }}</p>
                    </div>
                    <span class="customer-badge">CUSTOMER</span>
                    <Link
                        :href="editProfile()"
                        class="profile-edit-link"
                        data-test="edit-profile-link"
                    >
                        <Pencil :size="14" /> Edit profile
                    </Link>
                </div>
                <div v-else class="profile-card">
                    <span class="profile-avatar"><UserRound :size="28" /></span>
                    <div>
                        <h2>Welcome to Elizafe Hardware</h2>
                        <p>Sign in to manage your orders and checkout.</p>
                    </div>
                    <Link :href="login()" class="primary-button">Sign in</Link>
                </div>
                <Link
                    v-if="customer"
                    :href="logout()"
                    method="post"
                    class="profile-logout-button"
                    data-test="profile-logout-button"
                    @click="confirmLogout"
                >
                    <LogOut :size="16" />
                    Log out
                </Link>
                <section v-if="customer" class="address-book">
                    <div class="address-book-heading">
                        <div>
                            <span class="section-kicker">DELIVERY DETAILS</span>
                            <h2>Saved addresses</h2>
                        </div>
                        <button
                            v-if="
                                !showAddressForm ||
                                addressFormMode !== 'profile'
                            "
                            class="address-add-button"
                            type="button"
                            @click="openAddressForm('profile')"
                        >
                            <Plus :size="15" />
                            Add address
                        </button>
                    </div>
                    <div v-if="addresses.length" class="saved-address-list">
                        <article
                            v-for="address in addresses"
                            :key="address.id"
                            class="saved-address-card"
                        >
                            <div class="saved-address-heading">
                                <div>
                                    <strong>{{ address.label }}</strong>
                                    <span
                                        v-if="address.is_default"
                                        class="default-address-badge"
                                    >
                                        DEFAULT
                                    </span>
                                </div>
                                <div class="saved-address-actions">
                                    <button
                                        v-if="!address.is_default"
                                        type="button"
                                        @click="setDefaultAddress(address)"
                                    >
                                        Set default
                                    </button>
                                    <button
                                        type="button"
                                        @click="
                                            openAddressForm('profile', address)
                                        "
                                    >
                                        Edit
                                    </button>
                                    <button
                                        class="address-remove-button"
                                        type="button"
                                        @click="removeAddress(address)"
                                    >
                                        Remove
                                    </button>
                                </div>
                            </div>
                            <p>{{ address.recipient_name }}</p>
                            <p>{{ address.formatted_address }}</p>
                            <p>{{ address.phone }}</p>
                        </article>
                    </div>
                    <p v-else class="address-book-empty">
                        You have no saved delivery addresses yet.
                    </p>
                    <div
                        v-if="showAddressForm && addressFormMode === 'profile'"
                        class="address-editor profile-address-editor"
                    >
                        <strong>
                            {{
                                editingAddressId
                                    ? 'Edit address'
                                    : 'Add a delivery address'
                            }}
                        </strong>
                        <div class="address-location-fields">
                            <div>
                                <label class="field-label" for="profile-label"
                                    >Address label</label
                                >
                                <input
                                    id="profile-label"
                                    v-model="addressForm.label"
                                    placeholder="Home, Work, etc."
                                />
                                <p
                                    v-if="addressForm.errors.label"
                                    class="field-error"
                                >
                                    {{ addressForm.errors.label }}
                                </p>
                            </div>
                            <div>
                                <label
                                    class="field-label"
                                    for="profile-recipient"
                                    >Recipient name</label
                                >
                                <input
                                    id="profile-recipient"
                                    v-model="addressForm.recipient_name"
                                    autocomplete="name"
                                />
                                <p
                                    v-if="addressForm.errors.recipient_name"
                                    class="field-error"
                                >
                                    {{ addressForm.errors.recipient_name }}
                                </p>
                            </div>
                        </div>
                        <div class="address-location-fields">
                            <div>
                                <label class="field-label" for="profile-phone"
                                    >Contact number</label
                                >
                                <input
                                    id="profile-phone"
                                    v-model="addressForm.phone"
                                    type="tel"
                                    autocomplete="tel"
                                />
                                <p
                                    v-if="addressForm.errors.phone"
                                    class="field-error"
                                >
                                    {{ addressForm.errors.phone }}
                                </p>
                            </div>
                            <div>
                                <label class="field-label" for="profile-postal"
                                    >Postal code</label
                                >
                                <input
                                    id="profile-postal"
                                    v-model="addressForm.postal_code"
                                    autocomplete="postal-code"
                                />
                                <p
                                    v-if="addressForm.errors.postal_code"
                                    class="field-error"
                                >
                                    {{ addressForm.errors.postal_code }}
                                </p>
                            </div>
                        </div>
                        <label class="field-label" for="profile-address-line"
                            >Street address</label
                        >
                        <textarea
                            id="profile-address-line"
                            v-model="addressForm.address_line"
                            rows="2"
                            autocomplete="street-address"
                            placeholder="House number, street, barangay"
                        />
                        <p
                            v-if="addressForm.errors.address_line"
                            class="field-error"
                        >
                            {{ addressForm.errors.address_line }}
                        </p>
                        <div class="address-location-fields">
                            <div>
                                <label class="field-label" for="profile-city"
                                    >City / Municipality</label
                                >
                                <input
                                    id="profile-city"
                                    v-model="addressForm.city"
                                    autocomplete="address-level2"
                                />
                                <p
                                    v-if="addressForm.errors.city"
                                    class="field-error"
                                >
                                    {{ addressForm.errors.city }}
                                </p>
                            </div>
                            <div>
                                <label
                                    class="field-label"
                                    for="profile-province"
                                    >Province</label
                                >
                                <input
                                    id="profile-province"
                                    v-model="addressForm.province"
                                    autocomplete="address-level1"
                                />
                                <p
                                    v-if="addressForm.errors.province"
                                    class="field-error"
                                >
                                    {{ addressForm.errors.province }}
                                </p>
                            </div>
                        </div>
                        <label class="address-default-choice">
                            <input
                                v-model="addressForm.is_default"
                                type="checkbox"
                            />
                            Set as my default address
                        </label>
                        <div class="address-editor-actions">
                            <button
                                class="address-secondary-button"
                                type="button"
                                @click="cancelAddressForm"
                            >
                                Cancel
                            </button>
                            <button
                                class="address-save-button"
                                type="button"
                                :disabled="addressForm.processing"
                                @click="saveAddress"
                            >
                                {{
                                    addressForm.processing
                                        ? 'Saving…'
                                        : 'Save address'
                                }}
                            </button>
                        </div>
                    </div>
                </section>
                <div v-if="customer?.is_admin" class="admin-callout">
                    <div>
                        <strong>Store administration</strong>
                        <p>Manage orders, products, and inventory.</p>
                    </div>
                    <Link :href="adminDashboard()" class="admin-link">
                        Open admin <ChevronRight :size="16" />
                    </Link>
                </div>
                <div class="profile-help">
                    <strong>Need help with an order?</strong>
                    <p>
                        Our store team can help confirm availability and
                        delivery details.
                    </p>
                </div>
            </section>
        </section>

        <footer class="store-footer">
            <span>
                © {{ new Date().getFullYear() }} Elizafe Hardware Supply
            </span>
            <span><Check :size="14" /> Built for every kind of project</span>
        </footer>

        <Dialog
            :open="productDetailsOpen"
            @update:open="productDetailsOpen = $event"
        >
            <DialogContent class="product-view-dialog">
                <DialogHeader>
                    <DialogTitle>{{ selectedProduct?.name }}</DialogTitle>
                    <DialogDescription>
                        Product information and current availability.
                    </DialogDescription>
                </DialogHeader>
                <div v-if="selectedProduct" class="product-view-content">
                    <div class="product-view-art">
                        <img
                            v-if="selectedProduct.image_url"
                            :src="selectedProduct.image_url"
                            :alt="selectedProduct.name"
                        />
                        <component
                            v-else
                            :is="iconFor(selectedProduct.category)"
                            :size="54"
                            :stroke-width="1.4"
                        />
                    </div>
                    <div class="product-view-copy">
                        <span class="product-category">
                            {{ selectedProduct.category }} ·
                            {{ selectedProduct.sku }}
                        </span>
                        <p>
                            {{
                                selectedProduct.description ||
                                'Reliable quality for everyday projects.'
                            }}
                        </p>
                        <div class="product-view-meta">
                            <strong>{{ peso(selectedProduct.price) }}</strong>
                            <span
                                :class="
                                    selectedProduct.stock > 0
                                        ? 'product-available'
                                        : 'product-unavailable'
                                "
                            >
                                {{
                                    selectedProduct.stock > 0
                                        ? `${selectedProduct.stock} in stock`
                                        : 'Out of stock'
                                }}
                            </span>
                        </div>
                    </div>
                </div>
            </DialogContent>
        </Dialog>

        <nav class="mobile-bottom-nav" aria-label="Shop navigation">
            <button
                v-for="tab in mobileTabs"
                :key="tab.id"
                class="mobile-nav-item"
                :class="{
                    'mobile-nav-item-active':
                        (tab.id === 'home' && mobileHomeSelected) ||
                        (tab.id === 'shop' &&
                            activeTab === 'shop' &&
                            !mobileHomeSelected) ||
                        (tab.id === 'cart' && activeTab === 'cart') ||
                        (tab.id === 'orders' && activeTab === 'orders') ||
                        (tab.id === 'profile' && activeTab === 'profile'),
                }"
                @click="selectMobileTab(tab.id)"
            >
                <span class="mobile-nav-icon">
                    <component :is="tab.icon" :size="19" :stroke-width="1.8" />
                    <span
                        v-if="tab.id === 'cart' && cartCount"
                        class="mobile-nav-badge"
                    >
                        {{ cartCount > 9 ? '9+' : cartCount }}
                    </span>
                </span>
                <span>{{ tab.label }}</span>
            </button>
        </nav>
    </main>
</template>

<style>
.store-shell {
    min-height: 100vh;
    background: #f8f8f6;
    color: #242a2d;
    font-family: 'Instrument Sans', ui-sans-serif, system-ui, sans-serif;
}

.store-header {
    position: sticky;
    z-index: 20;
    top: 0;
    display: flex;
    min-height: 78px;
    align-items: center;
    justify-content: space-between;
    gap: 24px;
    border-bottom: 1px solid #e8e9e5;
    background: #fff;
    padding: 0 max(5vw, calc((100vw - 1200px) / 2));
}

.brand {
    display: inline-flex;
    flex: none;
    align-items: center;
    gap: 11px;
    color: inherit;
    text-decoration: none;
}

.brand-mark {
    display: grid;
    width: 43px;
    height: 43px;
    place-items: center;
    border-radius: 13px;
    background: #f5820a;
    color: #fff;
}

.brand strong,
.brand small {
    display: block;
}

.brand strong {
    font-size: 15px;
    font-weight: 850;
    letter-spacing: 0.13em;
}

.brand small {
    margin-top: 2px;
    color: #858a88;
    font-size: 8px;
    font-weight: 750;
    letter-spacing: 0.16em;
}

.desktop-nav,
.account-actions {
    display: flex;
    align-items: center;
}

.desktop-nav {
    align-self: stretch;
    gap: 31px;
}

.nav-link {
    position: relative;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    border: 0;
    background: transparent;
    color: #707775;
    font-size: 13px;
    font-weight: 650;
}

.nav-link-active {
    color: #e67500;
}

.nav-link-active::after {
    position: absolute;
    right: 0;
    bottom: 0;
    left: 0;
    height: 3px;
    border-radius: 4px 4px 0 0;
    background: #f5820a;
    content: '';
}

.cart-indicator {
    display: grid;
    min-width: 20px;
    height: 20px;
    place-items: center;
    border-radius: 50%;
    background: #fff0df;
    color: #d86600;
    font-size: 10px;
}

.account-actions {
    justify-content: flex-end;
    gap: 14px;
}

.account-button,
.sign-in-link,
.admin-link {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    border: 0;
    background: none;
    color: #424a49;
    font-size: 12px;
    font-weight: 700;
    text-decoration: none;
}

.register-link {
    border-radius: 9px;
    background: #f5820a;
    padding: 11px 15px;
    color: #fff;
    font-size: 12px;
    font-weight: 750;
    text-decoration: none;
}

.store-content {
    width: min(1120px, calc(100% - 48px));
    margin: 0 auto;
}

.hero {
    position: relative;
    display: flex;
    min-height: 335px;
    align-items: center;
    justify-content: space-between;
    overflow: hidden;
    margin: 36px 0 56px;
    border-radius: 21px;
    background: #f5820a;
    color: #fff;
}

.hero-copy {
    position: relative;
    z-index: 2;
    max-width: 540px;
    padding: 43px 0 55px 54px;
}

.hero-kicker,
.section-kicker {
    color: #b75500;
    font-size: 10px;
    font-weight: 800;
    letter-spacing: 0.16em;
}

.hero-kicker {
    color: #ffdfb4;
}

.hero h1 {
    margin: 16px 0 11px;
    font-size: clamp(32px, 4vw, 48px);
    font-weight: 780;
    letter-spacing: -0.055em;
    line-height: 1.08;
}

.hero h1 em {
    color: #ffe2bd;
    font-style: normal;
}

.hero-copy p {
    max-width: 400px;
    margin: 0;
    color: #fff4e8;
    font-size: 14px;
    line-height: 1.7;
}

.hero-button,
.primary-button {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 9px;
    border: 0;
    border-radius: 9px;
    background: #fff;
    color: #ca6100;
    font-size: 12px;
    font-weight: 800;
    text-decoration: none;
    transition:
        transform 0.16s ease,
        box-shadow 0.16s ease;
}

.hero-button {
    margin-top: 22px;
    padding: 12px 15px;
}

.hero-button:hover,
.primary-button:hover {
    transform: translateY(-1px);
    box-shadow: 0 8px 18px #3a230d1a;
}

.hero-art {
    position: absolute;
    top: 0;
    right: 0;
    width: 46%;
    height: 100%;
    color: #fff6ea;
}

.hero-circle {
    position: absolute;
    display: block;
    border: 1px solid #ffffff3d;
    border-radius: 50%;
}

.hero-circle-one {
    top: -50px;
    right: 35px;
    width: 330px;
    height: 330px;
}

.hero-circle-two {
    top: 12px;
    right: 97px;
    width: 215px;
    height: 215px;
}

.hero-hammer {
    position: absolute;
    top: 62px;
    right: 135px;
    transform: rotate(-35deg);
}

.hero-drill {
    position: absolute;
    right: 40px;
    bottom: 31px;
    transform: rotate(12deg);
}

.hero-sticker {
    position: absolute;
    top: 45px;
    right: 62px;
    display: grid;
    width: 65px;
    height: 65px;
    align-content: center;
    border: 1px solid #ffffffa6;
    border-radius: 50%;
    background: #fff2df;
    color: #d46b03;
    font-size: 8px;
    font-weight: 900;
    line-height: 1.15;
    text-align: center;
    transform: rotate(12deg);
}

.hero-footnote {
    position: absolute;
    bottom: 23px;
    left: 54px;
    display: flex;
    align-items: center;
    gap: 10px;
    color: #ffe5c5;
    font-size: 8px;
    font-weight: 800;
    letter-spacing: 0.13em;
}

.hero-line {
    width: 28px;
    height: 1px;
    background: #ffe5c5;
}

.catalog {
    padding-bottom: 64px;
}

.catalog-heading,
.page-heading {
    display: flex;
    align-items: end;
    justify-content: space-between;
    gap: 24px;
}

.catalog-heading h2,
.page-heading h1 {
    margin: 7px 0 0;
    font-size: 26px;
    font-weight: 760;
    letter-spacing: -0.04em;
}

.search-box {
    display: flex;
    width: min(100%, 300px);
    height: 44px;
    align-items: center;
    gap: 9px;
    border: 1px solid #e3e5e1;
    border-radius: 9px;
    background: #fff;
    padding: 0 12px;
    color: #979d99;
}

.search-box input {
    width: 100%;
    min-width: 0;
    border: 0;
    outline: 0;
    background: transparent;
    color: #242a2d;
    font-size: 12px;
}

.search-submit {
    display: inline-flex;
    min-height: 32px;
    flex: none;
    align-items: center;
    justify-content: center;
    border: 0;
    border-radius: 7px;
    background: #f5820a;
    padding: 0 12px;
    color: #fff;
    font: inherit;
    font-size: 10px;
    font-weight: 750;
    cursor: pointer;
    transition: background 150ms ease;
}

.search-submit:hover {
    background: #dc6e00;
}

.search-submit:focus-visible {
    outline: 2px solid #d76b05;
    outline-offset: 2px;
}

.category-row {
    display: flex;
    gap: 8px;
    overflow-x: auto;
    margin: 22px 0 24px;
    scrollbar-width: none;
}

.category-row::-webkit-scrollbar {
    display: none;
}

.category-chip {
    flex: none;
    border: 1px solid #e1e3df;
    border-radius: 20px;
    background: #fff;
    padding: 9px 14px;
    color: #606763;
    font-size: 11px;
    font-weight: 650;
}

.category-chip-active {
    border-color: #292f30;
    background: #292f30;
    color: #fff;
}

.catalog-count {
    display: flex;
    justify-content: space-between;
    margin-bottom: 13px;
    color: #7b827f;
    font-size: 11px;
}

.catalog-count span:first-child {
    color: #333a38;
    font-size: 13px;
    font-weight: 750;
}

.product-grid {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 15px;
}

.product-card {
    overflow: hidden;
    border: 1px solid #e8e9e6;
    border-radius: 13px;
    background: #fff;
    transition:
        transform 0.18s ease,
        box-shadow 0.18s ease;
}

.product-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 12px 26px #222e2b0d;
}

.product-art {
    position: relative;
    display: grid;
    height: 150px;
    place-items: center;
    overflow: hidden;
    color: #383d3a;
}

.product-art-orb {
    position: absolute;
    top: -20px;
    right: -14px;
    width: 84px;
    height: 84px;
    border-radius: 50%;
    background: #ffffff70;
}

.product-art img {
    position: relative;
    z-index: 1;
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.product-art-0 {
    background: #f7e7b6;
}
.product-art-1 {
    background: #d7e9ec;
}
.product-art-2 {
    background: #e6e5e1;
}
.product-art-3 {
    background: #f6ddd0;
}
.product-art-4 {
    background: #d9edeb;
}

.sku-label {
    position: absolute;
    right: 10px;
    bottom: 9px;
    color: #454b48a8;
    font-size: 8px;
    font-weight: 750;
    letter-spacing: 0.08em;
}

.product-details {
    padding: 13px 13px 12px;
}

.product-category {
    color: #db7108;
    font-size: 9px;
    font-weight: 750;
    letter-spacing: 0.08em;
    text-transform: uppercase;
}

.product-details h3 {
    min-height: 38px;
    margin: 5px 0 4px;
    font-size: 13px;
    font-weight: 720;
    line-height: 1.4;
}

.product-details > p {
    min-height: 34px;
    margin: 0;
    color: #818784;
    font-size: 10px;
    line-height: 1.6;
}

.product-detail-trigger {
    display: inline-flex;
    align-items: center;
    gap: 3px;
    margin-top: 6px;
    border: 0;
    background: transparent;
    padding: 0;
    color: #b95d06;
    font-size: 9px;
    font-weight: 750;
    cursor: pointer;
}

.product-footer {
    display: flex;
    align-items: end;
    justify-content: space-between;
    gap: 8px;
    margin-top: 13px;
}

.product-footer strong,
.product-footer small {
    display: block;
}

.product-footer strong {
    color: #292f30;
    font-size: 14px;
    font-weight: 800;
}

.product-footer small {
    margin-top: 3px;
    color: #8c928e;
    font-size: 9px;
}

.product-cart-count {
    color: #d67510 !important;
    font-weight: 700;
}

.shop-order-controls {
    display: flex;
    align-items: center;
    gap: 6px;
}

.add-button {
    display: grid;
    width: 34px;
    height: 34px;
    flex: none;
    place-items: center;
    border: 0;
    border-radius: 9px;
    background: #f5820a;
    color: #fff;
}

.add-button:disabled,
.quantity-stepper button:disabled {
    cursor: not-allowed;
    opacity: 0.4;
}

.quantity-stepper {
    display: flex;
    height: 32px;
    align-items: center;
    gap: 11px;
    border: 1px solid #e6e8e4;
    border-radius: 8px;
    background: #fff;
    padding: 0 7px;
}

.quantity-stepper button {
    display: grid;
    width: 21px;
    height: 24px;
    place-items: center;
    border: 0;
    background: transparent;
    color: #454c48;
}

.quantity-stepper span {
    min-width: 12px;
    font-size: 11px;
    font-weight: 750;
    text-align: center;
}

.empty-state {
    display: flex;
    min-height: 265px;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    border: 1px dashed #dfe2de;
    border-radius: 14px;
    color: #9da39f;
    text-align: center;
}

.empty-state h3 {
    margin: 13px 0 5px;
    color: #333a38;
    font-size: 16px;
}

.empty-state p {
    margin: 0;
    color: #818784;
    font-size: 12px;
}

.empty-state .primary-button {
    margin-top: 17px;
}

.page-section {
    min-height: calc(100vh - 147px);
    padding: 43px 0 70px;
}

.page-heading {
    margin-bottom: 24px;
}

.item-count {
    border-radius: 20px;
    background: #fff0df;
    padding: 8px 12px;
    color: #c76100;
    font-size: 11px;
    font-weight: 750;
}

.cart-layout {
    display: grid;
    grid-template-columns: minmax(0, 1.4fr) minmax(280px, 0.75fr);
    align-items: start;
    gap: 26px;
}

.cart-list,
.checkout-panel,
.orders-list {
    border: 1px solid #e7e9e5;
    border-radius: 13px;
    background: #fff;
}

.cart-list {
    padding: 0 20px 17px;
}

.cart-row {
    display: grid;
    grid-template-columns: 52px minmax(0, 1fr) auto auto;
    align-items: center;
    gap: 14px;
    border-bottom: 1px solid #eeefec;
    padding: 17px 0;
}

.cart-product-icon {
    display: grid;
    width: 49px;
    height: 49px;
    place-items: center;
    border-radius: 11px;
    background: #fff0df;
    color: #d76b05;
}

.cart-product-copy span {
    color: #d76b05;
    font-size: 9px;
    font-weight: 750;
    text-transform: uppercase;
}

.cart-product-copy h3 {
    margin: 4px 0;
    font-size: 13px;
}

.cart-product-copy p {
    margin: 0;
    color: #818784;
    font-size: 10px;
}

.cart-line-total {
    min-width: 83px;
    font-size: 13px;
    text-align: right;
}

.back-to-shop {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    margin-top: 14px;
    border: 0;
    background: transparent;
    color: #c96709;
    font-size: 11px;
    font-weight: 700;
}

.back-chevron {
    transform: rotate(180deg);
}

.checkout-panel {
    padding: 20px;
}

.checkout-title {
    display: flex;
    align-items: center;
    gap: 9px;
    margin-bottom: 19px;
    color: #d76b05;
}

.checkout-title h2 {
    margin: 0;
    color: #262d2a;
    font-size: 14px;
}

.fulfillment-choice-list {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 8px;
}

.fulfillment-choice {
    display: flex;
    align-items: flex-start;
    gap: 8px;
    border: 1px solid #e4e7e2;
    border-radius: 9px;
    padding: 11px;
    cursor: pointer;
}

.fulfillment-choice-selected {
    border-color: #f5820a;
    background: #fffaf4;
}

.fulfillment-choice input {
    width: auto;
    margin: 2px 0 0;
    accent-color: #f5820a;
}

.fulfillment-choice span {
    display: grid;
    gap: 4px;
    color: #7a817d;
    font-size: 10px;
    line-height: 1.4;
}

.fulfillment-choice strong {
    color: #343b37;
    font-size: 11px;
}

.summary-row,
.summary-total {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    padding: 9px 0;
    color: #626a66;
    font-size: 11px;
}

.summary-row strong {
    color: #282f2c;
}

.summary-muted {
    color: #8a918d;
}

.summary-total {
    margin: 4px 0 17px;
    border-top: 1px solid #e9ebe7;
    color: #2b322e;
    font-size: 12px;
    font-weight: 750;
}

.summary-total strong {
    font-size: 17px;
}

.field-label {
    display: block;
    margin: 12px 0 6px;
    color: #414946;
    font-size: 10px;
    font-weight: 750;
}

.checkout-panel input,
.checkout-panel textarea {
    width: 100%;
    border: 1px solid #e1e4df;
    border-radius: 8px;
    outline: 0;
    background: #fff;
    padding: 10px 11px;
    color: #242a2d;
    font: inherit;
    font-size: 11px;
}

.checkout-panel input:focus,
.checkout-panel textarea:focus {
    border-color: #f5820a;
    box-shadow: 0 0 0 3px #f5820a20;
}

.checkout-panel textarea {
    resize: vertical;
}

.checkout-address-list,
.saved-address-list {
    display: grid;
    gap: 9px;
}

.checkout-address-option {
    display: flex;
    align-items: flex-start;
    gap: 9px;
    border: 1px solid #e4e7e2;
    border-radius: 9px;
    background: #fff;
    padding: 11px;
    cursor: pointer;
}

.checkout-address-option-selected {
    border-color: #f5820a;
    background: #fffaf4;
    box-shadow: 0 0 0 2px #f5820a18;
}

.checkout-address-option > input,
.address-default-choice input {
    width: auto;
    flex: none;
    accent-color: #f5820a;
}

.checkout-address-option > input {
    margin: 2px 0 0;
}

.address-option-copy {
    display: grid;
    min-width: 0;
    gap: 4px;
    color: #707873;
    font-size: 10px;
    line-height: 1.45;
}

.address-option-heading,
.saved-address-heading,
.saved-address-heading > div,
.saved-address-actions,
.address-book-heading,
.address-editor-actions {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 9px;
}

.address-option-heading {
    justify-content: flex-start;
}

.address-option-heading strong {
    color: #2b322e;
    font-size: 11px;
}

.address-option-heading small,
.default-address-badge {
    border-radius: 12px;
    background: #fff0df;
    padding: 3px 6px;
    color: #bd650d;
    font-size: 8px;
    font-weight: 800;
}

.address-add-button {
    display: inline-flex;
    min-height: 33px;
    flex: none;
    align-items: center;
    justify-content: center;
    gap: 5px;
    border: 1px solid #f1c99f;
    border-radius: 8px;
    background: #fff9f2;
    padding: 0 10px;
    color: #bf6507;
    font-size: 10px;
    font-weight: 750;
}

.address-empty-hint,
.address-book-empty {
    margin: 0;
    border: 1px dashed #e2e5e0;
    border-radius: 9px;
    padding: 12px;
    color: #707873;
    font-size: 10px;
    line-height: 1.5;
}

.address-editor {
    margin-top: 11px;
    border: 1px solid #e7e9e5;
    border-radius: 10px;
    background: #fbfcfa;
    padding: 13px;
}

.address-editor > strong {
    display: block;
    color: #2b322e;
    font-size: 12px;
}

.address-editor input,
.address-editor textarea {
    width: 100%;
    border: 1px solid #e1e4df;
    border-radius: 8px;
    outline: 0;
    background: #fff;
    padding: 9px 10px;
    color: #242a2d;
    font: inherit;
    font-size: 11px;
}

.address-editor input:focus,
.address-editor textarea:focus {
    border-color: #f5820a;
    box-shadow: 0 0 0 3px #f5820a20;
}

.address-editor textarea {
    resize: vertical;
}

.address-editor .address-default-choice input {
    width: auto;
}

.address-location-fields {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 10px;
}

.address-default-choice {
    display: flex;
    align-items: center;
    gap: 7px;
    margin-top: 12px;
    color: #4a524d;
    font-size: 10px;
}

.address-editor-actions {
    justify-content: flex-end;
    margin-top: 13px;
}

.address-secondary-button,
.address-save-button {
    min-height: 34px;
    border-radius: 8px;
    padding: 0 12px;
    font-size: 10px;
    font-weight: 750;
}

.address-secondary-button {
    border: 1px solid #e1e4df;
    background: #fff;
    color: #515954;
}

.address-save-button {
    border: 0;
    background: #f5820a;
    color: #fff;
}

.address-save-button:disabled {
    cursor: wait;
    opacity: 0.6;
}

.address-book {
    display: grid;
    gap: 12px;
    margin-top: 18px;
}

.address-book-heading {
    align-items: flex-end;
}

.address-book-heading h2 {
    margin: 4px 0 0;
    color: #252c29;
    font-size: 16px;
}

.saved-address-card {
    min-width: 0;
    border: 1px solid #e7e9e5;
    border-radius: 11px;
    background: #fff;
    padding: 14px;
}

.saved-address-heading {
    align-items: flex-start;
}

.saved-address-heading > div:first-child {
    justify-content: flex-start;
}

.saved-address-heading strong {
    color: #2b322e;
    font-size: 12px;
}

.saved-address-actions {
    flex-wrap: wrap;
    justify-content: flex-end;
}

.saved-address-actions button {
    border: 0;
    background: transparent;
    padding: 2px;
    color: #bd650d;
    font-size: 9px;
    font-weight: 700;
}

.saved-address-actions .address-remove-button {
    color: #a63c32;
}

.saved-address-card p {
    margin: 7px 0 0;
    color: #707873;
    font-size: 10px;
    line-height: 1.45;
    overflow-wrap: anywhere;
}

.field-error {
    margin: 5px 0 0;
    color: #bd3434;
    font-size: 10px;
}

.checkout-button {
    display: flex;
    width: 100%;
    min-height: 43px;
    align-items: center;
    justify-content: center;
    gap: 8px;
    margin-top: 17px;
    border: 0;
    border-radius: 9px;
    background: #f5820a;
    color: #fff;
    font-size: 12px;
    font-weight: 800;
    text-decoration: none;
}

.checkout-button:disabled {
    cursor: wait;
    opacity: 0.6;
}

.checkout-note {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 5px;
    margin: 13px 0 0;
    color: #858c88;
    font-size: 9px;
}

.sign-in-prompt {
    color: #676f6a;
    font-size: 11px;
    line-height: 1.6;
    text-align: center;
}

.sign-in-prompt p {
    margin: 2px 0 0;
}

.create-account-link {
    display: block;
    margin-top: 12px;
    color: #bd610a;
    font-size: 10px;
    font-weight: 700;
}

.empty-cart {
    margin-top: 55px;
}

.primary-button {
    min-height: 40px;
    margin-top: 17px;
    background: #f5820a;
    padding: 0 15px;
    color: #fff;
}

.orders-list {
    overflow: hidden;
}

.order-card {
    padding: 20px;
}

.order-card + .order-card {
    border-top: 1px solid #e9ebe7;
}

.order-header,
.order-total {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
}

.order-number {
    color: #343b37;
    font-size: 12px;
    font-weight: 800;
    letter-spacing: 0.03em;
}

.order-header p {
    margin: 5px 0 0;
    color: #878e89;
    font-size: 10px;
}

.order-method-label {
    display: inline-block;
    margin-top: 7px;
    color: #c96709;
    font-size: 10px;
    font-weight: 700;
}

.status-pill {
    border-radius: 20px;
    background: #fff0df;
    padding: 7px 11px;
    color: #b65b00;
    font-size: 10px;
    font-weight: 750;
    text-transform: capitalize;
}

.status-processing,
.status-confirmed {
    background: #e7f2ff;
    color: #376d9d;
}

.status-shipped {
    background: #eee8ff;
    color: #6949a0;
}

.status-completed {
    background: #e3f5e8;
    color: #33824a;
}

.status-cancelled {
    background: #fce8e7;
    color: #b13f3a;
}

.order-items {
    display: flex;
    flex-wrap: wrap;
    gap: 7px;
    margin: 16px 0;
}

.order-items span {
    border-radius: 6px;
    background: #f5f6f3;
    padding: 7px 9px;
    color: #59615c;
    font-size: 10px;
}

.order-delivery-summary {
    display: grid;
    gap: 4px;
    margin: -5px 0 14px;
    color: #737a76;
    font-size: 10px;
}

.order-total {
    border-top: 1px solid #eef0ec;
    padding-top: 12px;
    color: #737a76;
    font-size: 11px;
}

.order-total strong {
    color: #252c29;
    font-size: 14px;
}

.profile-card,
.admin-callout,
.profile-help {
    display: flex;
    align-items: center;
    gap: 15px;
    border: 1px solid #e7e9e5;
    border-radius: 12px;
    background: #fff;
    padding: 19px;
}

.profile-avatar {
    display: grid;
    width: 54px;
    height: 54px;
    flex: none;
    place-items: center;
    border-radius: 50%;
    background: #fff0df;
    color: #d76b05;
}

.profile-card h2 {
    margin: 0;
    font-size: 15px;
}

.profile-edit-link {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    border: 1px solid #e7e9e5;
    border-radius: 7px;
    background: #fff;
    padding: 8px 10px;
    color: #626b65;
    font-size: 9px;
    font-weight: 700;
    text-decoration: none;
}

.profile-edit-link:hover {
    border-color: #f3c697;
    color: #b95d06;
}

.profile-card p,
.admin-callout p,
.profile-help p {
    margin: 5px 0 0;
    color: #818784;
    font-size: 11px;
}

.profile-logout-button {
    display: inline-flex;
    min-height: 40px;
    align-items: center;
    justify-content: center;
    gap: 9px;
    margin-top: 14px;
    border: 1px solid #e7e9e5;
    border-radius: 9px;
    background: #fff;
    padding: 0 15px;
    color: #b95d06;
    font-size: 12px;
    font-weight: 750;
    text-decoration: none;
}

.profile-logout-button:hover {
    background: #fff9f2;
}

.customer-badge {
    margin-left: auto;
    border-radius: 20px;
    background: #fff0df;
    padding: 7px 10px;
    color: #b95d06;
    font-size: 9px;
    font-weight: 800;
    letter-spacing: 0.08em;
}

.admin-callout {
    justify-content: space-between;
    margin-top: 14px;
    border-color: #f4d4b1;
    background: #fff9f2;
}

.admin-callout strong,
.profile-help strong {
    font-size: 12px;
}

.profile-help {
    display: block;
    margin-top: 14px;
}

.product-view-dialog {
    width: min(520px, calc(100vw - 32px));
    max-width: 520px;
}

.product-view-content {
    display: grid;
    grid-template-columns: minmax(130px, 0.8fr) minmax(0, 1fr);
    gap: 18px;
    margin-top: 12px;
}

.product-view-art {
    display: grid;
    min-height: 155px;
    place-items: center;
    overflow: hidden;
    border-radius: 10px;
    background: #f1f0eb;
    color: #444b46;
}

.product-view-art img {
    width: 100%;
    height: 100%;
    min-height: 155px;
    object-fit: cover;
}

.product-view-copy > p {
    margin: 10px 0 16px;
    color: #727a75;
    font-size: 11px;
    line-height: 1.65;
}

.product-view-meta {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
}

.product-view-meta strong {
    color: #303833;
    font-size: 15px;
}

.product-available,
.product-unavailable {
    border-radius: 16px;
    padding: 5px 8px;
    font-size: 9px;
    font-weight: 750;
}

.product-available {
    background: #e9f5eb;
    color: #3c8650;
}

.product-unavailable {
    background: #fae9e7;
    color: #b84239;
}

.store-footer {
    display: flex;
    min-height: 54px;
    align-items: center;
    justify-content: space-between;
    gap: 15px;
    border-top: 1px solid #e8e9e5;
    padding: 0 max(5vw, calc((100vw - 1200px) / 2));
    color: #909691;
    font-size: 10px;
}

.store-footer span:last-child {
    display: flex;
    align-items: center;
    gap: 5px;
}

@media (max-width: 900px) {
    .product-grid {
        grid-template-columns: repeat(3, minmax(0, 1fr));
    }

    .account-button span {
        display: none;
    }
}

@media (max-width: 680px) {
    .store-header {
        min-height: 66px;
        gap: 10px;
        padding: 0 16px;
    }

    .brand-mark {
        width: 38px;
        height: 38px;
    }

    .desktop-nav {
        gap: 11px;
    }

    .nav-link {
        gap: 4px;
        font-size: 10px;
    }

    .account-actions {
        gap: 8px;
    }

    .register-link {
        padding: 9px 10px;
        font-size: 10px;
    }

    .store-content {
        width: calc(100% - 28px);
    }

    .hero {
        min-height: 290px;
        margin: 18px 0 38px;
        border-radius: 16px;
    }

    .hero-copy {
        width: 72%;
        padding: 32px 0 55px 24px;
    }

    .hero h1 {
        font-size: clamp(27px, 7vw, 38px);
    }

    .hero-copy p {
        max-width: 255px;
        font-size: 12px;
    }

    .hero-art {
        width: 37%;
        opacity: 0.75;
    }

    .hero-hammer {
        top: 82px;
        right: 27px;
        width: 86px;
    }

    .hero-drill {
        right: -3px;
        bottom: 35px;
        width: 65px;
    }

    .hero-circle-one {
        right: -128px;
    }

    .hero-circle-two {
        right: -60px;
    }

    .hero-sticker {
        top: 35px;
        right: 7px;
        width: 48px;
        height: 48px;
        font-size: 6px;
    }

    .hero-footnote {
        left: 24px;
    }

    .catalog-heading {
        align-items: stretch;
        flex-direction: column;
        gap: 14px;
    }

    .search-box {
        width: 100%;
    }

    .category-row {
        margin: 17px -14px 20px;
        padding: 0 14px;
    }

    .product-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 10px;
    }

    .product-art {
        height: 125px;
    }

    .product-details {
        padding: 11px;
    }

    .product-details h3 {
        font-size: 12px;
    }

    .product-footer strong {
        font-size: 12px;
    }

    .quantity-stepper {
        gap: 4px;
        padding: 0 3px;
    }

    .store-footer {
        padding: 0 14px;
        font-size: 9px;
    }

    .cart-layout {
        grid-template-columns: 1fr;
        gap: 15px;
    }

    .page-section {
        min-height: calc(100vh - 120px);
        padding: 31px 0 45px;
    }

    .page-heading h1 {
        font-size: 23px;
    }

    .cart-list {
        padding: 0 12px 13px;
    }

    .cart-row {
        grid-template-columns: 42px minmax(0, 1fr) auto;
        gap: 9px;
    }

    .cart-product-icon {
        width: 40px;
        height: 40px;
    }

    .cart-line-total {
        grid-column: 2 / 3;
        min-width: auto;
        margin-top: -6px;
        font-size: 11px;
        text-align: left;
    }

    .cart-row .quantity-stepper {
        grid-column: 3;
        grid-row: 1 / span 2;
    }

    .profile-card {
        flex-wrap: wrap;
    }

    .customer-badge {
        margin-left: 69px;
    }
}

@media (max-width: 390px) {
    .brand {
        gap: 7px;
    }
}

.mobile-app-header,
.mobile-bottom-nav {
    display: none;
}

.mobile-stock-label {
    display: none;
}

.mobile-price {
    display: none !important;
}

@media (max-width: 768px) {
    .store-shell {
        display: flex;
        width: min(390px, calc(100vw - 28px));
        height: min(900px, calc(100svh - 32px));
        min-height: 560px;
        flex-direction: column;
        overflow: hidden;
        border: 1px solid #e0e4e2;
        border-radius: 25px;
        background: #f7f8f7;
        box-shadow: 0 20px 60px #25312b1a;
    }

    body:has(.mobile-app-header) {
        display: grid;
        min-height: 100svh;
        place-items: center;
        background: #e9eded;
    }

    .mobile-app-header {
        display: flex;
        min-height: 77px;
        flex: none;
        align-items: center;
        justify-content: space-between;
        padding: 12px 17px 10px;
    }

    .mobile-brand-lockup {
        display: flex;
        align-items: center;
        gap: 11px;
    }

    .mobile-brand-mark {
        display: grid;
        width: 39px;
        height: 39px;
        place-items: center;
        border-radius: 12px;
        background: #f5820a;
        color: #fff;
    }

    .mobile-brand-lockup strong,
    .mobile-brand-lockup small {
        display: block;
    }

    .mobile-brand-lockup strong {
        color: #252c30;
        font-size: 15px;
        font-weight: 780;
        letter-spacing: -0.03em;
    }

    .mobile-brand-lockup small {
        margin-top: 4px;
        color: #858b89;
        font-size: 8px;
        font-weight: 800;
        letter-spacing: 0.12em;
    }

    .mobile-header-cart {
        position: relative;
        display: grid;
        width: 40px;
        height: 40px;
        place-items: center;
        border: 1px solid #e3e6e3;
        border-radius: 12px;
        background: #fff;
        color: #30383b;
    }

    .mobile-cart-count,
    .mobile-nav-badge {
        position: absolute;
        display: grid;
        min-width: 16px;
        height: 16px;
        place-items: center;
        border-radius: 20px;
        background: #f5820a;
        color: #fff;
        font-size: 9px;
        font-weight: 800;
    }

    .mobile-cart-count {
        top: -5px;
        right: -5px;
    }

    .store-header,
    .store-footer {
        display: none;
    }

    .store-content {
        display: flex;
        width: 100%;
        min-height: 0;
        flex: 1;
        flex-direction: column;
        overflow: hidden;
        margin: 0;
        padding: 0;
    }

    .shop-view {
        display: flex;
        min-height: 0;
        flex: 1;
        flex-direction: column;
    }

    .hero {
        display: none;
    }

    .catalog {
        display: flex;
        min-height: 0;
        flex: 1;
        flex-direction: column;
        overflow: hidden;
        padding: 0 17px 12px;
    }

    .catalog-heading {
        order: 0;
        display: block;
    }

    .catalog-heading > div {
        display: none;
    }

    .search-box {
        width: 100%;
        height: 46px;
        border-radius: 12px;
        padding: 0 13px;
    }

    .search-box input {
        font-size: 12px;
    }

    .category-row {
        order: 1;
        gap: 7px;
        overflow-x: auto;
        margin: 12px -17px 17px;
        padding: 0 17px 1px;
        scrollbar-width: none;
    }

    .category-row::-webkit-scrollbar {
        display: none;
    }

    .category-chip {
        height: 33px;
        padding: 0 13px;
        font-size: 9px;
    }

    .catalog-count {
        order: 2;
        flex: none;
        margin-bottom: 12px;
        color: #d67510;
        font-size: 9px;
        font-weight: 750;
    }

    .catalog-count span:first-child {
        color: #303639;
        font-size: 13px;
        font-weight: 550;
    }

    .product-grid {
        order: 3;
        min-height: 0;
        flex: 1;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        align-content: start;
        gap: 11px;
        overflow-y: auto;
        padding-bottom: 8px;
        scrollbar-width: none;
    }

    .product-grid::-webkit-scrollbar {
        display: none;
    }

    .product-card {
        border-color: #e8e9e6;
        border-radius: 13px;
    }

    .product-art {
        height: 118px;
    }

    .product-art svg {
        width: 35px;
        height: 35px;
    }

    .product-art-orb {
        top: -15px;
        right: -12px;
        width: 63px;
        height: 63px;
    }

    .sku-label,
    .product-category,
    .product-details > p,
    .product-footer .stock-count {
        display: none;
    }

    .product-details {
        padding: 12px 10px 10px;
    }

    .mobile-stock-label {
        display: block;
        color: #4a7959;
        font-size: 8px;
        font-weight: 800;
        letter-spacing: 0.06em;
    }

    .product-details h3 {
        min-height: 34px;
        margin: 7px 0 8px;
        font-size: 10px;
        font-weight: 550;
        line-height: 1.4;
    }

    .product-footer {
        min-height: 32px;
        align-items: stretch;
        flex-direction: column;
        gap: 8px;
        margin-top: 0;
    }

    .product-footer > div:first-child {
        display: flex;
        align-items: baseline;
        justify-content: space-between;
        gap: 4px;
    }

    .product-footer strong {
        color: #283034;
        font-size: 12px;
        font-weight: 800;
    }

    .product-footer .desktop-price {
        display: none;
    }

    .product-footer .mobile-price {
        display: block !important;
    }

    .add-button {
        width: 31px;
        height: 31px;
        border-radius: 9px;
    }

    .add-button svg {
        width: 19px;
        height: 19px;
    }

    .quantity-stepper {
        height: 30px;
        gap: 4px;
        padding: 0 3px;
    }

    .shop-order-controls {
        justify-content: space-between;
    }

    .empty-state {
        order: 3;
        min-height: 180px;
    }

    .page-section {
        min-height: 0;
        flex: 1;
        overflow-y: auto;
        padding: 19px 16px 18px;
    }

    .page-heading h1 {
        font-size: 19px;
    }

    .mobile-bottom-nav {
        display: flex;
        min-height: 64px;
        flex: none;
        align-items: center;
        justify-content: space-around;
        border-top: 1px solid #e6e9e6;
        background: #fff;
        padding: 5px 5px max(5px, env(safe-area-inset-bottom));
    }

    .mobile-nav-item {
        position: relative;
        display: flex;
        min-width: 50px;
        flex: 1;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: 3px;
        border: 0;
        background: transparent;
        color: #858d8d;
        font-size: 8px;
        font-weight: 550;
    }

    .mobile-nav-item-active {
        color: #d87108;
        font-weight: 750;
    }

    .mobile-nav-icon {
        position: relative;
        display: grid;
        height: 21px;
        place-items: center;
    }

    .mobile-nav-badge {
        top: -5px;
        right: -9px;
        min-width: 14px;
        height: 14px;
        font-size: 8px;
    }

    .cart-layout {
        grid-template-columns: 1fr;
        gap: 12px;
    }

    .cart-list {
        padding: 0 10px 10px;
    }

    .cart-row {
        grid-template-columns: 39px minmax(0, 1fr) auto;
        gap: 8px;
        padding: 12px 0;
    }

    .cart-product-icon {
        width: 37px;
        height: 37px;
    }

    .cart-product-copy h3 {
        font-size: 11px;
    }

    .cart-line-total {
        grid-column: 2;
        grid-row: 2;
        margin-top: -6px;
        font-size: 10px;
        text-align: left;
    }

    .cart-row .quantity-stepper {
        grid-column: 3;
        grid-row: 1 / span 2;
    }

    .checkout-panel {
        padding: 15px;
    }

    .orders-list {
        margin-bottom: 10px;
    }

    .order-card {
        padding: 13px;
    }

    .profile-card {
        gap: 10px;
        padding: 13px;
    }

    .profile-avatar {
        width: 43px;
        height: 43px;
    }

    .profile-card h2 {
        font-size: 12px;
    }

    .customer-badge {
        margin-left: 53px;
    }
}

@media (max-width: 390px) {
    .brand strong {
        font-size: 12px;
    }

    .brand small {
        font-size: 7px;
    }

    .desktop-nav {
        gap: 7px;
    }

    .nav-link {
        font-size: 9px;
    }

    .sign-in-link {
        font-size: 10px;
    }
}
</style>
