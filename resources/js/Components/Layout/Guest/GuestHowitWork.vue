<script setup lang="ts">
import { computed, nextTick, ref, watch } from "vue";
import {
  BellRing,
  Briefcase,
  CalendarDays,
  CreditCard,
  MonitorPlay,
  Search,
  Settings2,
  TrendingUp,
  User,
  UserPlus,
} from "lucide-vue-next";
import { useScrollReveal } from "@/Composables/useScrollReveal";

type TabKey = "user" | "expert";

const activeTab = ref<TabKey>("user");

const userSteps = [
  {
    number: "1",
    icon: Search,
    title: "Choose an expert",
    description:
      "Search by consultation area, compare professional profiles, and find the right fit for your challenge.",
  },
  {
    number: "2",
    icon: CalendarDays,
    title: "Pick a schedule",
    description:
      "Review real availability and select a session time that works with your calendar.",
  },
  {
    number: "3",
    icon: CreditCard,
    title: "Confirm and pay",
    description:
      "Choose a consultation package, review the cost, and complete your booking securely.",
  },
  {
    number: "4",
    icon: MonitorPlay,
    title: "Start the session",
    description:
      "Join your scheduled one-to-one consultation and focus directly on the outcome you need.",
  },
];

const expertSteps = [
  {
    number: "1",
    icon: UserPlus,
    title: "Build your profile",
    description:
      "Present your professional background, expertise, and the problems you are best equipped to solve.",
  },
  {
    number: "2",
    icon: Settings2,
    title: "Create your services",
    description:
      "Define focused consultation packages with clear scope, duration, and pricing for each service area.",
  },
  {
    number: "3",
    icon: CalendarDays,
    title: "Set your availability",
    description:
      "Choose when clients can book you and keep your consultation schedule under control.",
  },
  {
    number: "4",
    icon: BellRing,
    title: "Consult and grow",
    description:
      "Manage confirmed bookings, deliver focused sessions, and grow through trusted expert work.",
  },
];

const activeSteps = computed(() =>
  activeTab.value === "user" ? userSteps : expertSteps,
);

const { reveal, stagger, animate } = useScrollReveal();

reveal(".hiw-heading", { y: 24 });
reveal(".hiw-subtext", { y: 16, delay: 0.1 });
reveal(".hiw-tabs", { y: 12, delay: 0.15 });
stagger(".hiw-grid", ".hiw-step", { stagger: 0.1, delay: 0.2 });

watch(activeTab, async () => {
  await nextTick();

  animate(".hiw-step", { y: 16, stagger: 0.08, duration: 0.4 });
});
</script>

<template>
  <section
    id="how-it-works"
    aria-labelledby="how-it-works-heading"
    class="bg-canvas py-24 font-sans text-ink">
    <div class="app-container">
      <div
        class="relative overflow-hidden rounded-xl bg-signature-coral dark:bg-[length:0] dark:bg-[#431407] px-6 py-10 text-white sm:px-8 lg:p-12">
        <TrendingUp
          class="pointer-events-none absolute -right-10 -top-8 h-52 w-52 rotate-12 text-white/10"
          aria-hidden="true" />

        <div class="relative z-10">
          <div
            class="mb-10 flex flex-col gap-8 lg:flex-row lg:items-end lg:justify-between">
            <div class="max-w-2xl">
              <p class="mb-3 text-sm font-medium text-white/75">
                A straightforward consultation journey
              </p>
              <h2
                id="how-it-works-heading"
                class="hiw-heading text-3xl font-normal leading-tight sm:text-4xl lg:text-[40px]">
                How Konekto works
              </h2>
              <p class="hiw-subtext mt-4 text-base leading-7 text-white/80">
                Move from finding the right specialist to a focused session in
                four clear steps.
              </p>
            </div>

            <div
              class="hiw-tabs inline-flex self-start rounded-lg border border-white/30 p-1"
              role="tablist"
              aria-label="Choose a consultation journey">
              <button
                id="user-journey-tab"
                type="button"
                role="tab"
                :aria-selected="activeTab === 'user'"
                aria-controls="consultation-journey-panel"
                class="inline-flex min-h-11 items-center gap-2 rounded-md px-4 text-sm font-medium transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white"
                :class="
                  activeTab === 'user'
                    ? 'bg-white text-signature-coral dark:text-[#431407]'
                    : 'text-white hover:bg-white/10'
                "
                @click="activeTab = 'user'">
                <User class="h-4 w-4" aria-hidden="true" />
                For clients
              </button>
              <button
                id="expert-journey-tab"
                type="button"
                role="tab"
                :aria-selected="activeTab === 'expert'"
                aria-controls="consultation-journey-panel"
                class="inline-flex min-h-11 items-center gap-2 rounded-md px-4 text-sm font-medium transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white"
                :class="
                  activeTab === 'expert'
                    ? 'bg-white text-signature-coral dark:text-[#431407]'
                    : 'text-white hover:bg-white/10'
                "
                @click="activeTab = 'expert'">
                <Briefcase class="h-4 w-4" aria-hidden="true" />
                For experts
              </button>
            </div>
          </div>

          <Transition name="tab-fade" mode="out-in">
            <div
              id="consultation-journey-panel"
              :key="activeTab"
              role="tabpanel"
              :aria-labelledby="
                activeTab === 'user'
                  ? 'user-journey-tab'
                  : 'expert-journey-tab'
              "
              class="hiw-grid grid grid-cols-1 gap-0 md:grid-cols-2 lg:grid-cols-4">
              <article
                v-for="(step, index) in activeSteps"
                :key="`${activeTab}-${step.number}`"
                class="hiw-step border-white/20 py-7 first:pt-0 last:pb-0 md:px-6 md:first:pl-0 md:last:pr-0 lg:border-l lg:py-0 lg:first:border-l-0"
                :class="{
                  'border-t md:border-t-0': index > 0,
                  'md:border-l': index % 2 !== 0,
                  'md:border-t lg:border-t-0': index > 1,
                }">
                <div
                  class="mb-6 flex h-12 w-12 items-center justify-center rounded-full bg-white/15 text-lg font-medium">
                  {{ step.number }}
                </div>
                <component
                  :is="step.icon"
                  class="mb-4 h-8 w-8"
                  aria-hidden="true" />
                <h3 class="text-lg font-medium leading-snug">
                  {{ step.title }}
                </h3>
                <p class="mt-3 text-sm leading-6 text-white/80">
                  {{ step.description }}
                </p>
              </article>
            </div>
          </Transition>
        </div>
      </div>
    </div>
  </section>
</template>

<style scoped>
.tab-fade-enter-active,
.tab-fade-leave-active {
  transition:
    opacity 0.2s ease,
    transform 0.2s ease;
}

.tab-fade-enter-from {
  opacity: 0;
  transform: translateY(6px);
}

.tab-fade-leave-to {
  opacity: 0;
  transform: translateY(-6px);
}

@media (prefers-reduced-motion: reduce) {
  .tab-fade-enter-active,
  .tab-fade-leave-active {
    transition: none;
  }
}
</style>
