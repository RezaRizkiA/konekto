<script setup lang="ts">
import { ref, onMounted } from "vue";
import { Link } from "@inertiajs/vue3";
import { Icon } from "@iconify/vue";
import { Menu, X, Podcast, ChevronDown } from "lucide-vue-next";
import LoginModal from "@/Components/Auth/LoginModal.vue";
import BaseButton from "@/Components/UI/BaseButton.vue";

defineProps<{
    canLogin?: boolean;
    canRegister?: boolean;
}>();

const isMenuOpen = ref(false);
const isLoginModalOpen = ref(false);

// State untuk accordion di mobile
const activeMobileSubmenu = ref<string | null>(null);

const toggleMobileSubmenu = (name: string) => {
    activeMobileSubmenu.value =
        activeMobileSubmenu.value === name ? null : name;
};

// Data Menu (Sentralisasi agar sinkron)
const navigation = {
    solutions: [
        {
            name: "For Individuals",
            sub: "Personal scheduling",
            icon: "solar:user-bold-duotone",
        },
        {
            name: "For Teams",
            sub: "Collaborative scheduling",
            icon: "solar:users-group-two-rounded-bold-duotone",
        },
        {
            name: "For Organizations",
            sub: "Larger teams control",
            icon: "solar:structure-bold-duotone",
        },
        {
            name: "For Enterprises",
            sub: "Enterprise solutions",
            icon: "solar:city-bold-duotone",
        },
    ],
    partners: [
        {
            name: "Become an Expert",
            sub: "Join our network",
            icon: "mdi:handshake",
            href: "/partner",
        },
    ],
    resources: [
        {
            name: "Blog",
            sub: "Insights and updates",
            icon: "solar:document-text-bold-duotone",
            href: "/blog",
        },
        {
            name: "Privacy",
            sub: "Your data matters",
            icon: "solar:shield-user-bold-duotone",
            href: "/privacy",
        },
        {
            name: "Terms",
            sub: "Rules of the platform",
            icon: "solar:letter-bold-duotone",
            href: "/terms",
        },
    ],
};

onMounted(() => {
    const urlParams = new URLSearchParams(window.location.search);
    if (urlParams.get("login") === "true") {
        isLoginModalOpen.value = true;
        window.history.replaceState({}, "", "/");
    }
});
</script>

