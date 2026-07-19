<script setup lang="ts">
import {
  BadgeCheck,
  CalendarCheck2,
  LockKeyhole,
  MessagesSquare,
} from "lucide-vue-next";
import { useScrollReveal } from "@/Composables/useScrollReveal";

const benefits = [
  {
    icon: BadgeCheck,
    title: "Verified expertise",
    description:
      "Review professional profiles and consultation focus before choosing who fits your needs.",
  },
  {
    icon: CalendarCheck2,
    title: "Transparent scheduling",
    description:
      "See real availability and choose a time that works without lengthy coordination.",
  },
  {
    icon: MessagesSquare,
    title: "Focused 1:1 sessions",
    description:
      "Bring a specific challenge and work directly with an expert in a dedicated session.",
  },
  {
    icon: LockKeyhole,
    title: "Clear, secure booking",
    description:
      "Understand the package and price before completing a protected booking flow.",
  },
];

const { reveal, stagger } = useScrollReveal();

reveal(".tb-heading", { y: 20 });
reveal(".tb-subtext", { y: 16, delay: 0.1 });
stagger(".tb-grid", ".tb-card", { stagger: 0.08, delay: 0.15 });
</script>

<template>
  <section
    aria-labelledby="trust-heading"
    class="bg-marketing-soft py-24 font-marketing text-marketing-ink">
    <div class="app-container">
      <div class="mx-auto mb-12 max-w-3xl text-center">
        <h2
          id="trust-heading"
          class="tb-heading text-3xl font-normal leading-tight text-marketing-ink sm:text-4xl lg:text-[40px]">
          A clearer way to find and book expert guidance.
        </h2>
        <p class="tb-subtext mt-4 text-base leading-7 text-marketing-body">
          Everything you need to evaluate fit, understand the process, and move
          confidently into a consultation.
        </p>
      </div>

      <div class="tb-grid grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-4">
        <article
          v-for="benefit in benefits"
          :key="benefit.title"
          class="tb-card rounded-xl border border-marketing-hairline bg-marketing-canvas p-8">
          <div
            class="flex h-11 w-11 items-center justify-center rounded-lg border border-marketing-hairline text-marketing-ink">
            <component :is="benefit.icon" class="h-5 w-5" aria-hidden="true" />
          </div>
          <h3 class="mt-6 text-lg font-medium text-marketing-ink">
            {{ benefit.title }}
          </h3>
          <p class="mt-3 text-sm leading-6 text-marketing-muted">
            {{ benefit.description }}
          </p>
        </article>
      </div>
    </div>
  </section>
</template>
