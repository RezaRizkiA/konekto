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
    { name: "BADAN POM", logo: "/images/company/BADAN_POM.png" },
    { name: "DB Schenker", logo: "/images/company/Logo_DB_Schenker.svg" },
    { name: "Manulife", logo: "/images/company/Manulife_logo_(2018).svg" },
    { name: "PPI", logo: "/images/company/PPI.svg" },
    { name: "Al Azka", logo: "/images/company/alazka.png" },
    { name: "BAF", logo: "/images/company/baf.svg" },
    { name: "BMKG", logo: "/images/company/bmkg.png" },
    { name: "Emsindo", logo: "/images/company/emsindo.png" },
    { name: "Hillcon", logo: "/images/company/hillcon.png" },
    { name: "Kemenkes", logo: "/images/company/kemenkes.svg" },
    { name: "Privy", logo: "/images/company/privy.png" },
    { name: "Sampoerna", logo: "/images/company/sampoerna.svg" },
    {
        name: "Surveyor Indonesia",
        logo: "/images/company/surveyorindonesia.png",
    },
];

// Split into two rows for different directions
const topRow = companies.slice(0, Math.ceil(companies.length / 2));
const bottomRow = companies.slice(Math.ceil(companies.length / 2));

// Helper to check if logo is PNG (needs larger size)
const isPng = (logo: string) => logo.endsWith(".png");
</script>

<template>
    <section
        class="border-y border-border-primary bg-bg-secondary py-10 overflow-hidden"
    >
        <div class="mx-auto max-w-7xl px-6 lg:px-8">
            <p
                class="mb-8 text-center text-xs font-semibold uppercase tracking-wider text-text-tertiary"
            >
                Trusted by forward-thinking teams at
            </p>
            <!-- Marquee Rows Container -->
            <div class="flex flex-col gap-6">
                <!-- Top Row - Left to Right -->
                <div class="marquee-container">
                    <div class="marquee-track">
                        <div
                            v-for="company in topRow"
                            :key="'top-first-' + company.name"
                            class="marquee-item"
                        >
                            <img
                                :src="company.logo"
                                :alt="company.name"
                                :title="company.name"
                                :class="[
                                    'max-h-12 w-auto max-w-[160px] object-contain opacity-60 grayscale transition-all duration-300 hover:opacity-100 hover:grayscale-0',
                                    // isPng(company.logo)
                                    //     ? 'h-12 max-w-[150px]'
                                    //     : 'h-8 max-w-[120px]',
                                ]"
                            />
                        </div>
                        <div
                            v-for="company in topRow"
                            :key="'top-second-' + company.name"
                            class="marquee-item"
                        >
                            <img
                                :src="company.logo"
                                :alt="company.name"
                                :title="company.name"
                                :class="[
                                    'max-h-12 w-auto max-w-[160px] object-contain opacity-60 grayscale transition-all duration-300 hover:opacity-100 hover:grayscale-0',
                                    // isPng(company.logo)
                                    //     ? 'h-12 max-w-[150px]'
                                    //     : 'h-8 max-w-[120px]',
                                ]"
                            />
                        </div>
                    </div>
                </div>

                <!-- Bottom Row - Right to Left (Reverse) -->
                <div class="marquee-container">
                    <div class="marquee-track marquee-reverse">
                        <div
                            v-for="company in bottomRow"
                            :key="'bottom-first-' + company.name"
                            class="marquee-item"
                        >
                            <img
                                :src="company.logo"
                                :alt="company.name"
                                :title="company.name"
                                :class="[
                                    'max-h-12 w-auto max-w-[160px] object-contain opacity-60 grayscale transition-all duration-300 hover:opacity-100 hover:grayscale-0',
                                    // isPng(company.logo)
                                    //     ? 'h-12 max-w-[150px]'
                                    //     : 'h-8 max-w-[120px]',
                                ]"
                            />
                        </div>
                        <div
                            v-for="company in bottomRow"
                            :key="'bottom-second-' + company.name"
                            class="marquee-item"
                        >
                            <img
                                :src="company.logo"
                                :alt="company.name"
                                :title="company.name"
                                :class="[
                                    'max-h-12 w-auto max-w-[160px] object-contain opacity-60 grayscale transition-all duration-300 hover:opacity-100 hover:grayscale-0',
                                    // isPng(company.logo)
                                    //     ? 'h-12 max-w-[150px]'
                                    //     : 'h-8 max-w-[120px]',
                                ]"
                            />
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</template>

<style scoped>
.marquee-container {
    width: 100%;
    overflow: hidden;
    mask-image: linear-gradient(
        to right,
        transparent,
        black 10%,
        black 90%,
        transparent
    );
    -webkit-mask-image: linear-gradient(
        to right,
        transparent,
        black 10%,
        black 90%,
        transparent
    );
}

.marquee-track {
    display: flex;
    align-items: center;
    gap: 3rem;
    width: max-content;
    animation: marquee 45s linear infinite;
}

.marquee-track:hover {
    animation-play-state: paused;
}

.marquee-reverse {
    animation: marquee-reverse 45s linear infinite;
}

.marquee-item {
    flex-shrink: 0;
    display: flex;
    align-items: center;
}

@keyframes marquee {
    0% {
        transform: translateX(0);
    }
    100% {
        transform: translateX(-50%);
    }
}

@keyframes marquee-reverse {
    0% {
        transform: translateX(-50%);
    }
    100% {
        transform: translateX(0);
    }
}
</style>
