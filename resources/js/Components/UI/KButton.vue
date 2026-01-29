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
            "bg-brand text-white hover:bg-brand-hover shadow-sm hover:shadow active:bg-brand-dark ring-2 ring-transparent focus:ring-brand/40",
        secondary:
            "bg-bg-primary text-text-primary border border-border-secondary hover:bg-bg-secondary hover:border-brand hover:text-brand shadow-sm",
        outline:
            "bg-transparent border border-brand text-brand hover:bg-brand-50/10 active:bg-brand-100/20",
        ghost: "bg-transparent text-text-secondary hover:text-text-primary hover:bg-bg-tertiary",
        danger: "bg-red-600 text-white hover:bg-red-700 focus:ring-red-500/40",
        white: "bg-white text-gray-900 hover:bg-gray-50 border border-gray-200 shadow-sm", // Keeping 'white' strictly white as it might be used on dark backgrounds explicitly
        dark: "bg-gray-800 text-white hover:bg-gray-900 border border-transparent shadow-sm", // Keeping 'dark' strictly dark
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
