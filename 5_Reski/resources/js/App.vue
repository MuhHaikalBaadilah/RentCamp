<script setup>
import { computed, onMounted, onUnmounted, reactive, ref } from 'vue';
import {
    api,
    ApiError,
    clearStoredSession,
    getStoredSession,
    saveStoredSession,
    setUnauthorizedHandler,
} from './api.js';
import { addDaysIso, diffDays, formatRupiah, todayIso } from './utils.js';
import AppNavbar from './components/AppNavbar.vue';
import AppSidebar from './components/AppSidebar.vue';
import AppFooter from './components/AppFooter.vue';
import BaseModal from './components/BaseModal.vue';
import AuthView from './views/AuthView.vue';
import DashboardView from './views/DashboardView.vue';
import CatalogView from './views/CatalogView.vue';
import RentalsView from './views/RentalsView.vue';
import RentersView from './views/RentersView.vue';

const stored = getStoredSession();
const user = ref(stored.user);
const authError = ref('');
const activeRoute = ref('catalog');
const mobileMenuOpen = ref(false);

const catalogRef = ref(null);
const rentalsRef = ref(null);

const toast = ref(null);
let toastTimer = null;

const cart = ref([]);
const cartModalOpen = ref(false);
const rentersList = ref([]);
const cartForm = reactive({
    renter_id: '',
    rental_date: todayIso(),
    due_date: addDaysIso(todayIso(), 2),
    loading: false,
    error: '',
    fieldErrors: null,
});

const isStaff = computed(() => user.value?.role === 'admin' || user.value?.role === 'petugas');
const cartCount = computed(() => cart.value.reduce((sum, line) => sum + line.qty, 0));
const rentalDays = computed(() => diffDays(cartForm.rental_date, cartForm.due_date));
const cartTotalEstimate = computed(() =>
    cart.value.reduce((sum, line) => sum + line.qty * line.daily_rate * rentalDays.value, 0)
);

const navItems = computed(() =>
    isStaff.value
        ? [
              { id: 'dashboard', label: 'Ringkasan' },
              { id: 'catalog', label: 'Katalog Alat' },
              { id: 'rentals', label: 'Penyewaan' },
              { id: 'renters', label: 'Penyewa' },
          ]
        : [
              { id: 'catalog', label: 'Katalog Alat' },
              { id: 'rentals', label: 'Penyewaan Saya' },
          ]
);

function showToast(message, type = 'success') {
    if (toastTimer) clearTimeout(toastTimer);
    toast.value = { message, type };
    toastTimer = setTimeout(() => {
        toast.value = null;
    }, 4000);
}

function defaultRoute() {
    return isStaff.value ? 'dashboard' : 'catalog';
}

