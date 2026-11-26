import { createRouter, createWebHistory } from 'vue-router';
import { useAuthStore } from '../stores/auth';

import CatalogView from '../views/CatalogView.vue';
import ProductView from '../views/ProductView.vue';
import CartView from '../views/CartView.vue';
import LoginView from '../views/LoginView.vue';
import ProfileView from '../views/ProfileView.vue';
import OrdersView from '../views/OrdersView.vue';
import OrderDetailView from '../views/OrderDetailView.vue';
import OrderEditorView from '../views/OrderEditorView.vue';
import NotFoundView from '../views/NotFoundView.vue';

const router = createRouter({
    history: createWebHistory(),
    routes: [
        { path: '/', name: 'catalog', component: CatalogView },
        { path: '/catalog', redirect: '/' },
        { path: '/product/:id', name: 'product', component: ProductView },
        { path: '/login', name: 'login', component: LoginView },
        { path: '/cart', name: 'cart', component: CartView, meta: { requiresAuth: true } },
        { path: '/profile', name: 'profile', component: ProfileView, meta: { requiresAuth: true } },
        { path: '/orders', name: 'orders', component: OrdersView, meta: { requiresAuth: true } },
        { path: '/orders/new', name: 'order-new', component: OrderEditorView, meta: { requiresAuth: true, requiresStaff: true } },
        { path: '/orders/:id', name: 'order-detail', component: OrderDetailView, meta: { requiresAuth: true } },
        { path: '/orders/:id/edit', name: 'order-edit', component: OrderEditorView, meta: { requiresAuth: true, requiresAdmin: true } },
        { path: '/:pathMatch(.*)*', name: 'not-found', component: NotFoundView },
    ],
    scrollBehavior: () => ({ top: 0 }),
});

router.beforeEach((to) => {
    const auth = useAuthStore();

    if (to.meta.requiresAuth && !auth.isAuthenticated) {
        return { name: 'login', query: { redirect: to.fullPath } };
    }
    if (to.meta.requiresStaff && !auth.isStaff) {
        return { name: 'catalog' };
    }
    if (to.meta.requiresAdmin && !auth.isAdmin) {
        return { name: 'orders' };
    }
    return true;
});

export default router;
