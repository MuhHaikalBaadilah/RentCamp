<script setup>
defineProps({
    title: { type: String, required: true },
    value: { type: [Number, String], required: true },
    variant: { type: String, default: 'default' },
});
</script>

<template>
    <article
        class="bg-white border rounded-lg p-4 border-l-4"
        :class="variant === 'alert' ? 'border-[#D6D1C7] border-l-[#C2591B]' : 'border-[#D6D1C7] border-l-[#1F4D36]'"
    >
        <p class="text-xs font-medium text-[#4A554E]">{{ title }}</p>
        <p
            class="text-2xl font-bold tabular-nums mt-1"
            :class="variant === 'alert' ? 'text-[#9E4411]' : 'text-[#1B241E]'"
        >
            {{ value }}
        </p>
    </article>
</template>
