<script setup>
import { onMounted, watch } from 'vue';
import { useRouter } from 'vue-router';
import { useAuthStore } from './stores/auth';
import { useCartStore } from './stores/cart';

const auth = useAuthStore();
const cart = useCartStore();
const router = useRouter();

const roleLabel = { admin: 'Администратор', manager: 'Менеджер', user: 'Пользователь' };
const logoUrl = '/images/logo.png';

onMounted(() => {
    if (auth.token) {
        auth.fetchMe().then(() => cart.fetch());
    }
});

watch(
    () => auth.isAuthenticated,
    (value) => {
        if (value) cart.fetch();
        else cart.apply({ items: [], total: 0, count: 0 });
    }
);

async function logout() {
    await auth.logout();
    router.push('/');
}
</script>

<template>
    <div class="app-shell">
        <header class="site-header">
            <RouterLink to="/" class="brand">
                <img :src="logoUrl" alt="Чудо Обувь" class="brand-logo" />
                <span class="brand-name">Чудо Обувь</span>
            </RouterLink>

            <nav class="main-nav">
                <RouterLink to="/">Каталог</RouterLink>
                <RouterLink v-if="auth.isAuthenticated" to="/orders">Заказы</RouterLink>
                <RouterLink v-if="auth.isAuthenticated" to="/cart" class="cart-link">
                    Корзина <span v-if="cart.count" class="badge">{{ cart.count }}</span>
                </RouterLink>
                <RouterLink v-if="auth.isAuthenticated" to="/profile">Профиль</RouterLink>
            </nav>

            <div class="header-actions">
                <template v-if="auth.isAuthenticated">
                    <span class="user-chip" :title="roleLabel[auth.role]">
                        {{ auth.fullName }} <small>{{ roleLabel[auth.role] }}</small>
                    </span>
                    <button class="btn btn-ghost" type="button" @click="logout">Выйти</button>
                </template>
                <RouterLink v-else to="/login" class="btn btn-primary">Войти</RouterLink>
            </div>
        </header>

        <main class="site-main">
            <RouterView />
        </main>

        <footer class="site-footer">
            <span>© «Чудо Обувь» — заказ обуви в торговом зале</span>
            <span>Рубли (₽)</span>
        </footer>
    </div>
</template>
