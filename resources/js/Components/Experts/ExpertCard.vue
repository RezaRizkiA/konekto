<script setup lang="ts">
import { Heart, Star } from "lucide-vue-next";
import { Icon } from "@iconify/vue";
import type { ExpertCard } from "@/types";

interface Props {
  expert: ExpertCard;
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
    class="expert-card group flex h-full cursor-pointer overflow-hidden rounded-lg border border-outline-variant bg-surface-container-lowest transition-all hover:-translate-y-1 hover:shadow-modern-md lg:flex-col"
    @click="emit('click')">
    <div class="relative w-32 shrink-0 overflow-hidden bg-surface-container sm:w-40 md:w-48 lg:h-44 lg:w-full">
      <img
        :src="props.expert.image ?? fallbackImage()"
        :alt="props.expert.name"
        class="h-full w-full object-cover transition-transform duration-500 group-hover:scale-105" />

      <div
        v-if="props.expert.isTrusted"
        class="absolute left-2 top-2 inline-flex items-center gap-1 rounded bg-primary-container px-2 py-1 text-[10px] font-bold uppercase tracking-wider text-on-primary-container shadow-modern-sm lg:left-3 lg:top-3">
        <Icon icon="ic:outline-verified" class="h-3.5 w-3.5" />
        <span class="hidden sm:inline">Verified Expert</span>
        <span class="sm:hidden">Verified</span>
      </div>

      <button
        type="button"
        class="absolute right-2 top-2 flex h-8 w-8 items-center justify-center rounded-full bg-surface-container-lowest/90 text-on-surface shadow-modern-sm backdrop-blur-sm transition-colors hover:text-primary lg:right-3 lg:top-3 lg:h-9 lg:w-9"
        aria-label="Save expert"
        @click.stop>
        <Heart class="h-4 w-4" />
      </button>
    </div>

    <div class="flex min-w-0 flex-1 flex-col p-3 sm:p-4">
      <div class="flex items-start justify-between gap-2 sm:gap-3">
        <div class="min-w-0">
          <h3 class="line-clamp-2 text-base font-bold tracking-normal text-primary sm:text-lg">
            {{ props.expert.name }}
          </h3>
          <p class="mt-1 line-clamp-2 text-xs leading-5 text-on-surface-variant sm:text-sm lg:min-h-10">
            {{ props.expert.title }}
          </p>
        </div>

        <div
          class="inline-flex shrink-0 items-center gap-1 rounded bg-brand-orange/10 px-1.5 py-1 text-brand-orange sm:px-2">
          <Star class="h-3.5 w-3.5 fill-current sm:h-4 sm:w-4" />
          <span class="text-xs font-bold sm:text-sm">{{ props.expert.rating.toFixed(1) }}</span>
        </div>
      </div>

      <div class="mt-auto border-t border-outline-variant pt-3 lg:mt-4 lg:pt-4">
        <span class="block text-xs font-medium text-outline">Starting at</span>
        <span class="mt-1 block text-sm font-bold text-primary sm:text-base">
          {{ props.expert.price }}
        </span>
      </div>

      <div class="pt-3 lg:pt-4">
        <a
          :href="props.profileHref ?? route('experts.show', { expert: props.expert.slug })"
          class="block rounded-lg border border-outline-variant px-3 py-2 text-center text-sm font-semibold text-on-surface transition-colors hover:bg-surface-container"
          @click.stop>
          Lihat Profil
        </a>
      </div>
    </div>
  </article>
</template>

<style scoped>
.expert-card {
  content-visibility: auto;
  contain-intrinsic-size: auto 180px;
}

@media (min-width: 1024px) {
  .expert-card {
    contain-intrinsic-size: auto 340px;
  }
}
</style>
