<script setup lang="ts">
import { ref } from 'vue';
import { Copy, Check, BarChart2 } from 'lucide-vue-next';

const props = defineProps<{
  packageItem: {
    id: number;
    name: string;
    price: number;
    checkout_url: string;
    clicks_count: number;
  };
}>();

const copied = ref(false);

const formatPrice = (price: number) => {
  return new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    minimumFractionDigits: 0,
  }).format(price);
};

const copyLink = async () => {
  try {
    await navigator.clipboard.writeText(props.packageItem.checkout_url);
    copied.value = true;
    setTimeout(() => {
      copied.value = false;
    }, 2000);
  } catch (err) {
    console.error('Gagal menyalin link:', err);
  }
};
</script>

<template>
  <div class="flex items-center justify-between p-3 rounded-xl border border-outline-variant bg-surface-container-low hover:bg-surface-container-medium transition duration-200">
    <div class="min-w-0 flex-1 mr-3">
      <div class="flex items-center gap-1.5 mb-1">
        <span class="text-xs text-on-surface-variant flex items-center gap-1">
          <BarChart2 class="h-3.5 w-3.5 text-indigo-500" />
          {{ packageItem.clicks_count }} diklik
        </span>
      </div>
      <h4 class="text-sm font-semibold text-on-surface truncate">
        {{ packageItem.name }}
      </h4>
      <p class="text-xs font-medium text-indigo-600 mt-0.5">
        {{ formatPrice(packageItem.price) }}
      </p>
    </div>

    <button
      @click="copyLink"
      class="flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold bg-surface border border-outline-variant text-on-surface hover:bg-surface-container-high transition"
    >
      <component :is="copied ? Check : Copy" class="h-3.5 w-3.5" :class="{ 'text-emerald-600': copied }" />
      <span>{{ copied ? 'Tersalin' : 'Salin Checkout' }}</span>
    </button>
  </div>
</template>
