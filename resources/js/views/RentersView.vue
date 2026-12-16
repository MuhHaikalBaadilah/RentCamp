<script setup>
import { onMounted, reactive, ref } from 'vue';
import { api, ApiError } from '../api.js';
import BaseModal from '../components/BaseModal.vue';
import PaginationBar from '../components/PaginationBar.vue';
import StateFeedback from '../components/StateFeedback.vue';
import StatusBadge from '../components/StatusBadge.vue';

const emit = defineEmits(['toast']);

const loading = ref(false);
const error = ref('');
const renters = ref([]);
const meta = ref(null);
const page = ref(1);

const modalOpen = ref(false);
const formLoading = ref(false);
const formError = ref('');
const fieldErrors = ref(null);
const form = reactive({
    id: null,
    renter_code: '',
    name: '',
    phone: '',
    address: '',
    is_active: true,
});

async function loadRenters(targetPage = page.value) {
    loading.value = true;
    error.value = '';
    page.value = targetPage;
    try {
        const res = await api.renters.list(targetPage);
        renters.value = res?.data || [];
        meta.value = res?.meta || null;
    } catch (err) {
        error.value = err.message;
    } finally {
        loading.value = false;
    }
}

function openModal(renter = null) {
    formError.value = '';
    fieldErrors.value = null;
    if (renter) {
        form.id = renter.id;
        form.renter_code = renter.renter_code;
        form.name = renter.name;
        form.phone = renter.phone || '';
        form.address = renter.address || '';
        form.is_active = Boolean(renter.is_active);
    } else {
        form.id = null;
        form.renter_code = '';
        form.name = '';
        form.phone = '';
        form.address = '';
        form.is_active = true;
    }
    modalOpen.value = true;
}

async function saveRenter() {
    formLoading.value = true;
    formError.value = '';
    fieldErrors.value = null;
    try {
        const payload = {
            renter_code: form.renter_code,
            name: form.name,
            phone: form.phone || null,
            address: form.address || null,
            is_active: form.is_active,
        };
        if (form.id) {
            await api.renters.update(form.id, payload);
            emit('toast', 'Data penyewa diperbarui.', 'success');
        } else {
            await api.renters.create(payload);
            emit('toast', 'Penyewa baru ditambahkan.', 'success');
        }
        modalOpen.value = false;
        await loadRenters(page.value);
    } catch (err) {
        formError.value = err.message;
        fieldErrors.value = err instanceof ApiError ? err.errors : null;
    } finally {
        formLoading.value = false;
    }
}

async function deleteRenter(renter) {
    if (!window.confirm(`Hapus data penyewa "${renter.name}"?`)) return;
    try {
        await api.renters.delete(renter.id);
        emit('toast', 'Data penyewa dihapus.', 'success');
        await loadRenters(page.value);
    } catch (err) {
        emit('toast', err.message, 'error');
    }
}

onMounted(() => loadRenters(1));
</script>

