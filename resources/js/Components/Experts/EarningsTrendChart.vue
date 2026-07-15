<script setup lang="ts">
import { computed, ref, shallowRef, onMounted } from "vue";
import {
  TrendingUp,
  Sparkles
} from "lucide-vue-next";
import type { ExpertDashboardEarningsSummary } from "@/types/expert-dashboard";

const props = defineProps<{
  earningsSummary: ExpertDashboardEarningsSummary;
}>();

const formatCurrency = (value: number) => {
  return new Intl.NumberFormat("id-ID", {
    style: "currency",
    currency: "IDR",
    minimumFractionDigits: 0,
  }).format(value);
};

const isMounted = ref(false);
const chartComponent = shallowRef<any>(null);

onMounted(async () => {
  const module = await import("vue3-apexcharts");
  chartComponent.value = module.default;
  isMounted.value = true;
});

const values = computed(() => {
  const lastMonth = Number(props.earningsSummary.last_month) || 0;
  const last7Days = Number(props.earningsSummary.last_7_days) || 0;
  const thisMonth = Number(props.earningsSummary.this_month) || 0;
  const total = Number(props.earningsSummary.total_earnings) || 0;

  return [
    { label: "Bulan Lalu", value: lastMonth },
    { label: "7 Hari Terakhir", value: last7Days },
    { label: "Bulan Ini", value: thisMonth },
    { label: "Total Akumulasi", value: total }
  ];
});

const chartSeries = computed(() => [
  {
    name: "Pendapatan",
    data: values.value.map(v => v.value),
  },
]);

const chartOptions = computed(() => ({
  chart: {
    type: "area",
    toolbar: { show: false },
    zoom: { enabled: false },
    sparkline: { enabled: false },
    animations: {
      enabled: true,
      easing: "easeinout",
      speed: 800,
    },
  },
  colors: ["#6366f1"],
  stroke: {
    curve: "smooth",
    width: 3,
  },
  fill: {
    type: "gradient",
    gradient: {
      shadeIntensity: 1,
      opacityFrom: 0.35,
      opacityTo: 0.02,
      stops: [0, 100],
      colorStops: [
        {
          offset: 0,
          color: "#6366f1",
          opacity: 0.3,
        },
        {
          offset: 100,
          color: "#ec4899",
          opacity: 0.0,
        },
      ],
    },
  },
  markers: {
    size: 5,
    colors: ["#e0e7ff"],
    strokeColors: "#6366f1",
    strokeWidth: 2,
    hover: {
      size: 7,
      sizeOffset: 3,
    },
  },
  grid: {
    borderColor: "rgba(148, 163, 184, 0.12)",
    strokeDashArray: 4,
    xaxis: { lines: { show: false } },
    yaxis: { lines: { show: true } },
    padding: {
      top: 10,
      right: 15,
      bottom: 0,
      left: 15,
    },
  },
  xaxis: {
    categories: values.value.map(v => v.label),
    axisBorder: { show: false },
    axisTicks: { show: false },
    labels: {
      style: {
        colors: "rgba(71, 85, 105, 0.8)",
        fontSize: "10px",
        fontFamily: "Outfit, Inter, sans-serif",
        fontWeight: 600,
      },
    },
  },
  yaxis: {
    labels: { show: false },
    axisBorder: { show: false },
    axisTicks: { show: false },
  },
  tooltip: {
    enabled: true,
    theme: "dark",
    custom: function ({ series, seriesIndex, dataPointIndex, w }: any) {
      const val = series[seriesIndex][dataPointIndex];
      const label = w.globals.categoryHeaders[dataPointIndex];
      return `
        <div class="bg-indigo-950 border border-indigo-500/30 rounded-xl p-2.5 shadow-xl text-center pointer-events-none select-none min-w-[130px] font-sans">
          <div class="text-[9px] font-bold tracking-wider text-indigo-200/90 uppercase">${label}</div>
          <div class="text-xs font-black text-white mt-1 font-mono">${formatCurrency(val)}</div>
        </div>
      `;
    },
  },
}));
</script>

<template>
  <div class="rounded-2xl border border-outline-variant bg-surface-container-lowest p-6 shadow-modern-sm space-y-6">
    <div class="flex items-center justify-between">
      <div class="space-y-1">
        <p class="text-[10px] font-bold uppercase tracking-wider text-on-surface-variant flex items-center gap-1">
          <Sparkles class="h-3 w-3 text-primary animate-pulse" />
          Analytics Visual
        </p>
        <h3 class="text-base font-bold text-on-surface flex items-center gap-2">
          Tren Pendapatan Sesi
        </h3>
      </div>
      
      <!-- Growth Pill Indicator -->
      <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 dark:bg-emerald-950/40 px-2.5 py-1 text-xs font-bold text-emerald-600 border border-emerald-100 dark:border-emerald-900">
        <TrendingUp class="h-3.5 w-3.5" />
        Aktif
      </span>
    </div>

    <!-- Chart Visual Wrapper -->
    <div class="relative w-full overflow-hidden select-none min-h-[200px] flex items-center justify-center">
      <component
        :is="chartComponent"
        v-if="isMounted && chartComponent"
        type="area"
        height="200"
        width="100%"
        :options="chartOptions"
        :series="chartSeries"
      />
      <!-- Empty State Overlay if no earnings -->
      <div v-if="isMounted && chartComponent && (Number(earningsSummary.total_earnings) || 0) === 0" class="absolute inset-0 bg-surface-container-lowest/70 backdrop-blur-[1px] flex flex-col items-center justify-center p-4 text-center">
        <p class="text-xs font-semibold text-on-surface-variant max-w-[280px]">
          Belum ada grafik tren. Mulai konfirmasi order dan jalankan sesi berbayar pertama Anda untuk mengaktifkan grafik.
        </p>
      </div>
      <!-- Loading Skeleton/Placeholder during client-side hydration -->
      <div v-else class="h-[200px] w-full flex items-center justify-center text-xs font-medium text-on-surface-variant/50">
        Loading analytics...
      </div>
    </div>

    <!-- Details footer -->
    <div class="grid grid-cols-2 gap-4 pt-4 border-t border-outline-variant/60 text-xs">
      <div>
        <span class="text-on-surface-variant font-medium block">Total Pendapatan Terbayar</span>
        <span class="font-bold text-on-surface text-sm mt-0.5 block">
          {{ formatCurrency(Number(earningsSummary.total_earnings) || 0) }}
        </span>
      </div>
      <div>
        <span class="text-on-surface-variant font-medium block">Estimasi Dana Tertunda</span>
        <span class="font-bold text-primary text-sm mt-0.5 block">
          {{ formatCurrency(Number(earningsSummary.pending_balance) || 0) }}
        </span>
      </div>
    </div>
  </div>
</template>

<style scoped>
</style>
