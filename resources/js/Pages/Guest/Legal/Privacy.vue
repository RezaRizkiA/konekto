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
    title: "Information we collect",
    items: [
      "Account details such as name, email address, profile information, and authentication identifiers.",
      "Expert application information such as professional history, skills, portfolio links, and submitted documents.",
      "Booking, payment status, messages, reviews, support requests, and service activity.",
      "Technical information such as IP address, browser, device, session, security, and diagnostic data.",
    ],
  },
  {
    title: "How we use information",
    items: [
      "Create and secure accounts, including Google sign-in and email verification.",
      "Operate expert discovery, booking, communication, payment, and support workflows.",
      "Prevent fraud, abuse, account takeover, and other security threats.",
      "Improve platform performance, reliability, accessibility, and user experience.",
      "Comply with legal obligations and enforce platform agreements.",
    ],
  },
  {
    title: "Google sign-in",
    paragraphs: [
      "When you choose Google sign-in, Google provides an account identifier and profile information such as your name, email address, and avatar. Konekto uses this information to authenticate you and maintain the connection to your Konekto account.",
      "Konekto does not store the Google access token when it is not required for an additional Google service.",
    ],
  },
  {
    title: "When information is shared",
    items: [
      "With users or experts when needed to arrange and deliver a booked service.",
      "With infrastructure, communications, analytics, storage, and payment providers acting on Konekto's behalf.",
      "When required by law, legal process, or a valid request from an authorized authority.",
      "When necessary to protect Konekto, users, experts, or the public from fraud, abuse, or security threats.",
      "As part of a legitimate corporate transaction, subject to appropriate confidentiality protections.",
    ],
  },
  {
    title: "Retention and security",
    paragraphs: [
      "We retain information for as long as needed to provide the service, meet legal and accounting requirements, resolve disputes, and maintain security records. Retention periods vary by data type and account activity.",
      "We use organizational and technical safeguards designed to protect information, but no online service can guarantee absolute security.",
    ],
  },
  {
    title: "Your choices and rights",
    items: [
      "Review and update available profile information.",
      "Request correction, access, deletion, or restriction where supported by applicable law.",
      "Disconnect third-party sign-in methods after establishing another safe way to access the account.",
      "Contact Konekto about a privacy concern or suspected misuse of personal information.",
    ],
  },
  {
    title: "Cookies and session technologies",
    paragraphs: [
      "Konekto uses cookies and similar technologies for authentication, security, preferences, and essential platform operation. Additional measurement technologies may be used where permitted and configured.",
    ],
  },
  {
    title: "International processing and updates",
    paragraphs: [
      "Service providers may process information in locations outside your region. Where required, Konekto uses appropriate safeguards for those transfers.",
      "We may update this Privacy Policy as our services and legal obligations change. Material changes will be communicated through reasonable channels.",
    ],
  },
];
</script>

<template>
  <Head title="Privacy Policy - Konekto" />
  <LegalDocument
    eyebrow="Privacy"
    title="Privacy Policy"
    summary="How Konekto collects, uses, protects, and shares information across the platform."
    :effective-date="effectiveDate"
    :sections="sections" />
</template>
