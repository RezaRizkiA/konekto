<script setup lang="ts">
import BookingsShow from "@/Pages/Bookings/Show.vue";
import type { BookingShow } from "@/types";

defineProps<{
  booking: BookingShow;
}>();
</script>

<template>
  <BookingsShow :booking="booking" />
</template>
