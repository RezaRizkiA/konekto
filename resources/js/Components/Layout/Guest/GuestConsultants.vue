<script setup lang="ts">
import { computed, nextTick, onMounted, ref } from "vue";
import { Link } from "@inertiajs/vue3";
import axios from "axios";
import { ArrowRight, BadgeCheck, Star } from "lucide-vue-next";
import { useScrollReveal } from "@/Composables/useScrollReveal";
import type { GuestCategoryItem, GuestExpertItem } from "@/types";

interface Props {
  experts: GuestExpertItem[];
  categories: GuestCategoryItem[];
}

const props = defineProps<Props>();

const { reveal, animate } = useScrollReveal();

const activeCategory = ref<string | null>(null);
const displayedExperts = ref<GuestExpertItem[]>(props.experts);
const isLoading = ref<boolean>(false);

const featuredExperts = computed<GuestExpertItem[]>(() =>
  displayedExperts.value.slice(0, 3),
);

const allExpertsHref = computed<string>(() =>
  activeCategory.value === null
    ? route("experts.index")
    : route("experts.index", { category: activeCategory.value }),
);

const categoryLabel = computed<string>(() => {
  if (activeCategory.value === null) {
    return "Featured specialist";
  }

  return (
    props.categories.find(
      (category) => category.slug === activeCategory.value,
    )?.name ?? "Featured specialist"
  );
});

const fallbackImage = (expert: GuestExpertItem): string =>
  `https://ui-avatars.com/api/?name=${encodeURIComponent(expert.name)}&background=181d26&color=ffffff&size=640`;

const selectCategory = async (
  category: GuestCategoryItem | null,
): Promise<void> => {
  const categorySlug = category?.slug ?? null;

  if (categorySlug === activeCategory.value) {
    return;
  }

  activeCategory.value = categorySlug;

  if (categorySlug === null) {
    displayedExperts.value = props.experts;
    await animateCards();

    return;
  }

  isLoading.value = true;

  try {
    const response = await axios.get<GuestExpertItem[]>(
      route("api.experts-by-category"),
      { params: { category: categorySlug } },
    );

    displayedExperts.value = response.data;
  } catch {
    displayedExperts.value = [];
  } finally {
    isLoading.value = false;
    await animateCards();
  }
};

const animateCards = async (): Promise<void> => {
  await nextTick();

  animate(".gc-grid .gc-card", {
    y: 20,
    duration: 0.45,
    stagger: 0.08,
  });
};

onMounted(() => {
  reveal(".gc-heading", { y: 24 });
  reveal(".gc-subtext", { y: 16, delay: 0.1 });
  reveal(".gc-filters", { y: 12, delay: 0.15 });
  reveal(".gc-grid", { y: 24, delay: 0.2 });
});
</script>

