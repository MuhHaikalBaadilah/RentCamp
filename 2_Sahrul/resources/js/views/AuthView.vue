<script setup>
import { reactive, ref } from 'vue';
import { api, ApiError } from '../api.js';

defineProps({
    initialError: { type: String, default: '' },
});

const emit = defineEmits(['authenticated']);

const mode = ref('login');
const loading = ref(false);
const error = ref('');
const fieldErrors = ref(null);

const loginForm = reactive({
    email: '',
    password: '',
});

const registerForm = reactive({
    name: '',
    email: '',
    password: '',
    password_confirmation: '',
    phone: '',
    address: '',
});

function switchMode(next) {
    mode.value = next;
    error.value = '';
    fieldErrors.value = null;
}

function fillDemo(email) {
    loginForm.email = email;
    loginForm.password = 'password';
    error.value = '';
}

async function submitLogin() {
    loading.value = true;
    error.value = '';
    fieldErrors.value = null;
    try {
        const res = await api.auth.login(loginForm);
        emit('authenticated', res.data);
    } catch (err) {
        error.value = err.message;
        fieldErrors.value = err instanceof ApiError ? err.errors : null;
    } finally {
        loading.value = false;
    }
}

async function submitRegister() {
    loading.value = true;
    error.value = '';
    fieldErrors.value = null;
    try {
        const res = await api.auth.register(registerForm);
        emit('authenticated', res.data);
    } catch (err) {
        error.value = err.message;
        fieldErrors.value = err instanceof ApiError ? err.errors : null;
    } finally {
        loading.value = false;
    }
}
</script>

