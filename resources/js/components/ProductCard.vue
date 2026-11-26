<script setup>
import { computed, ref, watch } from 'vue';
import { useAuthStore } from '../stores/auth';
import { money } from '../api';

const props = defineProps({ product: { type: Object, required: true } });
const emit = defineEmits(['add']);

const auth = useAuthStore();
const selected = ref(props.product.sizes?.[0]?.variant_id ?? null);

watch(
    () => props.product.id,
    () => {
        selected.value = props.product.sizes?.[0]?.variant_id ?? null;
    }
);

const availableSizes = computed(() => props.product.sizes || []);

function add() {
    if (selected.value) emit('add', Number(selected.value));
}
</script>

<template>
    <article class="product-card" :class="{ 'low-stock': product.low_stock }">
        <RouterLink :to="`/product/${product.id}`" class="product-image">
            <img :src="product.image_url" :alt="product.name" loading="lazy" />
            <span v-if="product.low_stock" class="stock-warning">Мало на складе</span>
        </RouterLink>
        <div class="product-body">
            <p class="product-meta">{{ product.category }} / {{ product.subcategory }}</p>
            <RouterLink :to="`/product/${product.id}`" class="product-title">{{ product.name }}</RouterLink>
            <p v-if="product.production" class="product-production">{{ product.production }}</p>

            <div class="product-bottom">
                <strong class="product-price">{{ money(product.price) }}</strong>
                <span class="stock-total">Всего: {{ product.total_stock }} шт.</span>
            </div>

            <div v-if="auth.isAuthenticated" class="card-cart">
                <select v-model="selected" class="field" aria-label="Размер">
                    <option v-for="size in availableSizes" :key="size.variant_id" :value="size.variant_id">
                        Размер {{ size.value }} — {{ size.quantity }} шт.
                    </option>
                </select>
                <button class="btn btn-primary btn-sm" type="button" :disabled="!selected" @click="add">
                    В корзину
                </button>
            </div>
            <RouterLink v-else :to="`/product/${product.id}`" class="btn btn-ghost btn-sm">Подробнее</RouterLink>
        </div>
    </article>
</template>
