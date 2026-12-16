<script setup>
defineProps({
    loading: { type: Boolean, default: false },
    loadingText: { type: String, default: 'Memuat data...' },
    error: { type: String, default: '' },
    empty: { type: Boolean, default: false },
    emptyTitle: { type: String, default: 'Belum ada data' },
    emptyDesc: { type: String, default: '' },
});

const emit = defineEmits(['retry']);
</script>

<template>
    <div v-if="loading" class="bg-white border border-[#D6D1C7] rounded-lg p-8 text-center" role="status" aria-live="polite">
        <div class="inline-block w-6 h-6 border-2 border-[#1F4D36] border-t-transparent rounded-full animate-spin mb-3" aria-hidden="true"></div>
        <p class="text-sm text-[#4A554E]">{{ loadingText }}</p>
    </div>

    <div v-else-if="error" class="bg-[#F5E8E8] border border-[#DFB9B9] rounded-lg p-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4" role="alert">
        <div>
            <h3 class="text-sm font-semibold text-[#8B2626]">Gagal memuat data</h3>
            <p class="text-sm text-[#6E1E1E] mt-0.5">{{ error }}</p>
        </div>
        <button
            type="button"
            class="min-h-[44px] px-4 py-2 bg-white border border-[#DFB9B9] text-[#8B2626] text-sm font-medium rounded-md hover:bg-[#FAF2F2]"
            @click="emit('retry')"
        >
            Coba Lagi
        </button>
    </div>

    <div v-else-if="empty" class="bg-white border border-[#D6D1C7] rounded-lg p-8 text-center">
        <h3 class="text-base font-semibold text-[#1B241E] mb-1">{{ emptyTitle }}</h3>
        <p class="text-sm text-[#4A554E] max-w-md mx-auto mb-4">{{ emptyDesc }}</p>
        <slot name="empty-action" />
    </div>
</template>
