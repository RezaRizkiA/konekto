<script setup lang="ts">
import { Head, Link } from "@inertiajs/vue3";
import { Clock, AlertTriangle, Mail } from "lucide-vue-next";

interface Props {
  name: string;
  email: string;
  status: 'pending' | 'rejected';
}

defineProps<Props>();
</script>

<template>
  <div>
    <Head :title="status === 'pending' ? 'Application Under Review — Konekto' : 'Application Rejected — Konekto'" />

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
        <div class="w-full max-w-lg">
          <!-- PENDING state -->
          <div
            v-if="status === 'pending'"
            class="bg-white border-2 border-black shadow-[8px_8px_0px_0px_#000000] p-10 text-center"
          >
            <!-- Icon -->
            <div
              class="w-24 h-24 border-2 border-black bg-amber-400 flex items-center justify-center mx-auto mb-8 shadow-[6px_6px_0px_0px_#000]"
            >
              <Clock class="h-12 w-12 text-black" />
            </div>

            <h1
              class="text-3xl md:text-4xl font-black uppercase tracking-tighter leading-none mb-4"
            >
              Aplikasi Sedang
              <span class="text-transparent block" style="-webkit-text-stroke: 2px black">
                Direview
              </span>
            </h1>

            <p class="text-gray-600 font-medium leading-relaxed mb-4">
              Halo <span class="font-bold text-black">{{ name }}</span>, terima kasih telah
              mendaftar sebagai expert!
            </p>
            <p class="text-gray-600 font-medium leading-relaxed">
              Tim kami akan mereview profil Anda dan mengirimkan notifikasi ke
              <span class="font-bold text-black">{{ email }}</span> dalam
              <span class="font-black text-black">1–3 hari kerja</span>.
            </p>

            <div
              class="mt-8 border-2 border-dashed border-gray-300 p-4 bg-gray-50 text-left space-y-2"
            >
              <p class="font-mono text-xs font-bold uppercase tracking-widest text-gray-500 mb-3">
                Apa yang terjadi selanjutnya?
              </p>
              <div class="flex items-start gap-2 text-sm text-gray-700">
                <span class="w-5 h-5 bg-black text-white text-xs font-black flex items-center justify-center shrink-0 mt-0.5">1</span>
                <span>Tim Konekto akan memeriksa kelengkapan dan keaslian profil Anda.</span>
              </div>
              <div class="flex items-start gap-2 text-sm text-gray-700">
                <span class="w-5 h-5 bg-black text-white text-xs font-black flex items-center justify-center shrink-0 mt-0.5">2</span>
                <span>Anda akan menerima email notifikasi persetujuan atau permintaan revisi.</span>
              </div>
              <div class="flex items-start gap-2 text-sm text-gray-700">
                <span class="w-5 h-5 bg-black text-white text-xs font-black flex items-center justify-center shrink-0 mt-0.5">3</span>
                <span>Setelah disetujui, profil Anda akan tampil di direktori expert Konekto.</span>
              </div>
            </div>
          </div>

          <!-- REJECTED state -->
          <div
            v-else
            class="bg-white border-2 border-black shadow-[8px_8px_0px_0px_#000000] p-10 text-center"
          >
            <!-- Icon -->
            <div
              class="w-24 h-24 border-2 border-black bg-red-400 flex items-center justify-center mx-auto mb-8 shadow-[6px_6px_0px_0px_#000]"
            >
              <AlertTriangle class="h-12 w-12 text-white" />
            </div>

            <h1
              class="text-3xl md:text-4xl font-black uppercase tracking-tighter leading-none mb-4"
            >
              Aplikasi
              <span class="text-transparent block" style="-webkit-text-stroke: 2px black">
                Ditolak
              </span>
            </h1>

            <p class="text-gray-600 font-medium leading-relaxed mb-8">
              Maaf <span class="font-bold text-black">{{ name }}</span>, aplikasi Anda tidak dapat
              disetujui saat ini. Silakan hubungi tim kami untuk informasi lebih lanjut mengenai
              alasan penolakan dan langkah selanjutnya.
            </p>

            <div class="flex flex-col sm:flex-row gap-4">
              <a
                href="mailto:support@konekto.id"
                class="flex-1 flex items-center justify-center gap-2 border-2 border-black p-4 font-bold uppercase tracking-widest hover:bg-black hover:text-white transition-all"
              >
                <Mail class="h-5 w-5" />
                Hubungi Support
              </a>
              <Link
                :href="route('expert.onboarding.profile')"
                class="flex-1 bg-primary border-2 border-black p-4 text-white font-black uppercase tracking-widest shadow-[4px_4px_0px_0px_#000000] hover:shadow-[6px_6px_0px_0px_#000000] hover:-translate-y-1 transition-all active:translate-y-0 active:shadow-none text-center"
              >
                Perbarui Profil
              </Link>
            </div>
          </div>
        </div>
      </main>
    </div>
  </div>
</template>
