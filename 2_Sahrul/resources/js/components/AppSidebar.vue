<script setup>
defineProps({
    navItems: { type: Array, required: true },
    activeRoute: { type: String, required: true },
});

const emit = defineEmits(['navigate']);
</script>

<template>
    <aside class="hidden md:block bg-white border border-[#D6D1C7] rounded-lg p-3 h-fit sticky top-20">
        <p class="text-xs font-semibold uppercase tracking-wider text-[#4A554E] px-3 mb-2">Menu Utama</p>
        <nav class="flex flex-col gap-1" aria-label="Navigasi utama">
            <a
                v-for="item in navItems"
                :key="item.id"
                :href="`#/${item.id}`"
                class="min-h-[44px] flex items-center px-3 py-2 text-sm font-medium rounded-md transition-colors"
                :class="activeRoute === item.id ? 'bg-[#E6F0EA] text-[#1F4D36] font-semibold' : 'text-[#4A554E] hover:text-[#1B241E] hover:bg-[#F6F4EF]'"
                @click.prevent="emit('navigate', item.id)"
            >
                {{ item.label }}
            </a>
        </nav>
    </aside>
</template>
