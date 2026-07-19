<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import { ArrowRight } from "lucide-vue-next";
</script>

<template>
    <section
        class="bg-marketing-canvas pb-24 font-marketing"
        aria-labelledby="final-cta-title"
    >
        <div class="app-container">
            <div
                class="rounded-xl bg-marketing-forest px-6 py-16 text-center text-white sm:px-10 lg:px-12 lg:py-20"
            >
                <h2
                    id="final-cta-title"
                    class="mx-auto max-w-4xl text-3xl font-normal leading-tight sm:text-4xl lg:text-5xl"
                >
                    Ready to move your next decision forward?
                </h2>
                <p
                    class="mx-auto mt-5 max-w-2xl text-base leading-7 text-white/75 sm:text-lg"
                >
                    Find an experienced specialist, compare the right
                    consultation, and turn your next challenge into a clear
                    plan.
                </p>
                <Link
                    :href="route('experts.index')"
                    class="mt-8 inline-flex min-h-12 items-center justify-center gap-2 rounded-full bg-white px-7 text-base font-medium text-marketing-forest transition-colors hover:bg-marketing-peach focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-white"
                >
                    Find your expert
                    <ArrowRight class="h-5 w-5" aria-hidden="true" />
                </Link>
            </div>
        </div>
    </section>
</template>