<template>
  <section
    id="experts"
    class="bg-marketing-canvas py-24 font-marketing text-marketing-ink">
    <div class="app-container">
      <div class="mb-12 flex flex-col gap-6 md:flex-row md:items-end md:justify-between">
        <div class="max-w-3xl">
          <p class="mb-3 text-sm font-medium text-marketing-coral">
            Konekto featured experts
          </p>
          <h2
            class="gc-heading text-3xl font-normal leading-tight text-marketing-ink sm:text-4xl lg:text-[40px]">
            Guidance from specialists who understand the work.
          </h2>
          <p
            class="gc-subtext mt-4 max-w-2xl text-base leading-7 text-marketing-body">
            Compare expertise, consultation focus, and pricing before choosing
            the right person for your next decision.
          </p>
        </div>

        <Link
          :href="allExpertsHref"
          class="inline-flex min-h-11 shrink-0 items-center gap-2 self-start rounded-lg text-base font-medium text-marketing-ink underline-offset-4 hover:underline focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-blue-600 md:self-auto">
          View all experts
          <ArrowRight class="h-4 w-4" aria-hidden="true" />
        </Link>
      </div>

      <div
        v-if="props.categories.length > 0"
        class="gc-filters mb-10 overflow-x-auto pb-2">
        <div
          class="flex min-w-max items-center gap-2"
          role="group"
          aria-label="Filter experts by consultation area">
          <button
            type="button"
            class="rounded-lg border px-4 py-2 text-sm font-medium transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600"
            :class="
              activeCategory === null
                ? 'border-marketing-ink bg-marketing-ink text-white'
                : 'border-marketing-hairline bg-marketing-canvas text-marketing-body hover:border-marketing-ink'
            "
            :aria-pressed="activeCategory === null"
            @click="selectCategory(null)">
            All expertise
          </button>

          <button
            v-for="category in props.categories"
            :key="category.id"
            type="button"
            class="rounded-lg border px-4 py-2 text-sm font-medium transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600"
            :class="
              activeCategory === category.slug
                ? 'border-marketing-ink bg-marketing-ink text-white'
                : 'border-marketing-hairline bg-marketing-canvas text-marketing-body hover:border-marketing-ink'
            "
            :aria-pressed="activeCategory === category.slug"
            @click="selectCategory(category)">
            {{ category.name }}
          </button>
        </div>
      </div>

      <div
        v-if="isLoading"
        class="gc-grid grid grid-cols-1 gap-6 md:grid-cols-3"
        role="status"
        aria-live="polite"
        aria-label="Loading experts">
        <span class="sr-only">Loading experts</span>
        <div
          v-for="item in 3"
          :key="`skeleton-${item}`"
          class="overflow-hidden rounded-xl border border-marketing-hairline bg-marketing-canvas">
          <div class="aspect-4/3 skeleton-shimmer" />
          <div class="space-y-4 p-6">
            <div class="h-3 w-1/3 rounded skeleton-shimmer" />
            <div class="h-7 w-2/3 rounded skeleton-shimmer" />
            <div class="h-4 w-full rounded skeleton-shimmer" />
            <div class="h-4 w-4/5 rounded skeleton-shimmer" />
            <div class="h-11 w-full rounded-lg skeleton-shimmer" />
          </div>
        </div>
      </div>

      <div
        v-else-if="featuredExperts.length > 0"
        class="gc-grid grid grid-cols-1 gap-6 md:grid-cols-3 lg:gap-8">
        <article
          v-for="expert in featuredExperts"
          :key="expert.id"
          class="gc-card group flex h-full flex-col overflow-hidden rounded-xl border border-marketing-hairline bg-marketing-canvas transition-colors hover:border-marketing-ink">
          <div class="relative aspect-4/3 overflow-hidden bg-marketing-soft">
            <img
              :src="expert.image ?? fallbackImage(expert)"
              :alt="`Portrait of ${expert.name}`"
              class="h-full w-full object-cover transition-transform duration-500 group-hover:scale-[1.03]" />

            <div
              class="absolute left-4 top-4 inline-flex items-center gap-1.5 rounded-full bg-white/95 px-3 py-1.5 text-sm font-medium text-marketing-ink backdrop-blur-sm">
              <Star
                class="h-4 w-4 fill-current text-marketing-coral"
                aria-hidden="true" />
              <span>{{ expert.rating.toFixed(1) }}</span>
            </div>

            <div
              v-if="expert.isTrusted"
              class="absolute right-4 top-4 inline-flex items-center gap-1.5 rounded-full bg-white/95 px-3 py-1.5 text-xs font-medium text-marketing-ink backdrop-blur-sm">
              <BadgeCheck
                class="h-4 w-4 text-marketing-forest"
                aria-hidden="true" />
              Verified
            </div>
          </div>

          <div class="flex flex-1 flex-col p-6">
            <p class="text-xs font-medium uppercase tracking-wider text-marketing-coral">
              {{ categoryLabel }}
            </p>
            <h3 class="mt-2 text-2xl font-normal leading-snug text-marketing-ink">
              {{ expert.name }}
            </h3>
            <p class="mt-1 text-sm font-medium text-marketing-body">
              {{ expert.title }}
            </p>
            <p class="mt-4 line-clamp-3 text-sm leading-6 text-marketing-muted">
              {{
                expert.bio ??
                "Explore this expert's profile, consultation focus, and available packages."
              }}
            </p>

            <div
              class="mt-6 flex flex-col gap-4 border-t border-marketing-hairline pt-5 sm:flex-row sm:items-end sm:justify-between md:flex-col md:items-stretch xl:flex-row xl:items-end">
              <div>
                <p class="text-xs text-marketing-muted">Consultation packages</p>
                <p class="mt-1 text-base font-medium text-marketing-ink">
                  {{ expert.price }}
                </p>
              </div>

              <Link
                :href="route('experts.show', { expert: expert.slug })"
                class="inline-flex min-h-11 shrink-0 items-center justify-center rounded-xl bg-marketing-ink px-5 text-sm font-medium text-white transition-colors hover:bg-marketing-active focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600">
                View profile
              </Link>
            </div>
          </div>
        </article>
      </div>

      <div
        v-else
        class="gc-grid rounded-xl border border-marketing-hairline bg-marketing-soft px-6 py-16 text-center"
        role="status">
        <h3 class="text-xl font-normal text-marketing-ink">
          No experts found in this area yet.
        </h3>
        <p class="mt-2 text-sm text-marketing-muted">
          Explore all specialists or choose another consultation area.
        </p>
        <Link
          :href="route('experts.index')"
          class="mt-6 inline-flex min-h-11 items-center justify-center rounded-xl bg-marketing-ink px-5 text-sm font-medium text-white focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600">
          Browse all experts
        </Link>
      </div>
    </div>
  </section>
</template>

<style scoped>
.skeleton-shimmer {
  background: linear-gradient(
    110deg,
    var(--color-marketing-soft) 8%,
    var(--color-marketing-canvas) 18%,
    var(--color-marketing-soft) 33%
  );
  background-size: 200% 100%;
  animation: shimmer 1.5s ease-in-out infinite;
}

@keyframes shimmer {
  0% {
    background-position: 200% 0;
  }

  100% {
    background-position: -200% 0;
  }
}

@media (prefers-reduced-motion: reduce) {
  .skeleton-shimmer {
    animation: none;
  }
}
</style>