<template>
    <header
        v-bind="$attrs"
        class="app-container sticky top-4 z-50 h-16 transition-all duration-300"
    >
        <div
            class="flex-between h-full px-4 md:px-6 bg-surface/70 backdrop-blur-sm border border-solid border-surface-dim rounded-full shadow-modern-sm"
        >
            <!-- logo -->
            <div class="flex flex-1">
                <Link href="/" class="flex-center gap-2 group">
                    <div
                        class="flex-center h-8 w-8 rounded-lg bg-primary text-on-primary"
                    >
                        <Podcast class="h-4 w-4" />
                    </div>
                    <h1
                        class="text-xl uppercase font-bold tracking-tight text-primary -mb-1"
                    >
                        Konekto
                    </h1>
                </Link>
            </div>

            <nav
                class="hidden h-full lg:flex items-center justify-center gap-2 font-medium text-md text-on-surface"
            >
                <a
                    href="#experts"
                    class="px-4 hover:text-text-primary transition-colors"
                    >Experts</a
                >

                <div class="group relative h-full">
                    <button
                        class="flex h-full items-center gap-1 px-4 py-2 hover:text-primary"
                    >
                        Solutions
                        <Icon
                            icon="solar:alt-arrow-down-linear"
                            class="transition-transform group-hover:rotate-180"
                        />
                    </button>
                    <div
                        class="invisible opacity-0 translate-y-2 group-hover:visible group-hover:opacity-100 group-hover:translate-y-0 absolute top-full left-0 mt-0 w-[600px] bg-surface rounded-xl border border-surface-dim shadow-modern-lg p-5 grid grid-cols-2 gap-6 transition-all"
                    >
                        <div>
                            <h3
                                class="text-medium font-bold text-on-surface uppercase tracking-widest mb-3 px-2"
                            >
                                Clients
                            </h3>
                            <div class="flex flex-col gap-1">
                                <a
                                    v-for="item in navigation.solutions"
                                    :key="item.name"
                                    href="#"
                                    class="group/item flex items-start gap-3 p-2 rounded-lg hover:bg-primary-container transition-all"
                                >
                                    <div
                                        class="flex-center h-9 w-9 shrink-0 rounded-md bg-secondary text-on-primary group-hover/item:bg-primary group-hover/item:text-on-primary transition-colors"
                                    >
                                        <Icon
                                            :icon="item.icon"
                                            class="h-5 w-5"
                                        />
                                    </div>
                                    <div>
                                        <div
                                            class="font-semibold text-sm text-on-surface group-hover/item:text-on-primary"
                                        >
                                            {{ item.name }}
                                        </div>
                                        <div
                                            class="text-[11px] text-on-surface group-hover/item:text-on-primary"
                                        >
                                            {{ item.sub }}
                                        </div>
                                    </div>
                                </a>
                            </div>
                        </div>
                        <div>
                            <h3
                                class="text-medium font-bold text-on-surface uppercase tracking-widest mb-3 px-2"
                            >
                                Partners
                            </h3>
                            <a
                                v-for="item in navigation.partners"
                                :key="item.name"
                                :href="item.href"
                                class="group/item flex items-start gap-3 p-2 rounded-lg hover:bg-primary-container transition-all"
                            >
                                <div
                                    class="flex-center h-9 w-9 shrink-0 rounded-md bg-secondary text-on-primary group-hover/item:bg-primary group-hover/item:text-on-primary transition-colors"
                                >
                                    <Icon :icon="item.icon" class="h-5 w-5" />
                                </div>
                                <div>
                                    <div
                                        class="font-semibold text-sm text-on-surface group-hover/item:text-on-primary"
                                    >
                                        {{ item.name }}
                                    </div>
                                    <div
                                        class="text-[11px] text-on-surface group-hover/item:text-on-primary"
                                    >
                                        {{ item.sub }}
                                    </div>
                                </div>
                            </a>
                        </div>
                    </div>
                </div>

                <div class="group relative h-full">
                    <button
                        class="flex h-full items-center gap-1 px-4 py-2 hover:text-primary"
                    >
                        Resources
                        <Icon
                            icon="solar:alt-arrow-down-linear"
                            class="transition-transform group-hover:rotate-180"
                        />
                    </button>
                    <div
                        class="invisible opacity-0 translate-y-2 group-hover:visible group-hover:opacity-100 group-hover:translate-y-0 absolute top-full left-0 mt-0 w-xs bg-surface rounded-xl border border-surface-dim shadow-modern-lg p-5 grid grid-cols-1 gap-6 transition-all"
                    >
                        <div>
                            <div class="flex flex-col gap-1">
                                <a
                                    v-for="item in navigation.resources"
                                    :key="item.name"
                                    :href="item.href"
                                    class="group/item flex items-start gap-3 p-2 rounded-lg hover:bg-primary-container transition-all"
                                >
                                    <div
                                        class="flex-center h-9 w-9 shrink-0 rounded-md bg-secondary text-on-primary group-hover/item:bg-primary group-hover/item:text-on-primary transition-colors"
                                    >
                                        <Icon
                                            :icon="item.icon"
                                            class="h-5 w-5"
                                        />
                                    </div>
                                    <div>
                                        <div
                                            class="font-semibold text-sm text-on-surface group-hover/item:text-on-primary"
                                        >
                                            {{ item.name }}
                                        </div>
                                        <div
                                            class="text-[11px] text-on-surface group-hover/item:text-on-primary"
                                        >
                                            {{ item.sub }}
                                        </div>
                                    </div>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </nav>

            <div class="flex flex-1 items-center justify-end gap-4">
                <div class="hidden lg:flex items-center gap-3">
                    <BaseButton
                        variant="secondary"
                        @click="isLoginModalOpen = true"
                        class="px-5! py-2.5!"
                    >
                        Log In
                    </BaseButton>
                    <BaseButton
                        :href="route('register')"
                        variant="primary"
                        class="py-2.5! px-5!"
                        >Sign Up</BaseButton
                    >
                </div>

                <button
                    class="flex-center h-10 w-10 rounded-lg text-secondary transition-all lg:hidden!"
                    @click="isMenuOpen = !isMenuOpen"
                >
                    <X v-if="isMenuOpen" class="h-6 w-6" />
                    <Menu v-else class="h-6 w-6" />
                </button>
            </div>
        </div>

        <Transition
            enter-active-class="transition duration-200 ease-out"
            enter-from-class="opacity-0 -translate-y-4"
            enter-to-class="opacity-100 translate-y-0"
            leave-active-class="transition duration-150 ease-in"
            leave-from-class="opacity-100 translate-y-0"
            leave-to-class="opacity-0 -translate-y-4"
        >
            <div
                v-if="isMenuOpen"
                class="absolute top-full left-0 mt-2 app-container w-full lg:hidden overflow-hidden z-60"
            >
                <div
                    class="p-6 max-h-[80vh] overflow-y-auto bg-surface/70 backdrop-blur-sm border border-solid border-surface-dim shadow-modern-sm rounded-2xl"
                >
                    <div class="flex flex-col gap-2">
                        <div>
                            <button
                                @click="toggleMobileSubmenu('solutions')"
                                class="flex-between w-full py-3 text-base font-semibold text-on-surface uppercase tracking-wider"
                            >
                                Solutions
                                <ChevronDown
                                    class="h-4 w-4 transition-transform text-secondary"
                                    :class="{
                                        'rotate-180':
                                            activeMobileSubmenu === 'solutions',
                                    }"
                                />
                            </button>

                            <div
                                v-show="activeMobileSubmenu === 'solutions'"
                                class="grid grid-cols-1 md:grid-cols-2 gap-2 pl-2 pb-6"
                            >
                                <div>
                                    <h3
                                        class="text-sm font-medium text-on-surface uppercase tracking-widest mb-3 px-2"
                                    >
                                        Clients
                                    </h3>
                                    <div class="grid grid-cols-1 gap-2">
                                        <a
                                            v-for="item in navigation.solutions"
                                            :key="item.name"
                                            href="#"
                                            class="flex items-center gap-3 p-3 rounded-xl text-on-surface"
                                        >
                                            <div
                                                class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-primary text-on-primary"
                                            >
                                                <Icon
                                                    :icon="item.icon"
                                                    class="h-5 w-5"
                                                />
                                            </div>
                                            <div class="flex flex-col">
                                                <span
                                                    class="text-sm font-semibold text-on-surface"
                                                    >{{ item.name }}</span
                                                >
                                                <span
                                                    class="text-[10px] text-on-surface"
                                                    >{{ item.sub }}</span
                                                >
                                            </div>
                                        </a>
                                    </div>
                                </div>

                                <div>
                                    <h3
                                        class="text-sm font-medium text-on-surface uppercase tracking-widest mb-3 px-2"
                                    >
                                        Partners
                                    </h3>
                                    <div class="grid grid-cols-1 gap-2">
                                        <a
                                            v-for="item in navigation.partners"
                                            :key="item.name"
                                            :href="item.href"
                                            class="flex items-center gap-3 p-3 rounded-xl"
                                        >
                                            <div
                                                class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-primary text-on-primary"
                                            >
                                                <Icon
                                                    :icon="item.icon"
                                                    class="h-5 w-5"
                                                />
                                            </div>
                                            <div class="flex flex-col">
                                                <span
                                                    class="text-sm font-semibold text-on-surface"
                                                    >{{ item.name }}</span
                                                >
                                                <span
                                                    class="text-[10px] text-on-surface"
                                                    >{{ item.sub }}</span
                                                >
                                            </div>
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div>
                            <button
                                @click="toggleMobileSubmenu('resources')"
                                class="flex w-full items-center justify-between py-3 text-base font-semibold text-on-surface uppercase tracking-wider"
                            >
                                Resources
                                <ChevronDown
                                    class="h-4 w-4 transition-transform text-secondary"
                                    :class="{
                                        'rotate-180':
                                            activeMobileSubmenu === 'resources',
                                    }"
                                />
                            </button>
                            <div
                                v-show="activeMobileSubmenu === 'resources'"
                                class="grid grid-cols-1 md:grid-cols-2 gap-2 pl-2 pb-4"
                            >
                                <a
                                    v-for="res in navigation.resources"
                                    :key="res.name"
                                    :href="res.href"
                                    class="flex items-center gap-2 p-3 rounded-xl"
                                >
                                    <div
                                        class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-primary text-on-primary"
                                    >
                                        <Icon
                                            :icon="res.icon"
                                            class="h-5 w-5 text-brand-blue"
                                        />
                                    </div>
                                    <div class="flex flex-col text-on-surface">
                                        <span class="text-sm font-medium">{{
                                            res.name
                                        }}</span>
                                        <span class="text-[10px]">{{
                                            res.sub
                                        }}</span>
                                    </div>
                                </a>
                            </div>
                        </div>
                    </div>

                    <div
                        class="mt-8 pt-6 border-t border-surface-dim flex flex-col gap-3"
                    >
                        <BaseButton
                            @click="
                                isLoginModalOpen = true;
                                isMenuOpen = false;
                            "
                            variant="secondary"
                            class="w-full justify-center py-3!"
                            >Log In</BaseButton
                        >
                        <BaseButton
                            :href="route('register')"
                            variant="primary"
                            class="w-full justify-center py-3!"
                            >Get Started</BaseButton
                        >
                    </div>
                </div>
            </div>
        </Transition>
    </header>

    <LoginModal :show="isLoginModalOpen" @close="isLoginModalOpen = false" />
</template>
