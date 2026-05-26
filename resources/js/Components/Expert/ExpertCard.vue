<script setup lang="ts">
import { Star, Heart } from "lucide-vue-next";
import BaseButton from "@/Components/UI/BaseButton.vue";
import { ref } from "vue";
import { Icon } from "@iconify/vue";

const OutlineVerifiedIcon = "ic:outline-verified";

interface Expert {
  id: number;
  slug?: string;
  name: string;
  title: string;
  rating: number;
  image: string | null;
  isTopRated: boolean;
  bio?: string;
}

interface Props {
  expert: Expert;
}

defineProps<Props>();
const emit = defineEmits<{
  click: [];
}>();

const isWishlisted = ref(false);

const handleFavorite = (e: MouseEvent) => {
  e.stopPropagation();
  isWishlisted.value = !isWishlisted.value;
  // TODO: Implement actual favorite logic
};
</script>

<template>
  <div
    @click="emit('click')"
    class="expert-card glass-box overflow-hidden flex flex-col group h-full relative">
    <!-- Card Image -->
    <div
      class="relative w-full aspect-4/3 sm:aspect-square overflow-hidden bg-tertiary shrink-0">
      <img
        :src="
          expert.image ??
          `https://ui-avatars.com/api/?name=${expert.name}&background=random&size=160`
        "
        :alt="expert.name"
        class="h-full w-full object-cover transition-transform duration-700 ease-out group-hover:scale-105" />

      <!-- Gradient overlay on hover -->
      <div
        class="absolute inset-0 bg-linear-to-t from-black/20 via-transparent to-transparent opacity-0 group-hover:opacity-100 transition-opacity duration-500"></div>

      <!-- Favorite Button -->
      <button
        @click="handleFavorite"
        class="absolute top-2 right-2 sm:top-3 sm:right-3 p-1.5 sm:p-2 bg-background/95 backdrop-blur-sm rounded-full hover:bg-primary-50 hover:text-tertiary transition-all duration-300 shadow-modern-sm z-10 hover:scale-110 active:scale-95"
        :class="isWishlisted ? 'text-tertiary' : 'text-on-surface'">
        <Heart
          class="w-3 h-3 sm:w-4 sm:h-4 transition-transform duration-300"
          :class="{ 'fill-current scale-110': isWishlisted }" />
      </button>

      <!-- Verified Badge -->
      <div
        v-if="expert.isTopRated"
        class="absolute top-2 left-2 sm:top-3 sm:left-3 bg-background/95 backdrop-blur-xs text-on-background p-1.5 sm:p-2 rounded-full border border-primary/10 shadow-modern-sm z-10 flex items-center gap-1">
        <Icon
          :icon="OutlineVerifiedIcon"
          class="w-3 h-3 sm:w-4 sm:h-4 text-primary shrink-0" />
        <p
          class="text-[9px] sm:text-[10px] font-bold uppercase tracking-wider leading-none">
          Verified
        </p>
      </div>
    </div>

    <!-- Card Content -->
    <div class="p-3 sm:p-4 lg:p-5 flex flex-col flex-1 bg-surface-bright">
      <div class="">
        <div class="flex justify-between items-start mb-0.5 sm:mb-1">
          <h3
            class="text-sm sm:text-base lg:text-lg font-bold text-text-primary truncate pr-2">
            {{ expert.name }}
          </h3>
          <div
            class="flex items-center gap-0.5 sm:gap-1 bg-brand-orange/10 px-1.5 py-0.5 sm:px-2 rounded-md shrink-0">
            <Star
              class="h-2.5 w-2.5 sm:h-3 sm:w-3 fill-brand-orange text-brand-orange" />
            <span class="text-[10px] sm:text-xs font-bold text-brand-orange">{{
              expert.rating.toFixed(1)
            }}</span>
          </div>
        </div>
        <p
          class="text-xs sm:text-sm text-text-secondary font-medium line-clamp-1 sm:line-clamp-2 min-h-[1.25em] sm:min-h-[2.5em]">
          {{ expert.title }}
        </p>
      </div>

      <div
        class="mt-auto pt-3 sm:pt-4 border-t border-outline flex flex-col gap-2.5 sm:gap-3 lg:gap-4">
        <!-- Bio (replaces price) -->
        <p
          v-if="expert.bio"
          class="text-[11px] sm:text-xs lg:text-sm text-on-surface leading-relaxed line-clamp-2">
          {{ expert.bio }}
        </p>

        <BaseButton
          variant="primary"
          class="w-full justify-center py-2 sm:py-2.5!"
          :href="expert.slug ? route('experts.show', expert.slug) : undefined"
          @click.stop>
          <span
            class="normal-case tracking-normal font-semibold text-xs sm:text-sm"
            >View Profile</span
          >
        </BaseButton>
      </div>
    </div>
  </div>
</template>

<style scoped>
/* Card animation & interaction */
.expert-card {
  content-visibility: auto;
  contain-intrinsic-size: auto 420px;
  transition:
    transform 0.4s cubic-bezier(0.25, 0.46, 0.45, 0.94),
    box-shadow 0.4s cubic-bezier(0.25, 0.46, 0.45, 0.94);
}

.expert-card:hover {
  transform: translateY(-6px);
  box-shadow:
    var(--shadow-modern-md),
    0 0 0 1px var(--color-outline-variant);
}

.expert-card:active {
  transform: translateY(-2px);
  transition-duration: 0.15s;
}
</style>
