<script setup lang="ts">
import TrustLogo from "./TrustLogo.vue";

// Company logos from public/images/company folder
const companies = [
    { name: "BRI", logo: "/images/company/bank_bri.svg" },
    { name: "BCA Syariah", logo: "/images/company/BCA_Syariah.svg" },
    { name: "CIMB Niaga", logo: "/images/company/CIMB_Niaga_logo.svg" },
    { name: "PermataBank", logo: "/images/company/Permata_Bank_(2024).svg" },
    {
        name: "Bank Danamon",
        logo: "/images/company/danamon.svg",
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
</script>

<template>
    <section
        class="border-y border-border-primary bg-bg-secondary py-12 overflow-hidden"
    >
        <div class="mx-auto max-w-7xl px-6 lg:px-8">
            <p
                class="mb-10 text-center text-xs font-semibold uppercase tracking-widest text-text-tertiary"
            >
                Trusted by forward-thinking teams at
            </p>
            <!-- Marquee Rows Container -->
            <div class="flex flex-col gap-8">
                <!-- Top Row - Left to Right -->
                <div class="marquee-container">
                    <div class="marquee-track">
                        <TrustLogo
                            v-for="company in topRow"
                            :key="'top-first-' + company.name"
                            :name="company.name"
                            :logo="company.logo"
                        />
                        <TrustLogo
                            v-for="company in topRow"
                            :key="'top-second-' + company.name"
                            :name="company.name"
                            :logo="company.logo"
                        />
                    </div>
                </div>

                <!-- Bottom Row - Right to Left (Reverse) -->
                <div class="marquee-container">
                    <div class="marquee-track marquee-reverse">
                        <TrustLogo
                            v-for="company in bottomRow"
                            :key="'bottom-first-' + company.name"
                            :name="company.name"
                            :logo="company.logo"
                        />
                        <TrustLogo
                            v-for="company in bottomRow"
                            :key="'bottom-second-' + company.name"
                            :name="company.name"
                            :logo="company.logo"
                        />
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
        transparent 0%,
        black 5%,
        black 95%,
        transparent 100%
    );
    -webkit-mask-image: linear-gradient(
        to right,
        transparent 0%,
        black 5%,
        black 95%,
        transparent 100%
    );
}

.marquee-track {
    display: flex;
    align-items: center;
    gap: 2rem;
    width: max-content;
    animation: marquee 50s linear infinite;
    will-change: transform;
    transform: translateZ(0);
    backface-visibility: hidden;
}

.marquee-track:hover {
    animation-play-state: paused;
}

.marquee-reverse {
    animation: marquee-reverse 50s linear infinite;
}

@keyframes marquee {
    0% {
        transform: translate3d(0, 0, 0);
    }
    100% {
        transform: translate3d(-50%, 0, 0);
    }
}

@keyframes marquee-reverse {
    0% {
        transform: translate3d(-50%, 0, 0);
    }
    100% {
        transform: translate3d(0, 0, 0);
    }
}
</style>
