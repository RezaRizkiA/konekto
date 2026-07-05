<script setup lang="ts">
import { ref, computed } from "vue";
import { useI18n } from "vue-i18n";
import { TrendingUp, BarChart3, HelpCircle } from "lucide-vue-next";

interface TrendPoint {
  label: string;
  gross: number;
  fee: number;
  earning: number;
  count: number;
}

interface SkillStat {
  name: string;
  count: number;
  revenue: number;
}

interface Props {
  trendData: TrendPoint[];
  topSkills: SkillStat[];
}

const props = defineProps<Props>();
const { t } = useI18n();

const svgRef = ref<SVGSVGElement | null>(null);
const hoveredIndex = ref<number | null>(null);
const tooltipX = ref(0);
const tooltipY = ref(0);

// SVG Chart dimensions
const width = 600;
const height = 280;
const padding = { top: 30, right: 30, bottom: 40, left: 75 };

const chartWidth = computed(() => width - padding.left - padding.right);
const chartHeight = computed(() => height - padding.top - padding.bottom);

// Format IDR currency
const formatCurrency = (val: number): string => {
  return new Intl.NumberFormat("id-ID", {
    style: "currency",
    currency: "IDR",
    minimumFractionDigits: 0,
    maximumFractionDigits: 0,
  }).format(val);
};

// Compact format for chart axis
const formatCompact = (val: number): string => {
  if (val >= 1000000000) {
    return "Rp " + (val / 1000000000).toFixed(1).replace(".0", "") + "M";
  }
  if (val >= 1000000) {
    return "Rp " + (val / 1000000).toFixed(1).replace(".0", "") + "Jt";
  }
  if (val >= 1000) {
    return "Rp " + (val / 1000).toFixed(0) + "Rb";
  }
  return "Rp " + val;
};

// Max value to scale y-axis
const maxVal = computed(() => {
  if (props.trendData.length === 0) return 100000;
  const values = props.trendData.flatMap(d => [d.gross, d.fee, d.earning]);
  const highest = Math.max(...values);
  return highest > 0 ? ceilToNiceNumber(highest) : 100000;
});

// Helper to round up to a clean round number for axes
function ceilToNiceNumber(num: number): number {
  const digits = Math.floor(Math.log10(num));
  const order = Math.pow(10, digits);
  const ratio = num / order;
  let niceRatio = 10;
  if (ratio <= 1.0) niceRatio = 1.0;
  else if (ratio <= 2.0) niceRatio = 2.0;
  else if (ratio <= 5.0) niceRatio = 5.0;
  else niceRatio = 10;
  return niceRatio * order;
}

// X & Y scale helpers
const getX = (index: number) => {
  if (props.trendData.length <= 1) return padding.left + chartWidth.value / 2;
  return padding.left + (index * chartWidth.value) / (props.trendData.length - 1);
};

const getY = (val: number) => {
  return padding.top + chartHeight.value - (val * chartHeight.value) / maxVal.value;
};

// SVG Paths
const grossPath = computed(() => {
  if (props.trendData.length === 0) return "";
  return props.trendData.map((d, i) => `${i === 0 ? "M" : "L"} ${getX(i)} ${getY(d.gross)}`).join(" ");
});

const grossAreaPath = computed(() => {
  if (props.trendData.length === 0) return "";
  const linePath = grossPath.value;
  const firstX = getX(0);
  const lastX = getX(props.trendData.length - 1);
  const zeroY = getY(0);
  return `${linePath} L ${lastX} ${zeroY} L ${firstX} ${zeroY} Z`;
});

const feePath = computed(() => {
  if (props.trendData.length === 0) return "";
  return props.trendData.map((d, i) => `${i === 0 ? "M" : "L"} ${getX(i)} ${getY(d.fee)}`).join(" ");
});

const earningPath = computed(() => {
  if (props.trendData.length === 0) return "";
  return props.trendData.map((d, i) => `${i === 0 ? "M" : "L"} ${getX(i)} ${getY(d.earning)}`).join(" ");
});

// Grid labels and positions
const gridLines = computed(() => {
  return [0, 0.25, 0.5, 0.75, 1].map(r => {
    const val = maxVal.value * r;
    return {
      value: val,
      y: getY(val),
      label: formatCompact(val),
    };
  });
});