<template>
    <div class="space-y-5">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h1 class="text-xl font-bold text-[#1B241E]">Data Penyewa</h1>
                <p class="text-sm text-[#4A554E]">Daftar penyewa terdaftar dan penyewa walk-in.</p>
            </div>
            <button
                type="button"
                class="min-h-[44px] px-4 py-2 bg-[#1F4D36] text-white text-sm font-semibold rounded-md hover:bg-[#173B29]"
                @click="openModal()"
            >
                + Tambah Penyewa
            </button>
        </div>

        <StateFeedback
            v-if="loading || error || renters.length === 0"
            :loading="loading"
            loading-text="Memuat data penyewa..."
            :error="error"
            :empty="!loading && !error && renters.length === 0"
            empty-title="Belum ada data penyewa"
            empty-desc="Tambahkan penyewa baru untuk mencatat transaksi walk-in."
            @retry="loadRenters(page)"
        >
            <template #empty-action>
                <button
                    type="button"
                    class="min-h-[44px] px-4 py-2 bg-[#1F4D36] text-white text-sm font-semibold rounded-md hover:bg-[#173B29]"
                    @click="openModal()"
                >
                    + Tambah Penyewa
                </button>
            </template>
        </StateFeedback>

        <template v-else>
            <div class="hidden md:block bg-white border border-[#D6D1C7] rounded-lg overflow-hidden">
                <div class="overflow-x-auto" role="region" aria-label="Tabel data penyewa" tabindex="0">
                    <table class="w-full text-left border-collapse text-sm">
                        <thead>
                            <tr class="bg-[#F6F4EF] border-b border-[#D6D1C7] text-xs font-semibold text-[#4A554E]">
                                <th scope="col" class="px-4 py-3 whitespace-nowrap">Kode</th>
                                <th scope="col" class="px-4 py-3 whitespace-nowrap">Nama</th>
                                <th scope="col" class="px-4 py-3 whitespace-nowrap">Telepon</th>
                                <th scope="col" class="px-4 py-3 whitespace-nowrap">Alamat</th>
                                <th scope="col" class="px-4 py-3 whitespace-nowrap">Status</th>
                                <th scope="col" class="px-4 py-3 text-right whitespace-nowrap">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#E7E3DA]">
                            <tr v-for="renter in renters" :key="renter.id" class="hover:bg-[#FAF9F6]">
                                <td class="px-4 py-3 font-mono text-xs text-[#4A554E]">{{ renter.renter_code }}</td>
                                <td class="px-4 py-3 font-medium text-[#1B241E]">
                                    {{ renter.name }}
                                    <span v-if="renter.has_account" class="ml-1.5 text-xs text-[#1F4D36] bg-[#E6F0EA] px-1.5 py-0.5 rounded">Akun</span>
                                </td>
                                <td class="px-4 py-3 text-[#4A554E]">{{ renter.phone || '-' }}</td>
                                <td class="px-4 py-3 text-[#4A554E] max-w-xs truncate">{{ renter.address || '-' }}</td>
                                <td class="px-4 py-3">
                                    <StatusBadge
                                        :label="renter.is_active ? 'Aktif' : 'Nonaktif'"
                                        :variant="renter.is_active ? 'success' : 'neutral'"
                                    />
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <div class="inline-flex gap-2">
                                        <button
                                            type="button"
                                            class="min-h-[38px] px-3 py-1.5 text-xs font-medium border border-[#D6D1C7] rounded-md bg-white text-[#1B241E] hover:bg-[#EFECE5]"
                                            @click="openModal(renter)"
                                        >
                                            Edit
                                        </button>
                                        <button
                                            type="button"
                                            class="min-h-[38px] px-3 py-1.5 text-xs font-medium border border-[#DFB9B9] rounded-md bg-white text-[#8B2626] hover:bg-[#FAF2F2]"
                                            @click="deleteRenter(renter)"
                                        >
                                            Hapus
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="md:hidden space-y-3">
                <article v-for="renter in renters" :key="renter.id" class="bg-white border border-[#D6D1C7] rounded-lg p-4 space-y-2.5">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <p class="font-mono text-xs text-[#4A554E]">{{ renter.renter_code }}</p>
                            <p class="text-base font-semibold text-[#1B241E]">{{ renter.name }}</p>
                        </div>
                        <StatusBadge
                            :label="renter.is_active ? 'Aktif' : 'Nonaktif'"
                            :variant="renter.is_active ? 'success' : 'neutral'"
                        />
                    </div>
                    <p class="text-xs text-[#4A554E]">Telp: {{ renter.phone || '-' }} | {{ renter.address || '-' }}</p>
                    <div class="flex gap-2 pt-1">
                        <button
                            type="button"
                            class="flex-1 min-h-[44px] px-3 py-2 text-xs font-medium border border-[#D6D1C7] rounded-md bg-white text-[#1B241E]"
                            @click="openModal(renter)"
                        >
                            Edit
                        </button>
                        <button
                            type="button"
                            class="flex-1 min-h-[44px] px-3 py-2 text-xs font-medium border border-[#DFB9B9] rounded-md bg-white text-[#8B2626]"
                            @click="deleteRenter(renter)"
                        >
                            Hapus
                        </button>
                    </div>
                </article>
            </div>

            <PaginationBar :meta="meta" @change="loadRenters" />
        </template>

        <BaseModal :open="modalOpen" :title="form.id ? 'Edit Data Penyewa' : 'Tambah Penyewa Baru'" @close="modalOpen = false">
            <form class="space-y-4" @submit.prevent="saveRenter">
                <div v-if="formError" class="p-3 rounded-md bg-[#F5E8E8] border border-[#DFB9B9] text-sm text-[#8B2626]" role="alert">
                    {{ formError }}
                </div>

                <div>
                    <label for="renter-code" class="block text-sm font-medium text-[#1B241E] mb-1">Kode Penyewa</label>
                    <input id="renter-code" v-model="form.renter_code" type="text" required maxlength="30" placeholder="PNY-W002" class="w-full min-h-[44px] px-3 py-2 text-sm bg-white border border-[#B9B3A7] rounded-md" />
                    <p v-if="fieldErrors?.renter_code" class="mt-1 text-xs text-[#8B2626]">{{ fieldErrors.renter_code[0] }}</p>
                </div>

                <div>
                    <label for="renter-name" class="block text-sm font-medium text-[#1B241E] mb-1">Nama Penyewa</label>
                    <input id="renter-name" v-model="form.name" type="text" required maxlength="100" class="w-full min-h-[44px] px-3 py-2 text-sm bg-white border border-[#B9B3A7] rounded-md" />
                    <p v-if="fieldErrors?.name" class="mt-1 text-xs text-[#8B2626]">{{ fieldErrors.name[0] }}</p>
                </div>

                <div>
                    <label for="renter-phone" class="block text-sm font-medium text-[#1B241E] mb-1">No. Telepon (Opsional)</label>
                    <input id="renter-phone" v-model="form.phone" type="tel" maxlength="30" class="w-full min-h-[44px] px-3 py-2 text-sm bg-white border border-[#B9B3A7] rounded-md" />
                </div>

                <div>
                    <label for="renter-address" class="block text-sm font-medium text-[#1B241E] mb-1">Alamat (Opsional)</label>
                    <textarea id="renter-address" v-model="form.address" rows="2" class="w-full px-3 py-2 text-sm bg-white border border-[#B9B3A7] rounded-md"></textarea>
                </div>

                <label class="flex items-center gap-2 text-sm text-[#1B241E]">
                    <input v-model="form.is_active" type="checkbox" class="w-4 h-4 accent-[#1F4D36]" />
                    <span>Penyewa Aktif</span>
                </label>

                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" class="min-h-[44px] px-4 py-2 text-sm font-medium border border-[#D6D1C7] rounded-md bg-white text-[#1B241E]" @click="modalOpen = false">
                        Batal
                    </button>
                    <button type="submit" :disabled="formLoading" class="min-h-[44px] px-4 py-2 text-sm font-semibold rounded-md bg-[#1F4D36] text-white hover:bg-[#173B29] disabled:opacity-50">
                        {{ formLoading ? 'Menyimpan...' : form.id ? 'Simpan Perubahan' : 'Tambah Penyewa' }}
                    </button>
                </div>
            </form>
        </BaseModal>
    </div>
</template>
