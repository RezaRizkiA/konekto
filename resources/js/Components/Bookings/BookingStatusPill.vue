<script setup lang="ts">
import DashboardStatusBadge from "@/Components/Dashboard/DashboardStatusBadge.vue";

type StatusTone = "success" | "warning" | "danger" | "info" | "neutral";

interface Props {
  status: string | null;
  label: string | null;
  kind?: "booking" | "payment";
}

const props = withDefaults(defineProps<Props>(), {
  kind: "booking",
});

const toneForStatus = (status: string | null, kind: "booking" | "payment"): StatusTone => {
  if (kind === "payment") {
    if (status === "paid") {
      return "success";
    }

    if (status === "pending") {
      return "warning";
    }

    if (["failed", "cancelled", "expired"].includes(status ?? "")) {
      return "danger";
    }

    return "neutral";
  }

  if (["confirmed", "in_progress", "completed"].includes(status ?? "")) {
    return "success";
  }

  if (["pending_payment", "pending_expert"].includes(status ?? "")) {
    return "warning";
  }

  if (["cancelled", "rejected", "expired"].includes(status ?? "")) {
    return "danger";
  }

  return "neutral";
};
</script>

<template>
  <DashboardStatusBadge
    :label="props.label ?? 'Status tidak diketahui'"
    :tone="toneForStatus(props.status, props.kind)" />
</template>
