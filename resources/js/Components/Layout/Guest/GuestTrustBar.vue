<script setup lang="ts">
import TrustLogo from "./GuestLogo.vue";
import { useScrollReveal } from "@/Composables/useScrollReveal";

const { reveal } = useScrollReveal();

reveal('.tb-heading', { y: 20 });
reveal('.tb-marquee', { y: 0, duration: 1, delay: 0.15 });

// Company logos from public/images/company folder
const companies = [
  { name: "BRI", logo: "/images/company/bank_bri.svg" },
  { name: "BCA Syariah", logo: "/images/company/BCA_Syariah.svg" },
  { name: "CIMB Niaga", logo: "/images/company/CIMB_Niaga_logo.svg" },
  { name: "PermataBank", logo: "/images/company/Permata_Bank_(2024).svg" },
  { name: "Bank Danamon", logo: "/images/company/danamon.svg" },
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
  { name: "Surveyor Indonesia", logo: "/images/company/surveyorindonesia.png" },
];
</script>

<template>
  <section class="py-8 sm:py-10 lg:py-14 overflow-hidden bg-surface-container-lowest flex flex-col justify-center">
    <div class="app-container">
      <!-- Heading -->
      <p class="tb-heading text-center text-xs sm:text-sm lg:text-base xl:text-xl font-medium text-on-surface-variant tracking-wider mb-6 sm:mb-8 lg:mb-10">
        Trusted by 300+ our client
      </p>

      <!-- Marquee wrapper with edge blur -->
      <div class="tb-marquee marquee-wrapper relative">
        <!-- Left/right blur edges -->
        <div class="pointer-events-none absolute inset-y-0 left-0 w-12 sm:w-20 lg:w-32 z-10 bg-linear-to-r from-surface-container-low to-transparent"></div>
        <div class="pointer-events-none absolute inset-y-0 right-0 w-12 sm:w-20 lg:w-32 z-10 bg-linear-to-l from-surface-container-low to-transparent"></div>

        <!-- Scrolling track -->
        <div class="overflow-hidden">
          <div class="marquee-track flex items-center gap-6 sm:gap-8 md:gap-10 lg:gap-14 w-max animate-infinite-scroll">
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
    </div>
  </section>
</template>

<style scoped>
.marquee-track {
  will-change: transform;
  transform: translateZ(0);
  backface-visibility: hidden;
}
</style>
