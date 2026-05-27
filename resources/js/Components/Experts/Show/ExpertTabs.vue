<script setup lang="ts">
import type { ExpertShowTabKey } from '@/types';

interface ExpertTab {
    key: ExpertShowTabKey;
    label: string;
}

interface Props {
    modelValue: ExpertShowTabKey;
    tabs: readonly ExpertTab[];
}

defineProps<Props>();

const emit = defineEmits<{
    (event: 'update:modelValue', value: ExpertShowTabKey): void;
}>();
</script>

<template>
    <div class="sticky top-[73px] z-40 bg-background border-b border-outline-variant mb-8">
        <div class="flex gap-8 overflow-x-auto scrollbar-none">
            <button
                v-for="tab in tabs"
                :key="tab.key"
                type="button"
                class="py-4 text-sm font-semibold tracking-wide transition-colors whitespace-nowrap border-b-2"
                :class="
                    modelValue === tab.key
                        ? 'text-primary border-primary'
                        : 'text-secondary border-transparent hover:text-primary'
                "
                @click="emit('update:modelValue', tab.key)"
            >
                {{ tab.label }}
            </button>
        </div>
    </div>
</template>