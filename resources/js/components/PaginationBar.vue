<script setup>
defineProps({
    meta: { type: Object, default: null },
});

const emit = defineEmits(['change']);
</script>

<template>
    <nav
        v-if="meta && meta.last_page > 1"
        class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pt-4 border-t border-[#D6D1C7]"
        aria-label="Navigasi halaman"
    >
        <p class="text-sm text-[#4A554E] tabular-nums">
            Halaman {{ meta.current_page }} dari {{ meta.last_page }} ({{ meta.total }} data)
        </p>
        <div class="flex items-center gap-2">
            <button
                type="button"
                :disabled="meta.current_page <= 1"
                class="min-h-[44px] px-4 py-2 text-sm font-medium rounded-md border border-[#D6D1C7] bg-white text-[#1B241E] hover:bg-[#EFECE5] disabled:opacity-45"
                @click="emit('change', meta.current_page - 1)"
            >
                Sebelumnya
            </button>
            <button
                type="button"
                :disabled="meta.current_page >= meta.last_page"
                class="min-h-[44px] px-4 py-2 text-sm font-medium rounded-md border border-[#D6D1C7] bg-white text-[#1B241E] hover:bg-[#EFECE5] disabled:opacity-45"
                @click="emit('change', meta.current_page + 1)"
            >
                Berikutnya
            </button>
        </div>
    </nav>
</template>
