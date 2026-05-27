<script setup lang="ts">
import { ref, watch } from 'vue';
import { Icon } from '@iconify/vue';

const props = defineProps<{
  show: boolean;
  activeSort?: string;
}>();

const emit = defineEmits<{
  close: [];
  apply: [sort: string];
}>();

const selectedSort = ref(props.activeSort || 'recommended');

watch(() => props.show, (newVal) => {
  if (newVal) {
    selectedSort.value = props.activeSort || 'recommended';
  }
});

const sortOptions = [
  { value: 'recommended', label: 'Recommended' },
  { value: 'price_high_low', label: 'Price High - Low' },
  { value: 'price_low_high', label: 'Price Low - High' },
  { value: 'highest_ratings', label: 'Highest Ratings' },
  { value: 'most_reviewed', label: 'Most Reviewed' },
];

const handleReset = () => {
  selectedSort.value = 'recommended';
};

const handleApply = () => {
  emit('apply', selectedSort.value);
  emit('close');
};
</script>

<template>
  <Teleport to="body">
    <Transition
      enter-active-class="transition duration-300 ease-out"
      enter-from-class="opacity-0"
      enter-to-class="opacity-100"
      leave-active-class="transition duration-200 ease-in"
      leave-from-class="opacity-100"
      leave-to-class="opacity-0"
    >
      <div v-if="show" class="fixed inset-0 z-100 flex items-center justify-center p-4 sm:p-6">
        <!-- Backdrop -->
        <div 
          class="absolute inset-0 bg-black/40 backdrop-blur-sm transition-opacity" 
          @click="emit('close')"
        ></div>
        
        <!-- Modal Content -->
        <Transition
          enter-active-class="transition duration-300 ease-out delay-75"
          enter-from-class="opacity-0 scale-95 translate-y-4 sm:translate-y-0"
          enter-to-class="opacity-100 scale-100 translate-y-0"
          leave-active-class="transition duration-200 ease-in"
          leave-from-class="opacity-100 scale-100"
          leave-to-class="opacity-0 scale-95"
        >
          <div 
            v-if="show"
            class="bg-white rounded-2xl shadow-xl w-full max-w-md relative z-10 flex flex-col overflow-hidden border border-border-bg"
          >
            <!-- Header -->
            <div class="px-6 py-4 border-b border-border-bg flex items-center justify-between bg-bg-secondary">
              <h2 class="text-lg font-bold tracking-tight text-text-primary font-jakarta">
                Filters
              </h2>
              <div class="flex items-center gap-3">
                <button 
                  @click="handleReset"
                  class="text-sm font-medium text-brand-blue hover:text-primary-dark transition-colors"
                >
                  Reset
                </button>
                <button 
                  @click="emit('close')"
                  class="h-8 w-8 rounded-full flex items-center justify-center text-text-secondary hover:bg-border-bg hover:text-text-primary transition-colors"
                >
                  <Icon icon="lucide:x" class="w-5 h-5" />
                </button>
              </div>
            </div>

            <!-- Body -->
            <div class="p-6 overflow-y-auto">
              <div class="mb-6">
                <h3 class="text-sm font-semibold text-text-primary mb-3">Sort by</h3>
                <div class="flex flex-col gap-2">
                  <label 
                    v-for="option in sortOptions" 
                    :key="option.value"
                    class="flex items-center justify-between p-3 rounded-xl border cursor-pointer transition-all duration-200"
                    :class="selectedSort === option.value ? 'border-brand-blue bg-brand-blue/5' : 'border-border-bg hover:border-text-tertiary'"
                  >
                    <span class="text-sm font-medium" :class="selectedSort === option.value ? 'text-brand-blue' : 'text-text-secondary'">
                      {{ option.label }}
                    </span>
                    <div 
                      class="w-5 h-5 rounded-full border-2 flex items-center justify-center transition-colors"
                      :class="selectedSort === option.value ? 'border-brand-blue' : 'border-text-tertiary'"
                    >
                      <div v-if="selectedSort === option.value" class="w-2.5 h-2.5 rounded-full bg-brand-blue"></div>
                    </div>
                    <input 
                      type="radio" 
                      :value="option.value" 
                      v-model="selectedSort" 
                      class="hidden" 
                    />
                  </label>
                </div>
              </div>
            </div>

            <!-- Footer -->
            <div class="p-6 border-t border-border-bg bg-bg-secondary">
              <button 
                @click="handleApply"
                class="w-full py-3 rounded-full bg-brand-blue text-white font-semibold shadow-md hover:bg-primary-dark transition-colors"
              >
                Apply Filters
              </button>
            </div>
          </div>
        </Transition>
      </div>
    </Transition>
  </Teleport>
</template>
