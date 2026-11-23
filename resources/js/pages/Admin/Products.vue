<script setup lang="ts">
import { ref } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { Check, Package, Pencil, Plus, Search, Trash2, X } from '@lucide/vue';
import AdminLayout from '@/layouts/AdminLayout.vue';
import {
    store as createProduct,
    destroy as deleteProduct,
    update as updateProduct,
} from '@/actions/App/Http/Controllers/Admin/ProductController';
import { index as ordersIndex } from '@/routes/admin/orders';

defineOptions({ layout: AdminLayout });

type Product = {
    id: number;
    sku: string;
    name: string;
    category: string;
    description: string | null;
    price: string | number;
    stock: number;
    low_stock_threshold: number;
    image_url: string | null;
    is_active: boolean;
};

const props = defineProps<{
    products: Product[];
    categories: string[];
}>();

const editingId = ref<number | null>(null);
const search = ref('');
const inventoryFilter = ref<'all' | 'low' | 'out'>('all');
const form = useForm({
    sku: '',
    name: '',
    category: '',
    description: '',
    price: '',
    stock: 0,
    low_stock_threshold: 5,
    image_url: '',
    is_active: true,
});

const filteredProducts = () => {
    const query = search.value.trim().toLowerCase();

    return props.products.filter((product) => {
        const matchesSearch =
            `${product.name} ${product.sku} ${product.category}`
                .toLowerCase()
                .includes(query);
        const matchesFilter =
            inventoryFilter.value === 'all' ||
            (inventoryFilter.value === 'low' &&
                product.stock > 0 &&
                product.stock <= product.low_stock_threshold) ||
            (inventoryFilter.value === 'out' && product.stock === 0);

        return matchesSearch && matchesFilter;
    });
};

function editProduct(product: Product) {
    editingId.value = product.id;
    form.sku = product.sku;
    form.name = product.name;
    form.category = product.category;
    form.description = product.description ?? '';
    form.price = String(product.price);
    form.stock = product.stock;
    form.low_stock_threshold = product.low_stock_threshold;
    form.image_url = product.image_url ?? '';
    form.is_active = product.is_active;
    form.clearErrors();
}

function resetForm() {
    editingId.value = null;
    form.sku = '';
    form.name = '';
    form.category = '';
    form.description = '';
    form.price = '';
    form.stock = 0;
    form.low_stock_threshold = 5;
    form.image_url = '';
    form.is_active = true;
    form.clearErrors();
}

function saveProduct() {
    if (editingId.value === null) {
        form.post(createProduct.url(), {
            preserveScroll: true,
            onSuccess: resetForm,
        });

        return;
    }

    form.patch(updateProduct.url(editingId.value), {
        preserveScroll: true,
        onSuccess: resetForm,
    });
}

function removeProduct(product: Product) {
    if (
        !window.confirm(
            `Delete "${product.name}" from inventory? Existing order history will be preserved.`,
        )
    ) {
        return;
    }

    router.delete(deleteProduct.url(product.id), {
        preserveScroll: true,
    });
}
</script>

