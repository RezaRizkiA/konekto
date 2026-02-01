<script setup lang="ts">
import { ref } from "vue";
import { Head, Link, useForm } from "@inertiajs/vue3";
import PasswordStrengthIndicator from "@/Components/PasswordStrengthIndicator.vue";
import LoginModal from "@/Components/Auth/LoginModal.vue";
import {
    User,
    Mail,
    Eye,
    EyeOff,
    ArrowRight,
    Loader2,
    AlertCircle,
    LayoutDashboard,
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

const handleHomeStart = () => {
    // Navigate home
    window.location.href = "/";
};

const noiseTexture = `url("data:image/svg+xml,%3Csvg viewBox='0 0 200 200' xmlns='http://www.w3.org/2000/svg'%3E%3Cfilter id='noiseFilter'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='0.65' numOctaves='3' stitchTiles='stitch'/%3E%3C/filter%3E%3Crect width='100%25' height='100%25' filter='url(%23noiseFilter)' opacity='1'/%3E%3C/svg%3E")`;
</script>

<template>
    <Head title="Sign Up - Individual" />

    <div
        class="min-h-screen w-full bg-[#FDFCF8] flex flex-col relative font-sans overflow-hidden text-black"
    >
        <!-- Noise Texture Overlay -->
        <div
            class="absolute inset-0 z-0 opacity-[0.03] pointer-events-none mix-blend-multiply"
            :style="{ backgroundImage: noiseTexture }"
        ></div>

        <!-- Background Shadow Text -->
        <div
            class="fixed inset-0 z-0 flex items-center justify-center overflow-hidden pointer-events-none select-none opacity-[0.03]"
        >
            <div
                class="flex flex-col items-center justify-center -rotate-12 scale-150 whitespace-nowrap leading-none"
            >
                <span
                    v-for="i in 20"
                    :key="i"
                    class="text-[15vh] font-black text-black tracking-tighter"
                >
                    KONEKTO KONEKTO KONEKTO
                </span>
            </div>
        </div>

        <!-- Navbar -->
        <header
            class="sticky top-0 z-50 w-full bg-[#FDFCF8] border-b-2 border-black px-6 py-4 flex items-center justify-between"
        >
            <div
                class="flex items-center gap-2 cursor-pointer"
                @click="handleHomeStart"
            >
                <div
                    class="flex h-10 w-10 items-center justify-center bg-primary text-white border border-black shadow-[2px_2px_0px_0px_rgba(0,0,0,1)]"
                >
                    <LayoutDashboard class="h-6 w-6" />
                </div>
                <h1
                    class="text-xl font-black tracking-tight uppercase text-black hidden sm:block"
                >
                    Konekto.
                </h1>
            </div>

            <div
                class="text-xs font-mono font-bold uppercase tracking-widest text-gray-500"
            >
                Registering as:
                <span class="text-black bg-yellow-300 px-1 border border-black"
                    >Membership Access</span
                >
            </div>
        </header>

        <!-- Main Content -->
        <main
            class="flex-1 w-full max-w-4xl mx-auto px-4 py-12 md:py-16 relative z-10"
        >
            <div
                class="bg-white border-2 border-black shadow-[8px_8px_0px_0px_#000000] p-8 md:p-12 relative"
            >
                <!-- Hero Section -->
                <div class="mb-10 text-center">
                    <h1
                        class="text-4xl md:text-6xl font-black uppercase tracking-tighter leading-none mb-4"
                    >
                        Join The
                        <span
                            class="text-transparent"
                            style="-webkit-text-stroke: 2px black"
                            >Network</span
                        >
                    </h1>
                    <p class="text-gray-600 font-medium max-w-lg mx-auto">
                        Create your profile to access world-class mentorship.
                    </p>
                </div>

                <form @submit.prevent="submit" class="space-y-8 mt-8">
                    <div
                        class="space-y-6 animate-in fade-in slide-in-from-bottom-4 duration-500"
                    >
                        <!-- Name & Email Grid -->
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <!-- Name -->
                            <div class="space-y-2">
                                <label
                                    class="font-mono text-xs font-bold uppercase tracking-widest text-black"
                                    for="name"
                                    >Full Name</label
                                >
                                <div class="relative group">
                                    <input
                                        type="text"
                                        id="name"
                                        required
                                        v-model="form.name"
                                        class="block w-full border-2 border-black bg-white p-4 text-sm font-bold placeholder:font-normal placeholder:text-gray-400 focus:outline-none focus:shadow-[4px_4px_0px_0px_#135bec] transition-all"
                                        :class="{
                                            'border-red-500 ring-2 ring-red-200':
                                                form.errors.name,
                                        }"
                                        placeholder="E.g. John Doe"
                                    />
                                    <div
                                        class="absolute inset-y-0 right-0 pr-4 flex items-center pointer-events-none"
                                    >
                                        <User class="h-5 w-5 text-black" />
                                    </div>
                                </div>
                                <p
                                    v-if="form.errors.name"
                                    class="text-xs text-red-500 font-bold flex items-center gap-1 mt-1"
                                >
                                    <AlertCircle class="h-3 w-3" />
                                    {{ form.errors.name }}
                                </p>
                            </div>

                            <!-- Email -->
                            <div class="space-y-2">
                                <label
                                    class="font-mono text-xs font-bold uppercase tracking-widest text-black"
                                    for="email"
                                    >Email Address</label
                                >
                                <div class="relative group">
                                    <input
                                        type="email"
                                        id="email"
                                        required
                                        v-model="form.email"
                                        class="block w-full border-2 border-black bg-white p-4 text-sm font-bold placeholder:font-normal placeholder:text-gray-400 focus:outline-none focus:shadow-[4px_4px_0px_0px_#135bec] transition-all"
                                        :class="{
                                            'border-red-500 ring-2 ring-red-200':
                                                form.errors.email,
                                        }"
                                        placeholder="name@email.com"
                                    />
                                    <div
                                        class="absolute inset-y-0 right-0 pr-4 flex items-center pointer-events-none"
                                    >
                                        <Mail class="h-5 w-5 text-black" />
                                    </div>
                                </div>
                                <p
                                    v-if="form.errors.email"
                                    class="text-xs text-red-500 font-bold flex items-center gap-1 mt-1"
                                >
                                    <AlertCircle class="h-3 w-3" />
                                    {{ form.errors.email }}
                                </p>
                            </div>
                        </div>

                        <!-- Password -->
                        <div class="space-y-2">
                            <label
                                class="font-mono text-xs font-bold uppercase tracking-widest text-black"
                                for="password"
                                >Password</label
                            >
                            <div class="relative group">
                                <input
                                    :type="showPassword ? 'text' : 'password'"
                                    id="password"
                                    required
                                    v-model="form.password"
                                    class="block w-full border-2 border-black bg-white p-4 text-sm font-bold placeholder:font-normal placeholder:text-gray-400 focus:outline-none focus:shadow-[4px_4px_0px_0px_#135bec] transition-all"
                                    :class="{
                                        'border-red-500 ring-2 ring-red-200':
                                            form.errors.password,
                                    }"
                                    placeholder="Create a strong password"
                                />
                                <button
                                    type="button"
                                    @click="showPassword = !showPassword"
                                    class="absolute inset-y-0 right-0 pr-4 flex items-center text-gray-400 hover:text-black transition-colors cursor-pointer"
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
                                class="text-xs text-red-500 font-bold flex items-center gap-1 mt-1"
                            >
                                <AlertCircle class="h-3 w-3" />
                                {{ form.errors.password }}
                            </p>
                            <PasswordStrengthIndicator
                                :password="form.password"
                                class="mt-2"
                            />
                            <p
                                class="text-[10px] font-mono text-gray-500 mt-1 uppercase"
                            >
                                MUST BE AT LEAST 8 CHARACTERS WITH SYMBOLS.
                            </p>
                        </div>
                    </div>

                    <!-- Honeypot -->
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

                    <!-- Submit Button -->
                    <button
                        type="submit"
                        :disabled="form.processing"
                        class="w-full bg-primary border-2 border-black p-5 text-white font-black uppercase tracking-widest shadow-[6px_6px_0px_0px_#000000] hover:shadow-[8px_8px_0px_0px_#000000] hover:-translate-y-1 transition-all active:translate-y-0 active:shadow-none disabled:opacity-70 disabled:cursor-not-allowed group relative overflow-hidden"
                    >
                        <span
                            class="relative z-10 flex items-center justify-center gap-3"
                        >
                            <Loader2
                                v-if="form.processing"
                                class="h-5 w-5 animate-spin"
                            />
                            <span>{{
                                form.processing
                                    ? "Processing..."
                                    : "Complete Registration"
                            }}</span>
                            <span
                                v-if="!form.processing"
                                class="group-hover:translate-x-2 transition-transform"
                            >
                                <ArrowRight class="h-6 w-6" />
                            </span>
                        </span>
                    </button>

                    <!-- Divider -->
                    <div
                        class="animate-in fade-in slide-in-from-bottom-2 duration-700"
                    >
                        <div class="relative flex py-5 items-center">
                            <div class="grow border-t-2 border-black"></div>
                            <span
                                class="shrink-0 mx-4 text-xs font-bold uppercase tracking-widest text-gray-500"
                                >Or Join With</span
                            >
                            <div class="grow border-t-2 border-black"></div>
                        </div>

                        <!-- Google Button -->
                        <a
                            href="/auth/google"
                            class="flex items-center justify-center gap-3 w-full bg-white border-2 border-black p-4 font-bold uppercase tracking-wide shadow-[4px_4px_0px_0px_#000000] hover:shadow-[6px_6px_0px_0px_#000000] hover:-translate-y-0.5 transition-all group cursor-pointer"
                        >
                            <svg
                                class="h-5 w-5 grayscale group-hover:grayscale-0 transition-all"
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
                        </a>

                        <!-- Login Link -->
                        <div class="mt-8 text-center">
                            <p class="text-sm font-medium text-gray-600">
                                Already have an account?
                                <button
                                    type="button"
                                    @click="isLoginModalOpen = true"
                                    class="ml-2 font-black text-black uppercase underline hover:text-primary transition-colors decoration-2 underline-offset-4"
                                >
                                    Log In
                                </button>
                            </p>
                        </div>
                    </div>
                </form>
            </div>
        </main>

        <LoginModal
            :show="isLoginModalOpen"
            @close="isLoginModalOpen = false"
        />
    </div>
</template>
