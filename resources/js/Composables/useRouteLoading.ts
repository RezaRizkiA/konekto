import { router } from "@inertiajs/vue3";
import { computed, ref } from "vue";

const SHOW_DELAY_MS = 50;
const MIN_VISIBLE_MS = 500;

const isRouteLoading = ref<boolean>(false);
let isListening = false;
let delayTimer: ReturnType<typeof window.setTimeout> | null = null;
let hideTimer: ReturnType<typeof window.setTimeout> | null = null;
let visibleStartedAt = 0;

const clearDelayTimer = (): void => {
  if (delayTimer === null) {
    return;
  }

  window.clearTimeout(delayTimer);
  delayTimer = null;
};

const clearHideTimer = (): void => {
  if (hideTimer === null) {
    return;
  }

  window.clearTimeout(hideTimer);
  hideTimer = null;
};

const startLoading = (): void => {
  clearDelayTimer();
  clearHideTimer();

  delayTimer = window.setTimeout(() => {
    isRouteLoading.value = true;
    visibleStartedAt = Date.now();
    delayTimer = null;
  }, SHOW_DELAY_MS);
};

const stopLoading = (): void => {
  clearDelayTimer();

  if (!isRouteLoading.value) {
    return;
  }

  const visibleForMs = Date.now() - visibleStartedAt;
  const remainingVisibleMs = Math.max(MIN_VISIBLE_MS - visibleForMs, 0);

  clearHideTimer();

  hideTimer = window.setTimeout(() => {
    isRouteLoading.value = false;
    hideTimer = null;
    visibleStartedAt = 0;
  }, remainingVisibleMs);
};

const registerRouteLoadingListeners = (): void => {
  if (isListening || typeof window === "undefined") {
    return;
  }

  router.on("start", startLoading);
  router.on("finish", stopLoading);
  router.on("cancel", stopLoading);
  router.on("error", stopLoading);

  isListening = true;
};

export const useRouteLoading = () => {
  registerRouteLoadingListeners();

  return {
    isRouteLoading: computed<boolean>(() => isRouteLoading.value),
  };
};
