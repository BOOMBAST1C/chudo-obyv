<script setup>
import { onMounted, ref } from 'vue';
import { useRouter } from 'vue-router';
import { useCartStore } from '../stores/cart';
import { errorMessage, money } from '../api';

const cart = useCartStore();
const router = useRouter();
const message = ref('');
const success = ref(null);

onMounted(() => cart.fetch());

async function change(item, delta) {
    const next = item.quantity + delta;
    if (next < 1 || next > item.available) return;
    try {
        await cart.update(item.id, next);
    } catch (error) {
        message.value = errorMessage(error);
    }
}

async function remove(item) {
    try {
        await cart.remove(item.id);
    } catch (error) {
        message.value = errorMessage(error);
    }
}

async function clear() {
    await cart.clear();
}

async function checkout() {
    message.value = '';
    try {
        success.value = await cart.checkout();
    } catch (error) {
        message.value = errorMessage(error);
    }
}
</script>

<template>
    <section>
        <div class="page-heading">
            <h1>Корзина</h1>
            <button v-if="cart.count" class="btn btn-ghost btn-sm" type="button" @click="clear">Очистить</button>
        </div>

        <p v-if="message" class="error-message">{{ message }}</p>
        <div v-if="success" class="success-block">
            <h2>Заказ №{{ success.number }} оформлен</h2>
            <p>Сумма: {{ money(success.total_amount) }} · позиций: {{ success.items.length }}</p>
            <RouterLink :to="`/orders/${success.id}`" class="btn btn-primary btn-sm">Открыть заказ</RouterLink>
        </div>

        <p v-if="!cart.items.length" class="empty">Корзина пуста. <RouterLink to="/">Перейти в каталог</RouterLink></p>

        <div v-else class="cart-layout">
            <div class="cart-items">
                <article v-for="item in cart.items" :key="item.id" class="cart-item">
                    <img :src="item.image_url" :alt="item.name" />
                    <div class="cart-item-info">
                        <strong>{{ item.name }}</strong>
                        <p class="muted">Размер {{ item.size }} · {{ money(item.unit_price) }} за пару</p>
                    </div>
                    <div class="qty">
                        <button type="button" @click="change(item, -1)">−</button>
                        <span>{{ item.quantity }}</span>
                        <button type="button" :disabled="item.quantity >= item.available" @click="change(item, 1)">+</button>
                    </div>
                    <strong class="cart-line-total">{{ money(item.line_total) }}</strong>
                    <button class="btn btn-ghost btn-sm" type="button" @click="remove(item)">Удалить</button>
                </article>
            </div>

            <aside class="cart-summary">
                <h2>Итого</h2>
                <p><span>Позиций:</span> {{ cart.count }}</p>
                <p class="summary-total"><span>Сумма:</span> {{ money(cart.total) }}</p>
                <button class="btn btn-primary btn-block" type="button" @click="checkout">Оформить заказ</button>
            </aside>
        </div>
    </section>
</template>