function parseRoute() {
    const raw = window.location.hash.replace(/^#\/?/, '').trim();
    const allowed = navItems.value.map((n) => n.id);
    return allowed.includes(raw) ? raw : defaultRoute();
}

function navigate(route) {
    mobileMenuOpen.value = false;
    activeRoute.value = route;
    window.location.hash = `#/${route}`;
}

function onAuthenticated(data) {
    saveStoredSession(data.token, data.user);
    user.value = data.user;
    authError.value = '';
    navigate(defaultRoute());
    showToast(`Selamat datang, ${data.user.name}.`);
}

async function logout() {
    try {
        await api.auth.logout();
    } catch {
        // Abaikan jika token sudah tidak aktif
    }
    clearStoredSession();
    user.value = null;
    cart.value = [];
    cartModalOpen.value = false;
    window.location.hash = '';
}

function addToCart(item) {
    const existing = cart.value.find((c) => c.item_id === item.id);
    if (existing) {
        if (existing.qty < item.available_stock) existing.qty += 1;
    } else {
        cart.value.push({
            item_id: item.id,
            name: item.name,
            daily_rate: item.daily_rate,
            max_stock: item.available_stock,
            qty: 1,
        });
    }
    showToast(`${item.name} ditambahkan ke keranjang.`);
}

function incCart(itemId) {
    const line = cart.value.find((c) => c.item_id === itemId);
    if (line && line.qty < line.max_stock) line.qty += 1;
}

function decCart(itemId) {
    const idx = cart.value.findIndex((c) => c.item_id === itemId);
    if (idx === -1) return;
    if (cart.value[idx].qty > 1) cart.value[idx].qty -= 1;
    else cart.value.splice(idx, 1);
}

function removeFromCart(itemId) {
    cart.value = cart.value.filter((c) => c.item_id !== itemId);
}

async function openCart() {
    cartForm.error = '';
    cartForm.fieldErrors = null;
    if (isStaff.value) {
        try {
            const res = await api.renters.list(1);
            rentersList.value = res?.data || [];
        } catch {
            rentersList.value = [];
        }
    }
    cartModalOpen.value = true;
}

async function submitRental() {
    cartForm.loading = true;
    cartForm.error = '';
    cartForm.fieldErrors = null;
    try {
        const payload = {
            ...(isStaff.value ? { renter_id: Number(cartForm.renter_id) } : {}),
            rental_date: cartForm.rental_date,
            due_date: cartForm.due_date,
            items: cart.value.map((c) => ({ item_id: c.item_id, qty: c.qty })),
        };
        await api.rentals.create(payload);
        cart.value = [];
        cartModalOpen.value = false;
        showToast('Transaksi penyewaan berhasil dibuat.');
        navigate('rentals');
        rentalsRef.value?.reload(1);
        catalogRef.value?.reload();
    } catch (err) {
        cartForm.error = err.message;
        cartForm.fieldErrors = err instanceof ApiError ? err.errors : null;
    } finally {
        cartForm.loading = false;
    }
}

function onHashChange() {
    if (!user.value) return;
    mobileMenuOpen.value = false;
    activeRoute.value = parseRoute();
}

setUnauthorizedHandler(() => {
    clearStoredSession();
    user.value = null;
    cartModalOpen.value = false;
    authError.value = 'Sesi Anda telah berakhir. Silakan masuk kembali.';
});

onMounted(() => {
    window.addEventListener('hashchange', onHashChange);
    if (user.value) {
        activeRoute.value = parseRoute();
        if (!window.location.hash) window.location.hash = `#/${activeRoute.value}`;
    }
});

onUnmounted(() => {
    window.removeEventListener('hashchange', onHashChange);
});
</script>

<template>
    <AuthView v-if="!user" :initial-error="authError" @authenticated="onAuthenticated" />

    <div v-else class="min-h-screen flex flex-col">
        <AppNavbar
            :user="user"
            :nav-items="navItems"
            :active-route="activeRoute"
            :cart-count="cartCount"
            :mobile-menu-open="mobileMenuOpen"
            @navigate="navigate"
            @open-cart="openCart"
            @logout="logout"
            @toggle-mobile="mobileMenuOpen = !mobileMenuOpen"
        />

        <div class="flex-1 max-w-7xl w-full mx-auto px-4 sm:px-6 py-6">
            <div class="grid grid-cols-1 md:grid-cols-[220px_minmax(0,1fr)] gap-6">
                <AppSidebar :nav-items="navItems" :active-route="activeRoute" @navigate="navigate" />

                <main class="min-w-0">
                    <DashboardView v-if="activeRoute === 'dashboard'" @navigate="navigate" />
                    <CatalogView
                        v-else-if="activeRoute === 'catalog'"
                        ref="catalogRef"
                        :user="user"
                        :cart="cart"
                        @cart-add="addToCart"
                        @cart-inc="incCart"
                        @cart-dec="decCart"
                        @open-cart="openCart"
                        @toast="showToast"
                    />
                    <RentalsView
                        v-else-if="activeRoute === 'rentals'"
                        ref="rentalsRef"
                        :user="user"
                        :cart-count="cartCount"
                        @open-cart="openCart"
                        @navigate="navigate"
                        @toast="showToast"
                    />
                    <RentersView v-else-if="activeRoute === 'renters'" @toast="showToast" />
                </main>
            </div>
        </div>

        <AppFooter />

        <BaseModal :open="cartModalOpen" title="Keranjang Penyewaan" max-width="max-w-xl" @close="cartModalOpen = false">
            <div v-if="cart.length === 0" class="text-center py-4 space-y-4">
                <p class="text-sm text-[#4A554E]">Keranjang sewa Anda masih kosong. Pilih barang dari katalog terlebih dahulu.</p>
                <button
                    type="button"
                    class="min-h-[44px] px-4 py-2 bg-[#1F4D36] text-white text-sm font-semibold rounded-md hover:bg-[#173B29]"
                    @click="cartModalOpen = false; navigate('catalog')"
                >
                    Pilih Alat di Katalog
                </button>
            </div>

            <form v-else class="space-y-4" @submit.prevent="submitRental">
                <div v-if="cartForm.error" class="p-3 rounded-md bg-[#F5E8E8] border border-[#DFB9B9] text-sm text-[#8B2626]" role="alert">
                    {{ cartForm.error }}
                </div>

                <div v-if="isStaff">
                    <label for="rental-renter-id" class="block text-sm font-medium text-[#1B241E] mb-1">Penyewa</label>
                    <select id="rental-renter-id" v-model="cartForm.renter_id" required class="w-full min-h-[44px] px-3 py-2 text-sm bg-white border border-[#B9B3A7] rounded-md">
                        <option value="">Pilih penyewa...</option>
                        <option v-for="renter in rentersList" :key="renter.id" :value="renter.id">
                            {{ renter.renter_code }} - {{ renter.name }}
                        </option>
                    </select>
                    <p v-if="cartForm.fieldErrors?.renter_id" class="mt-1 text-xs text-[#8B2626]">
                        {{ cartForm.fieldErrors.renter_id[0] }}
                    </p>
                </div>
                <div v-else class="p-3 bg-[#F6F4EF] border border-[#D6D1C7] rounded-md text-xs text-[#4A554E]">
                    Penyewaan akan dicatat atas nama akun Anda (<strong class="text-[#1B241E]">{{ user.name }}</strong>).
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label for="rental-date" class="block text-sm font-medium text-[#1B241E] mb-1">Tanggal Sewa</label>
                        <input id="rental-date" v-model="cartForm.rental_date" type="date" required class="w-full min-h-[44px] px-3 py-2 text-sm bg-white border border-[#B9B3A7] rounded-md" />
                    </div>
                    <div>
                        <label for="due-date" class="block text-sm font-medium text-[#1B241E] mb-1">Tanggal Kembali</label>
                        <input id="due-date" v-model="cartForm.due_date" type="date" required :min="cartForm.rental_date" class="w-full min-h-[44px] px-3 py-2 text-sm bg-white border border-[#B9B3A7] rounded-md" />
                    </div>
                </div>

                <div class="border border-[#D6D1C7] rounded-lg divide-y divide-[#E7E3DA]">
                    <div v-for="line in cart" :key="line.item_id" class="p-3 flex items-center justify-between gap-3">
                        <div class="min-w-0">
                            <p class="text-sm font-medium text-[#1B241E] truncate">{{ line.name }}</p>
                            <p class="text-xs text-[#4A554E] tabular-nums">
                                {{ formatRupiah(line.daily_rate) }}/hari &times; {{ line.qty }} unit &times; {{ rentalDays }} hari
                            </p>
                        </div>
                        <div class="flex items-center gap-2 shrink-0">
                            <span class="text-sm font-semibold tabular-nums text-[#1B241E]">
                                {{ formatRupiah(line.qty * line.daily_rate * rentalDays) }}
                            </span>
                            <button
                                type="button"
                                :aria-label="`Hapus ${line.name}`"
                                class="min-w-[38px] min-h-[38px] px-2 text-xs text-[#8B2626] border border-[#DFB9B9] rounded hover:bg-[#FAF2F2]"
                                @click="removeFromCart(line.item_id)"
                            >
                                Hapus
                            </button>
                        </div>
                    </div>
                </div>

                <div class="p-3 bg-[#F6F4EF] border border-[#D6D1C7] rounded-md flex items-center justify-between">
                    <span class="text-sm font-medium text-[#4A554E]">Estimasi Total ({{ rentalDays }} hari)</span>
                    <span class="text-lg font-bold tabular-nums text-[#1F4D36]">{{ formatRupiah(cartTotalEstimate) }}</span>
                </div>

                <div class="flex justify-end gap-2">
                    <button type="button" class="min-h-[44px] px-4 py-2 text-sm font-medium border border-[#D6D1C7] rounded-md bg-white text-[#1B241E]" @click="cartModalOpen = false">
                        Batal
                    </button>
                    <button type="submit" :disabled="cartForm.loading" class="min-h-[44px] px-4 py-2 text-sm font-semibold rounded-md bg-[#1F4D36] text-white hover:bg-[#173B29] disabled:opacity-50">
                        {{ cartForm.loading ? 'Memproses...' : 'Konfirmasi Penyewaan' }}
                    </button>
                </div>
            </form>
        </BaseModal>
    </div>

    <div
        v-if="toast"
        class="fixed bottom-4 right-4 z-50 max-w-sm w-[calc(100%-2rem)] border rounded-lg px-4 py-3 shadow-md flex items-start justify-between gap-3"
        :class="toast.type === 'error' ? 'bg-[#8B2626] text-white border-[#6E1E1E]' : 'bg-[#1F4D36] text-white border-[#153625]'"
        role="status"
        aria-live="polite"
    >
        <p class="text-sm font-medium">{{ toast.message }}</p>
        <button type="button" aria-label="Tutup notifikasi" class="text-white/85 hover:text-white text-base leading-none px-1" @click="toast = null">
            &times;
        </button>
    </div>
</template>
