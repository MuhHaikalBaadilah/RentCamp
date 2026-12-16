<script setup>
import { computed, onMounted, reactive, ref } from 'vue';
import { api } from '../api.js';
import { formatDate, formatRupiah, returnConditionLabel, todayIso } from '../utils.js';
import BaseModal from '../components/BaseModal.vue';
import PaginationBar from '../components/PaginationBar.vue';
import StateFeedback from '../components/StateFeedback.vue';
import StatusBadge from '../components/StatusBadge.vue';

const props = defineProps({
    user: { type: Object, required: true },
    cartCount: { type: Number, default: 0 },
});

const emit = defineEmits(['open-cart', 'navigate', 'toast']);

const isStaff = computed(() => props.user?.role === 'admin' || props.user?.role === 'petugas');

const loading = ref(false);
const error = ref('');
const rentals = ref([]);
const meta = ref(null);
const page = ref(1);

const detailModalOpen = ref(false);
const detailLoading = ref(false);
const detailError = ref('');
const detailRental = ref(null);

const returnModalOpen = ref(false);
const returnLoading = ref(false);
const returnError = ref('');
const returnTarget = ref(null);
const returnedDate = ref(todayIso());
const returnConditions = reactive({});

function statusBadgeInfo(status) {
    const map = {
        active: { label: 'Sedang Disewa', variant: 'success' },
        returned: { label: 'Selesai', variant: 'neutral' },
        late: { label: 'Terlambat', variant: 'alert' },
        cancelled: { label: 'Dibatalkan', variant: 'danger' },
    };
    return map[status] || { label: status || '-', variant: 'neutral' };
}

async function loadRentals(targetPage = page.value) {
    loading.value = true;
    error.value = '';
    page.value = targetPage;
    try {
        const res = await api.rentals.list(targetPage);
        rentals.value = res?.data || [];
        meta.value = res?.meta || null;
    } catch (err) {
        error.value = err.message;
    } finally {
        loading.value = false;
    }
}

async function openDetail(id) {
    detailModalOpen.value = true;
    detailLoading.value = true;
    detailError.value = '';
    detailRental.value = null;
    try {
        const res = await api.rentals.show(id);
        detailRental.value = res?.data || null;
    } catch (err) {
        detailError.value = err.message;
    } finally {
        detailLoading.value = false;
    }
}

function openReturnModal(rental) {
    returnTarget.value = rental;
    returnedDate.value = todayIso();
    returnError.value = '';
    Object.keys(returnConditions).forEach((k) => delete returnConditions[k]);
    for (const line of rental.items || []) {
        returnConditions[line.id] = 'baik';
    }
    returnModalOpen.value = true;
}

async function submitReturn() {
    if (!returnTarget.value) return;
    returnLoading.value = true;
    returnError.value = '';
    try {
        const conditions = (returnTarget.value.items || []).map((line) => ({
            rental_item_id: line.id,
            return_condition: returnConditions[line.id] || 'baik',
        }));
        await api.rentals.returnRental(returnTarget.value.id, {
            returned_date: returnedDate.value,
            conditions,
        });
        returnModalOpen.value = false;
        emit('toast', 'Pengembalian alat berhasil dicatat.', 'success');
        await loadRentals(page.value);
    } catch (err) {
        returnError.value = err.message;
    } finally {
        returnLoading.value = false;
    }
}

onMounted(() => loadRentals(1));
defineExpose({ reload: (p = page.value) => loadRentals(p) });
</script>

