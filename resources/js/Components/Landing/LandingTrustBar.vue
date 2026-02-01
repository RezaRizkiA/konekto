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
    { name: "DB Schenker", logo: "/images/company/Logo_DB_Schenker.svg" },
    { name: "Manulife", logo: "/images/company/Manulife_logo_(2018).svg" },
    { name: "PPI", logo: "/images/company/PPI.svg" },
    { name: "Al Azka", logo: "/images/company/alazka.png" },
    { name: "Hillcon", logo: "/images/company/hillcon.png" },
    { name: "Kemenkes", logo: "/images/company/kemenkes.svg" },
    { name: "Privy", logo: "/images/company/privy.png" },
    {
        name: "Surveyor Indonesia",
        logo: "/images/company/surveyorindonesia.png",
    },
];
</script>

<template>
    <section class="border-y-2 border-black bg-black py-6 overflow-hidden">
        <div class="w-full">
            <!-- Marquee Container -->
            <div class="marquee-container">
                <div class="marquee-track">
                    <!-- We repeat the content 3 times to ensure seamless infinite loop -->
                    <template v-for="i in 3" :key="i">
                        <TrustLogo
                            v-for="company in companies"
                            :key="i + '-' + company.name"
                            :name="company.name"
                            :logo="company.logo"
                        />
                    </template>
                </div>
            </div>
        </div>
    </section>
</template>

<style scoped>
.marquee-container {
    width: 100%;
    overflow: hidden;
    /* Optional: Minimal mask for fading edges, but dark theme usually looks good without heavy fade */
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
    gap: 4rem; /* Wide gap for spacious look */
    width: max-content;
    will-change: transform;
    transform: translateZ(0);
}

/* 
  Using Tailwind's arbitrary values is possible, but for smooth infinite marquees,
  explicit keyframes are often safer to control timing and transform origin.
*/
.marquee-track {
    animation: marquee 60s linear infinite;
}

@keyframes marquee {
    0% {
        transform: translate3d(0, 0, 0);
    }
    100% {
        transform: translate3d(
            -33.33%,
            0,
            0
        ); /* Move 1/3 since we triplicated content */
    }
}
</style>
