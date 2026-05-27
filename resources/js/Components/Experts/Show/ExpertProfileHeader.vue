<script setup lang="ts">
import { ref } from 'vue';
import { router } from '@inertiajs/vue3';
import { Icon } from '@iconify/vue';
import type { ExpertShow } from '@/types';

interface Props {
    expert: ExpertShow;
    isOnline: boolean;
}

const props = defineProps<Props>();

const linkCopied = ref<boolean>(false);

const copyShareLink = async (): Promise<void> => {
    await navigator.clipboard.writeText(window.location.href);

    linkCopied.value = true;

    window.setTimeout(() => {
        linkCopied.value = false;
    }, 2000);
};

const handleBack = (): void => {
    if (window.history.length > 1) {
        window.history.back();
        return;
    }

    router.visit(route('experts.index'));
};
</script>

<template>
    <section class="space-y-6 mb-10">
        <nav class="inline-flex items-center gap-2 text-sm font-medium">
            <button
                type="button"
                class="inline-flex items-center gap-1.5 text-text-secondary hover:text-text-primary transition-colors group"
                @click="handleBack"
            >
                <Icon
                    icon="solar:alt-arrow-left-linear"
                    class="w-4 h-4 group-hover:-translate-x-0.5 transition-transform"
                />
                Back to Experts
            </button>

            <div class="text-on-background/50 font-semibold">/</div>

            <span class="text-on-background/50 font-semibold">
                {{ props.expert.name }}
            </span>
        </nav>

        <div class="flex flex-col md:flex-row items-center gap-8">
            <div class="relative w-40 h-40 rounded-xl overflow-hidden border border-outline-variant bg-surface-container shrink-0">
                <img
                    :src="
                        props.expert.avatar ??
                        `https://ui-avatars.com/api/?name=${encodeURIComponent(props.expert.name)}&background=random&size=256`
                    "
                    :alt="props.expert.name"
                    class="w-full h-full object-cover"
                />

                <div
                    v-if="props.expert.isTrusted"
                    class="absolute top-3 left-3 inline-flex items-center gap-1 rounded-full bg-background/95 px-2.5 py-1 text-[10px] font-bold text-primary shadow-modern-sm border border-primary/10"
                >
                    <Icon icon="ic:outline-verified" class="w-3.5 h-3.5" />
                    Trusted
                </div>
            </div>

            <div class="space-y-2 text-center md:text-left flex-grow">
                <div class="flex items-center justify-center md:justify-start gap-2">
                    <span
                        class="w-2 h-2 rounded-full"
                        :class="props.isOnline ? 'bg-emerald-500 animate-pulse' : 'bg-outline'"
                    />

                    <span class="text-sm font-semibold text-secondary tracking-wide">
                        {{ props.isOnline ? 'Available for Consultation' : 'Currently Unavailable' }}
                    </span>
                </div>

                <h1 class="text-2xl md:text-4xl font-bold text-primary tracking-tight leading-tight">
                    {{ props.expert.name }}
                </h1>

                <p class="text-base md:text-lg text-secondary font-medium">
                    {{ props.expert.title }}
                </p>

                <div class="flex items-center justify-center md:justify-start gap-2 text-on-tertiary-container">
                    <Icon icon="solar:star-bold" class="w-5 h-5" />
                    <span class="text-sm font-semibold tracking-wide">
                        {{ props.expert.rating.toFixed(1) }}/5.0
                        ({{ props.expert.totalReviews }}+ Reviews)
                    </span>
                </div>

                <div class="flex items-center justify-center md:justify-start gap-3 pt-2 flex-wrap">
                    <button
                        type="button"
                        class="inline-flex items-center gap-2 px-6 py-2 rounded-xl border border-outline text-primary font-semibold text-sm hover:bg-surface-container-low transition-all"
                    >
                        <Icon
                            icon="solar:chat-round-dots-bold-duotone"
                            class="w-5 h-5"
                        />
                        Send Message
                    </button>

                    <a
                        v-if="props.expert.linkedinUrl"
                        :href="props.expert.linkedinUrl"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="w-10 h-10 rounded-full border border-outline-variant flex-center text-secondary hover:text-primary hover:border-primary transition-all"
                    >
                        <Icon icon="logos:linkedin-icon" class="w-5 h-5" />
                    </a>

                    <a
                        v-if="props.expert.portfolioUrl"
                        :href="props.expert.portfolioUrl"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="w-10 h-10 rounded-full border border-outline-variant flex-center text-secondary hover:text-primary hover:border-primary transition-all"
                    >
                        <Icon icon="boxicons:globe" class="w-5 h-5" />
                    </a>

                    <button
                        type="button"
                        class="w-10 h-10 rounded-full border border-outline-variant flex-center text-secondary hover:text-primary hover:border-primary transition-all"
                        :title="linkCopied ? 'Copied!' : 'Share'"
                        @click="copyShareLink"
                    >
                        <Icon
                            :icon="linkCopied ? 'solar:check-circle-bold' : 'solar:share-bold-duotone'"
                            class="w-5 h-5"
                            :class="linkCopied ? 'text-on-tertiary-container' : ''"
                        />
                    </button>
                </div>
            </div>
        </div>
    </section>
</template>