<template>
    <div class="space-y-5">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h1 class="text-xl font-bold text-[#1B241E]">{{ isStaff ? 'Transaksi Penyewaan' : 'Penyewaan Saya' }}</h1>
                <p class="text-sm text-[#4A554E]">
                    {{ isStaff ? 'Kelola penyewaan aktif, detail barang, dan proses pengembalian.' : 'Riwayat dan status penyewaan alat camping Anda.' }}
                </p>
            </div>
            <button
                type="button"
                class="min-h-[44px] px-4 py-2 bg-[#1F4D36] text-white text-sm font-semibold rounded-md hover:bg-[#173B29]"
                @click="emit('open-cart')"
            >
                {{ cartCount > 0 ? `Buat Penyewaan (${cartCount} item)` : '+ Buat Penyewaan' }}
            </button>
        </div>

        <StateFeedback
            v-if="loading || error || rentals.length === 0"
            :loading="loading"
            loading-text="Memuat daftar penyewaan..."
            :error="error"
            :empty="!loading && !error && rentals.length === 0"
            empty-title="Belum ada transaksi penyewaan"
            empty-desc="Mulai dengan memilih alat dari katalog lalu buat transaksi penyewaan."
            @retry="loadRentals(page)"
        >
            <template #empty-action>
                <button
                    type="button"
                    class="min-h-[44px] px-4 py-2 bg-[#1F4D36] text-white text-sm font-semibold rounded-md hover:bg-[#173B29]"
                    @click="emit('navigate', 'catalog')"
                >
                    Buka Katalog Alat
                </button>
            </template>
        </StateFeedback>

        <template v-else>
            <div class="hidden md:block bg-white border border-[#D6D1C7] rounded-lg overflow-hidden">
                <div class="overflow-x-auto" role="region" aria-label="Tabel transaksi penyewaan" tabindex="0">
                    <table class="w-full text-left border-collapse text-sm">
                        <thead>
                            <tr class="bg-[#F6F4EF] border-b border-[#D6D1C7] text-xs font-semibold text-[#4A554E]">
                                <th scope="col" class="px-4 py-3 whitespace-nowrap">Kode Sewa</th>
                                <th v-if="isStaff" scope="col" class="px-4 py-3 whitespace-nowrap">Penyewa</th>
                                <th scope="col" class="px-4 py-3 whitespace-nowrap">Tanggal Sewa</th>
                                <th scope="col" class="px-4 py-3 whitespace-nowrap">Jatuh Tempo</th>
                                <th scope="col" class="px-4 py-3 text-right whitespace-nowrap">Total</th>
                                <th scope="col" class="px-4 py-3 text-right whitespace-nowrap">Denda</th>
                                <th scope="col" class="px-4 py-3 whitespace-nowrap">Status</th>
                                <th scope="col" class="px-4 py-3 text-right whitespace-nowrap">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#E7E3DA]">
                            <tr v-for="r in rentals" :key="r.id" class="hover:bg-[#FAF9F6]">
                                <td class="px-4 py-3 font-mono text-xs font-semibold text-[#1B241E]">{{ r.rental_code }}</td>
                                <td v-if="isStaff" class="px-4 py-3 text-[#1B241E]">{{ r.renter?.name || '-' }}</td>
                                <td class="px-4 py-3 tabular-nums text-[#4A554E]">{{ formatDate(r.rental_date) }}</td>
                                <td class="px-4 py-3 tabular-nums text-[#4A554E]">{{ formatDate(r.due_date) }}</td>
                                <td class="px-4 py-3 text-right tabular-nums font-semibold text-[#1B241E]">{{ formatRupiah(r.total_amount) }}</td>
                                <td
                                    class="px-4 py-3 text-right tabular-nums"
                                    :class="Number(r.fine_amount) > 0 ? 'text-[#9E4411] font-semibold' : 'text-[#4A554E]'"
                                >
                                    {{ formatRupiah(r.fine_amount) }}
                                </td>
                                <td class="px-4 py-3">
                                    <StatusBadge :label="statusBadgeInfo(r.status).label" :variant="statusBadgeInfo(r.status).variant" />
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <div class="inline-flex items-center gap-2">
                                        <button
                                            type="button"
                                            class="min-h-[38px] px-3 py-1.5 text-xs font-medium border border-[#D6D1C7] rounded-md bg-white text-[#1B241E] hover:bg-[#EFECE5]"
                                            @click="openDetail(r.id)"
                                        >
                                            Detail
                                        </button>
                                        <button
                                            v-if="isStaff && r.status === 'active'"
                                            type="button"
                                            class="min-h-[38px] px-3 py-1.5 text-xs font-semibold rounded-md bg-[#C2591B] text-white hover:bg-[#9E4411]"
                                            @click="openReturnModal(r)"
                                        >
                                            Kembalikan
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="md:hidden space-y-3">
                <article v-for="r in rentals" :key="r.id" class="bg-white border border-[#D6D1C7] rounded-lg p-4 space-y-3">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <p class="font-mono text-xs font-semibold text-[#1B241E]">{{ r.rental_code }}</p>
                            <p v-if="isStaff" class="text-sm font-medium text-[#1B241E] mt-0.5">{{ r.renter?.name || '-' }}</p>
                        </div>
                        <StatusBadge :label="statusBadgeInfo(r.status).label" :variant="statusBadgeInfo(r.status).variant" />
                    </div>
                    <div class="grid grid-cols-2 gap-2 text-xs text-[#4A554E] tabular-nums">
                        <div>Sewa: <span class="text-[#1B241E]">{{ formatDate(r.rental_date) }}</span></div>
                        <div>Jatuh Tempo: <span class="text-[#1B241E]">{{ formatDate(r.due_date) }}</span></div>
                        <div>Total: <strong class="text-[#1B241E]">{{ formatRupiah(r.total_amount) }}</strong></div>
                        <div>
                            Denda:
                            <strong :class="Number(r.fine_amount) > 0 ? 'text-[#9E4411]' : 'text-[#1B241E]'">
                                {{ formatRupiah(r.fine_amount) }}
                            </strong>
                        </div>
                    </div>
                    <div class="flex gap-2 pt-1">
                        <button
                            type="button"
                            class="flex-1 min-h-[44px] px-3 py-2 text-xs font-medium border border-[#D6D1C7] rounded-md bg-white text-[#1B241E]"
                            @click="openDetail(r.id)"
                        >
                            Lihat Detail
                        </button>
                        <button
                            v-if="isStaff && r.status === 'active'"
                            type="button"
                            class="flex-1 min-h-[44px] px-3 py-2 text-xs font-semibold rounded-md bg-[#C2591B] text-white"
                            @click="openReturnModal(r)"
                        >
                            Kembalikan
                        </button>
                    </div>
                </article>
            </div>

            <PaginationBar :meta="meta" @change="loadRentals" />
        </template>

        <BaseModal :open="detailModalOpen" title="Detail Transaksi Penyewaan" max-width="max-w-xl" @close="detailModalOpen = false">
            <StateFeedback
                v-if="detailLoading || detailError"
                :loading="detailLoading"
                loading-text="Memuat detail penyewaan..."
                :error="detailError"
            />
            <div v-else-if="detailRental" class="space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-[#D6D1C7]">
                    <div>
                        <p class="font-mono text-sm font-bold text-[#1B241E]">{{ detailRental.rental_code }}</p>
                        <p class="text-xs text-[#4A554E]">
                            Penyewa: <strong class="text-[#1B241E]">{{ detailRental.renter?.name || '-' }}</strong>
                            ({{ detailRental.renter?.renter_code || '-' }})
                        </p>
                    </div>
                    <StatusBadge
                        :label="statusBadgeInfo(detailRental.status).label"
                        :variant="statusBadgeInfo(detailRental.status).variant"
                    />
                </div>

                <div class="grid grid-cols-3 gap-2 text-xs bg-[#F6F4EF] p-3 rounded-md border border-[#D6D1C7]">
                    <div>
                        <p class="text-[#4A554E]">Tanggal Sewa</p>
                        <p class="font-semibold text-[#1B241E] tabular-nums mt-0.5">{{ formatDate(detailRental.rental_date) }}</p>
                    </div>
                    <div>
                        <p class="text-[#4A554E]">Jatuh Tempo</p>
                        <p class="font-semibold text-[#1B241E] tabular-nums mt-0.5">{{ formatDate(detailRental.due_date) }}</p>
                    </div>
                    <div>
                        <p class="text-[#4A554E]">Dikembalikan</p>
                        <p class="font-semibold text-[#1B241E] tabular-nums mt-0.5">{{ formatDate(detailRental.returned_date) }}</p>
                    </div>
                </div>

                <div class="border border-[#D6D1C7] rounded-lg divide-y divide-[#E7E3DA]">
                    <div v-for="line in detailRental.items || []" :key="line.id" class="p-3 flex items-center justify-between gap-3 text-sm">
                        <div>
                            <p class="font-medium text-[#1B241E]">{{ line.item_name || `Item #${line.item_id}` }}</p>
                            <p class="text-xs text-[#4A554E] tabular-nums">
                                {{ line.qty }} unit &times; {{ formatRupiah(line.daily_rate) }}/hari
                            </p>
                            <p v-if="line.return_condition" class="text-xs text-[#4A554E] mt-0.5">
                                Kondisi kembali: <strong class="text-[#1B241E]">{{ returnConditionLabel(line.return_condition) }}</strong>
                            </p>
                        </div>
                        <p class="font-semibold tabular-nums text-[#1B241E]">{{ formatRupiah(line.subtotal) }}</p>
                    </div>
                </div>

                <div class="space-y-1.5 pt-2 border-t border-[#D6D1C7] text-sm">
                    <div class="flex justify-between">
                        <span class="text-[#4A554E]">Total Sewa</span>
                        <span class="font-semibold tabular-nums text-[#1B241E]">{{ formatRupiah(detailRental.total_amount) }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-[#4A554E]">Denda Keterlambatan</span>
                        <span
                            class="font-semibold tabular-nums"
                            :class="Number(detailRental.fine_amount) > 0 ? 'text-[#9E4411]' : 'text-[#1B241E]'"
                        >
                            {{ formatRupiah(detailRental.fine_amount) }}
                        </span>
                    </div>
                </div>
            </div>
        </BaseModal>

        <BaseModal :open="returnModalOpen" title="Proses Pengembalian Alat" max-width="max-w-xl" @close="returnModalOpen = false">
            <form v-if="returnTarget" class="space-y-4" @submit.prevent="submitReturn">
                <div v-if="returnError" class="p-3 rounded-md bg-[#F5E8E8] border border-[#DFB9B9] text-sm text-[#8B2626]" role="alert">
                    {{ returnError }}
                </div>

                <div class="p-3 bg-[#F6F4EF] border border-[#D6D1C7] rounded-md text-xs text-[#4A554E]">
                    Kode Sewa: <strong class="text-[#1B241E] font-mono">{{ returnTarget.rental_code }}</strong> | Jatuh tempo:
                    <strong class="text-[#1B241E]">{{ formatDate(returnTarget.due_date) }}</strong>. Keterlambatan dikenakan denda 50% tarif harian per hari telat.
                </div>

                <div>
                    <label for="returned-date" class="block text-sm font-medium text-[#1B241E] mb-1">Tanggal Pengembalian</label>
                    <input id="returned-date" v-model="returnedDate" type="date" required class="w-full min-h-[44px] px-3 py-2 text-sm bg-white border border-[#B9B3A7] rounded-md" />
                </div>

                <div class="space-y-2.5">
                    <p class="text-sm font-medium text-[#1B241E]">Kondisi Barang Saat Kembali</p>
                    <div
                        v-for="line in returnTarget.items || []"
                        :key="line.id"
                        class="p-3 border border-[#D6D1C7] rounded-md flex flex-col sm:flex-row sm:items-center justify-between gap-2"
                    >
                        <div>
                            <p class="text-sm font-medium text-[#1B241E]">{{ line.item_name || `Item #${line.item_id}` }}</p>
                            <p class="text-xs text-[#4A554E]">Jumlah: {{ line.qty }} unit</p>
                        </div>
                        <select
                            v-model="returnConditions[line.id]"
                            :aria-label="`Kondisi kembali ${line.item_name}`"
                            class="min-h-[44px] px-3 py-2 text-sm bg-white border border-[#B9B3A7] rounded-md"
                        >
                            <option value="baik">Baik (stok kembali)</option>
                            <option value="rusak">Rusak (stok tidak kembali)</option>
                            <option value="hilang">Hilang (stok tidak kembali)</option>
                        </select>
                    </div>
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" class="min-h-[44px] px-4 py-2 text-sm font-medium border border-[#D6D1C7] rounded-md bg-white text-[#1B241E]" @click="returnModalOpen = false">
                        Batal
                    </button>
                    <button type="submit" :disabled="returnLoading" class="min-h-[44px] px-4 py-2 text-sm font-semibold rounded-md bg-[#C2591B] text-white hover:bg-[#9E4411] disabled:opacity-50">
                        {{ returnLoading ? 'Memproses...' : 'Simpan Pengembalian' }}
                    </button>
                </div>
            </form>
        </BaseModal>
    </div>
</template>