// Chart tooltip interactions
const handleMouseMove = (event: MouseEvent) => {
  if (!svgRef.value || props.trendData.length === 0) return;
  const rect = svgRef.value.getBoundingClientRect();
  const x = event.clientX - rect.left;
  const y = event.clientY - rect.top;

  // Scale raw coordinate to viewBox coordinate system
  const viewBoxWidth = 600;
  const scale = viewBoxWidth / rect.width;
  const svgX = x * scale;
  const svgY = y * scale;

  const relativeX = svgX - padding.left;
  if (relativeX < -10 || relativeX > chartWidth.value + 10) {
    hoveredIndex.value = null;
    return;
  }

  const step = chartWidth.value / (props.trendData.length - 1);
  const index = Math.min(
    Math.max(Math.round(relativeX / step), 0),
    props.trendData.length - 1
  );

  hoveredIndex.value = index;
  tooltipX.value = getX(index);
  tooltipY.value = svgY - 110;

  // Clamp tooltip inside SVG boundaries
  if (tooltipX.value > width - 150) {
    tooltipX.value -= 160;
  } else if (tooltipX.value < 10) {
    tooltipX.value = 10;
  }

  if (tooltipY.value < 10) {
    tooltipY.value = svgY + 20;
  }
};

const handleMouseLeave = () => {
  hoveredIndex.value = null;
};

// Skill distribution maximum revenue for scaling progress bars
const maxSkillRevenue = computed(() => {
  if (props.topSkills.length === 0) return 1;
  return Math.max(...props.topSkills.map(s => s.revenue), 1);
});
</script>

