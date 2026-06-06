<script setup lang="ts">
import { ref } from "vue";
import { router } from "@inertiajs/vue3";
import { Icon } from "@iconify/vue";
import { useScrollReveal } from "@/Composables/useScrollReveal";

const { reveal } = useScrollReveal();
const searchQuery = ref<string>("");

const handleSearch = (): void => {
    const query = searchQuery.value.trim();

    router.visit(route("experts.index", query !== "" ? { search: query } : {}));
};

// Hero animates immediately on mount (already in viewport)
reveal(".hero-heading", { immediate: true, y: 30, scale: 0.97, duration: 0.9 });
reveal(".hero-subtext", { immediate: true, delay: 0.15 });
reveal(".hero-search", { immediate: true, delay: 0.3, y: 24 });
reveal(".hero-dashboard", {
    immediate: true,
    delay: 0.5,
    y: 60,
    scale: 0.95,
    duration: 1.1,
});
</script>

<template>
    <section
        class="relative w-full font-sans min-h-dvh flex flex-col justify-center overflow-hidden"
    >
        <div
            class="absolute inset-0 bg-cover bg-center"
            style="background-image: url(&quot;/images/bg/hand-shake.jpg&quot;)"
        ></div>

        <div class="absolute inset-0 bg-linear-to-t from-primary/70 to-primary/80"></div>
        <div
            class="app-container relative z-10 flex-center flex-col gap-6 lg:gap-8 text-center"
        >
            <h1
                class="hero-heading max-w-6xl font-extrabold tracking-normal text-on-primary leading-[1.08] text-4xl sm:text-5xl md:text-6xl lg:text-7xl xl:text-8xl 2xl:text-[6.5rem] font-sans capitalize"
            >
                <span class="block">The new standard for</span>
                <span class="block"
                    >connecting with
                    <span
                        class="bg-linear-to-r from-on-primary to-tertiary bg-clip-text text-transparent"
                        >Experts.</span
                    ></span
                >
            </h1>

            <p
                class="hero-subtext max-w-xs sm:max-w-sm md:max-w-xl lg:max-w-2xl xl:max-w-3xl font-jakarta text-xs sm:text-sm md:text-base lg:text-lg xl:text-xl text-on-primary leading-relaxed"
            >
                Browse our verified consultants, check their real-time
                availability, and secure your session instantly with automated
                payments.
            </p>

            <form
                @submit.prevent="handleSearch"
                class="hero-search mt-2 lg:mt-6 w-full max-w-xs sm:max-w-sm md:max-w-lg lg:max-w-2xl xl:max-w-3xl flex items-center p-1 sm:p-1.5 lg:p-2 border border-outline rounded-lg lg:rounded-2xl transition-colors focus-within:border-outline-variant bg-transparent"
            >
                <Icon
                    icon="lucide:search"
                    class="w-3.5 h-3.5 sm:w-4 sm:h-4 lg:w-5 lg:h-5 text-on-primary ml-2 lg:ml-4 shrink-0"
                />
                <input
                    type="text"
                    v-model="searchQuery"
                    placeholder="Search for experts, skills, or topics..."
                    class="flex-1 bg-transparent border-none outline-none text-on-primary placeholder:text-on-primary/50 placeholder:font-normal font-medium text-[11px] sm:text-xs md:text-sm lg:text-base focus:ring-0 px-2 sm:px-3 lg:px-4 w-full"
                />
                <button
                    type="submit"
                    class="flex items-center gap-1.5 lg:gap-2 bg-background text-on-background px-4 py-2.5 sm:px-5 sm:py-3 lg:px-8 lg:py-4 hover:opacity-90 shrink-0 rounded-md sm:rounded-lg lg:rounded-xl transition-opacity"
                >
                    <span
                        class="text-[10px] sm:text-xs md:text-sm lg:text-base font-bold uppercase tracking-widest"
                        >Search</span
                    >
                    <Icon
                        icon="lucide:arrow-right"
                        class="w-3 h-3 sm:w-3.5 sm:h-3.5 lg:w-5 lg:h-5"
                    />
                </button>
            </form>
        </div>
    </section>
</template>

<style scoped>
.dashboard-perspective {
    perspective: 1200px;
}

.dashboard-perspective > div {
    transform: rotateX(4deg);
    transform-origin: center top;
    transition: transform 0.6s cubic-bezier(0.22, 1, 0.36, 1);
}

.dashboard-perspective:hover > div {
    transform: rotateX(0deg);
}
</style>
