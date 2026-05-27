<script setup lang="ts">
import { ref, watch, onUnmounted } from "vue";
import { useForm, Link } from "@inertiajs/vue3";
import {
    X,
    Eye,
    EyeOff,
    Loader2,
    ArrowRight,
    AlertCircle,
} from "lucide-vue-next";
import BaseButton from "@/Components/UI/BaseButton.vue";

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
                class="fixed inset-0 z-100 flex items-center justify-center p-4"
            >
                <!-- Backdrop -->
                <div
                    class="absolute inset-0 bg-primary/40 dark:bg-primary/60 backdrop-blur-sm transition-opacity"
                    @click="close"
                ></div>

                <!-- Modal Container -->
                <div
                    class="relative w-full max-w-md transform bg-background border border-outline shadow-modern-lg rounded-2xl overflow-hidden transition-all"
                >
                    <!-- Header Bar -->
                    <div
                        class="flex items-center justify-between px-6 py-4 border-b border-outline"
                    >
                        <span
                            class="font-jakarta text-sm font-semibold text-on-background"
                        >
                            System Access
                        </span>
                        <button
                            @click="close"
                            class="text-on-background hover:text-on-surface transition-colors"
                        >
                            <X :size="20" />
                        </button>
                    </div>

                    <div class="p-8">
                        <!-- Header Content -->
                        <div class="mb-8 text-center">
                            <h2
                                class="text-3xl font-bold tracking-tight text-on-background font-jakarta"
                            >
                                Welcome back
                            </h2>
                            <p class="mt-2 text-sm text-on-surface">
                                Enter your credentials to access the expert
                                network dashboard.
                            </p>
                        </div>

                        <!-- Social Login -->
                        <div class="mb-6">
                            <BaseButton
                                type="button"
                                variant="outlined"
                                class="w-full flex justify-center"
                            >
                                <span class="flex items-center gap-3">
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
                                    <span
                                        class="normal-case text-sm tracking-normal"
                                        >Continue with Google</span
                                    >
                                </span>
                            </BaseButton>
                        </div>

                        <div class="relative mb-6">
                            <div class="absolute inset-0 flex items-center">
                                <div
                                    class="w-full border-t border-outline"
                                ></div>
                            </div>
                            <div class="relative flex justify-center">
                                <span
                                    class="bg-background px-3 text-xs text-on-surface"
                                >
                                    Or continue with email
                                </span>
                            </div>
                        </div>

                        <!-- Form -->
                        <form @submit.prevent="submit" class="space-y-5">
                            <!-- Email Input -->
                            <div class="space-y-1">
                                <label
                                    for="email"
                                    class="block text-sm font-medium text-on-background"
                                >
                                    Email Address
                                </label>
                                <input
                                    type="email"
                                    id="email"
                                    v-model="form.email"
                                    class="block w-full rounded-md border p-3 text-sm text-on-background placeholder:text-on-background/50 focus:outline-none focus:ring-0 transition-colors bg-transparent"
                                    :class="
                                        form.errors.email
                                            ? 'border-red-500 focus:border-red-500'
                                            : 'border-outline focus:border-outline'
                                    "
                                    placeholder="name@company.com"
                                />
                                <p
                                    v-if="form.errors.email"
                                    class="flex items-center gap-1 text-xs text-red-500 mt-1"
                                >
                                    <AlertCircle :size="14" />
                                    {{ form.errors.email }}
                                </p>
                            </div>

                            <!-- Password Input -->
                            <div class="space-y-1">
                                <div class="flex items-center justify-between">
                                    <label
                                        for="password"
                                        class="block text-sm font-medium text-on-background"
                                    >
                                        Password
                                    </label>
                                    <Link
                                        :href="route('password.request')"
                                        @click="close"
                                        class="text-xs text-on-background hover:text-tertiary transition-colors"
                                    >
                                        Forgot password?
                                    </Link>
                                </div>
                                <div class="relative">
                                    <input
                                        :type="
                                            showPassword ? 'text' : 'password'
                                        "
                                        id="password"
                                        v-model="form.password"
                                        class="block w-full rounded-md border p-3 pr-10 text-sm text-on-background placeholder:text-on-background/50 focus:outline-none focus:ring-0 transition-colors bg-transparent"
                                        :class="
                                            form.errors.password
                                                ? 'border-red-500 focus:border-red-500'
                                                : 'border-outline focus:border-outline'
                                        "
                                        placeholder="••••••••"
                                    />
                                    <button
                                        type="button"
                                        @click="showPassword = !showPassword"
                                        class="absolute right-3 top-1/2 -translate-y-1/2 text-on-background focus:outline-none"
                                    >
                                        <EyeOff
                                            v-if="showPassword"
                                            :size="18"
                                        />
                                        <Eye v-else :size="18" />
                                    </button>
                                </div>
                                <p
                                    v-if="form.errors.password"
                                    class="flex items-center gap-1 text-xs text-red-500 mt-1"
                                >
                                    <AlertCircle :size="14" />
                                    {{ form.errors.password }}
                                </p>
                            </div>

                            <!-- Remember Me Checkbox -->
                            <div class="flex items-center">
                                <input
                                    type="checkbox"
                                    id="remember"
                                    v-model="form.remember"
                                    class="h-4 w-4 rounded border-outline bg-transparent text-on-background focus:ring-0 focus:ring-offset-0 cursor-pointer"
                                />
                                <label
                                    for="remember"
                                    class="ml-2 text-sm text-on-background cursor-pointer select-none"
                                >
                                    Remember me
                                </label>
                            </div>

                            <!-- Submit Button -->
                            <BaseButton
                                type="submit"
                                variant="primary"
                                class="w-full mt-2"
                                :disabled="form.processing"
                            >
                                <span class="flex items-center gap-2">
                                    <Loader2
                                        v-if="form.processing"
                                        class="h-4 w-4 animate-spin"
                                    />
                                    <span v-else>Authenticate</span>
                                    <ArrowRight
                                        v-if="!form.processing"
                                        class="h-4 w-4"
                                    />
                                </span>
                            </BaseButton>
                        </form>

                        <!-- Footer -->
                        <div
                            class="mt-8 border-t border-outline pt-6 text-center"
                        >
                            <p class="text-sm text-on-background">
                                New to Konekto?
                                <Link
                                    :href="route('register')"
                                    @click="close"
                                    class="font-medium text-on-background hover:text-tertiary transition-colors decoration-2 underline-offset-4 hover:underline"
                                >
                                    Request Access
                                </Link>
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </Transition>
    </Teleport>
</template>
