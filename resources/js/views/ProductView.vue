<script setup>
import { onMounted, ref } from 'vue';
import { useRoute } from 'vue-router';
import { useCatalogStore } from '../stores/catalog';
import { useCartStore } from '../stores/cart';
import { useAuthStore } from '../stores/auth';
import { errorMessage, money } from '../api';

const route = useRoute();
const catalog = useCatalogStore();
const cart = useCartStore();
const auth = useAuthStore();

const product = ref(null);
const selected = ref(null);
const message = ref('');

onMounted(async () => {
    product.value = await catalog.fetchProduct(route.params.id);
    selected.value = product.value.sizes?.[0]?.variant_id ?? null;
});

async function addToCart() {
    try {
        await cart.add(selected.value, 1);
        message.value = 'Товар добавлен в корзину.';
    } catch (error) {
        message.value = errorMessage(error);
    }
}
</script>

<template>
    <section v-if="product" class="detail-layout">
        <div class="detail-image">
            <img :src="product.image_url" :alt="product.name" />
            <span v-if="product.low_stock" class="stock-warning">Мало на складе (всего {{ product.total_stock }} шт.)</span>
        </div>
        <div class="detail-info">
            <p class="product-meta">{{ product.category }} / {{ product.subcategory }}</p>
            <h1>{{ product.name }}</h1>
            <p v-if="product.production" class="muted">Производитель: {{ product.production }}</p>
            <p class="detail-price">{{ money(product.price) }}</p>

            <p v-if="product.description" class="detail-text">{{ product.description }}</p>
            <p v-if="product.composition"><strong>Состав:</strong> {{ product.composition }}</p>

            <div v-if="auth.isAuthenticated" class="detail-cart">
                <label class="field-label" for="size-select">Доступный размер</label>
                <select id="size-select" v-model="selected" class="field">
                    <option v-for="size in product.sizes" :key="size.variant_id" :value="size.variant_id">
                        {{ size.value }} — {{ size.quantity }} шт.
                    </option>
                </select>
                <button class="btn btn-primary" type="button" :disabled="!selected" @click="addToCart">Добавить в корзину</button>
            </div>
            <p v-else class="guest-note">Чтобы оформить заказ, <RouterLink to="/login">войдите</RouterLink>.</p>
            <p v-if="message" class="notice">{{ message }}</p>
            <RouterLink to="/" class="btn btn-ghost">← Вернуться в каталог</RouterLink>
        </div>
    </section>
    <p v-else class="muted">Загрузка...</p>
</template>
