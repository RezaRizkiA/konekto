<script setup lang="ts">
import { computed } from "vue";
import { Clock, Edit2, Trash2, Eye, EyeOff } from "lucide-vue-next";
import { usePackagePresets } from "@/Composables/usePackagePresets";

const props = withDefaults(
  defineProps<{
    packageItem: any;
    subcategories?: Array<{ id: number; name: string }>;
    showSubcategoryLabel?: boolean;
  }>(),
  {
    subcategories: () => [],
    showSubcategoryLabel: false,
  }
);

const emit = defineEmits<{
  (e: "edit", packageItem: any): void;
  (e: "delete", packageItem: any): void;
  (e: "toggle-active", packageItem: any): void;
}>();

const { formatPrice } = usePackagePresets();

const isActive = computed(
  () => props.packageItem.is_active ?? props.packageItem.isActive ?? true
);

const subcategoryName = computed(() => {
  const subId = props.packageItem.subcategory_id ?? props.packageItem.subcategoryId;
  if (!subId) return null;
  const sub = props.subcategories.find((s) => s.id === Number(subId));
  return sub ? sub.name : props.packageItem.subcategoryName ?? null;
});

const duration = computed<number>(
  () => props.packageItem.duration_minutes ?? props.packageItem.durationMinutes ?? 60
);
</script>

<template>
  <div
    class="group relative flex flex-col justify-between rounded-2xl border transition-all duration-300 bg-surface shadow-sm hover:shadow-md"
    :class="[
      isActive
        ? 'border-outline-variant hover:border-primary/50'
        : 'border-outline-variant/50 bg-surface-container-low/50 opacity-75'
    ]">

    <div class="p-5 space-y-4">
      <!-- Header Badges -->
      <div class="flex items-center justify-between gap-2">
        <span
          v-if="showSubcategoryLabel && subcategoryName"
          class="inline-flex items-center rounded-lg bg-surface-container-high px-2.5 py-1 text-xs font-semibold text-on-surface-variant border border-outline-variant/40">
          {{ subcategoryName }}
        </span>

        <span
          :class="[
            'inline-flex items-center rounded-full px-2.5 py-0.5 text-[10px] font-bold uppercase tracking-wider',
            isActive
              ? 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border border-emerald-500/20'
              : 'bg-surface-container-high text-on-surface-variant border border-outline-variant'
          ]">
          {{ isActive ? 'Active' : 'Inactive' }}
        </span>
      </div>

      <!-- Package Name & Duration -->
      <div>
        <h3 class="text-base font-bold text-on-surface group-hover:text-primary transition-colors">
          {{ props.packageItem.name }}
        </h3>
        <div class="mt-1 flex items-center gap-1.5 text-xs text-on-surface-variant">
          <Clock class="h-3.5 w-3.5 text-primary" />
          <span>{{ duration }} min session</span>
        </div>
      </div>

      <!-- Description -->
      <div
        v-if="props.packageItem.description"
        class="text-xs text-on-surface-variant leading-relaxed line-clamp-3 prose prose-xs dark:prose-invert max-w-none prose-p:my-0 prose-ul:my-0 prose-li:my-0"
        v-html="props.packageItem.description">
      </div>

      <!-- Price -->
      <div class="pt-2 border-t border-outline-variant/40 flex items-baseline gap-1">
        <span class="text-lg font-black text-on-surface">
          {{ formatPrice(props.packageItem.price) }}
        </span>
        <span class="text-xs text-on-surface-variant font-medium">/ session</span>
      </div>
    </div>

    <!-- Actions -->
    <div class="flex items-center justify-between border-t border-outline-variant/60 bg-surface-container-low/30 px-5 py-3 rounded-b-2xl">
      <button
        type="button"
        class="flex h-8 w-8 items-center justify-center rounded-lg transition-colors"
        :class="isActive ? 'text-primary hover:bg-primary/10' : 'text-on-surface-variant/50 hover:bg-outline-variant/30 hover:text-on-surface-variant'"
        :title="isActive ? 'Nonaktifkan Paket' : 'Aktifkan Paket'"
        :aria-label="isActive ? 'Nonaktifkan Paket' : 'Aktifkan Paket'"
        @click="emit('toggle-active', props.packageItem)">
        <Eye v-if="isActive" class="h-4 w-4" />
        <EyeOff v-else class="h-4 w-4" />
      </button>

      <div class="flex items-center gap-1">
        <button
          type="button"
          class="flex h-8 w-8 items-center justify-center rounded-lg text-on-surface-variant hover:bg-primary/10 hover:text-primary transition-colors"
          title="Edit Package"
          @click="emit('edit', props.packageItem)">
          <Edit2 class="h-4 w-4" />
        </button>
        <button
          type="button"
          class="flex h-8 w-8 items-center justify-center rounded-lg text-on-surface-variant hover:bg-error/10 hover:text-error transition-colors"
          title="Delete Package"
          @click="emit('delete', props.packageItem)">
          <Trash2 class="h-4 w-4" />
        </button>
      </div>
    </div>
  </div>
</template>
