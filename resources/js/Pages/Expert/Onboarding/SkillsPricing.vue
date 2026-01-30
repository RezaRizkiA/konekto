<script setup lang="ts">
import GuestLayout from "@/Layouts/GuestLayout.vue";
import InputError from "@/Components/InputError.vue";
import InputLabel from "@/Components/InputLabel.vue";
import PrimaryButton from "@/Components/PrimaryButton.vue";
import TextInput from "@/Components/TextInput.vue";
import { Head, useForm, Link } from "@inertiajs/vue3";
import { computed } from "vue";

interface Skill {
    id: number;
    name: string;
}

interface Category {
    id: number;
    name: string;
    skills: Skill[];
}

interface Props {
    categories: Category[];
    expert: {
        skill_ids: number[];
        hourly_rate: number | null;
    };
}

const props = defineProps<Props>();

const form = useForm({
    skill_ids: props.expert.skill_ids || [],
    hourly_rate: props.expert.hourly_rate || 100000,
});

const toggleSkill = (skillId: number) => {
    const idx = form.skill_ids.indexOf(skillId);
    if (idx > -1) {
        form.skill_ids.splice(idx, 1);
    } else if (form.skill_ids.length < 10) {
        form.skill_ids.push(skillId);
    }
};

const isSkillSelected = (skillId: number) => form.skill_ids.includes(skillId);

const formatPrice = (price: number) => {
    return new Intl.NumberFormat("id-ID", {
        style: "currency",
        currency: "IDR",
        minimumFractionDigits: 0,
    }).format(price);
};

const formattedRate = computed(() => formatPrice(form.hourly_rate));

const submit = () => {
    form.post(route("expert.onboarding.skills-pricing"));
};
</script>

<template>
    <GuestLayout>
        <Head title="Keahlian & Tarif - Step 2" />

        <!-- Progress Bar -->
        <div class="mb-6">
            <div class="flex items-center gap-2 mb-2">
                <div class="h-2 flex-1 rounded-full bg-purple-600"></div>
                <div class="h-2 flex-1 rounded-full bg-purple-600"></div>
                <div class="h-2 flex-1 rounded-full bg-gray-200"></div>
            </div>
            <p class="text-sm text-gray-500">
                Langkah 2 dari 3: Keahlian & Tarif
            </p>
        </div>

        <h2 class="text-xl font-bold text-gray-900 mb-2">
            Pilih Keahlian & Tentukan Tarif
        </h2>
        <p class="text-sm text-gray-600 mb-6">
            Pilih keahlian yang Anda kuasai (maks. 10) dan tentukan tarif
            konsultasi per jam.
        </p>

        <form @submit.prevent="submit" class="space-y-6">
            <!-- Skills by Category -->
            <div>
                <InputLabel value="Pilih Keahlian *" />
                <p class="text-xs text-gray-500 mb-3">
                    {{ form.skill_ids.length }}/10 keahlian dipilih
                </p>

                <div class="space-y-4 max-h-72 overflow-y-auto pr-2">
                    <div
                        v-for="category in categories"
                        :key="category.id"
                        class="border border-gray-100 rounded-lg p-3"
                    >
                        <h4 class="font-medium text-gray-900 mb-2">
                            {{ category.name }}
                        </h4>
                        <div class="flex flex-wrap gap-2">
                            <button
                                v-for="skill in category.skills"
                                :key="skill.id"
                                type="button"
                                @click="toggleSkill(skill.id)"
                                :class="[
                                    isSkillSelected(skill.id)
                                        ? 'bg-purple-600 text-white border-purple-600'
                                        : 'bg-white text-gray-700 border-gray-200 hover:border-purple-400',
                                    'px-3 py-1 text-sm border rounded-full transition-colors',
                                    !isSkillSelected(skill.id) &&
                                    form.skill_ids.length >= 10
                                        ? 'opacity-50 cursor-not-allowed'
                                        : '',
                                ]"
                                :disabled="
                                    !isSkillSelected(skill.id) &&
                                    form.skill_ids.length >= 10
                                "
                            >
                                {{ skill.name }}
                            </button>
                        </div>
                    </div>
                </div>
                <InputError class="mt-2" :message="form.errors.skill_ids" />
            </div>

            <!-- Hourly Rate -->
            <div>
                <InputLabel for="hourly_rate" value="Tarif per Jam *" />
                <div class="relative mt-1">
                    <span
                        class="absolute left-3 top-1/2 -translate-y-1/2 text-gray-500"
                        >Rp</span
                    >
                    <TextInput
                        id="hourly_rate"
                        type="number"
                        class="pl-10 w-full"
                        v-model="form.hourly_rate"
                        min="50000"
                        max="10000000"
                        step="10000"
                    />
                </div>
                <p class="mt-1 text-sm text-gray-600">
                    Tarif Anda:
                    <span class="font-semibold">{{ formattedRate }}</span> /jam
                </p>
                <p class="text-xs text-gray-500">
                    Min. Rp 50.000, Maks. Rp 10.000.000
                </p>
                <InputError class="mt-1" :message="form.errors.hourly_rate" />
            </div>

            <!-- Navigation -->
            <div class="flex gap-3 pt-4">
                <Link
                    :href="route('expert.onboarding.show')"
                    class="flex-1 text-center py-2 px-4 border border-gray-300 rounded-md text-gray-700 hover:bg-gray-50"
                >
                    Kembali
                </Link>
                <PrimaryButton
                    :class="{ 'opacity-25': form.processing }"
                    :disabled="form.processing"
                    class="flex-1 justify-center bg-purple-600 hover:bg-purple-700"
                >
                    Lanjut
                </PrimaryButton>
            </div>
        </form>
    </GuestLayout>
</template>
