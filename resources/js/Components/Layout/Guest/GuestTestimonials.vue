<script setup lang="ts">
import { Star } from "lucide-vue-next";

const testimonials = [
    {
        quote: "The consultation helped us see operational opportunities we had overlooked. Finding and booking the right specialist was refreshingly straightforward.",
        name: "Hendra Kurnia",
        role: "Owner, Kurnia Logistics",
        initials: "HK",
    },
    {
        quote: "Our transformation plan became much more structured after speaking with an experienced practitioner. We left the session with clear priorities and next steps.",
        name: "Siska Amelia",
        role: "CEO, Amelia Fashion Group",
        initials: "SA",
    },
] as const;
</script>

<template>
    <section
        id="testimonials"
        class="bg-marketing-ink py-24 font-marketing text-white"
        aria-labelledby="testimonials-title"
    >
        <div class="app-container">
            <div class="mx-auto mb-12 max-w-3xl text-center">
                <p class="mb-3 text-sm font-medium text-marketing-peach">
                    Client stories
                </p>
                <h2
                    id="testimonials-title"
                    class="text-3xl font-normal leading-tight sm:text-4xl lg:text-[40px]"
                >
                    What our clients say
                </h2>
            </div>

            <div class="grid grid-cols-1 gap-6 md:grid-cols-2 lg:gap-8">
                <figure
                    v-for="testimonial in testimonials"
                    :key="testimonial.name"
                    class="flex h-full flex-col justify-between rounded-xl border border-white/10 bg-white/5 p-6 sm:p-8"
                >
                    <div>
                        <div
                            class="mb-6 flex gap-1 text-marketing-peach"
                            role="img"
                            aria-label="5 out of 5 stars"
                        >
                            <Star
                                v-for="star in 5"
                                :key="star"
                                class="h-5 w-5 fill-current"
                                aria-hidden="true"
                            />
                        </div>

                        <blockquote
                            class="text-xl font-normal italic leading-8 sm:text-2xl"
                        >
                            “{{ testimonial.quote }}”
                        </blockquote>
                    </div>

                    <figcaption class="mt-10 flex items-center gap-4">
                        <span
                            class="flex h-12 w-12 shrink-0 items-center justify-center rounded-full bg-white/10 text-sm font-medium text-white"
                            aria-hidden="true"
                        >
                            {{ testimonial.initials }}
                        </span>
                        <span>
                            <span class="block text-base font-medium">
                                {{ testimonial.name }}
                            </span>
                            <span class="mt-1 block text-sm text-white/60">
                                {{ testimonial.role }}
                            </span>
                        </span>
                    </figcaption>
                </figure>
            </div>
        </div>
    </section>
</template>
