<script setup lang="ts">
interface ActivityItem {
  title: string;
  description: string;
  time: string;
  tone: "success" | "info" | "warning";
}

const activities: ActivityItem[] = [
  {
    title: "Booking BK-001 berhasil dibuat",
    description: "Konfirmasi reservasi Anda telah berhasil diproses oleh sistem.",
    time: "Baru saja",
    tone: "success",
  },
  {
    title: "Expert telah mengonfirmasi sesi",
    description: "Jadwal telah disetujui oleh Dr. Aris Setiawan.",
    time: "2 jam yang lalu",
    tone: "info",
  },
  {
    title: "Link meeting tersedia",
    description: "Tautan akses video conference telah dikirimkan ke email Anda.",
    time: "5 jam yang lalu",
    tone: "warning",
  },
];

const toneClasses: Record<ActivityItem["tone"], string> = {
  success: "bg-success group-hover:scale-125 transition-transform",
  info: "bg-tertiary group-hover:scale-125 transition-transform",
  warning: "bg-warning group-hover:scale-125 transition-transform",
};
</script>

<template>
  <div class="rounded-lg border border-outline-variant bg-surface-container-lowest px-7 py-9 shadow-modern-sm">
    <ol class="relative space-y-10 before:absolute before:left-2.25 before:top-3 before:h-[calc(100%-1.25rem)] before:w-px before:bg-outline-variant">
      <li
        v-for="activity in activities"
        :key="activity.title"
        class="group relative min-w-0 pl-10">
        <span
          :class="[
            'absolute left-0 top-0.5 z-10 flex h-5 w-5 items-center justify-center rounded-full bg-surface-container',
          ]">
          <span :class="['h-2.5 w-2.5 rounded-full', toneClasses[activity.tone]]"></span>
        </span>

        <div class="min-w-0 flex-1">
          <h3
            class="text-base font-medium leading-6 text-on-surface"
            :title="activity.title">
            {{ activity.title }}
          </h3>
          <span class="mt-0.5 block text-xs leading-5 text-on-surface-variant">
            {{ activity.time }}
          </span>
          <p
            class="mt-1.5 text-sm leading-6 text-on-surface"
            :title="activity.description">
            {{ activity.description }}
          </p>
        </div>
      </li>
    </ol>

    <div class="mt-11 border-t border-outline-variant pt-5 text-center">
      <a
        href="#"
        class="text-sm font-medium text-on-surface transition-colors hover:text-primary">
        Lihat Semua Aktivitas
      </a>
    </div>
  </div>
</template>
