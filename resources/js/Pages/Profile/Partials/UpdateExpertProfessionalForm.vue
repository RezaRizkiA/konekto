<script setup lang="ts">
import { computed } from 'vue';
import { useForm, usePage } from '@inertiajs/vue3';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import { Briefcase, CheckCircle2 } from 'lucide-vue-next';
import type { PageProps } from '@/types';
import type { ProfileExpertProps } from '@/types/profile';

const page = usePage<PageProps<{ expert?: ProfileExpertProps | null }>>();
const expert = computed<ProfileExpertProps | null>(() => page.props.expert ?? null);

const form = useForm({
    profession: expert.value?.profession ?? '',
    linkedin_url: expert.value?.linkedin_url ?? '',
    portfolio_url: expert.value?.portfolio_url ?? '',
    years_of_experience: expert.value?.years_of_experience ?? 0,
    bio: expert.value?.bio ?? '',
    education: expert.value?.education ?? '',

});

const submitProfessionalProfile = () => {
    form.put(route('expert.profile.professional.update'), {
        preserveScroll: true,
    });
};
</script>

<template>
    <section class="space-y-6">
        <header>
            <h2 class="text-lg font-semibold text-gray-900 flex items-center gap-2">
                <Briefcase class="w-5 h-5 text-indigo-600" />
                Profil Profesional Expert
            </h2>
            <p class="mt-1 text-sm text-gray-600">
                Kelola informasi keahlian, pengalaman, dan profil publik Anda yang ditampilkan kepada calon klien.
            </p>
        </header>

        <form @submit.prevent="submitProfessionalProfile" class="mt-6 space-y-6">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <!-- Profession -->
                <div>
                    <InputLabel for="profession" value="Profesi / Judul Keahlian" />
                    <TextInput
                        id="profession"
                        type="text"
                        class="mt-1 block w-full"
                        v-model="form.profession"
                        placeholder="e.g. Senior Software Architect & AI Specialist"
                    />
                    <InputError class="mt-2" :message="form.errors.profession" />
                </div>

                <!-- Years of Experience -->
                <div>
                    <InputLabel for="years_of_experience" value="Pengalaman Kerja (Tahun)" />
                    <TextInput
                        id="years_of_experience"
                        type="number"
                        min="0"
                        max="60"
                        class="mt-1 block w-full"
                        v-model.number="form.years_of_experience"
                    />
                    <InputError class="mt-2" :message="form.errors.years_of_experience" />
                </div>

                <!-- LinkedIn URL -->
                <div>
                    <InputLabel for="linkedin_url" value="URL Profil LinkedIn" />
                    <TextInput
                        id="linkedin_url"
                        type="url"
                        class="mt-1 block w-full"
                        v-model="form.linkedin_url"
                        placeholder="https://linkedin.com/in/username"
                    />
                    <InputError class="mt-2" :message="form.errors.linkedin_url" />
                </div>

                <!-- Portfolio URL -->
                <div>
                    <InputLabel for="portfolio_url" value="URL Portofolio / Website" />
                    <TextInput
                        id="portfolio_url"
                        type="url"
                        class="mt-1 block w-full"
                        v-model="form.portfolio_url"
                        placeholder="https://yourwebsite.com"
                    />
                    <InputError class="mt-2" :message="form.errors.portfolio_url" />
                </div>
            </div>

            <!-- Bio -->
            <div>
                <InputLabel for="bio" value="Bio / Deskripsi Pengalaman" />
                <textarea
                    id="bio"
                    v-model="form.bio"
                    rows="4"
                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm"
                    placeholder="Ceritakan latar belakang profesional, pencapaian, dan nilai tambah yang Anda tawarkan kepada klien..."
                ></textarea>
                <InputError class="mt-2" :message="form.errors.bio" />
            </div>

            <!-- Education -->
            <div>
                <InputLabel for="education" value="Pendidikan Terakhir / Riwayat Akademis" />
                <TextInput
                    id="education"
                    type="text"
                    class="mt-1 block w-full"
                    v-model="form.education"
                    placeholder="e.g. S1 Teknik Informatika, Universitas Indonesia"
                />
                <InputError class="mt-2" :message="form.errors.education" />
            </div>

            <div class="flex items-center gap-4">
                <PrimaryButton :disabled="form.processing">
                    <span v-if="form.processing">Menyimpan...</span>
                    <span v-else>Simpan Profil Profesional</span>
                </PrimaryButton>

                <Transition
                    enter-active-class="transition ease-in-out duration-300"
                    enter-from-class="opacity-0 transform -translate-y-1"
                    leave-active-class="transition ease-in-out duration-200"
                    leave-to-class="opacity-0"
                >
                    <p v-if="form.recentlySuccessful" class="text-sm font-medium text-emerald-600 flex items-center gap-1.5">
                        <CheckCircle2 class="w-4 h-4" /> Profil profesional berhasil diperbarui.
                    </p>
                </Transition>
            </div>
        </form>
    </section>
</template>