<template>
    <div class="min-h-screen flex flex-col justify-center py-8 px-4 sm:px-6">
        <div class="max-w-md w-full mx-auto">
            <div class="mb-6">
                <p class="text-xs font-semibold uppercase tracking-wider text-[#1F4D36] mb-1">RentCamp</p>
                <h1 class="text-2xl font-bold text-[#1B241E]">Sistem Penyewaan Alat Camping</h1>
                <p class="text-sm text-[#4A554E] mt-1">
                    Masuk untuk melihat katalog perlengkapan, mencatat penyewaan, atau memantau pengembalian.
                </p>
            </div>

            <div class="bg-white border border-[#D6D1C7] rounded-lg overflow-hidden">
                <div class="grid grid-cols-2 border-b border-[#D6D1C7]" role="tablist" aria-label="Mode autentikasi">
                    <button
                        type="button"
                        role="tab"
                        :aria-selected="mode === 'login'"
                        class="min-h-[44px] py-3 text-sm font-semibold transition-colors"
                        :class="mode === 'login' ? 'bg-[#1F4D36] text-white' : 'bg-[#F6F4EF] text-[#4A554E] hover:text-[#1B241E]'"
                        @click="switchMode('login')"
                    >
                        Masuk
                    </button>
                    <button
                        type="button"
                        role="tab"
                        :aria-selected="mode === 'register'"
                        class="min-h-[44px] py-3 text-sm font-semibold transition-colors"
                        :class="mode === 'register' ? 'bg-[#1F4D36] text-white' : 'bg-[#F6F4EF] text-[#4A554E] hover:text-[#1B241E]'"
                        @click="switchMode('register')"
                    >
                        Daftar Customer
                    </button>
                </div>

                <div class="p-6">
                    <div
                        v-if="error || initialError"
                        class="mb-4 p-3 rounded-md bg-[#F5E8E8] border border-[#DFB9B9] text-sm text-[#8B2626]"
                        role="alert"
                    >
                        {{ error || initialError }}
                    </div>

                    <form v-if="mode === 'login'" class="space-y-4" @submit.prevent="submitLogin">
                        <div>
                            <label for="login-email" class="block text-sm font-medium text-[#1B241E] mb-1">Email</label>
                            <input
                                id="login-email"
                                v-model="loginForm.email"
                                type="email"
                                required
                                autocomplete="email"
                                placeholder="nama@email.com"
                                class="w-full min-h-[44px] px-3 py-2 text-sm bg-white border border-[#B9B3A7] rounded-md text-[#1B241E]"
                            />
                            <p v-if="fieldErrors?.email" class="mt-1 text-xs text-[#8B2626]">{{ fieldErrors.email[0] }}</p>
                        </div>
                        <div>
                            <label for="login-password" class="block text-sm font-medium text-[#1B241E] mb-1">Password</label>
                            <input
                                id="login-password"
                                v-model="loginForm.password"
                                type="password"
                                required
                                autocomplete="current-password"
                                placeholder="Minimal 8 karakter"
                                class="w-full min-h-[44px] px-3 py-2 text-sm bg-white border border-[#B9B3A7] rounded-md text-[#1B241E]"
                            />
                            <p v-if="fieldErrors?.password" class="mt-1 text-xs text-[#8B2626]">{{ fieldErrors.password[0] }}</p>
                        </div>
                        <button
                            type="submit"
                            :disabled="loading"
                            class="w-full min-h-[44px] px-4 py-2.5 bg-[#1F4D36] text-white text-sm font-semibold rounded-md hover:bg-[#173B29] disabled:opacity-50"
                        >
                            {{ loading ? 'Memproses...' : 'Masuk ke RentCamp' }}
                        </button>
                    </form>

                    <form v-else class="space-y-3.5" @submit.prevent="submitRegister">
                        <div>
                            <label for="reg-name" class="block text-sm font-medium text-[#1B241E] mb-1">Nama Lengkap</label>
                            <input
                                id="reg-name"
                                v-model="registerForm.name"
                                type="text"
                                required
                                class="w-full min-h-[44px] px-3 py-2 text-sm bg-white border border-[#B9B3A7] rounded-md"
                            />
                            <p v-if="fieldErrors?.name" class="mt-1 text-xs text-[#8B2626]">{{ fieldErrors.name[0] }}</p>
                        </div>
                        <div>
                            <label for="reg-email" class="block text-sm font-medium text-[#1B241E] mb-1">Email</label>
                            <input
                                id="reg-email"
                                v-model="registerForm.email"
                                type="email"
                                required
                                class="w-full min-h-[44px] px-3 py-2 text-sm bg-white border border-[#B9B3A7] rounded-md"
                            />
                            <p v-if="fieldErrors?.email" class="mt-1 text-xs text-[#8B2626]">{{ fieldErrors.email[0] }}</p>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label for="reg-password" class="block text-sm font-medium text-[#1B241E] mb-1">Password</label>
                                <input
                                    id="reg-password"
                                    v-model="registerForm.password"
                                    type="password"
                                    required
                                    minlength="8"
                                    class="w-full min-h-[44px] px-3 py-2 text-sm bg-white border border-[#B9B3A7] rounded-md"
                                />
                                <p v-if="fieldErrors?.password" class="mt-1 text-xs text-[#8B2626]">{{ fieldErrors.password[0] }}</p>
                            </div>
                            <div>
                                <label for="reg-password-confirm" class="block text-sm font-medium text-[#1B241E] mb-1">Konfirmasi</label>
                                <input
                                    id="reg-password-confirm"
                                    v-model="registerForm.password_confirmation"
                                    type="password"
                                    required
                                    minlength="8"
                                    class="w-full min-h-[44px] px-3 py-2 text-sm bg-white border border-[#B9B3A7] rounded-md"
                                />
                            </div>
                        </div>
                        <div>
                            <label for="reg-phone" class="block text-sm font-medium text-[#1B241E] mb-1">No. Telepon (Opsional)</label>
                            <input
                                id="reg-phone"
                                v-model="registerForm.phone"
                                type="tel"
                                placeholder="0812..."
                                class="w-full min-h-[44px] px-3 py-2 text-sm bg-white border border-[#B9B3A7] rounded-md"
                            />
                        </div>
                        <div>
                            <label for="reg-address" class="block text-sm font-medium text-[#1B241E] mb-1">Alamat (Opsional)</label>
                            <textarea
                                id="reg-address"
                                v-model="registerForm.address"
                                rows="2"
                                class="w-full px-3 py-2 text-sm bg-white border border-[#B9B3A7] rounded-md"
                            ></textarea>
                        </div>
                        <button
                            type="submit"
                            :disabled="loading"
                            class="w-full min-h-[44px] px-4 py-2.5 bg-[#1F4D36] text-white text-sm font-semibold rounded-md hover:bg-[#173B29] disabled:opacity-50"
                        >
                            {{ loading ? 'Mendaftar...' : 'Buat Akun Customer' }}
                        </button>
                    </form>
                </div>
            </div>

            <div v-if="mode === 'login'" class="mt-4 p-4 bg-white border border-[#D6D1C7] rounded-lg">
                <p class="text-xs font-semibold text-[#1B241E] mb-2">
                    Akun Uji Seeder (Password: <code class="font-mono bg-[#F6F4EF] px-1 py-0.5 rounded">password</code>)
                </p>
                <div class="grid grid-cols-3 gap-2">
                    <button
                        type="button"
                        class="min-h-[44px] px-2 py-2 text-xs font-medium border border-[#D6D1C7] rounded-md bg-[#F6F4EF] text-[#1B241E] hover:bg-[#EAE6DC]"
                        @click="fillDemo('admin@rentcamp.test')"
                    >
                        Admin
                    </button>
                    <button
                        type="button"
                        class="min-h-[44px] px-2 py-2 text-xs font-medium border border-[#D6D1C7] rounded-md bg-[#F6F4EF] text-[#1B241E] hover:bg-[#EAE6DC]"
                        @click="fillDemo('petugas@rentcamp.test')"
                    >
                        Petugas
                    </button>
                    <button
                        type="button"
                        class="min-h-[44px] px-2 py-2 text-xs font-medium border border-[#D6D1C7] rounded-md bg-[#F6F4EF] text-[#1B241E] hover:bg-[#EAE6DC]"
                        @click="fillDemo('customer@rentcamp.test')"
                    >
                        Customer
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>
