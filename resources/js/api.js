import axios from 'axios';

const api = axios.create({
    baseURL: '/api',
    headers: { Accept: 'application/json' },
});

api.interceptors.request.use((config) => {
    const token = localStorage.getItem('token');
    if (token) {
        config.headers.Authorization = `Bearer ${token}`;
    }
    return config;
});

api.interceptors.response.use(
    (response) => response,
    (error) => {
        if (error.response?.status === 401) {
            localStorage.removeItem('token');
            localStorage.removeItem('user');
        }
        return Promise.reject(error);
    }
);

export function errorMessage(error, fallback = 'Произошла ошибка.') {
    const data = error.response?.data;
    if (!data) return error.message || fallback;
    if (typeof data === 'string') return data;
    const firstKey = Object.keys(data.errors || data)[0];
    const value = data.errors?.[firstKey] ?? data[firstKey];
    return Array.isArray(value) ? value[0] : value || data.message || fallback;
}

export const money = (value) =>
    new Intl.NumberFormat('ru-RU', { style: 'currency', currency: 'RUB', maximumFractionDigits: 2 }).format(Number(value || 0));

export const dateRu = (value) =>
    value ? new Date(value).toLocaleDateString('ru-RU', { day: '2-digit', month: '2-digit', year: 'numeric' }) : '—';

export default api;