<template>
    <Head title="Inventory" />

    <section class="admin-page">
        <div class="admin-page-heading">
            <div>
                <span class="admin-kicker">PRODUCT CATALOG</span>
                <h1>Inventory</h1>
                <p>
                    Add products, update stock, and control what customers can
                    see.
                </p>
            </div>
            <Link :href="ordersIndex()" class="admin-button admin-button-light">
                View customer orders
            </Link>
        </div>

        <div class="inventory-layout">
            <section class="inventory-form-card">
                <div class="inventory-form-heading">
                    <span class="inventory-form-icon">
                        <Pencil v-if="editingId" :size="17" />
                        <Plus v-else :size="18" />
                    </span>
                    <div>
                        <h2>
                            {{ editingId ? 'Edit product' : 'Add a product' }}
                        </h2>
                        <p>
                            {{
                                editingId
                                    ? 'Update product details and inventory.'
                                    : 'Create a new catalog item.'
                            }}
                        </p>
                    </div>
                    <button
                        v-if="editingId"
                        class="icon-button"
                        aria-label="Cancel editing"
                        @click="resetForm"
                    >
                        <X :size="17" />
                    </button>
                </div>

                <form class="inventory-form" @submit.prevent="saveProduct">
                    <div class="form-grid">
                        <label class="admin-field">
                            <span>SKU</span>
                            <input
                                v-model="form.sku"
                                required
                                maxlength="80"
                                placeholder="e.g. HAND-003"
                            />
                            <small v-if="form.errors.sku">{{
                                form.errors.sku
                            }}</small>
                        </label>
                        <label class="admin-field">
                            <span>Product name</span>
                            <input
                                v-model="form.name"
                                required
                                maxlength="255"
                                placeholder="Product name"
                            />
                            <small v-if="form.errors.name">{{
                                form.errors.name
                            }}</small>
                        </label>
                        <label class="admin-field">
                            <span>Category</span>
                            <input
                                v-model="form.category"
                                required
                                maxlength="100"
                                list="product-categories"
                                placeholder="Choose or enter a category"
                            />
                            <datalist id="product-categories">
                                <option
                                    v-for="category in categories"
                                    :key="category"
                                    :value="category"
                                />
                            </datalist>
                            <small v-if="form.errors.category">{{
                                form.errors.category
                            }}</small>
                        </label>
                        <label class="admin-field">
                            <span>Price (₱)</span>
                            <input
                                v-model="form.price"
                                required
                                min="0.01"
                                step="0.01"
                                type="number"
                                placeholder="0.00"
                            />
                            <small v-if="form.errors.price">{{
                                form.errors.price
                            }}</small>
                        </label>
                        <label class="admin-field">
                            <span>Units in stock</span>
                            <input
                                v-model.number="form.stock"
                                required
                                min="0"
                                step="1"
                                type="number"
                            />
                            <small v-if="form.errors.stock">{{
                                form.errors.stock
                            }}</small>
                        </label>
                        <label class="admin-field">
                            <span>Low-stock alert level</span>
                            <input
                                v-model.number="form.low_stock_threshold"
                                required
                                min="0"
                                step="1"
                                type="number"
                            />
                            <small v-if="form.errors.low_stock_threshold">{{
                                form.errors.low_stock_threshold
                            }}</small>
                        </label>
                        <label class="admin-field">
                            <span>Product image URL <em>optional</em></span>
                            <input
                                v-model="form.image_url"
                                type="url"
                                placeholder="https://…"
                            />
                            <small v-if="form.errors.image_url">{{
                                form.errors.image_url
                            }}</small>
                        </label>
                        <label class="admin-field admin-field-full">
                            <span>Description <em>optional</em></span>
                            <textarea
                                v-model="form.description"
                                rows="3"
                                maxlength="2000"
                                placeholder="Brief product description"
                            />
                            <small v-if="form.errors.description">{{
                                form.errors.description
                            }}</small>
                        </label>
                    </div>
                    <label class="active-toggle">
                        <input v-model="form.is_active" type="checkbox" />
                        <span class="toggle-mark"><Check :size="13" /></span>
                        <span>Show this product in the customer catalog</span>
                    </label>
                    <div v-if="form.errors.is_active" class="form-error">
                        {{ form.errors.is_active }}
                    </div>
                    <button
                        class="admin-button admin-button-primary save-product"
                        :disabled="form.processing"
                    >
                        {{
                            form.processing
                                ? 'Saving…'
                                : editingId
                                  ? 'Save changes'
                                  : 'Add product'
                        }}
                    </button>
                </form>
            </section>

            <section class="inventory-table-card">
                <div class="inventory-table-heading">
                    <div>
                        <h2>
                            All products <span>{{ products.length }}</span>
                        </h2>
                        <p>Products and current on-hand quantities.</p>
                    </div>
                    <label class="inventory-search">
                        <Search :size="16" />
                        <input
                            v-model="search"
                            type="search"
                            placeholder="Search inventory"
                        />
                    </label>
                    <label class="inventory-filter">
                        <span class="sr-only">Filter inventory</span>
                        <select v-model="inventoryFilter">
                            <option value="all">All items</option>
                            <option value="low">Low stock</option>
                            <option value="out">Out of stock</option>
                        </select>
                    </label>
                </div>

                <div class="admin-table-wrap">
                    <table class="admin-table inventory-table">
                        <thead>
                            <tr>
                                <th>Product</th>
                                <th>SKU / Category</th>
                                <th>Price</th>
                                <th>Stock</th>
                                <th>Status</th>
                                <th><span class="sr-only">Actions</span></th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr
                                v-for="product in filteredProducts()"
                                :key="product.id"
                            >
                                <td class="table-emphasis">
                                    {{ product.name }}
                                </td>
                                <td>
                                    <span class="inventory-sku">{{
                                        product.sku
                                    }}</span>
                                    <small class="inventory-category">{{
                                        product.category
                                    }}</small>
                                </td>
                                <td class="table-emphasis">
                                    ₱{{
                                        Number(product.price).toLocaleString(
                                            'en-PH',
                                            { minimumFractionDigits: 2 },
                                        )
                                    }}
                                </td>
                                <td>
                                    <span
                                        class="stock-count"
                                        :class="{
                                            'stock-count-low':
                                                product.stock > 0 &&
                                                product.stock <=
                                                    product.low_stock_threshold,
                                        }"
                                    >
                                        {{ product.stock }}
                                    </span>
                                    <small class="inventory-threshold">
                                        Alert at
                                        {{ product.low_stock_threshold }}
                                    </small>
                                </td>
                                <td>
                                    <span
                                        class="admin-status"
                                        :class="
                                            product.is_active
                                                ? 'admin-status-completed'
                                                : 'admin-status-cancelled'
                                        "
                                    >
                                        {{
                                            product.is_active
                                                ? 'Active'
                                                : 'Hidden'
                                        }}
                                    </span>
                                </td>
                                <td class="inventory-actions">
                                    <button
                                        class="edit-product"
                                        @click="editProduct(product)"
                                    >
                                        <Pencil :size="14" /> Edit
                                    </button>
                                    <button
                                        class="delete-product"
                                        :aria-label="`Delete ${product.name}`"
                                        @click="removeProduct(product)"
                                    >
                                        <Trash2 :size="14" /> Delete
                                    </button>
                                </td>
                            </tr>
                            <tr v-if="filteredProducts().length === 0">
                                <td colspan="6" class="inventory-no-results">
                                    <Package :size="22" />
                                    No products match this search.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </section>
