<script setup lang="ts">
import { ChevronDown } from "lucide-vue-next";

const questions = [
    {
        question: "Can I reschedule a consultation?",
        answer: "Rescheduling options depend on your booking status and the session terms. Open the booking detail in your dashboard to review the available actions before the session begins.",
    },
    {
        question: "Which payment methods can I use?",
        answer: "The payment methods available for your booking are displayed securely at checkout. Choose one of the supported options and follow the confirmation steps provided there.",
    },
    {
        question: "Where can I access my consultation session?",
        answer: "Once your booking is confirmed, the latest session information is available from its detail page in your dashboard. Keep that page handy for schedule and access updates.",
    },
] as const;
</script>

<template>
    <section
        id="faq"
        class="bg-marketing-canvas py-24 font-marketing text-marketing-ink"
        aria-labelledby="faq-title"
    >
        <div class="mx-auto max-w-3xl px-6 lg:px-8">
            <div class="mb-12 text-center">
                <p class="mb-3 text-sm font-medium text-marketing-coral">
                    Frequently asked questions
                </p>
                <h2
                    id="faq-title"
                    class="text-3xl font-normal leading-tight sm:text-4xl lg:text-[40px]"
                >
                    Everything you need before booking
                </h2>
            </div>

            <div class="space-y-4">
                <details
                    v-for="(item, index) in questions"
                    :key="item.question"
                    class="group rounded-xl bg-marketing-soft px-5 py-1 sm:px-6"
                    :open="index === 0"
                >
                    <summary
                        class="flex min-h-16 cursor-pointer list-none items-center justify-between gap-6 py-4 text-left focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-blue-600 [&::-webkit-details-marker]:hidden"
                    >
                        <span class="text-lg font-medium leading-7">
                            {{ item.question }}
                        </span>
                        <ChevronDown
                            class="h-5 w-5 shrink-0 transition-transform duration-200 group-open:rotate-180 motion-reduce:transition-none"
                            aria-hidden="true"
                        />
                    </summary>
                    <p
                        class="border-t border-marketing-hairline pb-5 pt-4 text-base leading-7 text-marketing-muted sm:pb-6"
                    >
                        {{ item.answer }}
                    </p>
                </details>
            </div>
        </div>
    </section>
</template>
