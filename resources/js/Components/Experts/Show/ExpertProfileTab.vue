<script setup lang="ts">
import { computed, ref } from "vue";
import { Icon } from "@iconify/vue";
import type { ExpertShow } from "@/types";

interface Props {
    expert: ExpertShow;
}

const props = defineProps<Props>();

const showFullBio = ref<boolean>(false);

const languageMap: Record<string, string> = {
    Indonesia: "ID",
    English: "EN",
};

const formattedLanguages = computed<string>(() => {
    return props.expert.languages
        .map((language) => languageMap[language] ?? language)
        .join(", ");
});

const firstName = computed<string>(() => {
    return props.expert.name.split(" ")[0] ?? props.expert.name;
});
</script>

<template>
    <div class="space-y-8">
        <section>
            <h2 class="text-2xl font-semibold text-primary mb-6">
                About {{ firstName }}
            </h2>

            <!-- empty state -->
            <div
                v-if="props.expert.bio === ''"
                class="flex flex-col items-center justify-center py-10 px-4 text-center bg-surface-container rounded-xl border border-outline-variant"
            >
                <Icon
                    icon="solar:user-speak-rounded-bold-duotone"
                    class="w-10 h-10 text-outline mb-2"
                />
                <p class="text-on-surface-variant text-sm font-medium">
                    Bio is not available
                </p>
            </div>

            <div
                v-else
                class="space-y-4 text-base text-on-surface-variant leading-relaxed"
            >
                <div
                    class="prose prose-sm dark:prose-invert max-w-none prose-p:my-1.5 prose-ul:my-1.5 prose-ol:my-1.5 prose-li:my-0.5"
                    :class="{ 'line-clamp-5': !showFullBio }"
                    v-html="props.expert.bio"
                ></div>

                <button
                    v-if="props.expert.bio.length > 250"
                    type="button"
                    class="text-sm font-semibold text-primary hover:text-primary/80 transition-colors inline-flex items-center gap-1"
                    @click="showFullBio = !showFullBio"
                >
                    {{ showFullBio ? "Hide" : "Show more" }}
                    <Icon
                        icon="solar:alt-arrow-down-linear"
                        class="w-3.5 h-3.5 transition-transform"
                        :class="{ 'rotate-180': showFullBio }"
                    />
                </button>
            </div>
        </section>

        <section
            v-if="
                props.expert.workExperiences &&
                props.expert.workExperiences.length > 0
            "
        >
            <h3
                class="text-xs font-bold text-primary mb-4 uppercase tracking-widest flex items-center gap-2"
            >
                <Icon
                    icon="solar:case-minimalistic-bold-duotone"
                    class="w-4 h-4 text-secondary"
                />
                Work Experience
            </h3>

            <div
                class="relative border-l-2 border-outline-variant/60 ml-3.5 space-y-6 pl-6 py-1"
            >
                <div
                    v-for="(exp, index) in props.expert.workExperiences"
                    :key="index"
                    class="relative group"
                >
                    <div
                        class="absolute -left-[31px] top-1.5 w-3.5 h-3.5 rounded-full bg-surface-container border-2 border-primary group-hover:bg-primary transition-colors"
                    />

                    <div
                        class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-1"
                    >
                        <h4 class="text-base font-semibold text-on-surface">
                            {{ exp.job_title }}
                        </h4>
                        <span
                            class="text-xs font-medium px-2.5 py-1 rounded-md bg-surface-container-high text-on-surface-variant w-fit"
                        >
                            {{ exp.start_year }} – {{ exp.end_year }}
                        </span>
                    </div>

                    <p class="text-sm font-medium text-primary/90 mt-0.5">
                        {{ exp.company_name }}
                    </p>

                    <p
                        v-if="exp.summary"
                        class="text-sm text-on-surface-variant/80 mt-2 leading-relaxed whitespace-pre-line"
                    >
                        {{ exp.summary }}
                    </p>
                </div>
            </div>
        </section>

        <section
            v-if="props.expert.education && props.expert.education.length > 0"
        >
            <h3
                class="text-xs font-bold text-primary mb-4 uppercase tracking-widest flex items-center gap-2"
            >
                <Icon
                    icon="solar:diploma-bold-duotone"
                    class="w-4 h-4 text-secondary"
                />
                Education
            </h3>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div
                    v-for="(edu, index) in props.expert.education"
                    :key="index"
                    class="p-4 rounded-xl border border-outline-variant/60 bg-surface-container-lowest flex items-start gap-3.5 hover:border-outline-variant transition-colors"
                >
                    <div
                        class="p-2.5 rounded-lg bg-surface-container text-primary shrink-0"
                    >
                        <Icon
                            icon="solar:book-bookmark-bold-duotone"
                            class="w-5 h-5"
                        />
                    </div>
                    <div class="space-y-1 min-w-0">
                        <h4
                            class="text-sm font-semibold text-on-surface truncate"
                        >
                            {{ edu.degree }}
                        </h4>
                        <p
                            class="text-xs text-on-surface-variant/90 font-medium truncate"
                        >
                            {{ edu.institution }}
                        </p>
                        <p class="text-xs text-on-surface-variant/60">
                            {{ edu.start_year }} – {{ edu.end_year }}
                        </p>
                    </div>
                </div>
            </div>
        </section>

        <section
            class="p-6 rounded-xl border border-outline-variant bg-surface-container-low"
        >
            <h3
                class="text-xs font-bold text-primary mb-4 uppercase tracking-widest"
            >
                Additional Information
            </h3>

            <ul class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
                <li
                    v-if="props.expert.languages.length > 0"
                    class="flex items-center gap-3"
                >
                    <Icon
                        icon="solar:global-bold-duotone"
                        class="w-5 h-5 text-secondary"
                    />
                    <span class="text-base text-on-surface">
                        Languages: {{ formattedLanguages }}
                    </span>
                </li>

                <li class="flex items-center gap-3">
                    <Icon
                        icon="solar:calendar-bold-duotone"
                        class="w-5 h-5 text-secondary"
                    />
                    <span class="text-base text-on-surface">
                        {{ props.expert.yearsOfExperience }}+ Years of
                        Experience
                    </span>
                </li>

                <li class="flex items-center gap-3">
                    <Icon
                        icon="solar:users-group-rounded-bold-duotone"
                        class="w-5 h-5 text-secondary"
                    />
                    <span class="text-base text-on-surface">
                        {{ props.expert.totalAppointments }} Completed Sessions
                    </span>
                </li>
            </ul>
        </section>

        <section v-if="props.expert.categories.length > 0">
            <h3
                class="text-xs font-bold text-primary mb-3 uppercase tracking-widest"
            >
                Expertise Domains
            </h3>

            <div class="flex flex-wrap gap-2">
                <span
                    v-for="category in props.expert.categories"
                    :key="category"
                    class="px-3 py-1.5 rounded-lg text-sm font-medium bg-surface-container-high text-on-surface-variant border border-outline-variant/50"
                >
                    {{ category }}
                </span>
            </div>
        </section>
    </div>
</template>
