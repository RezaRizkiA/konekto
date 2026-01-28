<script setup lang="ts">
const companies = [
    { name: "Acme Corp", icon: "box" },
    { name: "Infinite", icon: "infinity" },
    { name: "Peak", icon: "mountain" },
    { name: "Nexus", icon: "atom" },
    { name: "Spark", icon: "zap" },
];
</script>

<template>
    <div class="py-12 border-t border-b border-gray-50 bg-white">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
            <p
                class="text-xs font-bold text-gray-400 uppercase tracking-widest mb-8"
            >
                Trusted by Industry Leaders
            </p>
            <div
                class="flex flex-wrap justify-center items-center gap-12 md:gap-20 opacity-60 grayscale hover:grayscale-0 transition-all duration-500"
            >
                <div
                    v-for="company in companies"
                    :key="company.name"
                    class="flex items-center gap-2 group"
                >
                    <!-- Box Icon -->
                    <svg
                        v-if="company.icon === 'box'"
                        class="w-6 h-6 text-gray-600 group-hover:text-blue-600 transition-colors"
                        fill="none"
                        stroke="currentColor"
                        viewBox="0 0 24 24"
                    >
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            stroke-width="2"
                            d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"
                        />
                    </svg>
                    <!-- Infinity Icon -->
                    <svg
                        v-else-if="company.icon === 'infinity'"
                        class="w-6 h-6 text-gray-600 group-hover:text-purple-600 transition-colors"
                        fill="none"
                        stroke="currentColor"
                        viewBox="0 0 24 24"
                    >
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            stroke-width="2"
                            d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"
                        />
                    </svg>
                    <!-- Mountain Icon -->
                    <svg
                        v-else-if="company.icon === 'mountain'"
                        class="w-6 h-6 text-gray-600 group-hover:text-green-600 transition-colors"
                        fill="none"
                        stroke="currentColor"
                        viewBox="0 0 24 24"
                    >
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            stroke-width="2"
                            d="M5 3l7 9 7-9M5 21l7-9 7 9"
                        />
                    </svg>
                    <!-- Atom Icon -->
                    <svg
                        v-else-if="company.icon === 'atom'"
                        class="w-6 h-6 text-gray-600 group-hover:text-indigo-600 transition-colors"
                        fill="none"
                        stroke="currentColor"
                        viewBox="0 0 24 24"
                    >
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            stroke-width="2"
                            d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4"
                        />
                    </svg>
                    <!-- Zap Icon -->
                    <svg
                        v-else
                        class="w-6 h-6 text-gray-600 group-hover:text-yellow-500 transition-colors"
                        fill="none"
                        stroke="currentColor"
                        viewBox="0 0 24 24"
                    >
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            stroke-width="2"
                            d="M13 10V3L4 14h7v7l9-11h-7z"
                        />
                    </svg>
                    <span
                        class="font-bold text-xl text-gray-600 group-hover:text-gray-900 transition-colors"
                        >{{ company.name }}</span
                    >
                </div>
            </div>
        </div>
    </div>
</template>
