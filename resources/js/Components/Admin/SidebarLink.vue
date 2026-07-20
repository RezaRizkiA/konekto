<script setup lang="ts">
import { computed } from "vue";
import { Link } from "@inertiajs/vue3";
import { Icon } from "@iconify/vue";

interface Props {
    href: string;
    icon?: string;
    active?: boolean;
    badge?: number;
}

const props = withDefaults(defineProps<Props>(), {
    active: false,
});

const iconMap: Record<string, string> = {
    dashboard: "lucide:layout-dashboard",
    users: "lucide:users",
    building: "lucide:building-2",
    academic: "lucide:graduation-cap",
    tag: "lucide:tag",
    calendar: "lucide:calendar",
    currency: "lucide:banknote",
    cog: "lucide:settings",
};

const resolvedIcon = computed(() => {
    if (!props.icon) return "";
    return iconMap[props.icon] || props.icon;
});
</script>

<template>
    <Link
        :href="href"
        :class="[
            active
                ? 'bg-gray-800 text-white'
                : 'text-gray-400 hover:bg-gray-800 hover:text-white',
            'group flex items-center gap-x-3 rounded-md px-3 py-2 text-sm font-medium transition-colors',
        ]"
    >
        <Icon
            v-if="resolvedIcon"
            :icon="resolvedIcon"
            :class="[
                active ? 'text-white' : 'text-gray-400 group-hover:text-white',
                'h-5 w-5 shrink-0 transition-colors',
            ]"
        />
        <span class="flex-1"><slot /></span>
        <span
            v-if="badge"
            class="ml-auto inline-flex h-5 min-w-5 items-center justify-center rounded-full bg-red-500 px-1.5 text-xs font-medium text-white"
        >
            {{ badge }}
        </span>
    </Link>
</template>
