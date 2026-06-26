<script setup lang="ts">
import { Head } from "@inertiajs/vue3";
import VerifyEmail from "@/Components/Auth/VerifyEmail.vue";

interface Props {
  email: string;
  status: string | null;
}

defineProps<Props>();
</script>

<template>
  <Head title="Verify your email" />

  <VerifyEmail :email="email" :status="status" variant="expert" />
</template>
