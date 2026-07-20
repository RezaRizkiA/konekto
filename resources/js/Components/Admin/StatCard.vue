<script setup lang="ts">
import { computed } from "vue";
import { Icon } from "@iconify/vue";
import type { StatCardProps } from "@/types/admin";

const props = withDefaults(defineProps<StatCardProps>(), {
    color: "blue",
});

const colorClasses = {
    blue: "bg-blue-500",
    green: "bg-green-500",
    yellow: "bg-yellow-500",
    red: "bg-red-500",
    indigo: "bg-indigo-500",
    purple: "bg-purple-500",
};

const iconColorClasses = {
    blue: "text-blue-600 bg-blue-100",
    green: "text-green-600 bg-green-100",
    yellow: "text-yellow-600 bg-yellow-100",
    red: "text-red-600 bg-red-100",
    indigo: "text-indigo-600 bg-indigo-100",
    purple: "text-purple-600 bg-purple-100",
};

const iconNameMap: Record<string, string> = {
    users: "lucide:users",
    building: "lucide:building-2",
    academic: "lucide:graduation-cap",
    calendar: "lucide:calendar",
    currency: "lucide:banknote",
    clock: "lucide:clock",
};

const resolvedIcon = computed(() => {
    if (!props.icon) return "lucide:bar-chart-3";
    return iconNameMap[props.icon] || props.icon;
});
</script>

<template>
    <div
        class="overflow-hidden rounded-xl bg-white shadow-sm ring-1 ring-gray-900/5"
    >
        <div class="p-6">
            <div class="flex items-center">
                <div
                    v-if="icon"
                    :class="[
                        iconColorClasses[color],
                        'flex h-12 w-12 items-center justify-center rounded-lg',
                    ]"
                >
                    <Icon :icon="resolvedIcon" class="h-6 w-6" />
                </div>
                <div :class="[icon ? 'ml-4' : '']">
                    <p class="text-sm font-medium text-gray-500">{{ title }}</p>
                    <p class="mt-1 text-2xl font-semibold text-gray-900">
                        {{ value }}
                    </p>
                </div>
            </div>
            <div v-if="trend" class="mt-4 flex items-center text-sm">
                <span
                    :class="[
                        trend.isPositive ? 'text-green-600' : 'text-red-600',
                        'font-medium',
                    ]"
                >
                    {{ trend.isPositive ? "+" : "" }}{{ trend.value }}%
                </span>
                <span class="ml-2 text-gray-500">vs bulan lalu</span>
            </div>
        </div>
        <div :class="[colorClasses[color], 'h-1']"></div>
    </div>
</template>
