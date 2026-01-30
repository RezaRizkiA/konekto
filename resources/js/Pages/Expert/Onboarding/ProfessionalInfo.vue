<script setup lang="ts">
import GuestLayout from "@/Layouts/GuestLayout.vue";
import InputError from "@/Components/InputError.vue";
import InputLabel from "@/Components/InputLabel.vue";
import PrimaryButton from "@/Components/PrimaryButton.vue";
import TextInput from "@/Components/TextInput.vue";
import { Head, useForm } from "@inertiajs/vue3";
import { ref } from "vue";

interface Props {
    expert: {
        bio: string | null;
        years_of_experience: number | null;
        education: string | null;
        certifications: string[];
        languages: string[];
    };
}

const props = defineProps<Props>();

const form = useForm({
    bio: props.expert.bio || "",
    years_of_experience: props.expert.years_of_experience || 0,
    education: props.expert.education || "",
    certifications: props.expert.certifications || [],
    languages: props.expert.languages || ["Indonesia"],
});

const newCertification = ref("");
const languageOptions = [
    "Indonesia",
    "English",
    "Mandarin",
    "Japanese",
    "Korean",
    "Arabic",
    "French",
    "German",
    "Spanish",
];

const addCertification = () => {
    if (newCertification.value.trim() && form.certifications.length < 10) {
        form.certifications.push(newCertification.value.trim());
        newCertification.value = "";
    }
};

const removeCertification = (index: number) => {
    form.certifications.splice(index, 1);
};

const toggleLanguage = (lang: string) => {
    const idx = form.languages.indexOf(lang);
    if (idx > -1) {
        if (form.languages.length > 1) {
            form.languages.splice(idx, 1);
        }
    } else {
        form.languages.push(lang);
    }
};

const submit = () => {
    form.post(route("expert.onboarding.professional-info"));
};
</script>

<template>
    <GuestLayout>
        <Head title="Profil Profesional - Step 1" />

        <!-- Progress Bar -->
        <div class="mb-6">
            <div class="flex items-center gap-2 mb-2">
                <div class="h-2 flex-1 rounded-full bg-purple-600"></div>
                <div class="h-2 flex-1 rounded-full bg-gray-200"></div>
                <div class="h-2 flex-1 rounded-full bg-gray-200"></div>
            </div>
            <p class="text-sm text-gray-500">
                Langkah 1 dari 3: Profil Profesional
            </p>
        </div>

        <h2 class="text-xl font-bold text-gray-900 mb-2">
            Ceritakan Tentang Keahlian Anda
        </h2>
        <p class="text-sm text-gray-600 mb-6">
            Informasi ini akan membantu calon klien mengenal Anda lebih baik.
        </p>

        <form @submit.prevent="submit" class="space-y-5">
            <!-- Bio -->
            <div>
                <InputLabel for="bio" value="Bio / Tentang Anda *" />
                <textarea
                    id="bio"
                    v-model="form.bio"
                    rows="4"
                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-purple-500 focus:ring-purple-500"
                    placeholder="Ceritakan pengalaman, keahlian, dan apa yang membuat Anda berbeda dari expert lain..."
                ></textarea>
                <p class="mt-1 text-xs text-gray-500">
                    {{ form.bio.length }}/2000 karakter (min. 50)
                </p>
                <InputError class="mt-1" :message="form.errors.bio" />
            </div>

            <!-- Years of Experience -->
            <div>
                <InputLabel
                    for="years_of_experience"
                    value="Pengalaman (Tahun) *"
                />
                <TextInput
                    id="years_of_experience"
                    type="number"
                    class="mt-1 block w-full"
                    v-model="form.years_of_experience"
                    min="0"
                    max="50"
                />
                <InputError
                    class="mt-1"
                    :message="form.errors.years_of_experience"
                />
            </div>

            <!-- Education -->
            <div>
                <InputLabel for="education" value="Pendidikan (Opsional)" />
                <TextInput
                    id="education"
                    type="text"
                    class="mt-1 block w-full"
                    v-model="form.education"
                    placeholder="Contoh: S1 Hukum - Universitas Indonesia"
                />
                <InputError class="mt-1" :message="form.errors.education" />
            </div>

            <!-- Certifications -->
            <div>
                <InputLabel
                    for="certifications"
                    value="Sertifikasi (Opsional)"
                />
                <div class="flex gap-2 mt-1">
                    <TextInput
                        v-model="newCertification"
                        type="text"
                        class="flex-1"
                        placeholder="Nama sertifikasi"
                        @keyup.enter.prevent="addCertification"
                    />
                    <button
                        type="button"
                        @click="addCertification"
                        class="px-3 py-2 bg-gray-100 hover:bg-gray-200 rounded-md text-sm"
                    >
                        Tambah
                    </button>
                </div>
                <div
                    v-if="form.certifications.length > 0"
                    class="flex flex-wrap gap-2 mt-3"
                >
                    <span
                        v-for="(cert, index) in form.certifications"
                        :key="index"
                        class="inline-flex items-center gap-1 px-3 py-1 bg-purple-50 text-purple-700 text-sm rounded-full"
                    >
                        {{ cert }}
                        <button
                            type="button"
                            @click="removeCertification(index)"
                            class="hover:text-purple-900"
                        >
                            ×
                        </button>
                    </span>
                </div>
            </div>

            <!-- Languages -->
            <div>
                <InputLabel value="Bahasa yang Dikuasai *" />
                <div class="flex flex-wrap gap-2 mt-2">
                    <button
                        v-for="lang in languageOptions"
                        :key="lang"
                        type="button"
                        @click="toggleLanguage(lang)"
                        :class="[
                            form.languages.includes(lang)
                                ? 'bg-purple-600 text-white border-purple-600'
                                : 'bg-white text-gray-700 border-gray-300 hover:border-purple-400',
                            'px-3 py-1.5 border rounded-full text-sm transition-colors',
                        ]"
                    >
                        {{ lang }}
                    </button>
                </div>
                <InputError class="mt-1" :message="form.errors.languages" />
            </div>

            <div class="pt-4">
                <PrimaryButton
                    :class="{ 'opacity-25': form.processing }"
                    :disabled="form.processing"
                    class="w-full justify-center bg-purple-600 hover:bg-purple-700"
                >
                    Lanjut
                </PrimaryButton>
            </div>
        </form>
    </GuestLayout>
</template>
