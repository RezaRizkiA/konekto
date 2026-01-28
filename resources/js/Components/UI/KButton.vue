<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import { computed } from "vue";

interface Props {
    variant?: "primary" | "secondary" | "outline" | "dark";
    size?: "sm" | "md" | "lg";
    fullWidth?: boolean;
    href?: string;
}

const props = withDefaults(defineProps<Props>(), {
    variant: "primary",
    size: "md",
    fullWidth: false,
});

const baseStyles =
    "inline-flex items-center justify-center font-medium transition-colors duration-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-offset-2";

const variantStyles = computed(() => {
    const variants = {
        primary:
            "bg-[#00D084] hover:bg-[#00B070] text-white focus:ring-green-500 shadow-lg shadow-green-200",
        secondary:
            "bg-white text-gray-900 border border-gray-200 hover:bg-gray-50 focus:ring-gray-200",
        outline:
            "bg-transparent border border-gray-300 text-gray-700 hover:bg-gray-50",
        dark: "bg-[#0B1120] hover:bg-gray-800 text-white focus:ring-gray-800",
    };
    return variants[props.variant];
});

const sizeStyles = computed(() => {
    const sizes = {
        sm: "px-3 py-1.5 text-sm",
        md: "px-5 py-2.5 text-sm",
        lg: "px-6 py-3.5 text-base",
    };
    return sizes[props.size];
});

const widthClass = computed(() => (props.fullWidth ? "w-full" : ""));

const classes = computed(
    () =>
        `${baseStyles} ${variantStyles.value} ${sizeStyles.value} ${widthClass.value}`,
);
</script>

<template>
    <Link v-if="href" :href="href" :class="classes">
        <slot />
    </Link>
    <button v-else :class="classes">
        <slot />
    </button>
</template>
