<script setup lang="ts">
import { computed, ref } from "vue";
import type { Component } from "vue";
import { CircleHelp } from "lucide-vue-next";

interface SessionControlAction {
  key: "complete" | "join" | "meeting-link" | "reschedule";
  label: string;
  icon: Component;
  enabled: boolean;
  disabledReason: string | null;
  statusLabel?: string;
  statusTone?: "ready" | "waiting" | "blocked" | "neutral";
  helperText?: string;
  detailText?: string;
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

const expandedActionKey = ref<SessionControlAction["key"] | null>(null);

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
    ? "grid gap-2 border-t border-outline-variant/70 pt-4 "
    : ""
));

const secondaryGroupClasses = (groupIndex: number): string[] => [
  props.surface === "section" ? "border-t border-outline-variant/70 pt-2" : "",
  props.surface === "section" || groupIndex > 0 ? "mt-2" : "",
];

const secondaryListClasses = computed<string>(() => (
  props.surface === "section" ? "mt-3 grid gap-2" : "mt-2 grid gap-2"
));

const actionRowClasses = (action: SessionControlAction): string[] => [
  "flex min-h-16 min-w-0 flex-1 items-center gap-3 rounded-lg border px-3 py-3 text-left text-sm transition-colors",
  action.enabled
    ? "border-outline-variant bg-surface-container-lowest text-on-surface shadow-modern-sm hover:border-primary/35 hover:bg-surface-container-low"
    : "cursor-not-allowed border-outline-variant/70 bg-surface-container-low text-on-surface-variant",
];

const actionStatusLabel = (action: SessionControlAction): string => (
  action.statusLabel ?? (action.enabled ? "Tersedia" : "Menunggu")
);

const actionDetailText = (action: SessionControlAction): string => (
  action.detailText ?? action.disabledReason ?? action.helperText ?? "Aksi tersedia."
);

const actionStatusClasses = (action: SessionControlAction): string[] => [
  "max-w-24 shrink-0 truncate rounded-full px-2.5 py-1 text-center text-[11px] font-bold leading-none sm:max-w-none",
  {
    ready: "bg-primary-container text-on-primary-container",
    waiting: "bg-surface-container-high text-on-surface-variant",
    blocked: "bg-error-container text-on-error-container",
    neutral: "bg-surface-container text-on-surface-variant",
  }[action.statusTone ?? (action.enabled ? "ready" : "waiting")],
];

const actionIconClasses = (action: SessionControlAction): string[] => [
  "flex h-9 w-9 shrink-0 items-center justify-center rounded-lg border transition-colors",
  action.enabled
    ? "border-primary/20 bg-primary-container text-on-primary-container"
    : "border-outline-variant bg-surface-container text-on-surface-variant",
];

const helpButtonClasses = (action: SessionControlAction): string[] => [
  "inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg border text-xs transition-colors",
  expandedActionKey.value === action.key
    ? "border-primary/35 bg-primary-container text-on-primary-container"
    : "border-outline-variant bg-surface-container-lowest text-on-surface-variant hover:border-primary/35 hover:text-primary",
];

const invokeAction = (action: SessionControlAction): void => {
  if (!action.enabled || props.isSubmittingWorkflow) {
    return;
  }

  emit("invoke", action);
};

const toggleActionDetail = (action: SessionControlAction): void => {
  expandedActionKey.value = expandedActionKey.value === action.key ? null : action.key;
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
            class="grid min-w-0 gap-2">
            <div class="flex min-w-0 items-stretch gap-2">
              <button
                type="button"
                :aria-disabled="props.isSubmittingWorkflow || !action.enabled"
                :class="actionRowClasses(action)"
                @click="invokeAction(action)">
                <span :class="actionIconClasses(action)">
                  <component
                    :is="action.icon"
                    class="h-4 w-4" />
                </span>
                <span class="min-w-0 flex-1">
                  <span class="block truncate font-semibold">{{ action.label }}</span>
                  <span class="mt-1 block truncate text-xs leading-5 text-on-surface-variant">
                    {{ action.helperText ?? actionDetailText(action) }}
                  </span>
                </span>
                <span
                  v-if="action.statusLabel"
                  :class="actionStatusClasses(action)">
                  {{ actionStatusLabel(action) }}
                </span>
              </button>
              <button
                type="button"
                :class="helpButtonClasses(action)"
                :aria-expanded="expandedActionKey === action.key"
                :aria-label="expandedActionKey === action.key ? `Tutup detail ${action.label}` : `Lihat detail ${action.label}`"
                @click="toggleActionDetail(action)">
                <CircleHelp class="h-4 w-4" />
              </button>
            </div>
            <div
              v-if="expandedActionKey === action.key"
              class="min-w-0 rounded-lg border border-outline-variant/70 bg-surface-container-low px-3 py-2 text-xs font-medium leading-5 text-on-surface-variant">
              {{ actionDetailText(action) }}
            </div>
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
            class="grid min-w-0 gap-2">
            <div class="flex min-w-0 items-stretch gap-2">
              <button
                type="button"
                :aria-disabled="props.isSubmittingWorkflow || !action.enabled"
                :class="actionRowClasses(action)"
                @click="invokeAction(action)">
                <span :class="actionIconClasses(action)">
                  <component
                    :is="action.icon"
                    class="h-4 w-4" />
                </span>
                <span class="min-w-0 flex-1">
                  <span class="block truncate font-semibold">{{ action.label }}</span>
                  <span class="mt-1 block truncate text-xs leading-5 text-on-surface-variant">
                    {{ action.helperText ?? actionDetailText(action) }}
                  </span>
                </span>
                <span
                  v-if="action.statusLabel"
                  :class="actionStatusClasses(action)">
                  {{ actionStatusLabel(action) }}
                </span>
              </button>
              <button
                type="button"
                :class="helpButtonClasses(action)"
                :aria-expanded="expandedActionKey === action.key"
                :aria-label="expandedActionKey === action.key ? `Tutup detail ${action.label}` : `Lihat detail ${action.label}`"
                @click="toggleActionDetail(action)">
                <CircleHelp class="h-4 w-4" />
              </button>
            </div>
            <div
              v-if="expandedActionKey === action.key"
              class="min-w-0 rounded-lg border border-outline-variant/70 bg-surface-container-low px-3 py-2 text-xs font-medium leading-5 text-on-surface-variant">
              {{ actionDetailText(action) }}
            </div>
          </div>
        </div>
      </div>
    </div>
  </component>
</template>
