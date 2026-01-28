<script setup lang="ts">
import KButton from "@/Components/UI/KButton.vue";
</script>

<template>
    <section
        id="enterprise"
        class="py-16 px-4 sm:px-6 lg:px-8 max-w-7xl mx-auto"
    >
        <div
            class="bg-[#F3F6F8] rounded-[2.5rem] p-8 md:p-16 relative overflow-hidden"
        >
            <!-- Decorative Circle Top Right -->
            <div
                class="absolute top-0 right-0 w-[400px] h-[400px] bg-brand/20 rounded-full blur-[100px] -translate-y-1/2 translate-x-1/2"
            ></div>

            <div class="grid lg:grid-cols-2 gap-12 items-center relative z-10">
                <div>
                    <div
                        class="inline-block px-3 py-1 bg-brand-dark text-white text-[10px] font-bold uppercase tracking-wider rounded mb-6"
                    >
                        For Enterprise
                    </div>
                    <h2
                        class="text-4xl md:text-5xl font-bold text-brand-dark mb-6 leading-tight"
                    >
                        Scale your team's knowledge base.
                    </h2>
                    <p class="text-lg text-gray-600 mb-8 leading-relaxed">
                        Give your employees on-demand access to the world's best
                        mentors. Bulk hours, centralized billing, and dedicated
                        account management.
                    </p>
                    <div class="flex flex-wrap gap-4">
                        <KButton
                            variant="dark"
                            size="lg"
                            :href="route('register.client')"
                            >Book Demo</KButton
                        >
                        <KButton
                            variant="secondary"
                            size="lg"
                            class="bg-white border-transparent shadow-sm"
                            >Contact Sales</KButton
                        >
                    </div>
                </div>

                <!-- Abstract Dashboard Graphic -->
                <div class="relative">
                    <div
                        class="bg-white rounded-2xl shadow-xl p-6 md:p-8 w-full max-w-md mx-auto lg:ml-auto transform rotate-1 hover:rotate-0 transition-transform duration-500"
                    >
                        <div class="flex items-center gap-4 mb-8">
                            <div
                                class="w-12 h-12 bg-green-100 rounded-lg flex items-center justify-center"
                            >
                                <svg
                                    class="w-6 h-6 text-brand"
                                    fill="none"
                                    stroke="currentColor"
                                    viewBox="0 0 24 24"
                                >
                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        stroke-width="2"
                                        d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"
                                    />
                                </svg>
                            </div>
                            <div>
                                <h4 class="font-bold text-gray-900">
                                    Enterprise Dashboard
                                </h4>
                                <p class="text-xs text-gray-500">
                                    Team usage overview
                                </p>
                            </div>
                        </div>

                        <!-- Mock Chart Lines -->
                        <div class="space-y-4 mb-8">
                            <div
                                class="h-3 bg-gray-100 rounded-full w-3/4"
                            ></div>
                            <div
                                class="h-3 bg-gray-100 rounded-full w-1/2"
                            ></div>
                            <div
                                class="h-3 bg-gray-100 rounded-full w-5/6"
                            ></div>
                        </div>

                        <div
                            class="flex justify-between items-end border-t border-gray-100 pt-6"
                        >
                            <div>
                                <p class="text-sm text-gray-500 mb-1">
                                    Active Sessions
                                </p>
                            </div>
                            <div class="text-2xl font-bold text-brand">
                                +128%
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</template>
