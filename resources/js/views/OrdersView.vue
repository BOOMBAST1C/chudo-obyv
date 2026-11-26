<script setup>
import { onMounted, reactive, ref } from 'vue';
import api, { errorMessage, dateRu, money } from '../api';
import { useAuthStore } from '../stores/auth';

const auth = useAuthStore();
const orders = ref([]);
const meta = ref({ current_page: 1, last_page: 1, total: 0 });
const filters = reactive({ search: '', date_from: '', date_to: '', status: '' });
const error = ref('');
const statuses = {
    new: 'Новый',
    processing: 'В работе',
    completed: 'Выполнен',
    cancelled: 'Отменён',
};

async function fetch(page = 1) {
    error.value = '';
    try {
        const params = { ...filters, page };
        Object.keys(params).forEach((key) => {
            if (!params[key]) delete params[key];
        });
        const { data } = await api.get('/orders', { params });
        orders.value = data.data;
        meta.value = { current_page: data.current_page, last_page: data.last_page, total: data.total };
    } catch (e) {
        error.value = errorMessage(e);
    }
}

onMounted(() => fetch(1));

async function remove(order) {
    if (!confirm(`Удалить заказ №${order.number}?`)) return;
    try {
        await api.delete(`/orders/${order.id}`);
        await fetch(meta.value.current_page);
    } catch (e) {
        error.value = errorMessage(e);
    }
}
</script>

<template>
    <section>
        <div class="page-heading">
            <div>
                <h1>Заказы</h1>
                <p class="muted">Всего: {{ meta.total }}</p>
            </div>
            <RouterLink v-if="auth.isStaff" to="/orders/new" class="btn btn-primary">Новый заказ</RouterLink>
        </div>

        <div class="filter-panel">
            <input v-model="filters.search" class="field" type="search" placeholder="Номер или ФИО" />
            <input v-model="filters.date_from" class="field" type="date" />
            <input v-model="filters.date_to" class="field" type="date" />
            <select v-model="filters.status" class="field">
                <option value="">Все статусы</option>
                <option v-for="(label, value) in statuses" :key="value" :value="value">{{ label }}</option>
            </select>
            <button class="btn btn-primary" type="button" @click="fetch(1)">Найти</button>
        </div>

        <p v-if="error" class="error-message">{{ error }}</p>

        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>№</th>
                        <th>Дата</th>
                        <th>ФИО клиента</th>
                        <th>Позиций</th>
                        <th>Сумма</th>
                        <th>Статус</th>
                        <th>Действия</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="order in orders" :key="order.id">
                        <td>{{ order.number }}</td>
                        <td>{{ dateRu(order.order_date) }}</td>
                        <td>{{ order.customer_full_name }}</td>
                        <td>{{ order.items_count }}</td>
                        <td>{{ money(order.total_amount) }}</td>
                        <td><span class="status" :class="`status-${order.status}`">{{ statuses[order.status] || order.status }}</span></td>
                        <td class="actions">
                            <RouterLink :to="`/orders/${order.id}`" class="link-button">Открыть</RouterLink>
                            <RouterLink v-if="auth.isAdmin" :to="`/orders/${order.id}/edit`" class="link-button">Изменить</RouterLink>
                            <button v-if="auth.isStaff" class="link-button danger" type="button" @click="remove(order)">Удалить</button>
                        </td>
                    </tr>
                    <tr v-if="!orders.length"><td colspan="7" class="empty">Заказы не найдены.</td></tr>
                </tbody>
            </table>
        </div>

        <div v-if="meta.last_page > 1" class="pagination">
            <button class="btn btn-ghost btn-sm" :disabled="meta.current_page <= 1" @click="fetch(meta.current_page - 1)">Назад</button>
            <span>Страница {{ meta.current_page }} из {{ meta.last_page }}</span>
            <button class="btn btn-ghost btn-sm" :disabled="meta.current_page >= meta.last_page" @click="fetch(meta.current_page + 1)">Вперёд</button>
        </div>
    </section>
</template>
