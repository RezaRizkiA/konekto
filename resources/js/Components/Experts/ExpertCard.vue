<script setup lang="ts">
import { Star } from "lucide-vue-next";
import { Icon } from "@iconify/vue";
import { Link } from "@inertiajs/vue3";
import type { ExpertCard, GuestExpertItem } from "@/types";

interface Props {
  expert: ExpertCard | GuestExpertItem;
  profileHref?: string;
}

const props = defineProps<Props>();

const emit = defineEmits<{
  (event: "click"): void;
}>();

const fallbackImage = (): string => {
  return `https://ui-avatars.com/api/?name=${encodeURIComponent(props.expert.name)}&background=random&size=320`;
};
</script>

<template>
  <article
    class="group flex flex-row md:flex-col overflow-hidden rounded-xl border border-hairline bg-canvas transition-colors hover:border-ink cursor-pointer h-full"
    @click="emit('click')">
    <!-- Area Foto -->
    <div
      class="relative shrink-0 w-28 h-28 md:w-full md:h-auto md:aspect-4/3 overflow-hidden bg-surface-soft m-3 md:m-0 rounded-lg md:rounded-none">
      <img
        :src="props.expert.image ?? fallbackImage()"
        :alt="props.expert.name"
        class="h-full w-full object-cover transition-transform duration-500 group-hover:scale-[1.03]" />

      <!-- Rating Badge (Desktop) -->
      <div
        class="hidden md:inline-flex absolute left-4 top-4 items-center gap-1.5 rounded-full bg-canvas/95 px-3 py-1.5 text-sm font-medium text-ink backdrop-blur-sm">
        <Star
          class="h-4 w-4 fill-current text-signature-coral"
          aria-hidden="true" />
        <span>{{ props.expert.rating.toFixed(1) }}</span>
      </div>

      <!-- Verified Badge (Desktop) -->
      <div
        v-if="props.expert.isTrusted"
        class="hidden md:inline-flex absolute right-4 top-4 items-center gap-1.5 rounded-full bg-canvas/95 px-3 py-1.5 text-xs font-medium text-ink backdrop-blur-sm">
        <Icon
          icon="lucide:badge-check"
          class="h-4 w-4 text-signature-forest"
          aria-hidden="true" />
        <span>Verified</span>
      </div>
    </div>

    <!-- Area Detail Info -->
    <div class="flex flex-1 flex-col p-3 md:p-6 min-w-0 justify-between">
      <div>
        <!-- Kategori & Rating (Mobile Only) -->
        <div class="flex items-center justify-between md:hidden mb-1">
          <span
            v-if="props.expert.category"
            class="text-[10px] font-bold uppercase tracking-wider text-signature-coral truncate max-w-[70%]">
            {{ props.expert.category }}
          </span>
          <div
            class="flex items-center gap-1 text-xs font-semibold text-ink shrink-0">
            <Star
              class="h-3 w-3 fill-current text-signature-coral"
              aria-hidden="true" />
            <span>{{ props.expert.rating.toFixed(1) }}</span>
          </div>
        </div>

        <!-- Kategori (Desktop Only) -->
        <span
          v-if="props.expert.category"
          class="hidden md:block text-xs font-medium uppercase tracking-wider text-signature-coral">
          {{ props.expert.category }}
        </span>

        <h3
          class="text-sm md:text-2xl font-bold md:font-normal leading-snug text-ink truncate md:whitespace-normal md:line-clamp-2 md:mt-2">
          {{ props.expert.name }}
        </h3>

        <p
          class="text-[10px] md:text-sm font-medium text-body truncate mt-0.5 md:mt-1">
          {{ props.expert.title }}
        </p>

        <!-- Bio: Selalu tampil, 2 baris mobile, 3 baris desktop -->
        <p
          v-if="props.expert.bio"
          class="mt-1 md:mt-4 line-clamp-2 md:line-clamp-3 text-xs md:text-sm leading-relaxed text-muted">
          {{ props.expert.bio }}
        </p>
      </div>

      <!-- Harga & Aksi -->
      <div
        class="mt-2 md:mt-6 flex flex-row md:flex-col gap-4 border-t border-hairline pt-2 md:pt-5 items-center justify-between md:items-stretch xl:flex-row xl:items-end">
        <div>
          <p class="text-[9px] md:text-xs text-muted">Consultation packages</p>
          <p
            class="mt-0.5 text-xs md:text-base font-semibold md:font-medium text-ink">
            {{ props.expert.price }}
          </p>
        </div>

        <Link
          :href="
            props.profileHref
              ? route('experts.show', { expert: props.expert.slug })
              : '#'
          "
          class="hidden md:inline-flex min-h-11 shrink-0 items-center justify-center rounded-xl bg-ink px-5 text-sm font-medium text-canvas transition-colors hover:bg-ink-active"
          @click.stop>
          View profile
        </Link>
      </div>
    </div>
  </article>
</template>

<style scoped>
/* Mobile-first responsive adjustments */
@media (max-width: 767px) {
  :deep(.expert-card) {
    contain-intrinsic-size: auto 140px;
  }
}

@media (min-width: 768px) and (max-width: 1023px) {
  :deep(.expert-card) {
    contain-intrinsic-size: auto 300px;
  }
}

@media (min-width: 1024px) {
  :deep(.expert-card) {
    contain-intrinsic-size: auto 380px;
  }
}
</style>
