import { defineStore } from 'pinia';
import api from '../api';

const emptyFilters = () => ({
    search: '',
    category: '',
    subcategory: '',
    size: '',
    min_price: '',
    max_price: '',
    sort: 'name',
    low_stock: false,
    per_page: 12,
});

export const useCatalogStore = defineStore('catalog', {
    state: () => ({
        products: [],
        meta: { current_page: 1, last_page: 1, total: 0 },
        options: { categories: [], sizes: [] },
        filters: emptyFilters(),
        loading: false,
    }),

    actions: {
        async fetch(page = 1) {
            this.loading = true;
            try {
                const params = { ...this.filters, page };
                Object.keys(params).forEach((key) => {
                    if (params[key] === '' || params[key] === false || params[key] === null) delete params[key];
                });
                const { data } = await api.get('/catalog', { params });
                this.products = data.data;
                this.meta = {
                    current_page: data.current_page,
                    last_page: data.last_page,
                    total: data.total,
                    per_page: data.per_page,
                };
            } finally {
                this.loading = false;
            }
        },
        async fetchOptions() {
            this.options = (await api.get('/catalog/filters')).data;
        },
        async fetchProduct(id) {
            return (await api.get(`/catalog/${id}`)).data;
        },
        resetFilters() {
            this.filters = emptyFilters();
        },
    },
});
