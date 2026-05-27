<script setup lang="ts">
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';

interface Props {
  href?: string;
  variant?: 'primary' | 'outlined';
  type?: 'button' | 'submit' | 'reset';
}

const props = withDefaults(defineProps<Props>(), {
  variant: 'primary',
  type: 'button',
});

const isTag = computed(() => (props.href ? Link : 'button'));

const variantClasses = {
  primary: 'bg-primary text-on-primary hover:opacity-90 rounded-md',
  outlined: 'border border-outline hover:border-outline-variant bg-transparent text-on-surface rounded-md',
};
</script>

<template>
  <component
    :is="isTag"
    :href="href"
    :type="!href ? type : undefined"
    class="inline-flex items-center justify-center px-8 py-4 transition-all duration-200"
    :class="variantClasses[variant]"
  >
    <span class="text-sm font-bold tracking-widest">
      <slot />
    </span>
  </component>
</template>