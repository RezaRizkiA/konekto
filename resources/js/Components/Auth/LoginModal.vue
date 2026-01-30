<script setup lang="ts">
import { ref, watch, onUnmounted } from "vue";
import { useForm, Link } from "@inertiajs/vue3";
import {
    X,
    Lock,
    AlertCircle,
    Eye,
    EyeOff,
    LogIn,
    Loader2,
} from "lucide-vue-next";

const props = defineProps<{
    show: boolean;
}>();

const emit = defineEmits(["close"]);

const showPassword = ref(false);

const form = useForm({
    email: "",
    password: "",
    remember: false,
});

watch(
    () => props.show,
    (value) => {
        if (value) {
            document.body.style.overflow = "hidden";
        } else {
            document.body.style.overflow = "unset";
            form.reset();
            form.clearErrors();
            showPassword.value = false;
        }
    },
);

onUnmounted(() => {
    document.body.style.overflow = "unset";
});

const close = () => {
    emit("close");
};

const submit = () => {
    form.post(route("login"), {
        onFinish: () => form.reset("password"),
        onSuccess: () => close(),
    });
};
</script>

<template>
    <Teleport to="body">
        <Transition
            enter-active-class="transition duration-300 ease-out"
            enter-from-class="opacity-0"
            enter-to-class="opacity-100"
            leave-active-class="transition duration-200 ease-in"
            leave-from-class="opacity-100"
            leave-to-class="opacity-0"
        >
            <div
                v-if="show"
                class="fixed inset-0 z-100 flex items-end justify-center sm:items-center"
            >
                <!-- Backdrop -->
                <div
                    class="absolute inset-0 bg-black/40 backdrop-blur-sm transition-opacity"
                    @click="close"
                ></div>

                <!-- Modal Container -->
                <div
                    class="relative w-full h-full sm:h-auto sm:max-w-[480px] transform bg-bg-primary sm:rounded-2xl p-6 shadow-2xl transition-all flex flex-col justify-center sm:block"
                >
                    <!-- Close Button -->
                    <button
                        @click="close"
                        class="absolute right-4 top-4 rounded-full p-2 text-text-secondary hover:bg-bg-secondary hover:text-text-primary transition-colors"
                    >
                        <X :size="24" />
                    </button>

                    <!-- Header -->
                    <div class="mb-8 text-center sm:mt-2">
                        <div
                            class="mx-auto mb-4 flex h-12 w-12 items-center justify-center rounded-xl bg-brand/10 text-brand"
                        >
                            <Lock :size="28" />
                        </div>
                        <h2 class="text-2xl font-bold text-text-primary">
                            Welcome back
                        </h2>
                        <p class="mt-2 text-sm text-text-secondary">
                            Access your dashboard to manage bookings and
                            expertise.
                        </p>
                    </div>

                    <!-- Social Login -->
                    <button
                        type="button"
                        class="flex w-full items-center justify-center gap-3 rounded-lg border border-border-primary bg-bg-primary px-4 py-3 font-semibold text-text-primary transition-all hover:bg-bg-secondary hover:border-border-secondary focus:ring-2 focus:ring-brand/20 focus:outline-none"
                    >
                        <svg class="h-5 w-5" viewBox="0 0 24 24">
                            <path
                                d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"
                                fill="#4285F4"
                            />
                            <path
                                d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"
                                fill="#34A853"
                            />
                            <path
                                d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l2.85-2.22.81-.62z"
                                fill="#FBBC05"
                            />
                            <path
                                d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z"
                                fill="#EA4335"
                            />
                        </svg>
                        Sign in with Google
                    </button>

                    <!-- Divider -->
                    <div class="relative my-6">
                        <div class="absolute inset-0 flex items-center">
                            <div
                                class="w-full border-t border-border-primary"
                            ></div>
                        </div>
                        <div class="relative flex justify-center text-sm">
                            <span
                                class="bg-bg-primary px-2 text-text-secondary"
                            >
                                or sign in with email
                            </span>
                        </div>
                    </div>

                    <!-- Form -->
                    <form @submit.prevent="submit" class="space-y-5">
                        <!-- Email Input -->
                        <div class="relative">
                            <input
                                type="email"
                                id="login-email"
                                v-model="form.email"
                                class="peer block w-full rounded-lg border bg-bg-primary px-4 pb-2.5 pt-4 text-sm text-text-primary focus:outline-none focus:ring-4"
                                :class="
                                    form.errors.email
                                        ? 'border-red-500 focus:border-red-500 focus:ring-red-200/50'
                                        : 'border-border-primary focus:border-brand focus:ring-brand/20'
                                "
                                placeholder=" "
                            />
                            <label
                                for="login-email"
                                class="absolute left-1 top-2 z-10 origin-left -translate-y-4 scale-75 transform bg-bg-primary px-2 text-sm text-text-secondary duration-300 peer-placeholder-shown:top-1/2 peer-placeholder-shown:-translate-y-1/2 peer-placeholder-shown:scale-100 peer-focus:top-2 peer-focus:-translate-y-4 peer-focus:scale-75 peer-focus:px-2 peer-focus:text-brand"
                                :class="{
                                    'text-red-500 peer-focus:text-red-500':
                                        form.errors.email,
                                }"
                            >
                                Email address
                            </label>
                            <p
                                v-if="form.errors.email"
                                class="mt-1 text-xs text-red-500 flex items-center gap-1"
                            >
                                <AlertCircle :size="14" />
                                {{ form.errors.email }}
                            </p>
                        </div>

                        <!-- Password Input with Toggle -->
                        <div>
                            <div class="relative">
                                <input
                                    :type="showPassword ? 'text' : 'password'"
                                    id="login-password"
                                    v-model="form.password"
                                    class="peer block w-full rounded-lg border bg-transparent px-4 pb-2.5 pt-4 pr-10 text-sm text-text-primary focus:outline-none focus:ring-4"
                                    :class="
                                        form.errors.password
                                            ? 'border-red-500 focus:border-red-500 focus:ring-red-200/50'
                                            : 'border-border-primary focus:border-brand focus:ring-brand/20'
                                    "
                                    placeholder=" "
                                />
                                <label
                                    for="login-password"
                                    class="absolute left-1 top-2 z-10 origin-left -translate-y-4 scale-75 transform bg-bg-primary px-2 text-sm text-text-secondary duration-300 peer-placeholder-shown:top-1/2 peer-placeholder-shown:-translate-y-1/2 peer-placeholder-shown:scale-100 peer-focus:top-2 peer-focus:-translate-y-4 peer-focus:scale-75 peer-focus:px-2 peer-focus:text-brand"
                                    :class="{
                                        'text-red-500 peer-focus:text-red-500':
                                            form.errors.password,
                                    }"
                                >
                                    Password
                                </label>
                                <!-- Show/Hide Password Toggle -->
                                <button
                                    type="button"
                                    @click="showPassword = !showPassword"
                                    class="absolute right-3 top-1/2 -translate-y-1/2 text-text-secondary hover:text-text-primary focus:outline-none transition-colors"
                                >
                                    <EyeOff v-if="showPassword" :size="20" />
                                    <Eye v-else :size="20" />
                                </button>
                            </div>
                            <p
                                v-if="form.errors.password"
                                class="mt-1 text-xs text-red-500 flex items-center gap-1"
                            >
                                <AlertCircle :size="14" />
                                {{ form.errors.password }}
                            </p>
                        </div>

                        <!-- Remember Me & Forgot Password -->
                        <div class="flex items-center justify-between">
                            <label class="flex items-center cursor-pointer">
                                <input
                                    type="checkbox"
                                    v-model="form.remember"
                                    class="h-4 w-4 rounded border-border-primary text-brand shadow-sm focus:ring-brand focus:ring-offset-0"
                                />
                                <span class="ml-2 text-sm text-text-secondary">
                                    Remember me
                                </span>
                            </label>

                            <Link
                                :href="route('password.request')"
                                @click="close"
                                class="text-sm font-semibold text-brand hover:text-brand-hover hover:underline"
                            >
                                Forgot password?
                            </Link>
                        </div>

                        <!-- Submit Button -->
                        <button
                            type="submit"
                            :disabled="form.processing"
                            class="group relative flex w-full items-center justify-center overflow-hidden rounded-lg bg-brand px-4 py-3 text-sm font-bold text-white shadow-lg shadow-brand/30 transition-all hover:bg-brand-hover focus:outline-none focus:ring-4 focus:ring-brand/30 disabled:cursor-not-allowed disabled:opacity-70"
                        >
                            <Loader2
                                v-if="form.processing"
                                class="mr-2 h-5 w-5 animate-spin"
                            />
                            <template v-else>Log In</template>
                            <LogIn
                                v-if="!form.processing"
                                class="ml-2 h-[18px] w-[18px] transition-transform group-hover:translate-x-1"
                            />
                        </button>
                    </form>

                    <!-- Footer -->
                    <div class="mt-8 text-center text-sm text-text-secondary">
                        Don't have an account?
                        <Link
                            :href="route('register')"
                            @click="close"
                            class="font-semibold text-brand hover:text-brand-hover hover:underline"
                        >
                            Sign up
                        </Link>
                    </div>
                </div>
            </div>
        </Transition>
    </Teleport>
</template>
