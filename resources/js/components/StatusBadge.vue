<script setup>
import { computed } from 'vue';

const props = defineProps({
    label: { type: String, required: true },
    variant: { type: String, default: 'neutral' },
});

const badgeClass = computed(() => {
    const map = {
        success: 'bg-[#E6F0EA] text-[#1F4D36] border-[#B6D2C1]',
        warning: 'bg-[#FDF4E3] text-[#7D4E08] border-[#E8D09F]',
        alert: 'bg-[#FBECE5] text-[#9E4411] border-[#EBC1AE]',
        danger: 'bg-[#F5E8E8] text-[#8B2626] border-[#DFB9B9]',
        neutral: 'bg-[#EEF1EE] text-[#2F3A33] border-[#CBD2CC]',
    };
    return map[props.variant] || map.neutral;
});
</script>

<template>
    <span class="inline-block text-xs font-medium px-2 py-0.5 rounded border" :class="badgeClass">
        {{ label }}
    </span>
</template>
