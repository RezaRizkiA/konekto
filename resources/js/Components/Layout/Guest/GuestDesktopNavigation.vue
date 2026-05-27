<script setup lang="ts">
import { Icon } from '@iconify/vue';
import type { GuestNavigation, NavigationItem } from '@/types';

interface Props {
    navigation: GuestNavigation;
}

defineProps<Props>();

const isInternalHashLink = (href: string): boolean => href.startsWith('#');

const getItemHref = (item: NavigationItem): string => item.href;
</script>

<template>
    <nav class="hidden h-full lg:flex items-center justify-center gap-2 font-normal text-on-surface">
        <a
            href="#experts"
            class="px-4 hover:text-text-primary transition-colors"
        >
            Experts
        </a>

        <div class="group relative h-full">
            <button
                type="button"
                class="flex h-full items-center gap-1 px-4 py-2 hover:text-primary"
            >
                Solutions
                <Icon
                    icon="solar:alt-arrow-down-linear"
                    class="transition-transform group-hover:rotate-180"
                />
            </button>

            <div
                class="invisible opacity-0 translate-y-2 group-hover:visible group-hover:opacity-100 group-hover:translate-y-0 absolute top-full left-1/2 -translate-x-1/2 mt-0 w-4xl bg-surface rounded-xl border border-surface-dim shadow-modern-lg p-5 grid grid-cols-2 gap-6 transition-all"
            >
                <div>
                    <h3 class="font-semibold text-on-surface tracking-wider mb-1 px-2">
                        Clients
                    </h3>

                    <div class="flex flex-col gap-1">
                        <a
                            v-for="item in navigation.solutions"
                            :key="item.name"
                            :href="getItemHref(item)"
                            class="group/item flex items-start gap-3 p-2 rounded-lg hover:bg-surface-container transition-all"
                        >
                            <div
                                class="flex-center h-12 w-12 shrink-0 rounded-md bg-secondary text-on-primary group-hover/item:bg-primary group-hover/item:text-on-primary transition-colors"
                            >
                                <Icon :icon="item.icon" class="h-6 w-6" />
                            </div>

                            <div>
                                <div class="font-semibold text-on-surface">
                                    {{ item.name }}
                                </div>
                                <div class="text-inverse-surface">
                                    {{ item.sub }}
                                </div>
                            </div>
                        </a>
                    </div>
                </div>

                <div>
                    <h3 class="font-semibold text-on-surface tracking-wider mb-1 px-2">
                        Partners
                    </h3>

                    <a
                        v-for="item in navigation.partners"
                        :key="item.name"
                        :href="item.href"
                        class="group/item flex items-start gap-3 p-2 rounded-lg hover:bg-surface-container transition-all"
                    >
                        <div
                            class="flex-center h-12 w-12 shrink-0 rounded-md bg-secondary text-on-primary group-hover/item:bg-primary group-hover/item:text-on-primary transition-colors"
                        >
                            <Icon :icon="item.icon" class="h-6 w-6" />
                        </div>

                        <div>
                            <div class="font-semibold text-on-surface">
                                {{ item.name }}
                            </div>
                            <div class="text-inverse-surface">
                                {{ item.sub }}
                            </div>
                        </div>
                    </a>
                </div>
            </div>
        </div>

        <div class="group relative h-full">
            <button
                type="button"
                class="flex h-full items-center gap-1 px-4 py-2 hover:text-primary"
            >
                Resources
                <Icon
                    icon="solar:alt-arrow-down-linear"
                    class="transition-transform group-hover:rotate-180"
                />
            </button>

            <div
                class="invisible opacity-0 translate-y-2 group-hover:visible group-hover:opacity-100 group-hover:translate-y-0 absolute top-full left-1/2 -translate-x-1/2 w-sm bg-surface rounded-xl border border-surface-dim shadow-modern-lg p-5 grid grid-cols-1 gap-6 transition-all"
            >
                <div class="flex flex-col gap-1">
                    <a
                        v-for="item in navigation.resources"
                        :key="item.name"
                        :href="item.href"
                        class="group/item flex items-start gap-3 p-2 rounded-lg hover:bg-surface-container transition-all"
                    >
                        <div
                            class="flex-center h-12 w-12 shrink-0 rounded-md bg-secondary text-on-primary group-hover/item:bg-primary group-hover/item:text-on-primary transition-colors"
                        >
                            <Icon :icon="item.icon" class="h-6 w-6" />
                        </div>

                        <div>
                            <div class="font-semibold text-on-surface">
                                {{ item.name }}
                            </div>
                            <div class="text-inverse-surface">
                                {{ item.sub }}
                            </div>
                        </div>
                    </a>
                </div>
            </div>
        </div>
    </nav>
</template>