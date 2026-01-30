<script setup lang="ts">
import { computed } from "vue";

const props = defineProps<{
    password: string;
}>();

const strength = computed(() => {
    const pwd = props.password || "";
    let score = 0;

    if (pwd.length >= 8) score++;
    if (pwd.length >= 12) score++;
    if (/[a-z]/.test(pwd)) score++;
    if (/[A-Z]/.test(pwd)) score++;
    if (/[0-9]/.test(pwd)) score++;
    if (/[^a-zA-Z0-9]/.test(pwd)) score++;

    return score;
});

const strengthLevel = computed(() => {
    if (strength.value <= 2) return "weak";
    if (strength.value <= 4) return "medium";
    return "strong";
});

const strengthText = computed(() => {
    if (!props.password) return "";
    if (strength.value <= 2) return "Lemah";
    if (strength.value <= 4) return "Sedang";
    return "Kuat";
});

const strengthColor = computed(() => {
    if (strength.value <= 2) return "bg-red-500";
    if (strength.value <= 4) return "bg-yellow-500";
    return "bg-green-500";
});

const strengthWidth = computed(() => {
    if (!props.password) return "0%";
    const percentage = Math.min((strength.value / 6) * 100, 100);
    return `${percentage}%`;
});
</script>

<template>
    <div v-if="password" class="mt-2">
        <div class="flex items-center justify-between mb-1">
            <span class="text-xs text-gray-500">Kekuatan Password</span>
            <span
                class="text-xs font-medium"
                :class="{
                    'text-red-600': strengthLevel === 'weak',
                    'text-yellow-600': strengthLevel === 'medium',
                    'text-green-600': strengthLevel === 'strong',
                }"
            >
                {{ strengthText }}
            </span>
        </div>
        <div class="h-1.5 w-full rounded-full bg-gray-200">
            <div
                class="h-1.5 rounded-full transition-all duration-300"
                :class="strengthColor"
                :style="{ width: strengthWidth }"
            />
        </div>
        <ul class="mt-2 space-y-0.5 text-xs text-gray-500">
            <li :class="{ 'text-green-600': password.length >= 8 }">
                <span class="mr-1">{{ password.length >= 8 ? "✓" : "○" }}</span>
                Minimal 8 karakter
            </li>
            <li :class="{ 'text-green-600': /[A-Z]/.test(password) }">
                <span class="mr-1">{{
                    /[A-Z]/.test(password) ? "✓" : "○"
                }}</span>
                Huruf besar (A-Z)
            </li>
            <li :class="{ 'text-green-600': /[a-z]/.test(password) }">
                <span class="mr-1">{{
                    /[a-z]/.test(password) ? "✓" : "○"
                }}</span>
                Huruf kecil (a-z)
            </li>
            <li :class="{ 'text-green-600': /[0-9]/.test(password) }">
                <span class="mr-1">{{
                    /[0-9]/.test(password) ? "✓" : "○"
                }}</span>
                Angka (0-9)
            </li>
            <li :class="{ 'text-green-600': /[^a-zA-Z0-9]/.test(password) }">
                <span class="mr-1">{{
                    /[^a-zA-Z0-9]/.test(password) ? "✓" : "○"
                }}</span>
                Karakter khusus (!@#$%^&*)
            </li>
        </ul>
    </div>
</template>
