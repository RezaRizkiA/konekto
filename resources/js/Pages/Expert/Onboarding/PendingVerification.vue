<script setup lang="ts">
import { Head, Link, usePage } from "@inertiajs/vue3";
import { Hourglass, Info, ArrowRight, Hub } from "lucide-vue-next";

// Mengambil nama user dari props global Inertia (opsional, untuk personalisasi)
const user = usePage().props.auth.user;
</script>

<template>
  <Head title="Application Pending" />

  <div
    class="min-h-screen w-full bg-[#FDFCF8] flex flex-col items-center justify-center relative font-sans overflow-hidden p-6">
    <div
      class="fixed inset-0 z-0 flex items-center justify-center overflow-hidden pointer-events-none select-none opacity-[0.03]">
      <div
        class="flex flex-col items-center justify-center -rotate-12 scale-150 whitespace-nowrap leading-none">
        <span
          v-for="i in 20"
          :key="i"
          class="text-[15vh] font-black text-black tracking-tighter">
          PENDING PENDING PENDING
        </span>
      </div>
    </div>

    <div
      class="absolute top-0 left-0 w-full p-6 flex justify-between items-center z-20">
      <Link
        href="/"
        class="flex items-center gap-2 hover:opacity-80 transition-opacity">
        <div
          class="flex h-10 w-10 items-center justify-center bg-primary text-white border border-black shadow-[2px_2px_0px_0px_rgba(0,0,0,1)]">
          <span class="material-symbols-outlined text-[24px]">hub</span>
        </div>
        <h1 class="text-xl font-black tracking-tight uppercase text-black">
          Konekto.
        </h1>
      </Link>
    </div>

    <div
      class="w-full max-w-lg bg-white border-2 border-black shadow-[8px_8px_0px_0px_#000000] p-8 md:p-12 relative z-10 animate-in fade-in zoom-in duration-300">
      <div class="w-16 h-2 bg-black mb-8"></div>

      <div
        class="inline-flex items-center gap-3 border-2 border-black bg-yellow-300 px-4 py-2 mb-6 shadow-[2px_2px_0px_0px_rgba(0,0,0,1)]">
        <Hourglass class="w-5 h-5 text-black animate-spin-slow" />
        <span class="text-xs font-black uppercase tracking-widest text-black"
          >Status: Pending Review</span
        >
      </div>

      <h1
        class="text-4xl md:text-5xl font-black uppercase tracking-tighter leading-[0.9] text-black mb-6">
        Application <br />
        <span class="text-transparent" style="-webkit-text-stroke: 1px black"
          >Received</span
        >
      </h1>

      <p class="text-gray-600 font-medium text-lg leading-relaxed mb-8">
        Hello {{ user?.name }}, your expert profile has been submitted. We are
        currently verifying your credentials to ensure the quality of our
        network.
      </p>

      <div class="border-2 border-black bg-gray-50 p-5 mb-8 relative">
        <div class="absolute top-0 right-0 w-3 h-3 bg-black"></div>

        <div class="flex gap-4 items-start">
          <div
            class="bg-primary text-white p-1 border border-black h-8 w-8 flex items-center justify-center shrink-0">
            <Info class="w-5 h-5" />
          </div>
          <div>
            <p
              class="font-mono text-xs font-bold uppercase tracking-widest text-black mb-1">
              System Protocol
            </p>
            <p class="text-sm text-gray-600 font-medium leading-snug">
              Verification typically takes
              <span class="text-black font-bold">24-48 hours</span>. You will
              receive an email notification once your full access is unlocked.
            </p>
          </div>
        </div>
      </div>

      <Link
        :href="route('expert.dashboard')"
        class="w-full bg-black text-white border-2 border-black p-4 font-black uppercase tracking-widest shadow-[4px_4px_0px_0px_#135bec] hover:-translate-y-0.5 hover:shadow-[6px_6px_0px_0px_#135bec] transition-all flex items-center justify-center gap-3 group active:translate-y-0 active:shadow-none">
        <span>Access Limited Dashboard</span>
        <ArrowRight
          class="w-6 h-6 group-hover:translate-x-1 transition-transform" />
      </Link>

      <div class="mt-6 text-center">
        <a
          href="mailto:support@konekto.id"
          class="text-xs font-bold uppercase tracking-widest text-gray-400 hover:text-primary transition-colors border-b-2 border-transparent hover:border-primary">
          Contact Support
        </a>
      </div>
    </div>
  </div>
</template>

<style scoped>
@keyframes spin-slow {
  from {
    transform: rotate(0deg);
  }
  to {
    transform: rotate(360deg);
  }
}
.animate-spin-slow {
  animation: spin-slow 3s linear infinite;
}
</style>
