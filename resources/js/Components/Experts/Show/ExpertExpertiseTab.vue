<script setup lang="ts">
import { computed, ref } from 'vue';
import { Icon } from '@iconify/vue';
import type { ExpertShow } from '@/types';

interface Props {
    expert: ExpertShow;
}

const props = defineProps<Props>();

const showAllSkills = ref<boolean>(false);

const skillsBySubcategory = computed<Record<string, string[]> | null>(() => {
    return Object.keys(props.expert.skillsBySubcategory).length > 0
        ? props.expert.skillsBySubcategory
        : null;
});

const displayedSubcategories = computed<[string, string[]][]>(() => {
    const entries = skillsBySubcategory.value
        ? Object.entries(skillsBySubcategory.value)
        : [];

    return showAllSkills.value ? entries : entries.slice(0, 4);
});

const hasMoreSubcategories = computed<boolean>(() => {
    return skillsBySubcategory.value
        ? Object.keys(skillsBySubcategory.value).length > 4
        : false;
});

const hasExpertiseContent = computed<boolean>(() => {
    return skillsBySubcategory.value !== null || props.expert.certifications.length > 0;
});

const emit = defineEmits<{
    (e: 'select-skill', skillId: number): void;
}>();

const selectSkillByName = (skillName: string): void => {
    const skillObj = props.expert.skills.find(s => s.name === skillName);
    if (skillObj) {
        emit('select-skill', skillObj.id);
        if (typeof window !== 'undefined') {
            const bookingPanel = document.getElementById('booking_skill') || document.querySelector('aside');
            if (bookingPanel) {
                bookingPanel.scrollIntoView({ behavior: 'smooth', block: 'center' });
                // If it is the select element, focus it
                if (bookingPanel instanceof HTMLSelectElement) {
                    bookingPanel.focus();
                }
            }
        }
    }
};
</script>

<template>
    <div class="space-y-6">
        <div
            v-if="!hasExpertiseContent"
            class="flex flex-col items-center justify-center py-10 px-4 text-center bg-surface-container rounded-xl border border-outline-variant"
        >
            <Icon
                icon="solar:medal-star-bold-duotone"
                class="w-10 h-10 text-outline mb-2"
            />
            <p class="text-on-surface-variant text-sm font-medium">
                Keahlian belum tersedia
            </p>
            <p class="text-outline text-xs mt-0.5">
                Belum ada informasi keahlian atau sertifikasi.
            </p>
        </div>

        <template v-else>
            <section v-if="skillsBySubcategory !== null">
                <h3 class="text-2xl font-semibold text-primary mb-6">
                    Area Keahlian
                </h3>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div
                        v-for="[subcategory, skills] in displayedSubcategories"
                        :key="subcategory"
                        class="p-5 rounded-xl border border-outline-variant bg-surface-container-lowest space-y-3"
                    >
                        <div class="flex items-center gap-2">
                            <Icon
                                icon="solar:folder-with-files-bold-duotone"
                                class="w-7 h-7 text-primary"
                            />
                        </div>

                        <h4 class="text-lg font-bold text-primary">
                            {{ subcategory }}
                        </h4>

                        <div class="flex flex-wrap gap-1.5">
                            <button
                                v-for="skill in skills"
                                :key="skill"
                                type="button"
                                class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-surface-container-high text-on-surface hover:text-primary hover:border-primary hover:bg-primary/5 border border-outline-variant/50 transition-all active:scale-[0.97] cursor-pointer text-left"
                                @click="selectSkillByName(skill)"
                            >
                                <span class="w-1.5 h-1.5 rounded-full bg-primary/70" />
                                {{ skill }}
                            </button>
                        </div>
                    </div>
                </div>

                <div
                    v-if="hasMoreSubcategories && !showAllSkills"
                    class="flex justify-center pt-4"
                >
                    <button
                        type="button"
                        class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg text-sm font-semibold text-primary bg-primary/5 border border-primary/15 hover:bg-primary/10 transition-colors"
                        @click="showAllSkills = true"
                    >
                        <Icon
                            icon="solar:alt-arrow-down-linear"
                            class="w-4 h-4"
                        />
                        Tampilkan semua
                    </button>
                </div>
            </section>

            <section v-if="props.expert.certifications.length > 0">
                <h3 class="text-xs font-bold text-primary mb-3 uppercase tracking-widest">
                    Sertifikasi
                </h3>

                <div class="flex flex-wrap gap-2">
                    <span
                        v-for="certification in props.expert.certifications"
                        :key="certification"
                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-surface-container border border-outline-variant/50 text-sm font-medium text-on-surface"
                    >
                        <Icon
                            icon="solar:verified-check-bold"
                            class="w-4 h-4 text-primary"
                        />
                        {{ certification }}
                    </span>
                </div>
            </section>
        </template>
    </div>
</template>