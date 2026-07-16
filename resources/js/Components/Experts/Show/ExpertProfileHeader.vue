<script setup lang="ts">
import { computed, ref } from 'vue';
import { Link } from '@inertiajs/vue3';
import { Icon } from '@iconify/vue';
import type { ExpertShow } from '@/types';

interface Props {
    expert: ExpertShow;
    isOnline: boolean;
}

const props = defineProps<Props>();

const linkCopied = ref<boolean>(false);
const showMessageNotice = ref<boolean>(false);
let noticeTimeout: number | null = null;

const copyShareLink = async (): Promise<void> => {
    await navigator.clipboard.writeText(window.location.href);

    linkCopied.value = true;

    window.setTimeout(() => {
        linkCopied.value = false;
    }, 2000);
};

const triggerMessageNotice = (): void => {
    showMessageNotice.value = true;
    if (noticeTimeout) {
        window.clearTimeout(noticeTimeout);
    }
    noticeTimeout = window.setTimeout(() => {
        showMessageNotice.value = false;
    }, 4500);
};

const expertsIndexHref = computed<string>(() => {
    if (typeof window === 'undefined') {
        return route('experts.index');
    }

    const currentParams = new URL(window.location.href).searchParams;
    const discoveryQueryKeys = [
        'category',
        'subcategory',
        'skills',
        'sort',
        'search',
        'min_rating',
        'price',
        'available',
    ];
    const query: Record<string, string> = {};

    discoveryQueryKeys.forEach((key) => {
        const value = currentParams.get(key);

        if (value !== null && value !== '') {
            query[key] = value;
        }
    });

    return route('experts.index', query);
});
</script>

<template>
    <section class="space-y-6 mb-10">
        <nav class="inline-flex items-center gap-2 text-sm font-medium">
            <Link
                :href="expertsIndexHref"
                class="inline-flex items-center gap-1.5 text-text-secondary hover:text-text-primary transition-colors group"
            >
                <Icon
                    icon="solar:alt-arrow-left-linear"
                    class="w-4 h-4 group-hover:-translate-x-0.5 transition-transform"
                />
                Back to Experts
            </Link>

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

            <div class="space-y-2 text-center md:text-left grow">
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
                        @click="triggerMessageNotice"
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

    <Teleport to="body">
        <Transition
            enter-active-class="transition duration-300 ease-out transform"
            enter-from-class="translate-y-4 opacity-0 scale-95"
            enter-to-class="translate-y-0 opacity-100 scale-100"
            leave-active-class="transition duration-200 ease-in transform"
            leave-from-class="translate-y-0 opacity-100 scale-100"
            leave-to-class="translate-y-4 opacity-0 scale-95"
        >
            <div
                v-if="showMessageNotice"
                class="fixed bottom-6 right-6 z-100 flex max-w-sm items-center gap-3.5 rounded-2xl border border-primary/25 bg-surface-container-lowest p-4.5 shadow-modern-lg"
            >
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-primary/10 text-primary">
                    <Icon icon="solar:chat-round-dots-bold-duotone" class="h-6" />
                </span>
                <div class="min-w-0">
                    <h4 class="text-xs font-bold text-primary">Fitur Kirim Pesan</h4>
                    <p class="mt-0.5 text-xs text-secondary leading-relaxed">
                        Fitur chat sedang disiapkan. Silakan lakukan pemesanan sesi konsultasi untuk mulai berdiskusi secara terjadwal dengan Expert.
                    </p>
                </div>
            </div>
        </Transition>
    </Teleport>
</template>
