<script setup>
import { ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { useAuthStore } from '../stores/auth';
import { errorMessage } from '../api';

const auth = useAuthStore();
const router = useRouter();
const route = useRoute();

const mode = ref('login');
const form = ref({ login: '', password: '' });
const recovery = ref({ contact: '', token: '', password: '', password_confirmation: '' });
const issuedToken = ref('');
const error = ref('');
const notice = ref('');
const loading = ref(false);

const demoUsers = [
    { login: 'isivanov', role: 'Администратор' },
    { login: 'papetrov', role: 'Менеджер' },
    { login: 'asidorova', role: 'Пользователь' },
];

async function submit() {
    error.value = '';
    loading.value = true;
    try {
        await auth.login(form.value);
        router.push(route.query.redirect || '/');
    } catch (e) {
        error.value = errorMessage(e, 'Не удалось войти.');
    } finally {
        loading.value = false;
    }
}

async function requestReset() {
    error.value = '';
    notice.value = '';
    loading.value = true;
    try {
        const data = await auth.forgotPassword(recovery.value.contact);
        issuedToken.value = data.token;
        recovery.value.token = data.token;
        notice.value = 'Токен восстановления получен (в учебном проекте он показывается на экране).';
    } catch (e) {
        error.value = errorMessage(e);
    } finally {
        loading.value = false;
    }
}

async function reset() {
    error.value = '';
    notice.value = '';
    loading.value = true;
    try {
        const data = await auth.resetPassword({
            contact: recovery.value.contact,
            token: recovery.value.token,
            password: recovery.value.password,
            password_confirmation: recovery.value.password_confirmation,
        });
        notice.value = data.message;
        mode.value = 'login';
    } catch (e) {
        error.value = errorMessage(e);
    } finally {
        loading.value = false;
    }
}

function useDemo(login) {
    form.value.login = login;
    form.value.password = 'password';
}
</script>

<template>
    <section class="auth-layout">
        <form v-if="mode === 'login'" class="auth-card" @submit.prevent="submit">
            <h1>Вход в систему</h1>
            <p class="muted">Введите логин, номер телефона или email и пароль.</p>

            <label class="field-label" for="login">Логин / телефон / email</label>
            <input id="login" v-model="form.login" class="field" type="text" required autocomplete="username" />

            <label class="field-label" for="password">Пароль</label>
            <input id="password" v-model="form.password" class="field" type="password" required autocomplete="current-password" />

            <p v-if="error" class="error-message">{{ error }}</p>
            <button class="btn btn-primary btn-block" type="submit" :disabled="loading">Войти</button>

            <div class="demo-hint">
                <p class="muted">Учебные учётные записи (пароль <code>password</code>):</p>
                <button v-for="user in demoUsers" :key="user.login" class="demo-user" type="button" @click="useDemo(user.login)">
                    <strong>{{ user.login }}</strong> — {{ user.role }}
                </button>
            </div>
            <button class="link-button" type="button" @click="mode = 'forgot'">Забыли пароль?</button>
            <p><RouterLink to="/">← Вернуться в каталог</RouterLink></p>
        </form>

        <form v-else class="auth-card" @submit.prevent="issuedToken ? reset() : requestReset()">
            <h1>Восстановление пароля</h1>
            <p class="muted">Укажите логин, телефон или email.</p>

            <label class="field-label">Логин / телефон / email</label>
            <input v-model="recovery.contact" class="field" type="text" required />

            <template v-if="issuedToken">
                <label class="field-label">Токен из ответа</label>
                <input v-model="recovery.token" class="field" type="text" required />
                <label class="field-label">Новый пароль</label>
                <input v-model="recovery.password" class="field" type="password" minlength="8" required />
                <label class="field-label">Повторите пароль</label>
                <input v-model="recovery.password_confirmation" class="field" type="password" minlength="8" required />
            </template>

            <p v-if="error" class="error-message">{{ error }}</p>
            <p v-if="notice" class="notice">{{ notice }}</p>
            <button class="btn btn-primary btn-block" type="submit" :disabled="loading">
                {{ issuedToken ? 'Сменить пароль' : 'Получить токен' }}
            </button>
            <button class="link-button" type="button" @click="mode = 'login'">← Ко входу</button>
        </form>
    </section>
</template>
