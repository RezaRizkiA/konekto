<script setup lang="ts">
import { Link } from "@inertiajs/vue3";

type LegalSection = {
  title: string;
  paragraphs?: string[];
  items?: string[];
};

defineProps<{
  eyebrow: string;
  title: string;
  summary: string;
  effectiveDate: string;
  sections: LegalSection[];
}>();
</script>

<template>
  <section class="bg-surface-container-lowest px-6 pb-20 pt-32 sm:px-10 lg:px-16">
    <div class="mx-auto max-w-4xl">
      <div class="border-b border-outline-variant pb-10">
        <p class="text-xs font-black uppercase tracking-[0.24em] text-tertiary">
          {{ eyebrow }}
        </p>
        <h1 class="mt-4 text-4xl font-black tracking-tight text-primary sm:text-6xl">
          {{ title }}
        </h1>
        <p class="mt-5 max-w-3xl text-base leading-8 text-on-surface-variant">
          {{ summary }}
        </p>
        <p class="mt-5 text-sm font-bold text-on-surface">
          Effective date: {{ effectiveDate }}
        </p>
      </div>

      <article class="space-y-10 py-10">
        <section
          v-for="(section, index) in sections"
          :key="section.title"
          class="grid gap-4 sm:grid-cols-[3rem_minmax(0,1fr)]">
          <span class="text-sm font-black text-tertiary">
            {{ String(index + 1).padStart(2, "0") }}
          </span>
          <div>
            <h2 class="text-xl font-black text-on-surface">
              {{ section.title }}
            </h2>
            <div class="mt-3 space-y-3 text-sm leading-7 text-on-surface-variant">
              <p v-for="paragraph in section.paragraphs" :key="paragraph">
                {{ paragraph }}
              </p>
              <ul v-if="section.items" class="list-disc space-y-2 pl-5">
                <li v-for="item in section.items" :key="item">
                  {{ item }}
                </li>
              </ul>
            </div>
          </div>
        </section>
      </article>

      <div class="border-t border-outline-variant pt-8 text-sm text-on-surface-variant">
        Questions about this document can be sent to
        <a
          href="mailto:hello@konekto.id"
          class="font-bold text-primary hover:text-tertiary">
          hello@konekto.id
        </a>
        or through Konekto's official support channels.
        <Link
          :href="route('welcome')"
          class="ml-1 font-bold text-primary hover:text-tertiary">
          Return home.
        </Link>
      </div>
    </div>
  </section>
</template>
