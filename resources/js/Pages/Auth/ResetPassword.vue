<script setup lang="ts">
import { ref } from "vue";
import { Head, useForm, Link } from "@inertiajs/vue3";
import {
    KeyRound,
    Mail,
    Lock,
    ArrowLeft,
    Eye,
    EyeOff,
    Loader2,
    AlertCircle,
} from "lucide-vue-next";

const props = defineProps<{
    email: string;
    token: string;
}>();

const showPassword = ref(false);
const showPasswordConfirmation = ref(false);

const form = useForm({
    token: props.token,
    email: props.email,
    password: "",
    password_confirmation: "",
});

const submit = () => {
    form.post(route("password.store"), {
        onFinish: () => {
            form.reset("password", "password_confirmation");
        },
    });
};
</script>

<template>
    <Head title="Reset Password" />

    <div
        class="min-h-screen w-full bg-bg-secondary flex flex-col items-center justify-center p-6 relative"
    >
        <!-- Navbar Minimal -->
        <nav class="absolute top-0 left-0 w-full p-6 lg:p-8">
            <Link href="/" class="flex items-center gap-2">
                <img
                    src="/images/darklogo.png"
                    alt="Konekto"
                    class="h-8 w-auto"
                />
            </Link>
        </nav>

        <div
            class="w-full max-w-md bg-bg-primary rounded-2xl shadow-xl shadow-gray-200/50 dark:shadow-gray-900/30 p-8 md:p-10"
        >
            <!-- Header -->
            <div class="mb-6 flex justify-center">
                <div
                    class="h-16 w-16 bg-brand/10 rounded-full flex items-center justify-center text-brand"
                >
                    <KeyRound class="w-8 h-8" />
                </div>
            </div>

            <h2 class="text-2xl font-bold text-center text-text-primary mb-2">
                Reset your password
            </h2>
            <p
                class="text-center text-text-secondary mb-8 text-sm leading-relaxed"
            >
                Enter your new password below to complete the reset.
            </p>

            <form @submit.prevent="submit" class="space-y-5">
                <!-- Email Input -->
                <div class="space-y-1.5">
                    <label
                        class="text-sm font-medium text-text-primary"
                        for="email"
                    >
                        Email
                    </label>
                    <div class="relative">
                        <div
                            class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3"
                        >
                            <Mail class="h-5 w-5 text-text-secondary" />
                        </div>
                        <input
                            type="email"
                            id="email"
                            required
                            v-model="form.email"
                            autocomplete="username"
                            class="block w-full rounded-xl border bg-bg-tertiary py-3 pl-10 pr-3 text-sm text-text-primary placeholder:text-text-secondary focus:border-brand focus:bg-bg-primary focus:outline-none focus:ring-4 focus:ring-brand/10 transition-all cursor-not-allowed opacity-70"
                            :class="
                                form.errors.email
                                    ? 'border-red-500'
                                    : 'border-border-primary'
                            "
                            readonly
                        />
                    </div>
                    <p
                        v-if="form.errors.email"
                        class="mt-1 text-xs text-red-500 flex items-center gap-1"
                    >
                        <AlertCircle class="h-3 w-3" />
                        {{ form.errors.email }}
                    </p>
                </div>

                <!-- Password Input -->
                <div class="space-y-1.5">
                    <label
                        class="text-sm font-medium text-text-primary"
                        for="password"
                    >
                        New Password
                    </label>
                    <div class="relative">
                        <div
                            class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3"
                        >
                            <Lock class="h-5 w-5 text-text-secondary" />
                        </div>
                        <input
                            :type="showPassword ? 'text' : 'password'"
                            id="password"
                            required
                            v-model="form.password"
                            autocomplete="new-password"
                            class="block w-full rounded-xl border bg-bg-secondary py-3 pl-10 pr-10 text-sm text-text-primary placeholder:text-text-secondary focus:border-brand focus:bg-bg-primary focus:outline-none focus:ring-4 focus:ring-brand/10 transition-all"
                            :class="
                                form.errors.password
                                    ? 'border-red-500'
                                    : 'border-border-primary'
                            "
                            placeholder="Enter new password"
                        />
                        <button
                            type="button"
                            @click="showPassword = !showPassword"
                            class="absolute right-3 top-1/2 -translate-y-1/2 text-text-secondary hover:text-text-primary focus:outline-none transition-colors"
                        >
                            <EyeOff v-if="showPassword" class="h-5 w-5" />
                            <Eye v-else class="h-5 w-5" />
                        </button>
                    </div>
                    <p
                        v-if="form.errors.password"
                        class="mt-1 text-xs text-red-500 flex items-center gap-1"
                    >
                        <AlertCircle class="h-3 w-3" />
                        {{ form.errors.password }}
                    </p>
                </div>

                <!-- Password Confirmation Input -->
                <div class="space-y-1.5">
                    <label
                        class="text-sm font-medium text-text-primary"
                        for="password_confirmation"
                    >
                        Confirm Password
                    </label>
                    <div class="relative">
                        <div
                            class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3"
                        >
                            <Lock class="h-5 w-5 text-text-secondary" />
                        </div>
                        <input
                            :type="
                                showPasswordConfirmation ? 'text' : 'password'
                            "
                            id="password_confirmation"
                            required
                            v-model="form.password_confirmation"
                            autocomplete="new-password"
                            class="block w-full rounded-xl border bg-bg-secondary py-3 pl-10 pr-10 text-sm text-text-primary placeholder:text-text-secondary focus:border-brand focus:bg-bg-primary focus:outline-none focus:ring-4 focus:ring-brand/10 transition-all"
                            :class="
                                form.errors.password_confirmation
                                    ? 'border-red-500'
                                    : 'border-border-primary'
                            "
                            placeholder="Confirm new password"
                        />
                        <button
                            type="button"
                            @click="
                                showPasswordConfirmation =
                                    !showPasswordConfirmation
                            "
                            class="absolute right-3 top-1/2 -translate-y-1/2 text-text-secondary hover:text-text-primary focus:outline-none transition-colors"
                        >
                            <EyeOff
                                v-if="showPasswordConfirmation"
                                class="h-5 w-5"
                            />
                            <Eye v-else class="h-5 w-5" />
                        </button>
                    </div>
                    <p
                        v-if="form.errors.password_confirmation"
                        class="mt-1 text-xs text-red-500 flex items-center gap-1"
                    >
                        <AlertCircle class="h-3 w-3" />
                        {{ form.errors.password_confirmation }}
                    </p>
                </div>

                <!-- Submit Button -->
                <button
                    type="submit"
                    :disabled="form.processing"
                    class="w-full rounded-xl bg-brand py-3.5 text-sm font-bold text-white shadow-lg shadow-brand/20 transition-all hover:bg-brand-hover hover:-translate-y-0.5 disabled:opacity-70 disabled:cursor-not-allowed disabled:hover:translate-y-0 flex items-center justify-center gap-2"
                >
                    <Loader2
                        v-if="form.processing"
                        class="h-5 w-5 animate-spin"
                    />
                    <template v-else>Reset Password</template>
                </button>
            </form>

            <!-- Back to Login -->
            <div
                class="mt-8 pt-6 border-t border-border-primary flex justify-center"
            >
                <Link
                    href="/?login=true"
                    class="flex items-center gap-2 text-sm font-semibold text-text-secondary hover:text-text-primary transition-colors"
                >
                    <ArrowLeft class="w-4 h-4" />
                    Back to login
                </Link>
            </div>
        </div>
    </div>
</template>