</template>

<style>
.inventory-layout {
    display: grid;
    gap: 16px;
    margin-top: 23px;
}

.inventory-form-card,
.inventory-table-card {
    border: 1px solid #e8eae6;
    border-radius: 11px;
    background: #fff;
}

.inventory-form-heading,
.inventory-table-heading {
    display: flex;
    align-items: center;
    gap: 11px;
    border-bottom: 1px solid #eceeeb;
    padding: 14px 17px;
}

.inventory-form-icon {
    display: grid;
    width: 33px;
    height: 33px;
    flex: none;
    place-items: center;
    border-radius: 9px;
    background: #fff0df;
    color: #d66b06;
}

.inventory-form-heading h2,
.inventory-table-heading h2 {
    margin: 0;
    font-size: 12px;
    font-weight: 780;
}

.inventory-form-heading p,
.inventory-table-heading p {
    margin: 4px 0 0;
    color: #87908a;
    font-size: 10px;
}

.inventory-form-heading .icon-button {
    display: grid;
    width: 30px;
    height: 30px;
    flex: none;
    place-items: center;
    margin-left: auto;
    border: 1px solid #e5e8e3;
    border-radius: 7px;
    background: #fff;
    color: #747c77;
}

.inventory-form {
    padding: 15px 17px 17px;
}

.form-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 12px;
}

.admin-field {
    display: grid;
    min-width: 0;
    gap: 6px;
    color: #525a55;
    font-size: 10px;
    font-weight: 700;
}

