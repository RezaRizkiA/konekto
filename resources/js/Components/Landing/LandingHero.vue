<script setup lang="ts">
import KButton from "@/Components/UI/KButton.vue";

const consultantImages = [
    { src: "/images/boy.png", name: "Marcus R.", title: "Tech Strategist" },
    { src: "/images/girl.png", name: "Sarah J.", title: "Marketing Lead" },
    { src: "/images/boy2.png", name: "David C.", title: "Financial Advisor" },
    { src: "/images/girl2.png", name: "Elena T.", title: "Design Director" },
];
</script>

<template>
    <section class="pt-32 pb-16 overflow-hidden">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid lg:grid-cols-2 gap-12 lg:gap-8 items-center">
                <!-- Left Content -->
                <div class="max-w-2xl">
                    <div
                        class="inline-flex items-center px-3 py-1 rounded-full bg-green-50 border border-green-100 mb-6"
                    >
                        <div class="w-2 h-2 rounded-full bg-brand mr-2"></div>
                        <span
                            class="text-xs font-semibold text-green-800 tracking-wide uppercase"
                            >New Features Live</span
                        >
                    </div>

                    <h1
                        class="text-5xl lg:text-6xl font-bold tracking-tight text-gray-900 mb-6 leading-[1.1]"
                    >
                        Connect with
                        <span class="text-brand">World-Class</span> Industry
                        Experts
                    </h1>

                    <p
                        class="text-lg text-gray-600 mb-8 max-w-lg leading-relaxed"
                    >
                        Get instant video consultations with vetted
                        professionals. Solve complex problems with expert
                        guidance in minutes, not days.
                    </p>

                    <div class="flex flex-col sm:flex-row gap-4 mb-10">
                        <KButton
                            variant="primary"
                            size="lg"
                            :href="route('register')"
                        >
                            Find a Consultant
                        </KButton>
                        <KButton
                            variant="secondary"
                            size="lg"
                            :href="route('register.expert')"
                        >
                            Apply as Expert
                        </KButton>
                    </div>

                    <!-- Search Input -->
                    <div class="relative max-w-lg mb-8 group">
                        <div
                            class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none"
                        >
                            <svg
                                class="w-5 h-5 text-gray-400 group-focus-within:text-brand transition-colors"
                                fill="none"
                                stroke="currentColor"
                                viewBox="0 0 24 24"
                            >
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    stroke-width="2"
                                    d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"
                                />
                            </svg>
                        </div>
                        <input
                            type="text"
                            class="block w-full pl-11 pr-32 py-4 border border-gray-200 rounded-xl leading-5 bg-white placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-brand/20 focus:border-brand shadow-sm transition-all"
                            placeholder="Try 'Marketing Strategy' or 'SEO'..."
                        />
                        <div class="absolute inset-y-2 right-2">
                            <KButton
                                variant="dark"
                                size="md"
                                class="h-full rounded-lg px-6"
                            >
                                Search
                            </KButton>
                        </div>
                    </div>

                    <!-- Trust Indicators -->
                    <div class="flex items-center gap-6 text-sm text-gray-500">
                        <div class="flex items-center gap-2">
                            <svg
                                class="w-4 h-4 text-brand"
                                fill="currentColor"
                                viewBox="0 0 20 20"
                            >
                                <path
                                    fill-rule="evenodd"
                                    d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z"
                                    clip-rule="evenodd"
                                />
                            </svg>
                            <span>No subscription required</span>
                        </div>
                        <div class="flex items-center gap-2">
                            <svg
                                class="w-4 h-4 text-brand"
                                fill="currentColor"
                                viewBox="0 0 20 20"
                            >
                                <path
                                    fill-rule="evenodd"
                                    d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z"
                                    clip-rule="evenodd"
                                />
                            </svg>
                            <span>Vetted professionals</span>
                        </div>
                    </div>
                </div>

                <!-- Right Image Grid -->
                <div class="relative lg:h-[600px] w-full hidden lg:block">
                    <div class="grid grid-cols-2 grid-rows-6 gap-4 h-full">
                        <!-- Image 1: Top Right -->
                        <div
                            class="col-start-2 row-start-1 row-end-4 relative rounded-2xl overflow-hidden shadow-xl group"
                        >
                            <img
                                :src="consultantImages[0].src"
                                :alt="consultantImages[0].name"
                                class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-105"
                            />
                            <div class="absolute bottom-4 left-4 text-white">
                                <p class="font-bold text-sm">
                                    {{ consultantImages[0].name }}
                                </p>
                                <p class="text-xs opacity-80">
                                    {{ consultantImages[0].title }}
                                </p>
                            </div>
                        </div>

                        <!-- Image 2: Top Left -->
                        <div
                            class="col-start-1 row-start-1 row-end-3 relative rounded-2xl overflow-hidden shadow-xl mt-8 group"
                        >
                            <img
                                :src="consultantImages[1].src"
                                :alt="consultantImages[1].name"
                                class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-105"
                            />
                            <div class="absolute bottom-4 left-4 text-white">
                                <p class="font-bold text-sm">
                                    {{ consultantImages[1].name }}
                                </p>
                                <p class="text-xs opacity-80">
                                    {{ consultantImages[1].title }}
                                </p>
                            </div>
                        </div>

                        <!-- Image 3: Bottom Left -->
                        <div
                            class="col-start-1 row-start-3 row-end-6 relative rounded-2xl overflow-hidden shadow-xl group"
                        >
                            <img
                                :src="consultantImages[2].src"
                                :alt="consultantImages[2].name"
                                class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-105"
                            />
                            <div class="absolute bottom-4 left-4 text-white">
                                <p class="font-bold text-sm">
                                    {{ consultantImages[2].name }}
                                </p>
                                <p class="text-xs opacity-80">
                                    {{ consultantImages[2].title }}
                                </p>
                            </div>
                        </div>

                        <!-- Image 4: Bottom Right -->
                        <div
                            class="col-start-2 row-start-4 row-end-6 relative rounded-2xl overflow-hidden shadow-xl mb-8 group"
                        >
                            <img
                                :src="consultantImages[3].src"
                                :alt="consultantImages[3].name"
                                class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-105"
                            />
                            <div class="absolute bottom-4 left-4 text-white">
                                <p class="font-bold text-sm">
                                    {{ consultantImages[3].name }}
                                </p>
                                <p class="text-xs opacity-80">
                                    {{ consultantImages[3].title }}
                                </p>
                            </div>
                        </div>
                    </div>

                    <!-- Decorative blurs -->
                    <div
                        class="absolute -z-10 top-10 right-10 w-64 h-64 bg-green-200 rounded-full blur-3xl opacity-30"
                    ></div>
                    <div
                        class="absolute -z-10 bottom-10 left-10 w-64 h-64 bg-blue-200 rounded-full blur-3xl opacity-30"
                    ></div>
                </div>
            </div>
        </div>
    </section>
</template>
