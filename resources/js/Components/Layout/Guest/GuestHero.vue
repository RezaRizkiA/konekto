<script setup lang="ts">
import { ref } from "vue";
import { Link, router } from "@inertiajs/vue3";
import { Search } from "lucide-vue-next";
import { useScrollReveal } from "@/Composables/useScrollReveal";

const { reveal } = useScrollReveal();
const searchQuery = ref<string>("");

const trustedCompanies = [
  { name: "BRI", logo: "/images/company/bank_bri.svg" },
  {
    name: "Telkomsel",
    logo: "/images/company/Telkomsel_idIm1_cNgs_1.svg",
  },
  {
    name: "Indofood",
    logo: "/images/company/Indofood_id9KXr8AT4_1.svg",
  },
];

const handleSearch = (): void => {
  const query = searchQuery.value.trim();

  router.visit(route("experts.index", query !== "" ? { search: query } : {}));
};

reveal(".hero-eyebrow", { immediate: true, y: 12, duration: 0.5 });
reveal(".hero-heading", { immediate: true, y: 20, duration: 0.65 });
reveal(".hero-subtext", { immediate: true, delay: 0.1, y: 16 });
reveal(".hero-actions", { immediate: true, delay: 0.2, y: 16 });
reveal(".hero-visual", {
  immediate: true,
  delay: 0.25,
  y: 24,
  duration: 0.75,
});
</script>

<template>
  <section
    class="w-full bg-marketing-canvas py-20 font-marketing text-marketing-ink md:py-24 lg:py-28">
    <div class="app-container">
      <div class="grid grid-cols-1 items-center gap-12 lg:grid-cols-2 lg:gap-16">
        <div>
          <p class="hero-eyebrow mb-6 text-sm font-medium text-marketing-muted">
            Expert guidance, exactly when you need it
          </p>

          <h1
            class="hero-heading max-w-2xl text-4xl font-medium leading-[1.1] text-marketing-ink sm:text-5xl">
            Make better decisions with the right expert beside you.
          </h1>

          <p
            class="hero-subtext mt-6 max-w-xl text-lg font-normal leading-8 text-marketing-body sm:text-xl">
            Find verified specialists, compare their consultation focus and
            availability, then book a focused session without the usual back and
            forth.
          </p>

          <div class="hero-actions mt-10 max-w-2xl">
            <form
              class="flex flex-col gap-3 sm:flex-row"
              role="search"
              @submit.prevent="handleSearch">
              <label for="expert-search" class="sr-only">
                Search experts, skills, or topics
              </label>

              <div
                class="flex min-h-14 flex-1 items-center rounded-md border border-marketing-hairline bg-marketing-canvas px-4 focus-within:border-blue-500 focus-within:ring-2 focus-within:ring-blue-500/20">
                <Search
                  class="h-5 w-5 shrink-0 text-marketing-muted"
                  aria-hidden="true" />
                <input
                  id="expert-search"
                  v-model="searchQuery"
                  type="search"
                  autocomplete="off"
                  placeholder="Search experts, skills, or topics"
                  class="w-full border-0 bg-transparent px-3 py-3 text-sm text-marketing-ink placeholder:text-marketing-muted focus:ring-0" />
              </div>

              <button
                type="submit"
                class="inline-flex min-h-14 items-center justify-center gap-2 rounded-xl bg-marketing-ink px-6 text-base font-medium text-white transition-colors hover:bg-marketing-active focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600">
                Find an expert
                <Search class="h-4 w-4" aria-hidden="true" />
              </button>
            </form>

            <div class="mt-6 flex flex-col gap-4 sm:flex-row sm:items-center">
              <div class="flex -space-x-2">
                <span
                  v-for="company in trustedCompanies"
                  :key="company.name"
                  class="flex h-10 w-10 items-center justify-center overflow-hidden rounded-full border-2 border-white bg-white p-2 shadow-sm">
                  <img
                    :src="company.logo"
                    :alt="company.name"
                    class="h-full w-full object-contain" />
                </span>
              </div>

              <div class="text-sm text-marketing-muted">
                <p class="font-medium text-marketing-ink">
                  Trusted by 323+ Institutionsas as Collaborative Technology Partners
                </p>
              </div>
            </div>
          </div>
        </div>

        <div class="hero-visual relative">
          <div
            class="overflow-hidden rounded-xl border border-marketing-hairline bg-marketing-soft">
            <img
              src="/images/banner.webp"
              alt="A consulting team collaborating around project plans in a bright office"
              class="aspect-4/3 h-full w-full object-cover lg:h-125"
              width="1365"
              height="768"
              fetchpriority="high"
              decoding="async" />
          </div>

          <div
            class="absolute -bottom-6 left-6 right-6 rounded-xl border border-marketing-hairline bg-white p-5 sm:left-8 sm:right-auto sm:max-w-sm">
            <p class="text-sm font-medium text-marketing-ink">
              From expertise to a booked session in one clear flow.
            </p>
            <p class="mt-1 text-sm leading-6 text-marketing-muted">
              Review fit, packages, and schedules before you commit.
            </p>
          </div>
        </div>
      </div>
    </div>
  </section>
</template>