.admin-field em {
    color: #999f9a;
    font-size: 9px;
    font-style: normal;
    font-weight: 500;
}

.admin-field input,
.admin-field textarea,
.inventory-search input {
    width: 100%;
    min-width: 0;
    border: 1px solid #e0e4df;
    border-radius: 7px;
    outline: 0;
    background: #fff;
    padding: 9px 10px;
    color: #313834;
    font: inherit;
    font-size: 10px;
    font-weight: 500;
}

.admin-field input:focus,
.admin-field textarea:focus,
.inventory-search input:focus {
    border-color: #f5820a;
    box-shadow: 0 0 0 3px #f5820a1a;
}

.admin-field textarea {
    resize: vertical;
}

.admin-field small,
.form-error {
    color: #bd3434;
    font-size: 9px;
    font-weight: 500;
}

.admin-field-full {
    grid-column: 1 / -1;
}

.active-toggle {
    display: flex;
    align-items: center;
    gap: 8px;
    margin-top: 14px;
    color: #656d68;
    font-size: 10px;
}

.active-toggle input {
    position: absolute;
    width: 1px;
    height: 1px;
    opacity: 0;
}

.toggle-mark {
    display: grid;
    width: 17px;
    height: 17px;
    place-items: center;
    border: 1px solid #cfd5ce;
    border-radius: 4px;
    background: #fff;
    color: transparent;
}

.active-toggle input:checked + .toggle-mark {
    border-color: #f5820a;
    background: #f5820a;
    color: #fff;
}

.form-error {
    margin-top: 8px;
}

.save-product {
    min-width: 118px;
    margin-top: 14px;
    cursor: pointer;
}

.save-product:disabled {
    cursor: wait;
    opacity: 0.6;
}

.inventory-table-heading {
    justify-content: space-between;
}

.inventory-table-heading h2 span {
    display: inline-grid;
    min-width: 20px;
    height: 20px;
    place-items: center;
    margin-left: 4px;
    border-radius: 10px;
    background: #fff0df;
    color: #c76100;
    font-size: 9px;
}

.inventory-search {
    display: flex;
    width: 210px;
    align-items: center;
    gap: 7px;
    border: 1px solid #e2e5e1;
    border-radius: 7px;
    padding-left: 9px;
    color: #919993;
}

.inventory-filter select {
    min-height: 34px;
    border: 1px solid #e2e5e1;
    border-radius: 7px;
    background: #fff;
    padding: 0 9px;
    color: #59615c;
    font: inherit;
    font-size: 10px;
}

.inventory-threshold {
    display: block;
    margin-top: 4px;
    color: #929993;
    font-size: 8px;
}

.inventory-search input {
    border: 0;
    box-shadow: none !important;
}

.inventory-table {
    min-width: 730px;
}

.inventory-sku,
.inventory-category {
    display: block;
}

.inventory-sku {
    color: #535b56;
    font-size: 9px;
    font-weight: 750;
}

.inventory-category {
    margin-top: 4px;
    color: #929993;
    font-size: 9px;
}

.stock-count {
    font-size: 10px;
    font-weight: 750;
}

.stock-count-low {
    color: #d46500;
}

.inventory-actions {
    white-space: nowrap;
    text-align: right;
}

.edit-product,
.delete-product {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    border: 0;
    background: transparent;
    font-size: 9px;
    font-weight: 750;
    cursor: pointer;
}

.edit-product {
    color: #bf6106;
}

.delete-product {
    margin-left: 8px;
    color: #b63b3b;
}

.inventory-no-results {
    height: 100px;
    color: #89918c !important;
    text-align: center;
}

.inventory-no-results svg {
    margin-right: 7px;
    vertical-align: middle;
}

@media (max-width: 900px) {
    .form-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}

@media (max-width: 560px) {
    .inventory-table-heading {
        align-items: flex-start;
        flex-direction: column;
    }

    .inventory-search {
        width: 100%;
    }

    .form-grid {
        grid-template-columns: 1fr;
    }

    .admin-field-full {
        grid-column: auto;
    }
}
</style>
