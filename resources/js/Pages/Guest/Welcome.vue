<script setup lang="ts">
import { Head } from "@inertiajs/vue3";
import GuestHero from "@/Components/Layout/Guest/GuestHero.vue";
import GuestTrustBar from "@/Components/Layout/Guest/GuestTrustBar.vue";
import GuestHowitWork from "@/Components/Layout/Guest/GuestHowitWork.vue";
import GuestConsultants from "@/Components/Layout/Guest/GuestConsultants.vue";
import GuestLayout from "@/Layouts/GuestLayout.vue";
import { Icon } from "@iconify/vue";
import { useTheme } from "@/Composables/useTheme";

defineOptions({ layout: GuestLayout });

interface ExpertItem {
    id: number;
    name: string;
    title: string;
    price: string;
    rating: number;
    image: string | null;
    isTopRated: boolean;
    bio?: string;
}

interface CategoryItem {
    id: number;
    name: string;
    slug: string;
    icon: string | null;
}

const props = defineProps<{
    canLogin?: boolean;
    canRegister?: boolean;
    featuredExperts?: ExpertItem[];
    categories?: CategoryItem[];
}>();

const { isDark, toggleTheme } = useTheme();
</script>

<template>
    <Head title="Konekto - Connect with World-Class Industry Experts" />
    <GuestHero />
    <GuestTrustBar />
    <GuestConsultants :experts="featuredExperts ?? []" :categories="categories ?? []" />
    <GuestHowitWork />
    

    <button
        @click="toggleTheme"
        class="fixed bottom-6 right-6 z-50 flex h-12 w-12 items-center justify-center rounded-full bg-surface border border-outline-variant text-on-surface shadow-modern-md transition-all duration-300 hover:shadow-modern-lg hover:-translate-y-1 hover:text-primary"
        aria-label="Toggle Theme"
    >
        <Icon
            :icon="
                isDark
                    ? 'solar:sun-bold-duotone'
                    : 'solar:moon-bold-duotone'
            "
            class="h-6 w-6"
        />
    </button>
</template>
