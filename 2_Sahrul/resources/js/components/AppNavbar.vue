<script setup>
defineProps({
    user: { type: Object, required: true },
    navItems: { type: Array, required: true },
    activeRoute: { type: String, required: true },
    cartCount: { type: Number, default: 0 },
    mobileMenuOpen: { type: Boolean, default: false },
});

const emit = defineEmits(['navigate', 'open-cart', 'logout', 'toggle-mobile']);
</script>

<template>
    <header class="bg-white border-b border-[#D6D1C7] sticky top-0 z-30">
        <div class="max-w-7xl mx-auto px-4 sm:px-6">
            <div class="h-16 flex items-center justify-between gap-4">
                <div class="flex items-center gap-3">
                    <a
                        href="#/catalog"
                        class="font-bold text-lg text-[#1F4D36] tracking-tight"
                        @click.prevent="emit('navigate', navItems[0]?.id || 'catalog')"
                    >
                        RentCamp
                    </a>
                    <span class="hidden sm:inline-block text-xs text-[#4A554E] border-l border-[#D6D1C7] pl-3">
                        Penyewaan Alat Camping
                    </span>
                </div>

                <div class="hidden md:flex items-center gap-3">
                    <button
                        v-if="cartCount > 0"
                        type="button"
                        class="min-h-[44px] px-3 py-2 text-xs font-semibold rounded-md bg-[#FBECE5] text-[#9E4411] border border-[#EBC1AE] hover:bg-[#F5DDD0]"
                        @click="emit('open-cart')"
                    >
                        Keranjang ({{ cartCount }})
                    </button>
                    <div class="text-right leading-tight">
                        <p class="text-sm font-medium text-[#1B241E]">{{ user.name }}</p>
                        <p class="text-xs text-[#4A554E] capitalize">{{ user.role }}</p>
                    </div>
                    <button
                        type="button"
                        class="min-h-[44px] px-3 py-2 text-sm font-medium border border-[#D6D1C7] rounded-md bg-white text-[#1B241E] hover:bg-[#EFECE5]"
                        @click="emit('logout')"
                    >
                        Keluar
                    </button>
                </div>

                <div class="flex md:hidden items-center gap-2">
                    <button
                        v-if="cartCount > 0"
                        type="button"
                        class="min-h-[44px] px-3 py-2 text-xs font-semibold rounded-md bg-[#FBECE5] text-[#9E4411] border border-[#EBC1AE]"
                        @click="emit('open-cart')"
                    >
                        Keranjang ({{ cartCount }})
                    </button>
                    <button
                        type="button"
                        :aria-expanded="mobileMenuOpen"
                        aria-controls="mobile-nav"
                        aria-label="Buka menu navigasi"
                        class="min-w-[44px] min-h-[44px] inline-flex items-center justify-center border border-[#D6D1C7] rounded-md text-[#1B241E]"
                        @click="emit('toggle-mobile')"
                    >
                        <span aria-hidden="true" class="text-lg font-semibold">{{ mobileMenuOpen ? '✕' : '☰' }}</span>
                    </button>
                </div>
            </div>

            <div v-if="mobileMenuOpen" id="mobile-nav" class="md:hidden pb-4 pt-2 border-t border-[#E7E3DA] space-y-2">
                <nav class="flex flex-col gap-1" aria-label="Navigasi seluler">
                    <a
                        v-for="item in navItems"
                        :key="item.id"
                        :href="`#/${item.id}`"
                        class="min-h-[44px] flex items-center px-3 py-2 text-sm font-medium rounded-md"
                        :class="activeRoute === item.id ? 'bg-[#E6F0EA] text-[#1F4D36] font-semibold' : 'text-[#4A554E] hover:bg-[#F6F4EF]'"
                        @click.prevent="emit('navigate', item.id)"
                    >
                        {{ item.label }}
                    </a>
                </nav>
                <div class="pt-2 border-t border-[#E7E3DA] flex items-center justify-between gap-3">
                    <div>
                        <p class="text-sm font-medium text-[#1B241E]">{{ user.name }}</p>
                        <p class="text-xs text-[#4A554E] capitalize">{{ user.role }}</p>
                    </div>
                    <button
                        type="button"
                        class="min-h-[44px] px-4 py-2 text-sm font-medium border border-[#D6D1C7] rounded-md bg-white text-[#1B241E]"
                        @click="emit('logout')"
                    >
                        Keluar
                    </button>
                </div>
            </div>
        </div>
    </header>
</template>
