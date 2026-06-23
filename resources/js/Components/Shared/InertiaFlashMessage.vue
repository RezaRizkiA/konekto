<script setup lang="ts">
import { computed, ref, watch } from "vue";
import { usePage } from "@inertiajs/vue3";
import FlashMessage from "@/Components/Shared/FlashMessage.vue";
import type { PageProps } from "@/types";

type FlashTone = "error" | "warning" | "success" | "info";

interface FlashPayload {
  id: string;
  message: string;
  tone: FlashTone;
  autoDismissMs: number | null;
}

const page = usePage<PageProps>();
const dismissedFlashIds = ref<Set<string>>(new Set());

const flash = computed<FlashPayload | null>(() => {
  const entries: Array<{
    key: "error" | "warning" | "success" | "status";
    tone: FlashTone;
    message: string | undefined;
  }> = [
    { key: "error", tone: "error", message: page.props.flash?.error },
    { key: "warning", tone: "warning", message: page.props.flash?.warning },
    { key: "success", tone: "success", message: page.props.flash?.success },
    { key: "status", tone: "info", message: page.props.flash?.status },
  ];

  const entry = entries.find(item => typeof item.message === "string" && item.message.length > 0);

  if (!entry || !entry.message) {
    return null;
  }

  return {
    id: `${entry.key}:${entry.message}`,
    message: entry.message,
    tone: entry.tone,
    autoDismissMs: entry.tone === "warning"
      ? 5000
      : entry.tone === "success" || entry.tone === "info"
        ? 3500
        : null,
  };
});

const visibleFlash = computed<FlashPayload | null>(() => {
  if (flash.value === null || dismissedFlashIds.value.has(flash.value.id)) {
    return null;
  }

  return flash.value;
});

const dismiss = (): void => {
  if (flash.value === null) {
    return;
  }

  dismissedFlashIds.value = new Set([...dismissedFlashIds.value, flash.value.id]);
};

watch(
  () => page.props.ziggy.location,
  () => {
    dismissedFlashIds.value = new Set();
  },
);
</script>

<template>
  <FlashMessage
    :message="visibleFlash?.message ?? null"
    :tone="visibleFlash?.tone ?? 'info'"
    :auto-dismiss-ms="visibleFlash?.autoDismissMs ?? null"
    @dismiss="dismiss" />
</template>
