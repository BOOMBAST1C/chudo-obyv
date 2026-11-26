<script setup>
import { onMounted, reactive, ref } from 'vue';
import { useAuthStore } from '../stores/auth';
import { errorMessage } from '../api';

const auth = useAuthStore();
const profile = reactive({ last_name: '', first_name: '', middle_name: '', phone: '', email: '' });
const passwords = reactive({ current_password: '', password: '', password_confirmation: '' });
const recovery = reactive({ contact: '', token: '', password: '', password_confirmation: '' });
const issuedToken = ref('');
const message = ref('');
const error = ref('');

onMounted(() => {
    Object.assign(profile, {
        last_name: auth.user?.last_name || '',
        first_name: auth.user?.first_name || '',
        middle_name: auth.user?.middle_name || '',
        phone: auth.user?.phone || '',
        email: auth.user?.email || '',
    });
    recovery.contact = auth.user?.email || auth.user?.login || '';
});

async function saveProfile() {
    error.value = '';
    message.value = '';
    try {
        await auth.updateProfile({ ...profile });
        message.value = 'Данные сохранены.';
    } catch (e) {
        error.value = errorMessage(e);
    }
}

async function savePassword() {
    error.value = '';
    message.value = '';
    try {
        await auth.changePassword({ ...passwords });
        message.value = 'Пароль обновлён.';
        Object.keys(passwords).forEach((key) => (passwords[key] = ''));
    } catch (e) {
        error.value = errorMessage(e);
    }
}

async function requestReset() {
    error.value = '';
    message.value = '';
    try {
        const data = await auth.forgotPassword(recovery.contact);
        issuedToken.value = data.token;
        recovery.token = data.token;
        message.value = 'Токен восстановления получен.';
    } catch (e) {
        error.value = errorMessage(e);
    }
}

async function resetPassword() {
    error.value = '';
    message.value = '';
    try {
        const data = await auth.resetPassword({ ...recovery });
        message.value = data.message;
        issuedToken.value = '';
    } catch (e) {
        error.value = errorMessage(e);
    }
}
</script>

<template>
    <section>
        <div class="page-heading">
            <div>
                <h1>Профиль</h1>
                <p class="muted">{{ auth.fullName }} · {{ auth.role }}</p>
            </div>
            <RouterLink to="/orders" class="btn btn-ghost">История заказов</RouterLink>
        </div>

        <p v-if="error" class="error-message">{{ error }}</p>
        <p v-if="message" class="notice">{{ message }}</p>

        <div class="profile-grid">
            <form class="panel" @submit.prevent="saveProfile">
                <h2>Личные данные</h2>
                <label class="field-label">Фамилия</label>
                <input v-model="profile.last_name" class="field" required />
                <label class="field-label">Имя</label>
                <input v-model="profile.first_name" class="field" required />
                <label class="field-label">Отчество</label>
                <input v-model="profile.middle_name" class="field" />
                <label class="field-label">Телефон</label>
                <input v-model="profile.phone" class="field" />
                <label class="field-label">Email</label>
                <input v-model="profile.email" class="field" type="email" />
                <p class="muted">Логин: <strong>{{ auth.user?.login }}</strong> (не меняется)</p>
                <button class="btn btn-primary" type="submit">Сохранить</button>
            </form>

            <form class="panel" @submit.prevent="savePassword">
                <h2>Смена пароля</h2>
                <label class="field-label">Текущий пароль</label>
                <input v-model="passwords.current_password" class="field" type="password" required />
                <label class="field-label">Новый пароль</label>
                <input v-model="passwords.password" class="field" type="password" minlength="8" required />
                <label class="field-label">Повторите новый пароль</label>
                <input v-model="passwords.password_confirmation" class="field" type="password" minlength="8" required />
                <button class="btn btn-primary" type="submit">Обновить пароль</button>
            </form>

            <form class="panel" @submit.prevent="issuedToken ? resetPassword() : requestReset()">
                <h2>Восстановление пароля</h2>
                <p class="muted">Если пароль забыт, получите токен и задайте новый.</p>
                <label class="field-label">Логин / телефон / email</label>
                <input v-model="recovery.contact" class="field" required />
                <template v-if="issuedToken">
                    <label class="field-label">Токен</label>
                    <input v-model="recovery.token" class="field" required />
                    <label class="field-label">Новый пароль</label>
                    <input v-model="recovery.password" class="field" type="password" minlength="8" required />
                    <label class="field-label">Повторите пароль</label>
                    <input v-model="recovery.password_confirmation" class="field" type="password" minlength="8" required />
                </template>
                <button class="btn btn-ghost" type="submit">
                    {{ issuedToken ? 'Сменить пароль' : 'Получить токен' }}
                </button>
            </form>
        </div>
    </section>
</template>
