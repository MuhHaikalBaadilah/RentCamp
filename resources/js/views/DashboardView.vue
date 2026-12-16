<script setup>
import { computed, onMounted, ref } from 'vue';
import { api } from '../api.js';
import StatCard from '../components/StatCard.vue';
import StateFeedback from '../components/StateFeedback.vue';

const emit = defineEmits(['navigate']);

const loading = ref(false);
const error = ref('');
const summary = ref(null);

const stats = computed(() => {
    if (!summary.value) return [];
    const d = summary.value;
    return [
        { title: 'Kategori Alat', value: d.categories ?? 0, variant: 'default' },
        { title: 'Jenis Barang', value: d.item_types ?? 0, variant: 'default' },
        { title: 'Total Stok Tersedia', value: d.total_available_stock ?? 0, variant: 'default' },
        { title: 'Penyewaan Aktif', value: d.active_rentals ?? 0, variant: 'default' },
        { title: 'Penyewaan Selesai', value: d.completed_rentals ?? 0, variant: 'default' },
        {
            title: 'Terlambat / Jatuh Tempo',
            value: d.late_rentals ?? 0,
            variant: Number(d.late_rentals) > 0 ? 'alert' : 'default',
        },
    ];
});

const lowStockItems = computed(() => summary.value?.low_stock_items || []);

async function loadSummary() {
    loading.value = true;
    error.value = '';
    try {
        const res = await api.dashboard.summary();
        summary.value = res?.data || null;
    } catch (err) {
        error.value = err.message;
    } finally {
        loading.value = false;
    }
}

onMounted(loadSummary);
</script>

<template>
    <div class="space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h1 class="text-xl font-bold text-[#1B241E]">Ringkasan Operasional</h1>
                <p class="text-sm text-[#4A554E]">Pantau ketersediaan perlengkapan dan status transaksi penyewaan.</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <button
                    type="button"
                    class="min-h-[44px] px-4 py-2 bg-[#1F4D36] text-white text-sm font-medium rounded-md hover:bg-[#173B29]"
                    @click="emit('navigate', 'rentals')"
                >
                    Lihat Transaksi Sewa
                </button>
                <button
                    type="button"
                    class="min-h-[44px] px-4 py-2 bg-white border border-[#D6D1C7] text-[#1B241E] text-sm font-medium rounded-md hover:bg-[#EFECE5]"
                    @click="emit('navigate', 'catalog')"
                >
                    Buka Katalog Alat
                </button>
            </div>
        </div>

        <StateFeedback
            v-if="loading || error || !summary"
            :loading="loading"
            loading-text="Memuat ringkasan operasional RentCamp..."
            :error="error"
            :empty="!loading && !error && !summary"
            empty-title="Belum ada data ringkasan"
            empty-desc="Data ringkasan belum tersedia."
            @retry="loadSummary"
        />

        <template v-else>
            <section class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-3 sm:gap-4" aria-label="Statistik operasional">
                <StatCard
                    v-for="stat in stats"
                    :key="stat.title"
                    :title="stat.title"
                    :value="stat.value"
                    :variant="stat.variant"
                />
            </section>

            <section class="bg-white border border-[#D6D1C7] rounded-lg overflow-hidden" aria-labelledby="low-stock-heading">
                <div class="px-5 py-4 border-b border-[#D6D1C7]">
                    <h2 id="low-stock-heading" class="text-base font-semibold text-[#1B241E]">Barang dengan Stok Menipis</h2>
                    <p class="text-xs text-[#4A554E]">Alat dengan stok tersedia 3 unit atau kurang.</p>
                </div>

                <div v-if="lowStockItems.length === 0" class="p-6 text-sm text-[#4A554E]">
                    Semua barang saat ini memiliki stok tersedia lebih dari 3 unit.
                </div>

                <div v-else class="overflow-x-auto" role="region" aria-label="Tabel stok menipis" tabindex="0">
                    <table class="w-full text-left border-collapse text-sm">
                        <thead>
                            <tr class="bg-[#F6F4EF] border-b border-[#D6D1C7] text-xs font-semibold text-[#4A554E]">
                                <th scope="col" class="px-4 py-3 whitespace-nowrap">Kode</th>
                                <th scope="col" class="px-4 py-3 whitespace-nowrap">Nama Alat</th>
                                <th scope="col" class="px-4 py-3 text-right whitespace-nowrap">Stok Tersedia</th>
                                <th scope="col" class="px-4 py-3 text-right whitespace-nowrap">Total Stok</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#E7E3DA]">
                            <tr v-for="item in lowStockItems" :key="item.id" class="hover:bg-[#FAF9F6]">
                                <td class="px-4 py-3 font-mono text-xs text-[#4A554E]">{{ item.code }}</td>
                                <td class="px-4 py-3 font-medium text-[#1B241E]">{{ item.name }}</td>
                                <td
                                    class="px-4 py-3 text-right tabular-nums font-semibold"
                                    :class="Number(item.available_stock) === 0 ? 'text-[#8B2626]' : 'text-[#9E4411]'"
                                >
                                    {{ item.available_stock }}
                                </td>
                                <td class="px-4 py-3 text-right tabular-nums text-[#4A554E]">{{ item.total_stock }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>
        </template>
    </div>
</template>
