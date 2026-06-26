<script setup lang="ts">
import { Head } from "@inertiajs/vue3";
import VerifyEmail from "@/Components/Auth/VerifyEmail.vue";

defineProps<{
  email: string;
  status?: string | null;
}>();
</script>

<template>
  <Head title="Verify Email" />

  <VerifyEmail :email="email" :status="status" variant="user" />
</template>
