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
                class="fixed inset-0 z-[100] flex items-center justify-center p-4"
            >
                <!-- Backdrop -->
                <div
                    class="absolute inset-0 bg-black/60 backdrop-blur-sm transition-opacity"
                    @click="close"
                ></div>

                <!-- Modal Container -->
                <div
                    class="relative w-full max-w-md transform bg-[#FDFCF8] border-2 border-black shadow-[8px_8px_0px_0px_rgba(0,0,0,1)] transition-all"
                >
                    <!-- Decorative Header Bar -->
                    <div
                        class="flex items-center justify-between border-b-2 border-black bg-black px-4 py-3 text-white"
                    >
                        <div class="flex items-center gap-2">
                            <span
                                class="h-3 w-3 border border-white bg-primary"
                            ></span>
                            <span
                                class="font-mono text-xs font-bold uppercase tracking-widest"
                            >
                                System Access
                            </span>
                        </div>
                        <button
                            @click="close"
                            class="transition-colors hover:text-primary"
                        >
                            <X :size="20" class="stroke-[3]" />
                        </button>
                    </div>

                    <div class="p-8">
                        <!-- Header Content -->
                        <div class="mb-8">
                            <h2
                                class="mb-2 text-4xl font-black uppercase leading-none tracking-tighter text-black"
                            >
                                Member<br />Login
                            </h2>
                            <div class="mb-4 h-1 w-12 bg-primary"></div>
                            <p
                                class="max-w-xs text-sm font-medium text-gray-500"
                            >
                                Enter your credentials to access the expert
                                network dashboard.
                            </p>
                        </div>

                        <!-- Social Login -->
                        <button
                            type="button"
                            class="group mb-6 flex w-full items-center justify-center gap-3 border-2 border-black bg-white px-4 py-3 font-bold uppercase tracking-wide text-black transition-all hover:bg-gray-50 hover:shadow-[4px_4px_0px_0px_rgba(0,0,0,0.1)]"
                        >
                            <svg
                                class="h-5 w-5 grayscale transition-all group-hover:grayscale-0"
                                viewBox="0 0 24 24"
                            >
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
                            <span>Continue with Google</span>
                        </button>

                        <div class="relative mb-6">
                            <div class="absolute inset-0 flex items-center">
                                <div
                                    class="w-full border-t border-gray-300"
                                ></div>
                            </div>
                            <div class="relative flex justify-center">
                                <span
                                    class="bg-[#FDFCF8] px-2 text-[10px] font-bold uppercase tracking-widest text-gray-400"
                                >
                                    Or use email
                                </span>
                            </div>
                        </div>

                        <!-- Form -->
                        <form @submit.prevent="submit" class="space-y-5">
                            <!-- Email Input -->
                            <div class="space-y-1">
                                <label
                                    for="email"
                                    class="font-mono text-xs font-bold uppercase text-black"
                                >
                                    Email Address
                                </label>
                                <input
                                    type="email"
                                    id="email"
                                    v-model="form.email"
                                    class="block w-full rounded-none border-2 p-3 text-sm font-medium text-black placeholder:text-gray-400 focus:outline-none focus:ring-0 transition-colors"
                                    :class="
                                        form.errors.email
                                            ? 'border-red-500 bg-red-50'
                                            : 'border-black bg-white focus:border-primary'
                                    "
                                    placeholder="name@company.com"
                                />
                                <p
                                    v-if="form.errors.email"
                                    class="flex items-center gap-1 text-[10px] font-bold uppercase text-red-500"
                                >
                                    <AlertCircle :size="12" />
                                    {{ form.errors.email }}
                                </p>
                            </div>

                            <!-- Password Input -->
                            <div class="space-y-1">
                                <div class="flex items-center justify-between">
                                    <label
                                        for="password"
                                        class="font-mono text-xs font-bold uppercase text-black"
                                    >
                                        Password
                                    </label>
                                    <Link
                                        :href="route('password.request')"
                                        @click="close"
                                        class="text-[10px] font-bold uppercase text-gray-500 hover:text-black hover:underline"
                                    >
                                        Forgot?
                                    </Link>
                                </div>
                                <div class="relative">
                                    <input
                                        :type="
                                            showPassword ? 'text' : 'password'
                                        "
                                        id="password"
                                        v-model="form.password"
                                        class="block w-full rounded-none border-2 p-3 pr-10 text-sm font-medium text-black placeholder:text-gray-400 focus:outline-none focus:ring-0 transition-colors"
                                        :class="
                                            form.errors.password
                                                ? 'border-red-500 bg-red-50'
                                                : 'border-black bg-white focus:border-primary'
                                        "
                                        placeholder="••••••••"
                                    />
                                    <button
                                        type="button"
                                        @click="showPassword = !showPassword"
                                        class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 focus:outline-none hover:text-black"
                                    >
                                        <EyeOff
                                            v-if="showPassword"
                                            :size="20"
                                        />
                                        <Eye v-else :size="20" />
                                    </button>
                                </div>
                                <p
                                    v-if="form.errors.password"
                                    class="flex items-center gap-1 text-[10px] font-bold uppercase text-red-500"
                                >
                                    <AlertCircle :size="12" />
                                    {{ form.errors.password }}
                                </p>
                            </div>

                            <!-- Remember Me Checkbox -->
                            <div class="flex items-center">
                                <input
                                    type="checkbox"
                                    id="remember"
                                    v-model="form.remember"
                                    class="h-4 w-4 rounded-none border-2 border-black text-black focus:ring-0"
                                />
                                <label
                                    for="remember"
                                    class="ml-2 font-mono text-xs font-bold uppercase text-gray-500"
                                >
                                    Remember me
                                </label>
                            </div>

                            <!-- Submit Button -->
                            <button
                                type="submit"
                                :disabled="form.processing"
                                class="mt-4 flex w-full items-center justify-center gap-2 border-2 border-black bg-black p-4 font-black uppercase tracking-widest text-white transition-all hover:border-primary hover:bg-primary hover:shadow-[4px_4px_0px_0px_rgba(0,0,0,1)] active:translate-y-[2px] active:shadow-none disabled:cursor-not-allowed disabled:opacity-70"
                            >
                                <Loader2
                                    v-if="form.processing"
                                    class="h-5 w-5 animate-spin"
                                />
                                <span v-else>Authenticate</span>
                                <ArrowRight
                                    v-if="!form.processing"
                                    class="h-5 w-5"
                                />
                            </button>
                        </form>

                        <!-- Footer -->
                        <div
                            class="mt-8 border-t border-gray-200 pt-6 text-center"
                        >
                            <p class="text-xs font-medium text-gray-500">
                                New to Konekto?
                                <Link
                                    :href="route('register')"
                                    @click="close"
                                    class="font-bold uppercase text-black decoration-2 underline-offset-4 hover:text-primary hover:underline"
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
