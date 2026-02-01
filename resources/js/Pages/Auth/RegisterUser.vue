<script setup lang="ts">
import { ref } from "vue";
import { Head, Link, useForm } from "@inertiajs/vue3";
import PasswordStrengthIndicator from "@/Components/PasswordStrengthIndicator.vue";
import LoginModal from "@/Components/Auth/LoginModal.vue";
import {
    User,
    Mail,
    Lock,
    Eye,
    EyeOff,
    ArrowRight,
    Loader2,
    AlertCircle,
    Quote,
} from "lucide-vue-next";

const showPassword = ref(false);
const isLoginModalOpen = ref(false);

const form = useForm({
    name: "",
    email: "",
    password: "",
    // Honeypot field - should remain empty
    website: "",
});

const submit = () => {
    form.post(route("register.user"), {
        onFinish: () => {
            form.reset("password");
        },
    });
};
</script>

<template>
    <Head title="Sign Up - User" />

    <div class="min-h-screen w-full bg-bg-primary flex flex-col">
        <!-- Sticky Navbar -->
        <nav
            class="sticky top-0 z-50 w-full border-b border-border-primary bg-bg-primary/95 backdrop-blur-sm"
        >
            <div class="flex h-16 items-center justify-between px-6 lg:px-12">
                <!-- Left: Logo -->
                <Link href="/" class="flex items-center gap-2">
                    <img
                        src="/images/darklogo.png"
                        alt="Konekto"
                        class="h-8 w-auto"
                    />
                </Link>

                <!-- Right: Login -->
                <div class="flex items-center gap-2">
                    <span class="hidden text-sm text-text-secondary sm:inline">
                        Already have an account?
                    </span>
                    <button
                        @click="isLoginModalOpen = true"
                        class="rounded-lg border border-border-primary px-4 py-2 text-sm font-semibold text-text-primary transition-all hover:bg-bg-secondary hover:border-border-secondary"
                    >
                        Log In
                    </button>
                </div>
            </div>
        </nav>

        <!-- Main Content Split Layout -->
        <div class="flex flex-1">
            <!-- Left Column: Visuals (Hidden on Mobile) -->
            <div
                class="hidden w-1/2 flex-col justify-between bg-brand relative overflow-hidden md:flex lg:w-1/2"
            >
                <div
                    class="absolute inset-0 bg-gradient-to-b from-blue-600/20 to-blue-900/90 z-10"
                ></div>
                <img
                    src="/images/individual.png"
                    alt="Professional Consultation"
                    class="absolute inset-0 h-full w-full object-cover mix-blend-overlay opacity-60"
                />

                <div
                    class="relative z-20 p-12 h-full flex flex-col justify-end"
                >
                    <blockquote class="space-y-6">
                        <div
                            class="rounded-full bg-white/10 w-12 h-12 flex items-center justify-center backdrop-blur-sm mb-4"
                        >
                            <Quote class="h-6 w-6 text-white" />
                        </div>
                        <p class="text-3xl font-bold leading-snug text-white">
                            "Konekto transformed how I connect with industry
                            leaders. The expertise I gained was invaluable for
                            my startup's growth."
                        </p>
                        <footer class="text-blue-100">
                            <p class="font-semibold">Sarah Jenkins</p>
                            <p class="text-sm opacity-80">
                                Founder at TechStart
                            </p>
                        </footer>
                    </blockquote>
                </div>
            </div>

            <!-- Right Column: Registration Form -->
            <div
                class="flex w-full flex-col justify-center px-6 py-12 md:w-1/2 lg:px-16 xl:px-24 bg-bg-primary"
            >
                <div class="mx-auto w-full max-w-md space-y-8">
                    <!-- Header -->
                    <div class="text-center md:text-left">
                        <h2
                            class="text-3xl font-bold tracking-tight text-text-primary"
                        >
                            Create your account
                        </h2>
                        <p class="mt-2 text-text-secondary">
                            Quick & easy consultation with trusted experts.
                        </p>
                    </div>

                    <!-- Social Register -->
                    <a
                        href="/auth/google"
                        class="group flex w-full items-center justify-center gap-3 rounded-xl border border-border-primary bg-bg-primary px-4 py-3.5 text-sm font-semibold text-text-primary transition-all hover:bg-bg-secondary hover:border-border-secondary hover:shadow-sm"
                    >
                        <svg class="h-5 w-5" viewBox="0 0 24 24">
                            <path
                                fill="#4285F4"
                                d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"
                            />
                            <path
                                fill="#34A853"
                                d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"
                            />
                            <path
                                fill="#FBBC05"
                                d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l2.85-2.22.81-.62z"
                            />
                            <path
                                fill="#EA4335"
                                d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z"
                            />
                        </svg>
                        <span>Sign up with Google</span>
                    </a>

                    <!-- Separator -->
                    <div class="relative">
                        <div class="absolute inset-0 flex items-center">
                            <div
                                class="w-full border-t border-border-primary"
                            ></div>
                        </div>
                        <div class="relative flex justify-center text-sm">
                            <span
                                class="bg-bg-primary px-2 text-text-secondary uppercase font-medium text-xs"
                            >
                                Or
                            </span>
                        </div>
                    </div>

                    <!-- Form -->
                    <form @submit.prevent="submit" class="space-y-5">
                        <!-- Name Input -->
                        <div class="group space-y-1.5">
                            <label
                                class="text-sm font-medium text-text-primary"
                                for="name"
                            >
                                Full Name
                            </label>
                            <div class="relative">
                                <div
                                    class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3"
                                >
                                    <User
                                        class="h-5 w-5 text-text-secondary group-focus-within:text-brand transition-colors"
                                    />
                                </div>
                                <input
                                    type="text"
                                    id="name"
                                    required
                                    v-model="form.name"
                                    autofocus
                                    class="block w-full rounded-xl border bg-bg-secondary py-3 pl-10 pr-3 text-sm text-text-primary placeholder:text-text-secondary focus:border-brand focus:bg-bg-primary focus:outline-none focus:ring-4 focus:ring-brand/10 transition-all"
                                    :class="
                                        form.errors.name
                                            ? 'border-red-500'
                                            : 'border-border-primary'
                                    "
                                    placeholder="John Doe"
                                />
                            </div>
                            <p
                                v-if="form.errors.name"
                                class="text-xs text-red-500 flex items-center gap-1"
                            >
                                <AlertCircle class="h-3 w-3" />
                                {{ form.errors.name }}
                            </p>
                        </div>

                        <!-- Email Input -->
                        <div class="group space-y-1.5">
                            <label
                                class="text-sm font-medium text-text-primary"
                                for="email"
                            >
                                Email Address
                            </label>
                            <div class="relative">
                                <div
                                    class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3"
                                >
                                    <Mail
                                        class="h-5 w-5 text-text-secondary group-focus-within:text-brand transition-colors"
                                    />
                                </div>
                                <input
                                    type="email"
                                    id="email"
                                    required
                                    v-model="form.email"
                                    autocomplete="email"
                                    class="block w-full rounded-xl border bg-bg-secondary py-3 pl-10 pr-3 text-sm text-text-primary placeholder:text-text-secondary focus:border-brand focus:bg-bg-primary focus:outline-none focus:ring-4 focus:ring-brand/10 transition-all"
                                    :class="
                                        form.errors.email
                                            ? 'border-red-500'
                                            : 'border-border-primary'
                                    "
                                    placeholder="name@company.com"
                                />
                            </div>
                            <p
                                v-if="form.errors.email"
                                class="text-xs text-red-500 flex items-center gap-1"
                            >
                                <AlertCircle class="h-3 w-3" />
                                {{ form.errors.email }}
                            </p>
                        </div>

                        <!-- Password Input -->
                        <div class="group space-y-1.5">
                            <label
                                class="text-sm font-medium text-text-primary"
                                for="password"
                            >
                                Password
                            </label>
                            <div class="relative">
                                <div
                                    class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3"
                                >
                                    <Lock
                                        class="h-5 w-5 text-text-secondary group-focus-within:text-brand transition-colors"
                                    />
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
                                    placeholder="Create a password"
                                />
                                <button
                                    type="button"
                                    @click="showPassword = !showPassword"
                                    class="absolute inset-y-0 right-0 flex items-center pr-3 text-text-secondary hover:text-text-primary focus:outline-none transition-colors"
                                >
                                    <EyeOff
                                        v-if="showPassword"
                                        class="h-5 w-5"
                                    />
                                    <Eye v-else class="h-5 w-5" />
                                </button>
                            </div>
                            <p
                                v-if="form.errors.password"
                                class="text-xs text-red-500 flex items-center gap-1"
                            >
                                <AlertCircle class="h-3 w-3" />
                                {{ form.errors.password }}
                            </p>
                            <PasswordStrengthIndicator
                                :password="form.password"
                            />
                        </div>

                        <!-- Honeypot field - hidden from real users, bots will fill it -->
                        <div class="hidden" aria-hidden="true">
                            <label for="website">Website</label>
                            <input
                                type="text"
                                id="website"
                                name="website"
                                v-model="form.website"
                                tabindex="-1"
                                autocomplete="off"
                            />
                        </div>

                        <!-- CTA Button -->
                        <button
                            type="submit"
                            :disabled="form.processing"
                            class="relative w-full overflow-hidden rounded-xl bg-brand py-3.5 text-sm font-bold text-white shadow-lg shadow-brand/30 transition-all hover:bg-brand-hover hover:-translate-y-0.5 focus:outline-none focus:ring-4 focus:ring-brand/20 disabled:cursor-not-allowed disabled:opacity-70 disabled:hover:translate-y-0 mt-6"
                        >
                            <div
                                class="relative z-10 flex items-center justify-center gap-2"
                            >
                                <Loader2
                                    v-if="form.processing"
                                    class="h-4 w-4 animate-spin"
                                />
                                <span>{{
                                    form.processing
                                        ? "Creating account..."
                                        : "Create Account"
                                }}</span>
                                <ArrowRight
                                    v-if="!form.processing"
                                    class="h-4 w-4"
                                />
                            </div>
                        </button>
                    </form>

                    <!-- Footer -->
                    <p
                        class="text-center text-xs text-text-secondary leading-relaxed px-4"
                    >
                        By signing up, you agree to our
                        <a
                            href="/terms"
                            target="_blank"
                            class="font-medium text-brand hover:underline"
                        >
                            Terms of Service
                        </a>
                        and
                        <a
                            href="/privacy"
                            target="_blank"
                            class="font-medium text-brand hover:underline"
                        >
                            Privacy Policy </a
                        >.
                    </p>
                </div>
            </div>
        </div>
    </div>

    <LoginModal :show="isLoginModalOpen" @close="isLoginModalOpen = false" />
</template>
