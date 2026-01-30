<script setup lang="ts">
import { Head, useForm, Link } from "@inertiajs/vue3";
import {
    KeyRound,
    Mail,
    ArrowLeft,
    CheckCircle,
    Loader2,
} from "lucide-vue-next";

defineProps<{
    status?: string;
}>();

const form = useForm({
    email: "",
});

const submit = () => {
    form.post(route("password.email"));
};
</script>

<template>
    <Head title="Forgot Password" />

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
            <!-- Success State -->
            <div v-if="status" class="text-center">
                <div
                    class="mb-6 mx-auto h-16 w-16 bg-green-100 dark:bg-green-900/30 rounded-full flex items-center justify-center text-green-600 dark:text-green-400"
                >
                    <CheckCircle class="w-8 h-8" />
                </div>

                <h2 class="text-2xl font-bold text-text-primary mb-2">
                    Check your email
                </h2>
                <p class="text-text-secondary mb-8 text-sm leading-relaxed">
                    {{ status }}
                </p>

                <a
                    href="https://mail.google.com"
                    target="_blank"
                    class="block w-full rounded-xl bg-brand py-3.5 text-sm font-bold text-white shadow-lg shadow-brand/20 transition-all hover:bg-brand-hover hover:-translate-y-0.5 mb-4 text-center"
                >
                    Open Email App
                </a>

                <div class="mt-4 text-sm text-text-secondary">
                    Didn't receive the email?
                    <button
                        @click="form.post(route('password.email'))"
                        :disabled="form.processing"
                        class="text-brand font-semibold hover:underline"
                    >
                        Click to resend
                    </button>
                </div>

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

            <!-- Form State -->
            <template v-else>
                <div class="mb-6 flex justify-center">
                    <div
                        class="h-16 w-16 bg-brand/10 rounded-full flex items-center justify-center text-brand"
                    >
                        <KeyRound class="w-8 h-8" />
                    </div>
                </div>

                <h2
                    class="text-2xl font-bold text-center text-text-primary mb-2"
                >
                    Forgot Password?
                </h2>
                <p
                    class="text-center text-text-secondary mb-8 text-sm leading-relaxed"
                >
                    No worries, we'll send you reset instructions.
                </p>

                <form @submit.prevent="submit" class="space-y-6">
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
                                autofocus
                                autocomplete="username"
                                class="block w-full rounded-xl border bg-bg-secondary py-3 pl-10 pr-3 text-sm text-text-primary placeholder:text-text-secondary focus:border-brand focus:bg-bg-primary focus:outline-none focus:ring-4 focus:ring-brand/10 transition-all"
                                :class="
                                    form.errors.email
                                        ? 'border-red-500'
                                        : 'border-border-primary'
                                "
                                placeholder="Enter your email"
                            />
                        </div>
                        <p
                            v-if="form.errors.email"
                            class="mt-1 text-xs text-red-500"
                        >
                            {{ form.errors.email }}
                        </p>
                    </div>

                    <button
                        type="submit"
                        :disabled="form.processing || !form.email"
                        class="w-full rounded-xl bg-brand py-3.5 text-sm font-bold text-white shadow-lg shadow-brand/20 transition-all hover:bg-brand-hover hover:-translate-y-0.5 disabled:opacity-70 disabled:cursor-not-allowed disabled:hover:translate-y-0 flex items-center justify-center gap-2"
                    >
                        <Loader2
                            v-if="form.processing"
                            class="h-5 w-5 animate-spin"
                        />
                        <template v-else>Reset Password</template>
                    </button>
                </form>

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
            </template>
        </div>
    </div>
</template>
