<script setup>
import { onMounted, onUnmounted } from 'vue';

const props = defineProps({
    open: { type: Boolean, default: false },
    title: { type: String, required: true },
    maxWidth: { type: String, default: 'max-w-lg' },
});

const emit = defineEmits(['close']);

function handleKeydown(e) {
    if (e.key === 'Escape' && props.open) {
        emit('close');
    }
}

onMounted(() => document.addEventListener('keydown', handleKeydown));
onUnmounted(() => document.removeEventListener('keydown', handleKeydown));
</script>

<template>
    <div
        v-if="open"
        class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-[#1B241E]/55"
        role="dialog"
        aria-modal="true"
        aria-labelledby="modal-title"
        @click.self="emit('close')"
    >
        <div class="bg-white border border-[#D6D1C7] rounded-lg shadow-lg w-full max-h-[90vh] flex flex-col" :class="maxWidth">
            <div class="flex items-center justify-between px-5 py-4 border-b border-[#D6D1C7]">
                <h2 id="modal-title" class="text-base font-semibold text-[#1B241E]">{{ title }}</h2>
                <button
                    type="button"
                    aria-label="Tutup dialog"
                    class="min-w-[44px] min-h-[44px] inline-flex items-center justify-center rounded-md text-[#4A554E] hover:bg-[#EFECE5] hover:text-[#1B241E]"
                    @click="emit('close')"
                >
                    <span aria-hidden="true" class="text-lg leading-none">&times;</span>
                </button>
            </div>
            <div class="p-5 overflow-y-auto">
                <slot />
            </div>
        </div>
    </div>
</template>
