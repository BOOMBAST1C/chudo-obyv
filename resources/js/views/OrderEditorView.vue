<script setup>
import { computed, onMounted, reactive, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import api, { errorMessage, money } from '../api';

const route = useRoute();
const router = useRouter();
const isEdit = computed(() => Boolean(route.params.id));

const variants = ref([]);
const error = ref('');
const loading = ref(false);
const form = reactive({
    customer_last_name: '',
    customer_first_name: '',
    customer_middle_name: '',
    status: 'new',
    items: [],
});

const statuses = {
    new: 'Новый',
    processing: 'В работе',
    completed: 'Выполнен',
    cancelled: 'Отменён',
};

onMounted(async () => {
    try {
        const { data } = await api.get('/catalog', { params: { per_page: 48 } });
        variants.value = data.data.flatMap((product) =>
            (product.sizes || []).map((size) => ({
                id: size.variant_id,
                label: `${product.name} — размер ${size.value} (${size.quantity} шт.)`,
            }))
        );

        if (isEdit.value) {
            const order = (await api.get(`/orders/${route.params.id}`)).data;
            Object.assign(form, {
                customer_last_name: order.customer_last_name,
                customer_first_name: order.customer_first_name,
                customer_middle_name: order.customer_middle_name || '',
                status: order.status,
                items: order.items.map((item) => ({ variant_id: item.product_variant_id, quantity: item.quantity })),
            });
        }
    } catch (e) {
        error.value = errorMessage(e);
    }
});

function addItem() {
    form.items.push({ variant_id: variants.value[0]?.id ?? '', quantity: 1 });
}

function removeItem(index) {
    form.items.splice(index, 1);
}

async function save() {
    error.value = '';
    loading.value = true;
    try {
        const payload = {
            customer_last_name: form.customer_last_name,
            customer_first_name: form.customer_first_name,
            customer_middle_name: form.customer_middle_name || null,
            items: form.items.map((item) => ({ variant_id: Number(item.variant_id), quantity: Number(item.quantity) })),
        };
        if (isEdit.value) payload.status = form.status;

        const { data } = isEdit.value
            ? await api.put(`/orders/${route.params.id}`, payload)
            : await api.post('/orders', payload);

        router.push(`/orders/${data.order.id}`);
    } catch (e) {
        error.value = errorMessage(e);
    } finally {
        loading.value = false;
    }
}
</script>

<template>
    <section>
        <div class="page-heading">
            <div>
                <h1>{{ isEdit ? 'Редактирование заказа' : 'Новый заказ' }}</h1>
                <p class="muted">{{ isEdit ? 'Изменение данных и состава заказа' : 'Заказ создаётся менеджером или администратором' }}</p>
            </div>
            <RouterLink to="/orders" class="btn btn-ghost">← К списку</RouterLink>
        </div>

        <p v-if="error" class="error-message">{{ error }}</p>

        <form class="panel" @submit.prevent="save">
            <h2>Клиент</h2>
            <div class="form-row">
                <div>
                    <label class="field-label">Фамилия</label>
                    <input v-model="form.customer_last_name" class="field" required />
                </div>
                <div>
                    <label class="field-label">Имя</label>
                    <input v-model="form.customer_first_name" class="field" required />
                </div>
                <div>
                    <label class="field-label">Отчество</label>
                    <input v-model="form.customer_middle_name" class="field" />
                </div>
                <div v-if="isEdit">
                    <label class="field-label">Статус</label>
                    <select v-model="form.status" class="field">
                        <option v-for="(label, value) in statuses" :key="value" :value="value">{{ label }}</option>
                    </select>
                </div>
            </div>

            <h2>Состав заказа</h2>
            <div v-for="(item, index) in form.items" :key="index" class="form-row item-row">
                <select v-model="item.variant_id" class="field">
                    <option v-for="variant in variants" :key="variant.id" :value="variant.id">{{ variant.label }}</option>
                </select>
                <input v-model.number="item.quantity" class="field field-small" type="number" min="1" />
                <button class="btn btn-ghost btn-sm" type="button" @click="removeItem(index)">Удалить</button>
            </div>
            <button class="btn btn-ghost" type="button" @click="addItem">+ Добавить позицию</button>

            <p v-if="!form.items.length" class="muted">Добавьте хотя бы одну позицию.</p>
            <button class="btn btn-primary" type="submit" :disabled="loading || !form.items.length">
                {{ isEdit ? 'Сохранить' : 'Создать заказ' }}
            </button>
        </form>
    </section>
</template>
