<script setup lang="ts">
import { ref } from 'vue';
import { ChevronDown } from 'lucide-vue-next';
import { Icon } from '@iconify/vue';
import BaseButton from '@/Components/UI/BaseButton.vue';
import type { GuestNavigation } from '@/types';

interface Props {
    show: boolean;
    navigation: GuestNavigation;
    canLogin: boolean;
    canRegister: boolean;
}

const props = defineProps<Props>();

const emit = defineEmits<{
    (event: 'login'): void;
    (event: 'close'): void;
}>();

const activeMobileSubmenu = ref<string | null>(null);

const toggleMobileSubmenu = (name: string): void => {
    activeMobileSubmenu.value = activeMobileSubmenu.value === name ? null : name;
};

const handleLoginClick = (): void => {
    emit('login');
    emit('close');
};
</script>

<template>
    <Transition
        enter-active-class="transition duration-200 ease-out"
        enter-from-class="opacity-0 -translate-y-4"
        enter-to-class="opacity-100 translate-y-0"
        leave-active-class="transition duration-150 ease-in"
        leave-from-class="opacity-100 translate-y-0"
        leave-to-class="opacity-0 -translate-y-4"
    >
        <div
            v-if="props.show"
            class="absolute top-full left-0 mt-2 app-container w-full lg:hidden overflow-hidden z-60"
        >
            <div
                class="p-6 max-h-[80vh] overflow-y-auto bg-surface/70 backdrop-blur-sm border border-outline-variant shadow-glow-primary rounded-3xl"
            >
                <div class="flex flex-col gap-2">
                    <div>
                        <button
                            type="button"
                            class="flex-between w-full py-3 text-base font-semibold text-on-surface tracking-wider"
                            @click="toggleMobileSubmenu('solutions')"
                        >
                            Solutions
                            <ChevronDown
                                class="h-4 w-4 transition-transform text-secondary"
                                :class="{ 'rotate-180': activeMobileSubmenu === 'solutions' }"
                            />
                        </button>

                        <div
                            class="mobile-submenu-grid"
                            :class="{ 'mobile-submenu-grid--open': activeMobileSubmenu === 'solutions' }"
                        >
                            <div class="mobile-submenu-content">
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-2 pl-2 pb-6">
                                    <div>
                                        <h3 class="text-xs font-semibold text-on-surface tracking-widest mb-1 px-2">
                                            Clients
                                        </h3>

                                        <div class="grid grid-cols-1 gap-2">
                                            <a
                                                v-for="(item, index) in props.navigation.solutions"
                                                :key="item.name"
                                                :href="item.href"
                                                class="mobile-submenu-item flex items-center gap-3 px-3 py-1 rounded-xl text-on-surface"
                                                :style="{
                                                    transitionDelay:
                                                        activeMobileSubmenu === 'solutions'
                                                            ? `${index * 50}ms`
                                                            : '0ms',
                                                }"
                                                :class="{
                                                    'mobile-submenu-item--visible':
                                                        activeMobileSubmenu === 'solutions',
                                                }"
                                            >
                                                <div
                                                    class="flex h-12 w-12 shrink-0 items-center justify-center rounded-lg bg-primary text-on-primary"
                                                >
                                                    <Icon :icon="item.icon" class="h-6 w-6" />
                                                </div>

                                                <div class="flex flex-col">
                                                    <span class="text-sm font-semibold text-on-surface">
                                                        {{ item.name }}
                                                    </span>
                                                    <span class="text-xs text-on-surface">
                                                        {{ item.sub }}
                                                    </span>
                                                </div>
                                            </a>
                                        </div>
                                    </div>

                                    <div>
                                        <h3 class="text-xs font-semibold text-on-surface tracking-widest mb-1 px-2">
                                            Partners
                                        </h3>

                                        <div class="grid grid-cols-1 gap-2">
                                            <a
                                                v-for="(item, index) in props.navigation.partners"
                                                :key="item.name"
                                                :href="item.href"
                                                class="mobile-submenu-item flex items-center gap-3 px-3 py-1 rounded-xl text-on-surface"
                                                :style="{
                                                    transitionDelay:
                                                        activeMobileSubmenu === 'solutions'
                                                            ? `${(props.navigation.solutions.length + index) * 50}ms`
                                                            : '0ms',
                                                }"
                                                :class="{
                                                    'mobile-submenu-item--visible':
                                                        activeMobileSubmenu === 'solutions',
                                                }"
                                            >
                                                <div
                                                    class="flex h-12 w-12 shrink-0 items-center justify-center rounded-lg bg-primary text-on-primary"
                                                >
                                                    <Icon :icon="item.icon" class="h-6 w-6" />
                                                </div>

                                                <div class="flex flex-col">
                                                    <span class="text-sm font-semibold text-on-surface">
                                                        {{ item.name }}
                                                    </span>
                                                    <span class="text-xs text-on-surface">
                                                        {{ item.sub }}
                                                    </span>
                                                </div>
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div>
                        <button
                            type="button"
                            class="flex w-full items-center justify-between py-3 text-base font-semibold text-on-surface tracking-wider"
                            @click="toggleMobileSubmenu('resources')"
                        >
                            Resources
                            <ChevronDown
                                class="h-4 w-4 transition-transform text-secondary"
                                :class="{ 'rotate-180': activeMobileSubmenu === 'resources' }"
                            />
                        </button>

                        <div
                            class="mobile-submenu-grid"
                            :class="{ 'mobile-submenu-grid--open': activeMobileSubmenu === 'resources' }"
                        >
                            <div class="mobile-submenu-content">
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-2 pl-2 pb-4">
                                    <a
                                        v-for="(resource, index) in props.navigation.resources"
                                        :key="resource.name"
                                        :href="resource.href"
                                        class="mobile-submenu-item flex items-center gap-2 px-3 py-1 rounded-xl"
                                        :style="{
                                            transitionDelay:
                                                activeMobileSubmenu === 'resources'
                                                    ? `${index * 50}ms`
                                                    : '0ms',
                                        }"
                                        :class="{
                                            'mobile-submenu-item--visible':
                                                activeMobileSubmenu === 'resources',
                                        }"
                                    >
                                        <div
                                            class="flex h-12 w-12 shrink-0 items-center justify-center rounded-lg bg-primary text-on-primary"
                                        >
                                            <Icon :icon="resource.icon" class="h-6 w-6 text-brand-blue" />
                                        </div>

                                        <div class="flex flex-col text-on-surface">
                                            <span class="text-sm font-medium">
                                                {{ resource.name }}
                                            </span>
                                            <span class="text-xs">
                                                {{ resource.sub }}
                                            </span>
                                        </div>
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="mt-8 pt-6 border-t border-surface-dim flex flex-col gap-3">
                    <BaseButton
                        v-if="props.canLogin"
                        variant="outlined"
                        class="w-full justify-center py-3!"
                        @click="handleLoginClick"
                    >
                        Log In
                    </BaseButton>

                    <BaseButton
                        v-if="props.canRegister"
                        :href="route('register')"
                        variant="primary"
                        class="w-full justify-center py-3!"
                    >
                        Get Started
                    </BaseButton>
                </div>
            </div>
        </div>
    </Transition>
</template>

<style scoped>
.mobile-submenu-grid {
    display: grid;
    grid-template-rows: 0fr;
    transition: grid-template-rows 0.35s cubic-bezier(0.4, 0, 0.2, 1);
}

.mobile-submenu-grid--open {
    grid-template-rows: 1fr;
}

.mobile-submenu-content {
    overflow: hidden;
}

.mobile-submenu-item {
    opacity: 0;
    transform: translateY(-8px);
    transition:
        opacity 0.25s ease,
        transform 0.25s ease;
}

.mobile-submenu-item--visible {
    opacity: 1;
    transform: translateY(0);
}
</style>