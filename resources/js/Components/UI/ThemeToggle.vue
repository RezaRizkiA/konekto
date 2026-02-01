<template>
    <button
        @click="toggleTheme"
        class="flex h-10 w-10 items-center justify-center border border-black bg-white text-black transition-all hover:bg-gray-100 hover:shadow-[2px_2px_0px_0px_rgba(0,0,0,1)]"
        aria-label="Toggle Dark Mode"
    >
        <!-- Sun icon (for dark mode - switch to light) -->
        <Sun v-if="isDark" class="h-5 w-5" />
        <!-- Moon icon (for light mode - switch to dark) -->
        <Moon v-else class="h-5 w-5" />
    </button>
</template>

<script setup lang="ts">
import { Sun, Moon } from "lucide-vue-next";
import { useTheme } from "@/Composables/useTheme";

const { isDark, toggleTheme } = useTheme();
</script>
