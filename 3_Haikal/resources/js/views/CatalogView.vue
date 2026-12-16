<script setup>
import { computed, onMounted, reactive, ref } from 'vue';
import { api, ApiError } from '../api.js';
import { formatRupiah } from '../utils.js';
import BaseModal from '../components/BaseModal.vue';
import PaginationBar from '../components/PaginationBar.vue';
import StateFeedback from '../components/StateFeedback.vue';
import StatusBadge from '../components/StatusBadge.vue';

const props = defineProps({
    user: { type: Object, required: true },
    cart: { type: Array, required: true },
});

const emit = defineEmits(['cart-add', 'cart-inc', 'cart-dec', 'open-cart', 'toast']);

const isAdmin = computed(() => props.user?.role === 'admin');
const cartCount = computed(() => props.cart.reduce((sum, line) => sum + line.qty, 0));

const loading = ref(false);
const error = ref('');
const items = ref([]);
const meta = ref(null);
const categories = ref([]);
const page = ref(1);
const search = ref('');
const selectedCategoryId = ref('');

const itemModalOpen = ref(false);
const itemFormLoading = ref(false);
const itemFormError = ref('');
const itemFieldErrors = ref(null);
const itemForm = reactive({
    id: null,
    category_id: '',
    code: '',
    name: '',
    daily_rate: '',
    total_stock: 1,
    available_stock: 1,
    condition_status: 'baik',
});

const categoriesModalOpen = ref(false);
const catFormLoading = ref(false);
const catFormError = ref('');
const catFieldErrors = ref(null);
const catForm = reactive({
    id: null,
    name: '',
    description: '',
});

const filteredItems = computed(() => {
    const q = search.value.trim().toLowerCase();
    return items.value.filter((item) => {
        const matchCat = !selectedCategoryId.value || String(item.category?.id) === String(selectedCategoryId.value);
        const matchQ = !q || item.name.toLowerCase().includes(q) || item.code.toLowerCase().includes(q);
        return matchCat && matchQ;
    });
});

function conditionInfo(cond) {
    if (cond === 'rusak') return { label: 'Rusak', variant: 'danger' };
    if (cond === 'perlu_perawatan') return { label: 'Perlu Perawatan', variant: 'warning' };
    return { label: 'Layak Sewa', variant: 'success' };
}

function cartItem(itemId) {
    return props.cart.find((c) => c.item_id === itemId);
}

async function loadCatalog(targetPage = page.value) {
    loading.value = true;
    error.value = '';
    page.value = targetPage;
    try {
        const [itemsRes, catsRes] = await Promise.all([api.items.list(targetPage), api.categories.list()]);
        items.value = itemsRes?.data || [];
        meta.value = itemsRes?.meta || null;
        categories.value = catsRes?.data || [];
    } catch (err) {
        error.value = err.message;
    } finally {
        loading.value = false;
    }
}

function openItemModal(item = null) {
    itemFormError.value = '';
    itemFieldErrors.value = null;
    if (item) {
        itemForm.id = item.id;
        itemForm.category_id = item.category?.id || '';
        itemForm.code = item.code;
        itemForm.name = item.name;
        itemForm.daily_rate = item.daily_rate;
        itemForm.total_stock = item.total_stock;
        itemForm.available_stock = item.available_stock;
        itemForm.condition_status = item.condition_status || 'baik';
    } else {
        itemForm.id = null;
        itemForm.category_id = categories.value[0]?.id || '';
        itemForm.code = '';
        itemForm.name = '';
        itemForm.daily_rate = '';
        itemForm.total_stock = 1;
        itemForm.available_stock = 1;
        itemForm.condition_status = 'baik';
    }
    itemModalOpen.value = true;
}

