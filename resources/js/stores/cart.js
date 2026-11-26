import { defineStore } from 'pinia';
import api from '../api';

export const useCartStore = defineStore('cart', {
    state: () => ({
        items: [],
        total: 0,
        count: 0,
        loading: false,
    }),

    actions: {
        apply(payload) {
            this.items = payload.items || [];
            this.total = payload.total || 0;
            this.count = payload.count || this.items.length;
        },
        async fetch() {
            this.loading = true;
            try {
                this.apply((await api.get('/cart')).data);
            } finally {
                this.loading = false;
            }
        },
        async add(variantId, quantity = 1) {
            this.apply((await api.post('/cart/items', { variant_id: variantId, quantity })).data);
        },
        async update(itemId, quantity) {
            this.apply((await api.put(`/cart/items/${itemId}`, { quantity })).data);
        },
        async remove(itemId) {
            this.apply((await api.delete(`/cart/items/${itemId}`)).data);
        },
        async clear() {
            await api.delete('/cart');
            this.apply({ items: [], total: 0, count: 0 });
        },
        async checkout() {
            const { data } = await api.post('/cart/checkout');
            this.apply({ items: [], total: 0, count: 0 });
            return data.order;
        },
    },
});
