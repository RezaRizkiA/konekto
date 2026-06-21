<script setup lang="ts">
import { computed } from "vue";
import type { Component } from "vue";
import { CircleHelp } from "lucide-vue-next";

interface SessionControlAction {
  key: "approve" | "complete" | "join" | "meeting-link" | "reschedule";
  label: string;
  icon: Component;
  enabled: boolean;
  disabledReason: string | null;
  statusLabel?: string;
  run?: () => void;
}

const props = withDefaults(defineProps<{
  title?: string | null;
  primaryAction: SessionControlAction | null;
  accessActions: SessionControlAction[];
  scheduleActions: SessionControlAction[];
  isSubmittingWorkflow: boolean;
  surface?: "section" | "embedded";
}>(), {
  title: null,
  surface: "section",
});

const emit = defineEmits<{
  invoke: [action: SessionControlAction];
}>();

const rootTag = computed(() => (props.surface === "section" ? "section" : "div"));
const rootClasses = computed<string>(() => (
  props.surface === "section"
    ? "rounded-lg border border-outline-variant bg-surface-container-lowest p-4 shadow-modern-sm"
    : ""
));
const hasSecondaryActions = computed<boolean>(() => (
  props.accessActions.length > 0 || props.scheduleActions.length > 0
));
const secondaryWrapperClasses = computed<string>(() => (
  props.surface === "embedded"
    ? "mt-4 grid gap-3 border-t border-outline-variant/70 pt-4"
    : ""
));
const secondaryGroupClasses = (groupIndex: number): string[] => [
  props.surface === "section" ? "border-t border-outline-variant/70 pt-4" : "",
  props.surface === "section" || groupIndex > 0 ? "mt-4" : "",
];
const secondaryListClasses = computed<string>(() => (
  props.surface === "section" ? "mt-3 grid gap-2" : "mt-2 grid gap-2"
));

const actionRowClasses = (action: SessionControlAction): string[] => [
  "flex min-h-11 w-full items-center gap-3 rounded-lg border px-3 py-2.5 text-left text-sm transition-colors",
  action.enabled
    ? "border-outline-variant bg-surface-container-lowest text-on-surface shadow-modern-sm hover:border-primary/35 hover:bg-surface-container-low"
    : "cursor-not-allowed border-outline-variant bg-surface-container-low text-on-surface-variant",
];
const actionTooltip = (action: SessionControlAction): string | undefined => (
  action.enabled ? undefined : action.disabledReason ?? "Aksi belum tersedia."
);
const actionStatusLabel = (action: SessionControlAction): string => (
  action.statusLabel ?? (action.enabled ? "Buka" : "Belum")
);
const helpButtonClasses = (action: SessionControlAction): string[] => [
  "inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-full border text-xs transition-colors",
  action.enabled
    ? "border-outline-variant bg-surface-container-lowest text-on-surface-variant hover:border-primary/35 hover:text-primary"
    : "border-outline-variant bg-surface-container text-on-surface-variant",
];
const invokeAction = (action: SessionControlAction): void => {
  if (!action.enabled || props.isSubmittingWorkflow) {
    return;
  }

  emit("invoke", action);
};
</script>

<template>
  <component
    :is="rootTag"
    :class="rootClasses">
    <p
      v-if="title"
      class="text-xs font-semibold uppercase tracking-widest text-on-surface-variant">
      {{ title }}
    </p>

    <div
      v-if="primaryAction"
      class="mt-4 grid gap-2">
      <button
        type="button"
        :disabled="props.isSubmittingWorkflow || !primaryAction.enabled"
        :title="actionTooltip(primaryAction)"
        class="flex min-h-12 w-full items-center justify-center gap-3 rounded-lg bg-primary px-4 py-3 text-sm font-semibold text-on-primary shadow-modern-sm transition-colors hover:bg-tertiary disabled:cursor-not-allowed disabled:bg-primary/45"
        @click="invokeAction(primaryAction)">
        <component
          :is="primaryAction.icon"
          class="h-5 w-5" />
        {{ primaryAction.label }}
      </button>
    </div>

    <div
      v-if="hasSecondaryActions"
      :class="secondaryWrapperClasses">
      <div
        v-if="accessActions.length > 0"
        :class="secondaryGroupClasses(0)">
        <div :class="secondaryListClasses">
          <div
            v-for="action in accessActions"
            :key="action.key"
            class="flex items-center gap-2">
            <button
              type="button"
              :aria-disabled="props.isSubmittingWorkflow || !action.enabled"
              :title="actionTooltip(action)"
              :class="actionRowClasses(action)"
              @click="invokeAction(action)">
              <span class="flex min-w-0 flex-1 items-center gap-2">
                <component
                  :is="action.icon"
                  class="h-4 w-4 shrink-0" />
                <span class="min-w-0 truncate font-semibold">{{ action.label }}</span>
              </span>
              <span
                class="shrink-0 text-xs font-semibold"
                :class="action.enabled ? 'text-primary' : 'text-on-surface-variant'">
                {{ actionStatusLabel(action) }}
              </span>
            </button>
            <button
              type="button"
              :class="helpButtonClasses(action)"
              :title="actionTooltip(action) ?? 'Aksi tersedia.'"
              :aria-label="actionTooltip(action) ?? `${action.label} tersedia`">
              <CircleHelp class="h-4 w-4" />
            </button>
          </div>
        </div>
      </div>

      <div
        v-if="scheduleActions.length > 0"
        :class="secondaryGroupClasses(accessActions.length > 0 ? 1 : 0)">
        <div :class="secondaryListClasses">
          <div
            v-for="action in scheduleActions"
            :key="action.key"
            class="flex items-center gap-2">
            <button
              type="button"
              :aria-disabled="props.isSubmittingWorkflow || !action.enabled"
              :title="actionTooltip(action)"
              :class="actionRowClasses(action)"
              @click="invokeAction(action)">
              <span class="flex min-w-0 flex-1 items-center gap-2">
                <component
                  :is="action.icon"
                  class="h-4 w-4 shrink-0" />
                <span class="min-w-0 truncate font-semibold">{{ action.label }}</span>
              </span>
              <span
                class="shrink-0 text-xs font-semibold"
                :class="action.enabled ? 'text-primary' : 'text-on-surface-variant'">
                {{ actionStatusLabel(action) }}
              </span>
            </button>
            <button
              type="button"
              :class="helpButtonClasses(action)"
              :title="actionTooltip(action) ?? 'Aksi tersedia.'"
              :aria-label="actionTooltip(action) ?? `${action.label} tersedia`">
              <CircleHelp class="h-4 w-4" />
            </button>
          </div>
        </div>
      </div>
    </div>
  </component>
</template>
