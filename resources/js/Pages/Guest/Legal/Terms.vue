<script setup lang="ts">
import { Head } from "@inertiajs/vue3";
import LegalDocument from "@/Components/Legal/LegalDocument.vue";
import MarketingLayout from "@/Layouts/MarketingLayout.vue";

defineOptions({ layout: MarketingLayout });

defineProps<{
  effectiveDate: string;
}>();

const sections = [
  {
    title: "Using Konekto",
    paragraphs: [
      "These Terms govern access to Konekto's website, accounts, expert discovery, bookings, messaging, payments, and related services. By creating an account or using the platform, you agree to these Terms.",
      "You must provide accurate information, keep your credentials secure, and use the platform only for lawful purposes.",
    ],
  },
  {
    title: "Accounts and eligibility",
    items: [
      "You must be legally capable of entering into a binding agreement.",
      "You are responsible for activity performed through your account.",
      "Konekto may restrict or suspend accounts involved in fraud, abuse, security incidents, or material violations of these Terms.",
      "Expert accounts may require identity, professional, and administrative review before marketplace access is approved.",
    ],
  },
  {
    title: "Expert services",
    paragraphs: [
      "Experts provide independent professional services. Konekto facilitates discovery, scheduling, communication, and payment but does not guarantee a particular commercial, legal, financial, medical, or operational outcome.",
      "Users remain responsible for evaluating whether an expert and the advice provided are suitable for their circumstances.",
    ],
  },
  {
    title: "Bookings, payments, and cancellations",
    items: [
      "Prices, package scope, taxes, and applicable fees are shown before checkout.",
      "Payment processing may be performed by third-party payment providers under their own terms.",
      "Cancellation, rescheduling, refund, and dispute eligibility depend on the booking state and the policy displayed during checkout.",
      "Users and experts must not use the platform to evade agreed fees or manipulate transaction records.",
    ],
  },
  {
    title: "Content and communication",
    paragraphs: [
      "You retain ownership of content you submit. You grant Konekto the limited rights needed to host, process, display, and transmit that content for operating and securing the service.",
      "You may not upload unlawful, infringing, deceptive, malicious, or privacy-violating material.",
    ],
  },
  {
    title: "Platform availability",
    paragraphs: [
      "Konekto may improve, replace, pause, or discontinue parts of the service. We aim to operate the platform reliably but do not promise uninterrupted or error-free availability.",
      "To the extent permitted by applicable law, Konekto is not responsible for indirect or consequential losses arising from use of the platform or independent expert services.",
    ],
  },
  {
    title: "Termination",
    paragraphs: [
      "You may stop using Konekto at any time. Konekto may suspend or close an account when reasonably necessary to protect users, comply with law, investigate misconduct, or enforce these Terms.",
      "Provisions concerning payments, ownership, liability, disputes, and records survive account closure where applicable.",
    ],
  },
  {
    title: "Changes and governing law",
    paragraphs: [
      "We may update these Terms as the platform or legal requirements change. Material updates will be communicated through the platform or other reasonable channels.",
      "These Terms are governed by the laws of the Republic of Indonesia, subject to mandatory consumer protections and other rights that cannot lawfully be excluded.",
    ],
  },
];
</script>

<template>
  <Head title="Terms of Service - Konekto" />
  <LegalDocument
    eyebrow="Legal"
    title="Terms of Service"
    summary="The rules that keep Konekto useful, fair, and secure for users and experts."
    :effective-date="effectiveDate"
    :sections="sections" />
</template>
