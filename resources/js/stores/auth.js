import { defineStore } from 'pinia';
import api from '../api';

const readUser = () => {
    try {
        return JSON.parse(localStorage.getItem('user') || 'null');
    } catch {
        return null;
    }
};

export const useAuthStore = defineStore('auth', {
    state: () => ({
        token: localStorage.getItem('token') || '',
        user: readUser(),
        loading: false,
    }),

    getters: {
        isAuthenticated: (state) => Boolean(state.token),
        role: (state) => state.user?.role || null,
        isAdmin: (state) => state.user?.is_admin === true || state.user?.role === 'admin',
        isStaff: (state) => state.user?.is_staff === true || ['admin', 'manager'].includes(state.user?.role),
        fullName: (state) => state.user?.full_name || '',
    },

    actions: {
        setSession(data) {
            this.token = data.token;
            this.user = data.user;
            localStorage.setItem('token', data.token);
            localStorage.setItem('user', JSON.stringify(data.user));
        },
        clearSession() {
            this.token = '';
            this.user = null;
            localStorage.removeItem('token');
            localStorage.removeItem('user');
        },
        async login(credentials) {
            const { data } = await api.post('/login', credentials);
            this.setSession(data);
            return data;
        },
        async fetchMe() {
            if (!this.token) return;
            try {
                const { data } = await api.get('/me');
                this.user = data.user;
                localStorage.setItem('user', JSON.stringify(data.user));
            } catch {
                this.clearSession();
            }
        },
        async logout() {
            try {
                await api.post('/logout');
            } finally {
                this.clearSession();
            }
        },
        async updateProfile(payload) {
            const { data } = await api.put('/me', payload);
            this.user = data.user;
            localStorage.setItem('user', JSON.stringify(data.user));
            return data;
        },
        async changePassword(payload) {
            return (await api.post('/me/password', payload)).data;
        },
        async forgotPassword(contact) {
            return (await api.post('/password/forgot', { contact })).data;
        },
        async resetPassword(payload) {
            return (await api.post('/password/reset', payload)).data;
        },
    },
});
