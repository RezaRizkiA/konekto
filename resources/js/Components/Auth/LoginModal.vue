<script setup lang="ts">
import { computed, ref, watch, onUnmounted, nextTick } from "vue";
import { useForm, Link, usePage } from "@inertiajs/vue3";
import { Icon } from "@iconify/vue";
import {
    X,
    Eye,
    EyeOff,
    Loader2,
    ArrowRight,
    AlertCircle,
    Mail,
} from "lucide-vue-next";
import BaseButton from "@/Components/UI/BaseButton.vue";
import AuthField from "@/Components/Auth/AuthField.vue";
import type { MarketingLayoutPageProps } from "@/types";

const props = defineProps<{
    show: boolean;
}>();

const emailInputRef = ref<InstanceType<typeof AuthField> | null>(null);

const emit = defineEmits(["close"]);

const page = usePage<MarketingLayoutPageProps>();
const showPassword = ref(false);
const remainingSeconds = ref(0);
const countdownInterval = ref<number | null>(null);

const emailError = computed<string | null>(
    () => form.errors.email ?? page.props.errors.email ?? null,
);
const passwordError = computed<string | null>(
    () => form.errors.password ?? page.props.errors.password ?? null,
);
const loginError = computed<string | null>(
    () => page.props.errors.oauth ?? null,
);

// Throttle error handling with live countdown
// Visibility is driven purely by `remainingSeconds`, so the notice always
// disappears when the countdown reaches zero (never restarts on re-render).
let lastThrottleMessage = "";

const form = useForm({
    email: "",
    password: "",
    remember: false,
    redirect_to: "",
    throttle: null as string | null,
});

const startCountdown = (seconds: number) => {
    if (countdownInterval.value) {
        return;
    }

    remainingSeconds.value = seconds;

    countdownInterval.value = window.setInterval(() => {
        if (remainingSeconds.value > 1) {
            remainingSeconds.value--;
        } else {
            remainingSeconds.value = 0;
            stopCountdown();
        }
    }, 1000);
};

const stopCountdown = () => {
    if (countdownInterval.value) {
        window.clearInterval(countdownInterval.value);
        countdownInterval.value = null;
    }
    remainingSeconds.value = 0;
    form.clearErrors("throttle");
};

// Kick off the countdown exactly once, handling errors already present on the
// page before this component mounts (immediate). The message may linger in
// page.props.errors after the countdown finishes, so skip any duplicate.
watch(
    [() => form.errors.throttle, () => page.props.errors.throttle],
    () => {
        const message = form.errors.throttle ?? page.props.errors.throttle;

        if (!message || message === lastThrottleMessage) {
            return;
        }

        const match = message.match(/(\d+)\s*detik/);

        if (match) {
            lastThrottleMessage = message;
            startCountdown(parseInt(match[1], 10));
        }
    },
    { immediate: true },
);

watch(
    () => props.show,
    async (value) => {
        if (value) {
            document.body.style.overflow = "hidden";
            await nextTick();
            emailInputRef.value?.focus();
        } else {
            document.body.style.overflow = "unset";
            form.reset();
            form.clearErrors();
            showPassword.value = false;
            // Clear countdown timer when modal closes
            stopCountdown();
        }
    },
);

onUnmounted(() => {
    document.body.style.overflow = "unset";
    // Clean up countdown timer on unmount
    stopCountdown();
});

const getCurrentRedirectPath = (): string => {
    if (typeof window === "undefined") {
        return "/experts";
    }

    return window.location.pathname + window.location.search;
};

const close = () => {
    emit("close");
};

const submit = () => {
    form.redirect_to = window.location.pathname + window.location.search;

    form.post(route("login.store"), {
        preserveState: true,
        preserveScroll: true,
        onFinish: () => form.reset("password"),
        onSuccess: (page) => {
            if (Object.keys(page.props.errors).length > 0) {
                return;
            }

            close();
        },
        onError: () => {
            showPassword.value = false;
        },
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
                            <a
                                :href="
                                    route('auth.google.redirect', {
                                        redirect_to: getCurrentRedirectPath(),
                                    })
                                "
                                class="inline-flex w-full items-center justify-center rounded-md border border-outline bg-transparent px-8 py-4 text-on-surface transition-all duration-200 hover:border-outline-variant"
                            >
                                <span class="flex items-center gap-3">
                                    <Icon
                                        icon="logos:google-icon"
                                        class="h-5 w-5"
                                    />
                                    <span
                                        class="normal-case text-sm tracking-normal"
                                        >Continue with Google</span
                                    >
                                </span>
                            </a>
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
                            <div
                                v-if="loginError"
                                class="flex items-start gap-2 rounded-lg border border-error/20 bg-error-container px-3 py-2 text-sm font-medium leading-5 text-on-error-container"
                            >
                                <AlertCircle
                                    :size="16"
                                    class="mt-0.5 shrink-0"
                                />
                                <span>{{ loginError }}</span>
                            </div>

                            <!-- Throttle notice with live countdown -->
                            <p
                                v-if="remainingSeconds > 0"
                                class="text-xs font-medium text-error"
                            >
                                Too many login attempts. Please try again in
                                {{ remainingSeconds }} seconds.
                            </p>

                            <!-- Email Input -->
                            <AuthField
                                ref="emailInputRef"
                                id="email"
                                v-model="form.email"
                                type="email"
                                label="Email Address"
                                placeholder="name@company.com"
                                :error="emailError"
                                autocomplete="email"
                            >
                                <template #icon>
                                    <Mail class="h-5 w-5" />
                                </template>
                                <template #error-icon>
                                    <AlertCircle class="h-3.5 w-3.5" />
                                </template>
                            </AuthField>

                            <!-- Password Input -->
                            <AuthField
                                id="password"
                                v-model="form.password"
                                :type="showPassword ? 'text' : 'password'"
                                label="Password"
                                placeholder="••••••••"
                                :error="passwordError"
                                autocomplete="current-password"
                            >
                                <template #label-action>
                                    <Link
                                        :href="route('password.request')"
                                        @click="close"
                                        class="text-xs font-medium text-on-surface-variant transition-colors hover:text-tertiary"
                                    >
                                        Forgot password?
                                    </Link>
                                </template>
                                <template #suffix>
                                    <button
                                        type="button"
                                        class="flex h-9 w-9 items-center justify-center rounded-lg text-on-surface-variant transition-colors hover:bg-surface-container-low hover:text-primary focus:outline-none focus:ring-2 focus:ring-primary/20"
                                        :aria-label="
                                            showPassword
                                                ? 'Hide password'
                                                : 'Show password'
                                        "
                                        @click="showPassword = !showPassword"
                                    >
                                        <EyeOff
                                            v-if="showPassword"
                                            class="h-5 w-5"
                                        />
                                        <Eye v-else class="h-5 w-5" />
                                    </button>
                                </template>
                                <template #error-icon>
                                    <AlertCircle class="h-3.5 w-3.5" />
                                </template>
                            </AuthField>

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
                                    <span v-else>Login</span>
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
                                Don't have an account yet?
                                <Link
                                    :href="
                                        route('register', {
                                            redirect_to:
                                                getCurrentRedirectPath(),
                                        })
                                    "
                                    @click="close"
                                    class="font-medium text-on-background hover:text-tertiary transition-colors decoration-2 underline-offset-4 hover:underline"
                                >
                                    Sign up
                                </Link>
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </Transition>
    </Teleport>
</template>
