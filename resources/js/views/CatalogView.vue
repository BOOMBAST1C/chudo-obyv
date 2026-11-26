<script setup>
import { onMounted, ref, watch } from 'vue';
import { useCatalogStore } from '../stores/catalog';
import { useCartStore } from '../stores/cart';
import { useAuthStore } from '../stores/auth';
import ProductCard from '../components/ProductCard.vue';
import { errorMessage } from '../api';

const catalog = useCatalogStore();
const cart = useCartStore();
const auth = useAuthStore();
const message = ref('');

onMounted(async () => {
    await catalog.fetch(1);
    if (auth.isAuthenticated) await catalog.fetchOptions();
});

watch(
    () => catalog.filters.category,
    () => {
        catalog.filters.subcategory = '';
    }
);

async function applyFilters() {
    message.value = '';
    await catalog.fetch(1);
}

async function resetFilters() {
    catalog.resetFilters();
    await catalog.fetch(1);
}

async function addToCart(variantId) {
    try {
        await cart.add(variantId, 1);
        message.value = 'Товар добавлен в корзину.';
    } catch (error) {
        message.value = errorMessage(error);
    }
}

async function goToPage(page) {
    if (page >= 1 && page <= catalog.meta.last_page) {
        await catalog.fetch(page);
    }
}
</script>

<template>
    <section>
        <div class="page-heading">
            <div>
                <h1>Каталог обуви</h1>
                <p class="muted">Найдено {{ catalog.meta.total }} моделей</p>
            </div>
            <p v-if="!auth.isAuthenticated" class="guest-note">
                Просмотр доступен всем. Для фильтров и заказа <RouterLink to="/login">войдите</RouterLink>.
            </p>
        </div>

        <div v-if="auth.isAuthenticated" class="filter-panel">
            <input v-model="catalog.filters.search" class="field" type="search" placeholder="Поиск по названию, производству..." />
            <select v-model="catalog.filters.category" class="field">
                <option value="">Все категории</option>
                <option v-for="category in catalog.options.categories" :key="category.id" :value="category.id">
                    {{ category.name }}
                </option>
            </select>
            <select v-model="catalog.filters.subcategory" class="field">
                <option value="">Все подкатегории</option>
                <option
                    v-for="sub in (catalog.options.categories.find(c => c.id === catalog.filters.category)?.subcategories || [])"
                    :key="sub.id"
                    :value="sub.id"
                >
                    {{ sub.name }}
                </option>
            </select>
            <select v-model="catalog.filters.size" class="field">
                <option value="">Все размеры</option>
                <option v-for="size in catalog.options.sizes" :key="size.id" :value="size.id">{{ size.value }}</option>
            </select>
            <input v-model="catalog.filters.min_price" class="field field-small" type="number" min="0" placeholder="Цена от" />
            <input v-model="catalog.filters.max_price" class="field field-small" type="number" min="0" placeholder="до" />
            <select v-model="catalog.filters.sort" class="field">
                <option value="name">По названию</option>
                <option value="price_asc">Сначала дешевле</option>
                <option value="price_desc">Сначала дороже</option>
                <option value="name_desc">Название (обратно)</option>
            </select>
            <label class="checkbox">
                <input v-model="catalog.filters.low_stock" type="checkbox" /> Остаток ≤ 3
            </label>
            <button class="btn btn-primary" type="button" @click="applyFilters">Применить</button>
            <button class="btn btn-ghost" type="button" @click="resetFilters">Сбросить</button>
        </div>

        <p v-if="message" class="notice">{{ message }}</p>
        <p v-if="catalog.loading" class="muted">Загрузка...</p>

        <div v-else class="product-grid">
            <ProductCard v-for="product in catalog.products" :key="product.id" :product="product" @add="addToCart" />
            <p v-if="!catalog.products.length" class="empty">Товары не найдены.</p>
        </div>

        <div v-if="catalog.meta.last_page > 1" class="pagination">
            <button class="btn btn-ghost btn-sm" :disabled="catalog.meta.current_page <= 1" @click="goToPage(catalog.meta.current_page - 1)">
                Назад
            </button>
            <span>Страница {{ catalog.meta.current_page }} из {{ catalog.meta.last_page }}</span>
            <button
                class="btn btn-ghost btn-sm"
                :disabled="catalog.meta.current_page >= catalog.meta.last_page"
                @click="goToPage(catalog.meta.current_page + 1)"
            >
                Вперёд
            </button>
        </div>
    </section>
</template>