<template>
  <div class="grid grid-cols-1 gap-6 lg:grid-cols-3 print:grid-cols-1">
    <!-- Trend Finansial Line Chart -->
    <div class="lg:col-span-2 rounded-lg border border-outline-variant bg-surface-container-lowest p-5 shadow-modern-sm flex flex-col justify-between">
      <div>
        <div class="flex items-center justify-between border-b border-outline-variant pb-3 mb-4">
          <div class="flex items-center gap-2">
            <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-primary/10 text-primary">
              <TrendingUp class="h-4 w-4" />
            </div>
            <div>
              <h3 class="text-sm font-bold text-on-surface">Tren Finansial</h3>
              <p class="text-xs text-on-surface-variant">Perkembangan pendapatan kotor, platform fee, dan expert earnings</p>
            </div>
          </div>
          <div class="hidden sm:flex items-center gap-4 text-xs">
            <span class="flex items-center gap-1.5 font-medium text-on-surface-variant">
              <span class="h-2 w-2 rounded-full bg-primary"></span>
              Gross Revenue
            </span>
            <span class="flex items-center gap-1.5 font-medium text-on-surface-variant">
              <span class="h-2 w-2 rounded-full bg-success"></span>
              Platform Fee
            </span>
            <span class="flex items-center gap-1.5 font-medium text-on-surface-variant">
              <span class="h-2 w-2 rounded-full bg-warning"></span>
              Expert Earning
            </span>
          </div>
        </div>

        <!-- Render SVG Chart -->
        <div class="relative w-full overflow-hidden select-none">
          <svg
            ref="svgRef"
            :viewBox="`0 0 ${width} ${height}`"
            class="w-full h-auto overflow-visible cursor-crosshair"
            @mousemove="handleMouseMove"
            @mouseleave="handleMouseLeave"
          >
            <!-- Defs for Gradients -->
            <defs>
              <linearGradient id="grossGrad" x1="0" y1="0" x2="0" y2="1">
                <stop offset="0%" stop-color="var(--color-primary, #3b82f6)" stop-opacity="0.15" />
                <stop offset="100%" stop-color="var(--color-primary, #3b82f6)" stop-opacity="0.0" />
              </linearGradient>
            </defs>

            <!-- Chart Background Grid & Y-Axis Labels -->
            <g v-for="(line, idx) in gridLines" :key="idx" class="opacity-70">
              <line
                :x1="padding.left"
                :y1="line.y"
                :x2="width - padding.right"
                :y2="line.y"
                stroke="var(--color-outline-variant, #e5e7eb)"
                stroke-dasharray="4,4"
              />
              <text
                :x="padding.left - 10"
                :y="line.y + 4"
                text-anchor="end"
                class="text-[10px] font-semibold fill-on-surface-variant"
              >
                {{ line.label }}
              </text>
            </g>

            <!-- Line Paths & Areas -->
            <g v-if="trendData.length > 0">
              <!-- Gross Area -->
              <path :d="grossAreaPath" fill="url(#grossGrad)" />

              <!-- Paths -->
              <path :d="grossPath" fill="none" stroke="var(--color-primary, #3b82f6)" stroke-width="2.5" stroke-linecap="round" />
              <path :d="feePath" fill="none" stroke="var(--color-success, #10b981)" stroke-width="2" stroke-dasharray="3,3" stroke-linecap="round" />
              <path :d="earningPath" fill="none" stroke="var(--color-warning, #f59e0b)" stroke-width="2" stroke-linecap="round" />

              <!-- Hover Vertical Line indicator -->
              <line
                v-if="hoveredIndex !== null"
                :x1="getX(hoveredIndex)"
                :y1="padding.top"
                :x2="getX(hoveredIndex)"
                :y2="height - padding.bottom"
                stroke="var(--color-outline, #9ca3af)"
                stroke-width="1.5"
                stroke-dasharray="2,2"
              />

              <!-- Data Dots -->
              <g v-for="(d, idx) in trendData" :key="idx">
                <circle
                  :cx="getX(idx)"
                  :cy="getY(d.gross)"
                  :r="hoveredIndex === idx ? 5 : 3"
                  fill="var(--color-primary, #3b82f6)"
                  stroke="#ffffff"
                  stroke-width="1.5"
                />
              </g>
            </g>

            <!-- Fallback Empty State in SVG -->
            <g v-else>
              <text
                :x="width / 2"
                :y="height / 2"
                text-anchor="middle"
                class="text-sm font-medium fill-on-surface-variant"
              >
                Tidak ada data transaksi untuk rentang waktu ini
              </text>
            </g>

            <!-- X-Axis Labels -->
            <g v-if="trendData.length > 0">
              <!-- Render labels selectively depending on length to prevent overlap -->
              <g v-for="(d, idx) in trendData" :key="idx">
                <text
                  v-if="trendData.length < 12 || idx % Math.ceil(trendData.length / 8) === 0 || idx === trendData.length - 1"
                  :x="getX(idx)"
                  :y="height - 15"
                  text-anchor="middle"
                  class="text-[10px] font-semibold fill-on-surface-variant"
                >
                  {{ d.label }}
                </text>
              </g>
            </g>
          </svg>

          <!-- Floating HTML Tooltip overlay (interactive and premium) -->
          <div
            v-if="hoveredIndex !== null && trendData[hoveredIndex]"
            class="absolute pointer-events-none rounded-lg border border-outline-variant bg-surface-container p-3 shadow-modern-md text-xs z-20 flex flex-col gap-1 w-44"
            :style="{ left: `${tooltipX}px`, top: `${tooltipY}px` }"
          >
            <div class="font-bold text-on-surface border-b border-outline-variant pb-1.5 mb-1.5 flex justify-between">
              <span>{{ trendData[hoveredIndex].label }}</span>
              <span class="text-primary font-semibold">{{ trendData[hoveredIndex].count }} Konsul</span>
            </div>
            <div class="flex justify-between gap-2">
              <span class="text-on-surface-variant font-medium">Gross:</span>
              <span class="font-bold text-primary">{{ formatCurrency(trendData[hoveredIndex].gross) }}</span>
            </div>
            <div class="flex justify-between gap-2">
              <span class="text-on-surface-variant font-medium">Net Fee:</span>
              <span class="font-bold text-success">{{ formatCurrency(trendData[hoveredIndex].fee) }}</span>
            </div>
            <div class="flex justify-between gap-2">
              <span class="text-on-surface-variant font-medium">Expert:</span>
              <span class="font-bold text-warning">{{ formatCurrency(trendData[hoveredIndex].earning) }}</span>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Top Skills Revenue Distribution -->
    <div class="rounded-lg border border-outline-variant bg-surface-container-lowest p-5 shadow-modern-sm flex flex-col justify-between">
      <div>
        <div class="flex items-center gap-2 border-b border-outline-variant pb-3 mb-4">
          <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-success/10 text-success">
            <BarChart3 class="h-4 w-4" />
          </div>
          <div>
            <h3 class="text-sm font-bold text-on-surface">Distribusi Top Skill</h3>
            <p class="text-xs text-on-surface-variant">Skill dengan pendapatan kotor tertinggi</p>
          </div>
        </div>

        <!-- Render Skill bars -->
        <div v-if="topSkills.length > 0" class="flex flex-col gap-4">
          <div v-for="(skill, idx) in topSkills" :key="idx" class="flex flex-col gap-1.5">
            <div class="flex justify-between items-center text-xs">
              <span class="font-bold text-on-surface">{{ skill.name }}</span>
              <span class="text-on-surface-variant font-medium">
                {{ formatCurrency(skill.revenue) }} <span class="text-[10px] text-outline">({{ skill.count }}x)</span>
              </span>
            </div>
            <div class="h-2 w-full bg-surface-container rounded-full overflow-hidden">
              <div
                class="h-full bg-primary rounded-full transition-all duration-500"
                :style="{ width: `${(skill.revenue / maxSkillRevenue) * 100}%` }"
              ></div>
            </div>
          </div>
        </div>

        <div v-else class="flex flex-col items-center justify-center py-10 text-center gap-2">
          <HelpCircle class="h-8 w-8 text-on-surface-variant opacity-40 animate-pulse" />
          <p class="text-xs font-semibold text-on-surface-variant">Belum ada data skill terdaftar</p>
        </div>
      </div>
    </div>
  </div>
</template>