async function saveItem() {
    itemFormLoading.value = true;
    itemFormError.value = '';
    itemFieldErrors.value = null;
    try {
        const payload = {
            category_id: Number(itemForm.category_id),
            code: itemForm.code,
            name: itemForm.name,
            daily_rate: Number(itemForm.daily_rate),
            total_stock: Number(itemForm.total_stock),
            available_stock: Number(itemForm.available_stock),
            condition_status: itemForm.condition_status,
        };
        if (itemForm.id) {
            await api.items.update(itemForm.id, payload);
            emit('toast', 'Barang berhasil diperbarui.', 'success');
        } else {
            await api.items.create(payload);
            emit('toast', 'Barang baru berhasil ditambahkan.', 'success');
        }
        itemModalOpen.value = false;
        await loadCatalog(page.value);
    } catch (err) {
        itemFormError.value = err.message;
        itemFieldErrors.value = err instanceof ApiError ? err.errors : null;
    } finally {
        itemFormLoading.value = false;
    }
}

async function deleteItem(item) {
    if (!window.confirm(`Hapus barang "${item.name}" dari katalog?`)) return;
    try {
        await api.items.delete(item.id);
        emit('toast', 'Barang berhasil dihapus.', 'success');
        await loadCatalog(page.value);
    } catch (err) {
        emit('toast', err.message, 'error');
    }
}

function openCategoriesModal() {
    catForm.id = null;
    catForm.name = '';
    catForm.description = '';
    catFormError.value = '';
    catFieldErrors.value = null;
    categoriesModalOpen.value = true;
}

function editCategory(cat) {
    catForm.id = cat.id;
    catForm.name = cat.name;
    catForm.description = cat.description || '';
    catFormError.value = '';
    catFieldErrors.value = null;
}

async function saveCategory() {
    catFormLoading.value = true;
    catFormError.value = '';
    catFieldErrors.value = null;
    try {
        const payload = { name: catForm.name, description: catForm.description || null };
        if (catForm.id) {
            await api.categories.update(catForm.id, payload);
            emit('toast', 'Kategori diperbarui.', 'success');
        } else {
            await api.categories.create(payload);
            emit('toast', 'Kategori ditambahkan.', 'success');
        }
        catForm.id = null;
        catForm.name = '';
        catForm.description = '';
        await loadCatalog(page.value);
    } catch (err) {
        catFormError.value = err.message;
        catFieldErrors.value = err instanceof ApiError ? err.errors : null;
    } finally {
        catFormLoading.value = false;
    }
}

async function deleteCategory(cat) {
    if (!window.confirm(`Hapus kategori "${cat.name}"?`)) return;
    catFormError.value = '';
    try {
        await api.categories.delete(cat.id);
        emit('toast', 'Kategori dihapus.', 'success');
        await loadCatalog(page.value);
    } catch (err) {
        catFormError.value = err.message;
    }
}

function resetFilters() {
    search.value = '';
    selectedCategoryId.value = '';
}

onMounted(() => loadCatalog(1));
defineExpose({ reload: () => loadCatalog(page.value) });
</script>

