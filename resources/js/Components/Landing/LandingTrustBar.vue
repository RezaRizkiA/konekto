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
    <section class="border-y border-border-primary bg-bg-secondary py-10">
        <div class="mx-auto max-w-7xl px-6 lg:px-8">
            <p
                class="mb-8 text-center text-xs font-semibold uppercase tracking-wider text-text-tertiary"
            >
                Trusted by forward-thinking teams at
            </p>
            <div
                class="flex flex-wrap items-center justify-center gap-x-10 gap-y-6"
            >
                <div
                    v-for="company in companies"
                    :key="company.name"
                    class="grayscale opacity-50 transition-all duration-300 hover:grayscale-0 hover:opacity-100"
                >
                    <img
                        :src="company.logo"
                        :alt="company.name"
                        :title="company.name"
                        class="h-8 w-auto object-contain max-w-[120px] dark:invert dark:hover:invert-0"
                    />
                </div>
            </div>
        </div>
    </section>
</template>
