<script setup lang="ts">
// Company logos from public/images/company folder
const companies = [
    { name: "BRI", logo: "/images/company/bank_bri.svg" },
    { name: "BCA Syariah", logo: "/images/company/BCA_Syariah.svg" },
    { name: "CIMB Niaga", logo: "/images/company/CIMB_Niaga_logo.svg" },
    { name: "PermataBank", logo: "/images/company/Permata_Bank_(2024).svg" },
    {
        name: "Bank Danamon",
        logo: "/images/company/Bank Danamon Indonesia Tbk_id6dfloqOf_0.svg",
    },
    { name: "Kredivo", logo: "/images/company/Kredivo_ide-FBfRzw_0.svg" },
    { name: "Prudential", logo: "/images/company/Prudential_id-wNmm1SQ_1.svg" },
    { name: "Telkomsel", logo: "/images/company/Telkomsel_idIm1_cNgs_1.svg" },
    { name: "Indofood", logo: "/images/company/Indofood_id9KXr8AT4_1.svg" },
    { name: "Astra Honda", logo: "/images/company/Logo_AHM.svg" },
];
</script>

<template>
    <div
        class="py-12 border-t border-b border-gray-50 bg-white overflow-hidden relative"
    >
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center mb-10">
            <p
                class="text-xs font-bold text-gray-400 uppercase tracking-widest"
            >
                Trusted by Industry Leaders
            </p>
        </div>

        <!-- Gradient Masks for smooth fade effect on edges -->
        <div
            class="absolute top-0 bottom-0 left-0 w-16 sm:w-32 z-10 bg-gradient-to-r from-white to-transparent pointer-events-none"
        ></div>
        <div
            class="absolute top-0 bottom-0 right-0 w-16 sm:w-32 z-10 bg-gradient-to-l from-white to-transparent pointer-events-none"
        ></div>

        <div class="flex w-full">
            <div
                class="flex animate-infinite-scroll gap-16 sm:gap-24 items-center whitespace-nowrap px-8"
            >
                <!-- First Set of Logos -->
                <div
                    v-for="(company, index) in companies"
                    :key="`set1-${index}`"
                    class="flex items-center justify-center grayscale opacity-60 hover:grayscale-0 hover:opacity-100 transition-all duration-300"
                >
                    <img
                        :src="company.logo"
                        :alt="company.name"
                        :title="company.name"
                        class="h-8 sm:h-12 w-auto object-contain max-w-[120px] sm:max-w-[160px]"
                    />
                </div>

                <!-- Second Set (Duplicate) for seamless loop -->
                <div
                    v-for="(company, index) in companies"
                    :key="`set2-${index}`"
                    class="flex items-center justify-center grayscale opacity-60 hover:grayscale-0 hover:opacity-100 transition-all duration-300"
                >
                    <img
                        :src="company.logo"
                        :alt="company.name"
                        :title="company.name"
                        class="h-8 sm:h-12 w-auto object-contain max-w-[120px] sm:max-w-[160px]"
                    />
                </div>
            </div>
        </div>
    </div>
</template>
