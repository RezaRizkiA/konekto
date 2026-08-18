<script setup lang="ts">
import { computed } from "vue";
import { useI18n } from "vue-i18n";
import {
    Sparkles,
    ShieldCheck,
    FileText,
    Wifi,
    Grid2X2,
    Calendar,
    HelpCircle,
    ArrowUpRight,
} from "lucide-vue-next";

interface Props {
    hasUpcomingSession?: boolean;
}

const props = withDefaults(defineProps<Props>(), {
    hasUpcomingSession: false,
});

const { t } = useI18n();

const prepSteps = computed(() => {
    if (props.hasUpcomingSession) {
        return [
            {
                icon: ShieldCheck,
                titleKey: "dashboard.bento.prepGuide.quietSpaceTitle",
                descKey: "dashboard.bento.prepGuide.quietSpaceDesc",
            },
            {
                icon: FileText,
                titleKey: "dashboard.bento.prepGuide.notesTitle",
                descKey: "dashboard.bento.prepGuide.notesDesc",
            },
            {
                icon: Wifi,
                titleKey: "dashboard.bento.prepGuide.techCheckTitle",
                descKey: "dashboard.bento.prepGuide.techCheckDesc",
            },
        ];
    }

    return [
        {
            icon: Grid2X2,
            titleKey: "dashboard.bento.prepGuide.chooseCategoryTitle",
            descKey: "dashboard.bento.prepGuide.chooseCategoryDesc",
        },
        {
            icon: Calendar,
            titleKey: "dashboard.bento.prepGuide.checkScheduleTitle",
            descKey: "dashboard.bento.prepGuide.checkScheduleDesc",
        },
        {
            icon: FileText,
            titleKey: "dashboard.bento.prepGuide.briefPrepTitle",
            descKey: "dashboard.bento.prepGuide.briefPrepDesc",
        },
    ];
});

const openHelpChatbot = (): void => {
    window.dispatchEvent(new CustomEvent("open-help-chatbot"));
};
</script>

<template>
    <section
        class="flex flex-col rounded-lg border border-outline-variant bg-surface-container-lowest p-5 shadow-modern-sm"
    >
        <div class="flex items-center justify-between gap-3">
            <div>
                <p
                    class="text-xs font-semibold uppercase tracking-wider text-on-surface-variant"
                >
                    {{ t("dashboard.bento.prepGuide.title") }}
                </p>
                <h2
                    class="mt-1 text-lg font-semibold tracking-normal text-on-surface"
                >
                    {{
                        hasUpcomingSession
                            ? t("dashboard.bento.prepGuide.headingUpcoming")
                            : t("dashboard.bento.prepGuide.headingNoUpcoming")
                    }}
                </h2>
            </div>
            <div
                class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-primary/10 text-primary"
            >
                <Sparkles class="h-4 w-4 shrink-0 text-primary" />
            </div>
        </div>

        <div class="mt-4 flex flex-1 flex-col gap-3">
            <div
                v-for="(step, index) in prepSteps"
                :key="index"
                class="flex gap-3 rounded-lg border border-outline-variant/60 bg-surface-container-low/50 p-3 transition-colors hover:bg-surface-container-low"
            >
                <div
                    class="flex h-8 w-8 shrink-0 items-center justify-center rounded-md bg-primary/10 text-primary"
                >
                    <component :is="step.icon" class="h-4 w-4 shrink-0" />
                </div>
                <div class="min-w-0 flex-1">
                    <h3 class="text-xs font-semibold text-on-surface">
                        {{ t(step.titleKey) }}
                    </h3>
                    <p class="mt-0.5 text-xs leading-relaxed text-on-surface-variant">
                        {{ t(step.descKey) }}
                    </p>
                </div>
            </div>
        </div>

        <div class="mt-4 border-t border-outline-variant/60 pt-4">
            <button
                type="button"
                class="inline-flex w-full items-center justify-between gap-2 rounded-lg bg-surface-container-low px-3 py-2.5 text-xs font-semibold text-primary transition-colors hover:bg-surface-container-high focus:outline-none focus:ring-2 focus:ring-primary/20"
                @click="openHelpChatbot"
            >
                <span class="inline-flex items-center gap-2">
                    <HelpCircle class="h-4 w-4 shrink-0" />
                    {{ t("dashboard.bento.prepGuide.helpFaqAction") }}
                </span>
                <ArrowUpRight class="h-3.5 w-3.5 shrink-0 text-on-surface-variant" />
            </button>
        </div>
    </section>
</template>
