<script setup lang="ts">
import {
  Award,
  CheckSquare,
  FileText,
  Paperclip,
  RefreshCw,
  Star,
} from "lucide-vue-next";
import type { Component } from "vue";
import type { BookingShow } from "@/types";

const props = defineProps<{
  booking: BookingShow;
}>();

const outcomeItems: Array<{
  key: string;
  title: string;
  description: string;
  icon: Component;
}> = [
  {
    key: "summary",
    title: "Summary",
    description: "Ringkasan konsultasi akan tersedia setelah sesi selesai.",
    icon: FileText,
  },
  {
    key: "recommendations",
    title: "Recommendations",
    description: "Rekomendasi expert dan langkah lanjutan dari sesi.",
    icon: CheckSquare,
  },
  {
    key: "attachments",
    title: "Attachments",
    description: "Dokumen, template, atau deliverables yang dibagikan expert.",
    icon: Paperclip,
  },
  {
    key: "certificate",
    title: "Certificate",
    description: "Sertifikat atau bukti partisipasi jika tersedia untuk paket ini.",
    icon: Award,
  },
  {
    key: "follow-up",
    title: "Follow-up Session",
    description: "Jadwalkan sesi lanjutan dari hasil konsultasi.",
    icon: RefreshCw,
  },
  {
    key: "review",
    title: "Rating & Review",
    description: "Berikan ulasan setelah sesi benar-benar selesai.",
    icon: Star,
  },
];
</script>

<template>
  <section
    class="rounded-lg border border-outline-variant bg-surface-container-lowest p-6 shadow-modern-sm">
    <div class="flex flex-col gap-4 md:flex-row md:items-start md:justify-between">
      <div>
        <p
          class="text-xs font-semibold uppercase tracking-widest text-on-surface-variant">
          Consultation Outcomes
        </p>
        <h2 class="mt-2 text-2xl font-semibold text-on-surface">
          Hasil konsultasi
        </h2>
        <p class="mt-2 max-w-2xl text-sm leading-6 text-on-surface-variant">
          Area ini khusus untuk value setelah sesi: summary, rekomendasi,
          deliverables, follow-up, dan review.
        </p>
      </div>

      <span
        class="inline-flex rounded-full bg-surface-container px-3 py-1 text-xs font-semibold text-on-surface-variant">
        {{ props.booking.status === "completed" ? "Siap ditinjau" : "Tersedia setelah sesi" }}
      </span>
    </div>

    <div
      v-if="props.booking.status !== 'completed'"
      class="mt-6 rounded-lg border border-dashed border-outline-variant bg-surface-container-low p-5">
      <h3 class="font-semibold text-on-surface">Belum ada outcome</h3>
      <p class="mt-2 text-sm leading-6 text-on-surface-variant">
        Outcome belum relevan sebelum sesi selesai. Untuk meeting, reschedule,
        atau status live session, gunakan tab Session. Untuk support, refund,
        dan audit trail, gunakan tab Activity.
      </p>
    </div>

    <div class="mt-6 grid gap-4 md:grid-cols-2 xl:grid-cols-3">
      <article
        v-for="item in outcomeItems"
        :key="item.key"
        class="rounded-lg border border-outline-variant bg-surface-container-low p-4">
        <div class="flex items-center gap-3">
          <span
            class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-surface-container-lowest text-primary">
            <component
              :is="item.icon"
              class="h-5 w-5" />
          </span>
          <h3 class="font-semibold text-on-surface">{{ item.title }}</h3>
        </div>
        <p class="mt-3 text-sm leading-6 text-on-surface-variant">
          {{ item.description }}
        </p>
      </article>
    </div>
  </section>
</template>
