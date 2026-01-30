<script setup lang="ts">
interface Props {
    id: number;
    name: string;
    icon: string | null;
    isActive?: boolean;
}

const props = withDefaults(defineProps<Props>(), {
    isActive: false,
});

const emit = defineEmits<{
    click: [id: number];
}>();

// Default icons for categories
const getIcon = () => {
    if (props.icon) return props.icon;
    const icons: Record<string, string> = {
        IT: "💻",
        Legal: "⚖️",
        Health: "🏥",
        Business: "📊",
        Lifestyle: "✨",
        Finance: "💰",
        Marketing: "📢",
        Design: "🎨",
        Education: "📚",
    };
    return icons[props.name] || "📋";
};
</script>

<template>
    <button
        @click="emit('click', id)"
        :class="[
            isActive
                ? 'bg-indigo-600 text-white shadow-lg shadow-indigo-200'
                : 'bg-white text-gray-700 hover:bg-gray-50 border border-gray-200',
            'flex flex-col items-center justify-center px-4 py-3 rounded-xl min-w-[100px] transition-all duration-200',
        ]"
    >
        <span class="text-2xl mb-1">{{ getIcon() }}</span>
        <span class="text-xs font-medium whitespace-nowrap">{{ name }}</span>
    </button>
</template>
