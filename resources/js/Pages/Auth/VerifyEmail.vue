<script setup lang="ts">
import { computed, ref, onMounted, onUnmounted } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import { MailCheck, ArrowRight } from 'lucide-vue-next';
import { useLogout } from "@/composables/auth/useLogout";

const props = defineProps<{
    status?: string;
}>();

const form = useForm({});
const timeLeft = ref(0);
const { logout } = useLogout();
let intervalId: number | null = null;

const submit = () => {
    form.post(route('verification.send'), {
        onSuccess: () => {
            timeLeft.value = 60;
        }
    });
};

const verificationLinkSent = computed(
    () => props.status === 'verification-link-sent',
);

onMounted(() => {
    intervalId = window.setInterval(() => {
        if (timeLeft.value > 0) {
            timeLeft.value--;
        }
    }, 1000);
});

onUnmounted(() => {
    if (intervalId) clearInterval(intervalId);
});

const openMailClient = () => {
    window.open('https://mail.google.com', '_blank');
};

const noiseTexture = `url("data:image/svg+xml,%3Csvg viewBox='0 0 200 200' xmlns='http://www.w3.org/2000/svg'%3E%3Cfilter id='noiseFilter'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='0.65' numOctaves='3' stitchTiles='stitch'/%3E%3C/filter%3E%3Crect width='100%25' height='100%25' filter='url(%23noiseFilter)' opacity='1'/%3E%3C/svg%3E")`;
</script>

<template>
    <Head title="Email Verification" />

    <div class="min-h-screen w-full bg-[#FDFCF8] flex flex-col items-center justify-center relative font-sans overflow-hidden p-6">
        
        <!-- Noise Texture -->
        <div 
            class="fixed inset-0 z-0 opacity-[0.03] pointer-events-none mix-blend-multiply" 
            :style="{ backgroundImage: noiseTexture }"
        ></div>

        <!-- Background Text -->
        <div class="fixed inset-0 z-0 flex items-center justify-center overflow-hidden pointer-events-none select-none opacity-[0.03]">
            <div class="flex flex-col items-center justify-center -rotate-12 scale-150 whitespace-nowrap leading-none">
                <span v-for="i in 15" :key="i" class="text-[12vh] font-black text-black tracking-tighter">
                    VERIFY VERIFY VERIFY
                </span>
            </div>
        </div>

        <!-- Navbar Minimal -->
        <nav class="absolute top-0 left-0 w-full p-6 lg:p-8 z-50">
            <Link href="/" class="flex items-center gap-2 cursor-pointer">
                <div class="flex h-10 w-10 items-center justify-center bg-primary text-white border border-black shadow-[2px_2px_0px_0px_rgba(0,0,0,1)]">
                    <span class="material-symbols-outlined text-[24px]">hub</span>
                </div>
                <h1 class="text-xl font-black tracking-tight uppercase text-black">Konekto.</h1>
            </Link>
        </nav>

        <!-- Main Content Card -->
        <div class="w-full max-w-lg bg-white border-2 border-black shadow-[8px_8px_0px_0px_#000] p-8 md:p-12 relative z-10 flex flex-col items-center text-center animate-in fade-in zoom-in duration-300">
            
            <!-- Animated Icon -->
            <div class="mb-8 relative group">
                <div class="h-24 w-24 bg-blue-100 border-2 border-black flex items-center justify-center text-primary shadow-[4px_4px_0px_0px_#000] group-hover:translate-x-1 group-hover:translate-y-1 group-hover:shadow-none transition-all">
                    <MailCheck class="w-12 h-12 text-black" />
                </div>
                <div class="absolute -top-2 -right-2 w-4 h-4 bg-yellow-400 border-2 border-black"></div>
                <div class="absolute -bottom-2 -left-2 w-4 h-4 bg-black"></div>
            </div>

            <!-- Headline -->
            <h2 class="text-4xl font-black text-black uppercase tracking-tighter mb-4 leading-none">
                Verify Your Email
            </h2>

            <!-- Description -->
            <div class="bg-gray-50 border-2 border-black p-4 mb-8 w-full">
                <div v-if="verificationLinkSent" class="mb-4 text-sm font-bold text-green-600 uppercase tracking-wide">
                    A new verification link has been sent!
                </div>
                <p class="text-gray-600 font-medium text-sm leading-relaxed">
                    We've sent a verification link to your email.<br/>
                    Please click the link to activate your account.
                </p>
            </div>

            <!-- Primary Button -->
            <button 
                @click="openMailClient"
                class="w-full sm:w-auto min-w-65 group relative flex items-center justify-center gap-3 bg-black text-white border-2 border-black px-8 py-4 font-black uppercase tracking-widest shadow-[4px_4px_0px_0px_#135bec] hover:translate-y-[-2px] hover:shadow-[6px_6px_0px_0px_#135bec] transition-all active:translate-y-0 active:shadow-none"
            >
                <span>Open Gmail / Outlook</span>
                <ArrowRight class="w-5 h-5 transition-transform group-hover:translate-x-1" />
            </button>

            <!-- Secondary Action (Resend) -->
            <div class="mt-8 pt-6 border-t-2 border-black border-dashed w-full">
                <p class="text-xs font-bold uppercase tracking-wide text-gray-500">
                    Didn't receive the email?{' '}
                    <form @submit.prevent="submit" class="inline">
                        <button
                            type="submit"
                            :disabled="form.processing || timeLeft > 0"
                            class="ml-1 underline decoration-2 underline-offset-2 transition-colors"
                            :class="timeLeft > 0 ? 'text-gray-400 cursor-not-allowed no-underline' : 'text-black hover:text-primary'"
                        >
                            {{ timeLeft > 0 ? `Resend in ${timeLeft}s` : 'Resend Link' }}
                        </button>
                    </form>
                </p>
            </div>
            
            <div class="mt-6">
                <button
                    type="button"
                    class="text-xs font-bold text-gray-400 hover:text-black uppercase tracking-widest transition-colors"
                    @click="logout"
                >
                    Log Out
                </button>
            </div>

        </div>
    </div>
</template>
