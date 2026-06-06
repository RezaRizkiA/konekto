<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import BaseButton from "@/Components/UI/BaseButton.vue";
import { CONSULTATION_AREAS } from "@/Constants/navigation";
import type { User } from "@/types";

interface Props {
  show: boolean;
  user: User | null;
  canLogin: boolean;
  canRegister: boolean;
}

const props = defineProps<Props>();

const emit = defineEmits<{
  login: [];
  logout: [];
  close: [];
}>();

const getCurrentRedirectPath = (): string => {
  if (typeof window === "undefined") {
    return "/experts";
  }

  return window.location.pathname + window.location.search;
};

const getCategoryHref = (slug: string): string => {
  return route("experts.index", { category: slug });
};

const handleLoginClick = (): void => {
  emit("login");
  emit("close");
};
</script>

<template>
  <Transition
    enter-active-class="transition duration-200 ease-out"
    enter-from-class="opacity-0 -translate-y-4"
    enter-to-class="opacity-100 translate-y-0"
    leave-active-class="transition duration-150 ease-in"
    leave-from-class="opacity-100 translate-y-0"
    leave-to-class="opacity-0 -translate-y-4">
    <div
      v-if="props.show"
      class="absolute top-full left-0 mt-2 app-container w-full lg:hidden overflow-hidden z-60">
      <div
        class="p-6 max-h-[80vh] overflow-y-auto bg-surface/90 backdrop-blur-sm border border-outline-variant shadow-glow-primary rounded-3xl">
        <div class="flex flex-col gap-2">
          <Link
            :href="route('experts.index')"
            class="rounded-lg px-3 py-3 text-base font-semibold text-on-surface hover:bg-surface-container"
            @click="emit('close')">
            Browse Experts
          </Link>

          <div class="rounded-xl bg-surface-container/50 p-2">
            <p class="px-2 pb-1 text-xs font-bold uppercase tracking-widest text-on-surface-variant">
              Consultation Areas
            </p>
            <Link
              v-for="area in CONSULTATION_AREAS"
              :key="area.slug"
              :href="getCategoryHref(area.slug)"
              class="block rounded-lg px-2 py-2 text-sm font-medium text-on-surface hover:bg-surface"
              @click="emit('close')">
              {{ area.label }}
            </Link>
          </div>
        </div>

        <div class="mt-6 pt-6 border-t border-surface-dim flex flex-col gap-3">
          <template v-if="props.user">
            <BaseButton
              :href="route('dashboard')"
              variant="outlined"
              class="w-full justify-center py-3!"
              @click="emit('close')">
              Dashboard
            </BaseButton>

            <BaseButton
              :href="route('profile.edit')"
              variant="outlined"
              class="w-full justify-center py-3!"
              @click="emit('close')">
              Profile
            </BaseButton>

            <BaseButton
              variant="primary"
              class="w-full justify-center py-3!"
              @click="emit('logout'); emit('close')">
              Logout
            </BaseButton>
          </template>

          <template v-else>
            <BaseButton
              v-if="props.canLogin"
              variant="outlined"
              class="w-full justify-center py-3!"
              @click="handleLoginClick">
              Log In
            </BaseButton>

            <BaseButton
              v-if="props.canRegister"
              :href="route('register', { redirect_to: getCurrentRedirectPath() })"
              variant="primary"
              class="w-full justify-center py-3!"
              @click="emit('close')">
              Sign Up
            </BaseButton>
          </template>
        </div>
      </div>
    </div>
  </Transition>
</template>