<template>
    <div class="space-y-5">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3">
            <div>
                <h1 class="text-xl font-bold text-[#1B241E]">Katalog Peralatan Camping</h1>
                <p class="text-sm text-[#4A554E]">Pilih perlengkapan yang tersedia dan tambahkan ke keranjang penyewaan.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <button
                    v-if="cartCount > 0"
                    type="button"
                    class="min-h-[44px] px-4 py-2 bg-[#C2591B] text-white text-sm font-semibold rounded-md hover:bg-[#9E4411]"
                    @click="emit('open-cart')"
                >
                    Keranjang Sewa ({{ cartCount }})
                </button>
                <template v-if="isAdmin">
                    <button
                        type="button"
                        class="min-h-[44px] px-4 py-2 bg-white border border-[#D6D1C7] text-[#1B241E] text-sm font-medium rounded-md hover:bg-[#EFECE5]"
                        @click="openCategoriesModal"
                    >
                        Kelola Kategori ({{ categories.length }})
                    </button>
                    <button
                        type="button"
                        class="min-h-[44px] px-4 py-2 bg-[#1F4D36] text-white text-sm font-semibold rounded-md hover:bg-[#173B29]"
                        @click="openItemModal()"
                    >
                        + Tambah Barang
                    </button>
                </template>
            </div>
        </div>

        <div class="bg-white border border-[#D6D1C7] rounded-lg p-4">
            <div class="flex flex-col sm:flex-row gap-3">
                <div class="flex-1">
                    <label for="catalog-search" class="block text-xs font-medium text-[#4A554E] mb-1">Cari Alat</label>
                    <input
                        id="catalog-search"
                        v-model="search"
                        type="search"
                        placeholder="Nama atau kode alat di halaman ini..."
                        class="w-full min-h-[44px] px-3 py-2 text-sm bg-white border border-[#B9B3A7] rounded-md text-[#1B241E]"
                    />
                </div>
                <div class="sm:w-64">
                    <label for="catalog-category" class="block text-xs font-medium text-[#4A554E] mb-1">Kategori</label>
                    <select
                        id="catalog-category"
                        v-model="selectedCategoryId"
                        class="w-full min-h-[44px] px-3 py-2 text-sm bg-white border border-[#B9B3A7] rounded-md text-[#1B241E]"
                    >
                        <option value="">Semua Kategori</option>
                        <option v-for="c in categories" :key="c.id" :value="c.id">{{ c.name }}</option>
                    </select>
                </div>
                <div class="flex items-end">
                    <button
                        type="button"
                        class="min-h-[44px] px-4 py-2 text-sm font-medium border border-[#D6D1C7] rounded-md bg-white text-[#1B241E] hover:bg-[#EFECE5]"
                        @click="resetFilters"
                    >
                        Reset
                    </button>
                </div>
            </div>
        </div>

        <StateFeedback
            v-if="loading || error || filteredItems.length === 0"
            :loading="loading"
            loading-text="Memuat katalog peralatan..."
            :error="error"
            :empty="!loading && !error && filteredItems.length === 0"
            empty-title="Barang tidak ditemukan"
            :empty-desc="items.length === 0 ? 'Belum ada barang di katalog.' : 'Tidak ada barang yang cocok dengan pencarian atau filter pada halaman ini.'"
            @retry="loadCatalog(page)"
        >
            <template #empty-action>
                <button
                    v-if="isAdmin && items.length === 0"
                    type="button"
                    class="min-h-[44px] px-4 py-2 bg-[#1F4D36] text-white text-sm font-semibold rounded-md hover:bg-[#173B29]"
                    @click="openItemModal()"
                >
                    + Tambah Barang Pertama
                </button>
            </template>
        </StateFeedback>

        <template v-else>
            <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-4">
                <article
                    v-for="item in filteredItems"
                    :key="item.id"
                    class="bg-white border border-[#D6D1C7] rounded-lg p-4 flex flex-col justify-between gap-4"
                >
                    <div class="space-y-2.5">
                        <div class="flex items-start justify-between gap-2">
                            <span class="font-mono text-xs text-[#4A554E] bg-[#F6F4EF] px-2 py-0.5 rounded">{{ item.code }}</span>
                            <StatusBadge
                                v-if="item.condition_status && item.condition_status !== 'baik'"
                                :label="conditionInfo(item.condition_status).label"
                                :variant="conditionInfo(item.condition_status).variant"
                            />
                        </div>
                        <div>
                            <h2 class="text-base font-semibold text-[#1B241E] leading-snug">{{ item.name }}</h2>
                            <p class="text-xs text-[#4A554E] mt-0.5">{{ item.category?.name || 'Tanpa Kategori' }}</p>
                        </div>
                        <div class="pt-2 border-t border-[#EFECE5] flex items-baseline justify-between gap-2">
                            <div>
                                <span class="text-lg font-bold text-[#1F4D36] tabular-nums">{{ formatRupiah(item.daily_rate) }}</span>
                                <span class="text-xs text-[#4A554E]">/ hari</span>
                            </div>
                            <p class="text-xs text-[#4A554E] tabular-nums">
                                Stok: <strong class="text-[#1B241E]">{{ item.available_stock }}</strong> / {{ item.total_stock }}
                            </p>
                        </div>
                    </div>

                    <div class="space-y-2">
                        <template v-if="item.condition_status !== 'rusak' && Number(item.available_stock) > 0">
                            <div
                                v-if="cartItem(item.id)"
                                class="flex items-center justify-between gap-2 bg-[#F6F4EF] border border-[#D6D1C7] rounded-md p-1.5"
                            >
                                <button
                                    type="button"
                                    :aria-label="`Kurangi jumlah ${item.name}`"
                                    class="min-w-[44px] min-h-[44px] bg-white border border-[#D6D1C7] rounded text-base font-semibold text-[#1B241E] hover:bg-[#EFECE5]"
                                    @click="emit('cart-dec', item.id)"
                                >
                                    -
                                </button>
                                <span class="text-sm font-semibold tabular-nums text-[#1B241E]">
                                    {{ cartItem(item.id).qty }} di keranjang
                                </span>
                                <button
                                    type="button"
                                    :disabled="cartItem(item.id).qty >= item.available_stock"
                                    :aria-label="`Tambah jumlah ${item.name}`"
                                    class="min-w-[44px] min-h-[44px] bg-white border border-[#D6D1C7] rounded text-base font-semibold text-[#1B241E] hover:bg-[#EFECE5] disabled:opacity-45"
                                    @click="emit('cart-inc', item.id)"
                                >
                                    +
                                </button>
                            </div>
                            <button
                                v-else
                                type="button"
                                class="w-full min-h-[44px] px-4 py-2 bg-[#1F4D36] text-white text-sm font-medium rounded-md hover:bg-[#173B29]"
                                @click="emit('cart-add', item)"
                            >
                                Tambah ke Keranjang Sewa
                            </button>
                        </template>
                        <button
                            v-else
                            type="button"
                            disabled
                            class="w-full min-h-[44px] px-4 py-2 bg-[#EFECE5] text-[#4A554E] text-sm font-medium rounded-md"
                        >
                            {{ item.condition_status === 'rusak' ? 'Barang Sedang Rusak' : 'Stok Habis' }}
                        </button>

                        <div v-if="isAdmin" class="grid grid-cols-2 gap-2 pt-1">
                            <button
                                type="button"
                                class="min-h-[44px] px-3 py-2 text-xs font-medium border border-[#D6D1C7] rounded-md bg-white text-[#1B241E] hover:bg-[#EFECE5]"
                                @click="openItemModal(item)"
                            >
                                Edit
                            </button>
                            <button
                                type="button"
                                class="min-h-[44px] px-3 py-2 text-xs font-medium border border-[#DFB9B9] rounded-md bg-white text-[#8B2626] hover:bg-[#FAF2F2]"
                                @click="deleteItem(item)"
                            >
                                Hapus
                            </button>
                        </div>
                    </div>
                </article>
            </div>

            <PaginationBar :meta="meta" @change="loadCatalog" />
        </template>

        <BaseModal :open="itemModalOpen" :title="itemForm.id ? 'Edit Barang' : 'Tambah Barang Baru'" @close="itemModalOpen = false">
            <form class="space-y-4" @submit.prevent="saveItem">
                <div v-if="itemFormError" class="p-3 rounded-md bg-[#F5E8E8] border border-[#DFB9B9] text-sm text-[#8B2626]" role="alert">
                    {{ itemFormError }}
                </div>

                <div>
                    <label for="item-category" class="block text-sm font-medium text-[#1B241E] mb-1">Kategori</label>
                    <select id="item-category" v-model="itemForm.category_id" required class="w-full min-h-[44px] px-3 py-2 text-sm bg-white border border-[#B9B3A7] rounded-md">
                        <option value="">Pilih kategori</option>
                        <option v-for="c in categories" :key="c.id" :value="c.id">{{ c.name }}</option>
                    </select>
                    <p v-if="itemFieldErrors?.category_id" class="mt-1 text-xs text-[#8B2626]">{{ itemFieldErrors.category_id[0] }}</p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label for="item-code" class="block text-sm font-medium text-[#1B241E] mb-1">Kode Barang</label>
                        <input id="item-code" v-model="itemForm.code" type="text" required maxlength="30" placeholder="CMP-021" class="w-full min-h-[44px] px-3 py-2 text-sm bg-white border border-[#B9B3A7] rounded-md" />
                        <p v-if="itemFieldErrors?.code" class="mt-1 text-xs text-[#8B2626]">{{ itemFieldErrors.code[0] }}</p>
                    </div>
                    <div>
                        <label for="item-rate" class="block text-sm font-medium text-[#1B241E] mb-1">Tarif / Hari (Rp)</label>
                        <input id="item-rate" v-model="itemForm.daily_rate" type="number" required min="1" class="w-full min-h-[44px] px-3 py-2 text-sm bg-white border border-[#B9B3A7] rounded-md" />
                        <p v-if="itemFieldErrors?.daily_rate" class="mt-1 text-xs text-[#8B2626]">{{ itemFieldErrors.daily_rate[0] }}</p>
                    </div>
                </div>

                <div>
                    <label for="item-name" class="block text-sm font-medium text-[#1B241E] mb-1">Nama Barang</label>
                    <input id="item-name" v-model="itemForm.name" type="text" required maxlength="150" class="w-full min-h-[44px] px-3 py-2 text-sm bg-white border border-[#B9B3A7] rounded-md" />
                    <p v-if="itemFieldErrors?.name" class="mt-1 text-xs text-[#8B2626]">{{ itemFieldErrors.name[0] }}</p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                        <label for="item-total" class="block text-sm font-medium text-[#1B241E] mb-1">Total Stok</label>
                        <input id="item-total" v-model="itemForm.total_stock" type="number" required min="0" class="w-full min-h-[44px] px-3 py-2 text-sm bg-white border border-[#B9B3A7] rounded-md" />
                        <p v-if="itemFieldErrors?.total_stock" class="mt-1 text-xs text-[#8B2626]">{{ itemFieldErrors.total_stock[0] }}</p>
                    </div>
                    <div>
                        <label for="item-avail" class="block text-sm font-medium text-[#1B241E] mb-1">Stok Tersedia</label>
                        <input id="item-avail" v-model="itemForm.available_stock" type="number" required min="0" class="w-full min-h-[44px] px-3 py-2 text-sm bg-white border border-[#B9B3A7] rounded-md" />
                        <p v-if="itemFieldErrors?.available_stock" class="mt-1 text-xs text-[#8B2626]">{{ itemFieldErrors.available_stock[0] }}</p>
                    </div>
                    <div>
                        <label for="item-cond" class="block text-sm font-medium text-[#1B241E] mb-1">Kondisi</label>
                        <select id="item-cond" v-model="itemForm.condition_status" class="w-full min-h-[44px] px-3 py-2 text-sm bg-white border border-[#B9B3A7] rounded-md">
                            <option value="baik">Baik</option>
                            <option value="perlu_perawatan">Perlu Perawatan</option>
                            <option value="rusak">Rusak</option>
                        </select>
                    </div>
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" class="min-h-[44px] px-4 py-2 text-sm font-medium border border-[#D6D1C7] rounded-md bg-white text-[#1B241E]" @click="itemModalOpen = false">
                        Batal
                    </button>
                    <button type="submit" :disabled="itemFormLoading" class="min-h-[44px] px-4 py-2 text-sm font-semibold rounded-md bg-[#1F4D36] text-white hover:bg-[#173B29] disabled:opacity-50">
                        {{ itemFormLoading ? 'Menyimpan...' : itemForm.id ? 'Simpan Perubahan' : 'Tambah Barang' }}
                    </button>
                </div>
            </form>
        </BaseModal>

        <BaseModal :open="categoriesModalOpen" title="Kelola Kategori Alat" @close="categoriesModalOpen = false">
            <div class="space-y-5">
                <div v-if="catFormError" class="p-3 rounded-md bg-[#F5E8E8] border border-[#DFB9B9] text-sm text-[#8B2626]" role="alert">
                    {{ catFormError }}
                </div>

                <form class="space-y-3 p-4 bg-[#F6F4EF] border border-[#D6D1C7] rounded-lg" @submit.prevent="saveCategory">
                    <p class="text-sm font-semibold text-[#1B241E]">{{ catForm.id ? 'Edit Kategori' : 'Tambah Kategori Baru' }}</p>
                    <div>
                        <label for="cat-name" class="block text-xs font-medium text-[#4A554E] mb-1">Nama Kategori</label>
                        <input id="cat-name" v-model="catForm.name" type="text" required maxlength="100" class="w-full min-h-[44px] px-3 py-2 text-sm bg-white border border-[#B9B3A7] rounded-md" />
                        <p v-if="catFieldErrors?.name" class="mt-1 text-xs text-[#8B2626]">{{ catFieldErrors.name[0] }}</p>
                    </div>
                    <div>
                        <label for="cat-desc" class="block text-xs font-medium text-[#4A554E] mb-1">Deskripsi (Opsional)</label>
                        <input id="cat-desc" v-model="catForm.description" type="text" class="w-full min-h-[44px] px-3 py-2 text-sm bg-white border border-[#B9B3A7] rounded-md" />
                    </div>
                    <div class="flex gap-2">
                        <button type="submit" :disabled="catFormLoading" class="min-h-[44px] px-4 py-2 text-sm font-semibold rounded-md bg-[#1F4D36] text-white hover:bg-[#173B29] disabled:opacity-50">
                            {{ catFormLoading ? 'Menyimpan...' : catForm.id ? 'Update Kategori' : 'Tambah Kategori' }}
                        </button>
                        <button v-if="catForm.id" type="button" class="min-h-[44px] px-4 py-2 text-sm font-medium border border-[#D6D1C7] rounded-md bg-white text-[#1B241E]" @click="catForm.id = null; catForm.name = ''; catForm.description = ''">
                            Batal Edit
                        </button>
                    </div>
                </form>

                <div class="divide-y divide-[#E7E3DA] border border-[#D6D1C7] rounded-lg">
                    <p v-if="categories.length === 0" class="p-4 text-sm text-[#4A554E]">Belum ada kategori.</p>
                    <div v-for="cat in categories" :key="cat.id" class="p-3 flex items-center justify-between gap-3">
                        <div>
                            <p class="text-sm font-medium text-[#1B241E]">{{ cat.name }}</p>
                            <p class="text-xs text-[#4A554E]">{{ cat.items_count ?? 0 }} barang</p>
                        </div>
                        <div class="flex items-center gap-2">
                            <button type="button" class="min-h-[44px] px-3 py-1.5 text-xs font-medium border border-[#D6D1C7] rounded-md bg-white text-[#1B241E] hover:bg-[#EFECE5]" @click="editCategory(cat)">
                                Edit
                            </button>
                            <button type="button" class="min-h-[44px] px-3 py-1.5 text-xs font-medium border border-[#DFB9B9] rounded-md bg-white text-[#8B2626] hover:bg-[#FAF2F2]" @click="deleteCategory(cat)">
                                Hapus
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </BaseModal>
    </div>
</template>
