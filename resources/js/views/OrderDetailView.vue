<script setup>
import { onMounted, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import api, { errorMessage, dateRu, money } from '../api';
import { useAuthStore } from '../stores/auth';

const route = useRoute();
const router = useRouter();
const auth = useAuthStore();
const order = ref(null);
const error = ref('');

async function load() {
    error.value = '';
    try {
        order.value = (await api.get(`/orders/${route.params.id}`)).data;
    } catch (e) {
        error.value = errorMessage(e);
    }
}

onMounted(load);

async function remove() {
    if (!confirm(`Удалить заказ №${order.value.number}?`)) return;
    try {
        await api.delete(`/orders/${order.value.id}`);
        router.push('/orders');
    } catch (e) {
        error.value = errorMessage(e);
    }
}
</script>

<template>
    <section v-if="order">
        <div class="page-heading">
            <div>
                <h1>Заказ №{{ order.number }}</h1>
                <p class="muted">от {{ dateRu(order.order_date) }} · {{ order.customer_full_name }}</p>
            </div>
            <div class="actions">
                <RouterLink v-if="auth.isAdmin" :to="`/orders/${order.id}/edit`" class="btn btn-primary btn-sm">Изменить</RouterLink>
                <button v-if="auth.isStaff" class="btn btn-ghost btn-sm" type="button" @click="remove">Удалить</button>
                <RouterLink to="/orders" class="btn btn-ghost btn-sm">← К списку</RouterLink>
            </div>
        </div>

        <p v-if="error" class="error-message">{{ error }}</p>

        <div class="panel">
            <h2>Состав заказа</h2>
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Товар</th>
                            <th>Размер</th>
                            <th>Кол-во</th>
                            <th>Цена за единицу</th>
                            <th>Сумма</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="item in order.items" :key="item.id">
                            <td>{{ item.product_name }}</td>
                            <td>{{ item.size_value }}</td>
                            <td>{{ item.quantity }}</td>
                            <td>{{ money(item.unit_price) }}</td>
                            <td>{{ money(item.line_total) }}</td>
                        </tr>
                    </tbody>
                    <tfoot>
                        <tr><td colspan="4" class="align-right"><strong>Итого</strong></td><td><strong>{{ money(order.total_amount) }}</strong></td></tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </section>
    <p v-else class="muted">Загрузка...</p>
</template>
