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

const noiseTexture = `url("data:image/svg+xml,%3Csvg viewBox='0 0 200 200' xmlns='http://www.w3.org/2000/svg'%3E%3Cfilter id='noiseFilter'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='0.65' numOctaves='3' stitchTiles='stitch'/%3E%3C/filter%3E%3Crect width='100%25' height='100%25' filter='url(%23noiseFilter)' opacity='1'/%3E%3C/svg%3E")`;
</script>

<template>
    <Head title="Forgot Password" />

    <div
        class="min-h-screen w-full bg-[#FDFCF8] flex flex-col items-center justify-center p-6 relative font-sans overflow-hidden"
    >
        <!-- Noise Texture -->
        <div
            class="fixed inset-0 z-0 opacity-[0.03] pointer-events-none mix-blend-multiply"
            :style="{ backgroundImage: noiseTexture }"
        ></div>

        <!-- Background Text Pattern -->
        <div
            class="fixed inset-0 z-0 flex items-center justify-center overflow-hidden pointer-events-none select-none opacity-[0.02]"
        >
            <div
                class="flex flex-col items-center justify-center -rotate-12 scale-150 whitespace-nowrap leading-none"
            >
                <span
                    v-for="i in 15"
                    :key="i"
                    class="text-[12vh] font-black text-black tracking-tighter"
                >
                    RECOVER RECOVER RECOVER
                </span>
            </div>
        </div>

        <!-- Navbar Minimal -->
        <nav class="absolute top-0 left-0 w-full p-6 lg:p-8 z-20">
            <Link href="/" class="flex items-center gap-2 cursor-pointer">
                <div
                    class="flex h-10 w-10 items-center justify-center bg-primary text-white border border-black shadow-[2px_2px_0px_0px_rgba(0,0,0,1)]"
                >
                    <span class="material-symbols-outlined text-[24px]"
                        >hub</span
                    >
                </div>
                <h1
                    class="text-xl font-black tracking-tight uppercase text-black"
                >
                    Konekto.
                </h1>
            </Link>
        </nav>

        <!-- Main Card -->
        <div
            class="w-full max-w-md bg-white border-2 border-black shadow-[8px_8px_0px_0px_#000] p-8 md:p-10 relative z-10 animate-in fade-in zoom-in duration-300"
        >
            <!-- Success State -->
            <div
                v-if="status"
                class="text-center animate-in fade-in slide-in-from-right-8 duration-300"
            >
                <div
                    class="mb-8 mx-auto h-20 w-20 bg-green-400 border-2 border-black flex items-center justify-center text-black shadow-[4px_4px_0px_0px_#000]"
                >
                    <CheckCircle class="w-10 h-10" />
                </div>

                <h2
                    class="text-3xl font-black uppercase tracking-tighter text-black mb-2 leading-none"
                >
                    Check your email
                </h2>
                <div class="bg-gray-100 border-2 border-black p-4 mb-6">
                    <p
                        class="text-gray-600 font-medium text-sm leading-relaxed"
                    >
                        {{ status }}
                    </p>
                </div>

                <a
                    href="https://mail.google.com"
                    target="_blank"
                    class="w-full block text-center bg-black text-white border-2 border-black p-4 font-black uppercase tracking-widest shadow-[4px_4px_0px_0px_#135bec] hover:translate-y-[-2px] hover:shadow-[6px_6px_0px_0px_#135bec] transition-all mb-4"
                >
                    Open Email App
                </a>

                <div
                    class="mt-4 text-xs font-bold uppercase tracking-wide text-gray-500"
                >
                    Didn't receive the email?{' '}
                    <button
                        @click="submit"
                        class="text-black underline hover:text-primary transition-colors decoration-2 underline-offset-2"
                        :disabled="form.processing"
                    >
                        Click to resend
                    </button>
                </div>

                <div
                    class="mt-8 pt-6 border-t-2 border-black border-dashed flex justify-center"
                >
                    <Link
                        href="/?login=true"
                        class="flex items-center gap-2 text-xs font-black uppercase tracking-widest text-gray-500 hover:text-black transition-colors group"
                    >
                        <ArrowLeft
                            class="w-4 h-4 group-hover:-translate-x-1 transition-transform"
                        />
                        Back to log in
                    </Link>
                </div>
            </div>

            <!-- Form State -->
            <template v-else>
                <div class="mb-8 flex justify-center">
                    <div
                        class="h-20 w-20 bg-yellow-300 border-2 border-black flex items-center justify-center text-black shadow-[4px_4px_0px_0px_#000]"
                    >
                        <KeyRound class="w-10 h-10" />
                    </div>
                </div>

                <h2
                    class="text-3xl font-black text-center uppercase tracking-tighter text-black mb-2 leading-none"
                >
                    Forgot Password?
                </h2>
                <p
                    class="text-center font-medium text-gray-500 mb-8 leading-relaxed max-w-xs mx-auto"
                >
                    Enter your email and we'll send you instructions to reset
                    your password.
                </p>

                <form @submit.prevent="submit" class="space-y-6">
                    <div class="space-y-1">
                        <label
                            class="font-mono text-xs font-bold uppercase tracking-widest text-black"
                            for="email"
                            >Email Address</label
                        >
                        <div class="relative group">
                            <div
                                class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3"
                            >
                                <Mail class="h-5 w-5 text-black" />
                            </div>
                            <input
                                type="email"
                                id="email"
                                required
                                v-model="form.email"
                                autofocus
                                autocomplete="username"
                                class="block w-full border-2 border-black bg-white p-3 pl-10 text-sm font-bold placeholder:font-normal placeholder:text-gray-400 focus:outline-none focus:shadow-[4px_4px_0px_0px_#135bec] transition-all"
                                :class="{
                                    'border-red-500 focus:shadow-[4px_4px_0px_0px_#ef4444]':
                                        form.errors.email,
                                }"
                                placeholder="Enter your email"
                            />
                        </div>
                        <p
                            v-if="form.errors.email"
                            class="mt-1 text-xs font-bold text-red-600 bg-red-100 p-1 border border-red-500 inline-block"
                        >
                            {{ form.errors.email }}
                        </p>
                    </div>

                    <button
                        type="submit"
                        :disabled="form.processing || !form.email"
                        class="w-full bg-black text-white border-2 border-black p-4 font-black uppercase tracking-widest shadow-[4px_4px_0px_0px_#135bec] hover:translate-y-[-2px] hover:shadow-[6px_6px_0px_0px_#135bec] transition-all disabled:opacity-70 disabled:cursor-not-allowed flex items-center justify-center gap-2 active:translate-y-0 active:shadow-none"
                    >
                        <Loader2
                            v-if="form.processing"
                            class="h-5 w-5 animate-spin"
                        />
                        <span v-else>Reset Password</span>
                    </button>
                </form>

                <div
                    class="mt-8 pt-6 border-t-2 border-black border-dashed flex justify-center"
                >
                    <Link
                        href="/?login=true"
                        class="flex items-center gap-2 text-xs font-black uppercase tracking-widest text-gray-500 hover:text-black transition-colors group"
                    >
                        <ArrowLeft
                            class="w-4 h-4 group-hover:-translate-x-1 transition-transform"
                        />
                        Back to log in
                    </Link>
                </div>
            </template>
        </div>
    </div>
</template>
