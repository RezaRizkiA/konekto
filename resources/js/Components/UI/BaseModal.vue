<script setup lang="ts">
import { computed, onMounted, onUnmounted } from 'vue';
import { Icon } from '@iconify/vue';

interface Props {
    show: boolean;
    title: string;
    maxWidth?: 'sm' | 'md' | 'lg' | 'xl' | '2xl' | '4xl';
}

const props = withDefaults(defineProps<Props>(), {
    show: false,
    maxWidth: '2xl',
});

const emit = defineEmits(['close']);

const closeModal = () => {
    emit('close');
};

// Menangani ESC key untuk menutup modal
const onKeyDown = (e: KeyboardEvent) => {
    if (e.key === 'Escape' && props.show) {
        closeModal();
    }
};

onMounted(() => window.addEventListener('keydown', onKeyDown));
onUnmounted(() => window.removeEventListener('keydown', onKeyDown));

// Mapping lebar modal
const maxWidthClass = computed(() => {
    return {
        sm: 'max-w-sm',
        md: 'max-w-md',
        lg: 'max-w-lg',
        xl: 'max-w-xl',
        '2xl': 'max-w-2xl',
        '4xl': 'max-w-4xl',
    }[props.maxWidth];
});
</script>

<template>
    <Teleport to="body">
        <Transition
            enter-active-class="transition duration-300 ease-out"
            enter-from-class="opacity-0 scale-95"
            enter-to-class="opacity-100 scale-100"
            leave-active-class="transition duration-200 ease-in"
            leave-from-class="opacity-100 scale-100"
            leave-to-class="opacity-0 scale-95"
        >
            <div v-if="show" class="fixed inset-0 z-100 flex items-center justify-center p-4 sm:p-6">
                <div 
                    class="absolute inset-0 bg-black/60 backdrop-blur-sm transition-opacity" 
                    @click="closeModal"
                ></div>
                
                <div 
                    :class="[
                        'bg-white border-4 border-black shadow-[12px_12px_0px_0px_rgba(0,0,0,1)] w-full relative z-10 flex flex-col transition-all',
                        maxWidthClass
                    ]"
                >
                    <div class="border-b-4 border-black p-6 flex items-center justify-between sticky top-0 bg-white z-20">
                        <h2 class="text-2xl font-black uppercase tracking-tight text-black">
                            {{ title }}
                        </h2>
                        <button 
                            @click="closeModal"
                            class="h-10 w-10 border-2 border-black flex items-center justify-center hover:bg-red-50 hover:text-red-600 transition-colors"
                        >
                            <Icon icon="lucide:x" class="h-6 w-6 font-bold" />
                        </button>
                    </div>

                    <div class="p-6 lg:p-10 overflow-y-auto max-h-[75vh] custom-scrollbar">
                        <slot />
                    </div>

                    <div v-if="$slots.footer" class="border-t-4 border-black p-6 bg-gray-50 flex justify-end gap-4">
                        <slot name="footer" />
                    </div>
                </div>
            </div>
        </Transition>
    </Teleport>
</template>

<style scoped>
.custom-scrollbar::-webkit-scrollbar {
    width: 8px;
}
.custom-scrollbar::-webkit-scrollbar-track {
    background: #f1f1f1;
}
.custom-scrollbar::-webkit-scrollbar-thumb {
    background: #000;
}
</style>