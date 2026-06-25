<script setup lang="ts">
import { Head, Link, router } from "@inertiajs/vue3";
import { ref } from "vue";
import { Mail, CheckCircle, ArrowLeft } from "lucide-vue-next";

interface Props {
  email: string;
  status: string | null;
}

const props = defineProps<Props>();

const showSentMessage = ref(props.status === "verification-link-sent");

const resendVerification = () => {
  router.post(
    route("verification.send"),
    {},
    {
      preserveScroll: true,
      onSuccess: () => {
        showSentMessage.value = true;
      },
    },
  );
};
</script>

<template>
  <div>
    <Head title="Verify Email — Konekto" />

    <div
      class="min-h-screen w-full bg-[#FDFCF8] flex flex-col relative font-sans overflow-hidden text-black"
    >
      <!-- Watermark -->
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

      <!-- Header -->
      <header
        class="sticky top-0 z-50 w-full bg-[#FDFCF8] border-b-2 border-black px-6 py-4 flex items-center justify-between"
      >
        <Link
          href="/"
          class="flex items-center gap-2 cursor-pointer hover:opacity-80 transition-opacity"
        >
          <div
            class="flex h-10 w-10 items-center justify-center bg-primary text-white border border-black shadow-[2px_2px_0px_0px_rgba(0,0,0,1)]"
          >
            <span class="material-symbols-outlined text-[24px]">hub</span>
          </div>
          <h1 class="text-xl font-black tracking-tight uppercase text-black hidden sm:block">
            Konekto.
          </h1>
        </Link>
      </header>

      <!-- Main -->
      <main class="flex-1 flex items-center justify-center px-4 py-16 relative z-10">
        <div class="w-full max-w-md">
          <div
            class="bg-white border-2 border-black shadow-[8px_8px_0px_0px_#000000] p-10 text-center"
          >
            <!-- Icon -->
            <div
              class="w-24 h-24 border-2 border-black bg-primary flex items-center justify-center mx-auto mb-8 shadow-[6px_6px_0px_0px_#000]"
            >
              <Mail class="h-12 w-12 text-white" />
            </div>

            <h1
              class="text-3xl md:text-4xl font-black uppercase tracking-tighter leading-none mb-4"
            >
              Cek Email
              <span class="text-transparent block" style="-webkit-text-stroke: 2px black">
                Anda
              </span>
            </h1>

            <p class="text-gray-600 font-medium leading-relaxed mb-2">
              Kami telah mengirimkan link verifikasi ke
            </p>
            <p class="font-black text-black text-lg break-all mb-8">{{ email }}</p>

            <!-- Success flash -->
            <Transition name="slide-down">
              <div
                v-if="showSentMessage"
                class="flex items-center gap-2 border-2 border-green-500 bg-green-50 px-4 py-3 mb-6 text-left"
              >
                <CheckCircle class="h-5 w-5 text-green-600 shrink-0" />
                <span class="text-sm font-bold text-green-800">
                  Email verifikasi telah dikirim ulang!
                </span>
              </div>
            </Transition>

            <!-- Resend button -->
            <button
              type="button"
              @click="resendVerification"
              class="w-full bg-primary border-2 border-black p-5 text-white font-black uppercase tracking-widest shadow-[6px_6px_0px_0px_#000000] hover:shadow-[8px_8px_0px_0px_#000000] hover:-translate-y-1 transition-all active:translate-y-0 active:shadow-none mb-4"
            >
              Kirim Ulang Email Verifikasi
            </button>

            <!-- Back to review -->
            <Link
              :href="route('expert.onboarding.review')"
              class="flex items-center justify-center gap-2 w-full border-2 border-black p-4 font-bold uppercase tracking-widest hover:bg-black hover:text-white transition-all"
            >
              <ArrowLeft class="h-4 w-4" />
              Kembali ke Review
            </Link>

            <p class="mt-6 text-xs font-mono text-gray-400 uppercase tracking-widest">
              Tidak menerima email? Periksa folder spam Anda.
            </p>
          </div>
        </div>
      </main>
    </div>
  </div>
</template>

<style scoped>
.slide-down-enter-active,
.slide-down-leave-active {
  transition:
    opacity 0.3s ease,
    transform 0.3s ease;
}
.slide-down-enter-from,
.slide-down-leave-to {
  opacity: 0;
  transform: translateY(-8px);
}
</style>
