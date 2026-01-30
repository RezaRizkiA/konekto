<script setup lang="ts">
import { Head, useForm } from "@inertiajs/vue3";
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";
import { ref } from "vue";

interface User {
    name: string;
    email: string;
    phone: string | null;
    avatar: string | null;
}

interface Expert {
    bio: string;
    hourly_rate: number;
    experience_years: number;
    education: string | null;
    certifications: string | null;
    portfolio_url: string | null;
    linkedin_url: string | null;
    availability_status: string;
}

interface Skill {
    id: number;
    name: string;
}

const props = defineProps<{
    user: User;
    expert: Expert;
    skills: Skill[];
    selectedSkills: number[];
}>();

// Basic Info Form
const basicForm = useForm({
    name: props.user.name,
    phone: props.user.phone || "",
});

// Avatar Form
const avatarForm = useForm({
    avatar: null as File | null,
});
const avatarPreview = ref(props.user.avatar);
const avatarInput = ref<HTMLInputElement | null>(null);

const handleAvatarChange = (e: Event) => {
    const target = e.target as HTMLInputElement;
    const file = target.files?.[0];
    if (file) {
        avatarForm.avatar = file;
        avatarPreview.value = URL.createObjectURL(file);
    }
};

// Professional Form
const professionalForm = useForm({
    bio: props.expert.bio,
    experience_years: props.expert.experience_years,
    education: props.expert.education || "",
    certifications: props.expert.certifications || "",
    portfolio_url: props.expert.portfolio_url || "",
    linkedin_url: props.expert.linkedin_url || "",
});

// Skills Form
const skillsForm = useForm({
    skill_ids: props.selectedSkills,
    hourly_rate: props.expert.hourly_rate,
});

// Availability Form
const availabilityForm = useForm({
    availability_status: props.expert.availability_status,
});

const formatPrice = (price: number) => {
    return new Intl.NumberFormat("id-ID").format(price);
};

const submitBasicInfo = () => {
    basicForm.put(route("expert.profile.update-basic"));
};

const submitAvatar = () => {
    avatarForm.post(route("expert.profile.update-avatar"), {
        forceFormData: true,
    });
};

const submitProfessional = () => {
    professionalForm.put(route("expert.profile.update-professional"));
};

const submitSkills = () => {
    skillsForm.put(route("expert.profile.update-skills"));
};

const submitAvailability = () => {
    availabilityForm.put(route("expert.profile.update-availability"));
};
</script>

<template>
    <Head title="Edit Profil Expert" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-xl font-semibold leading-tight text-gray-800">
                Edit Profil Expert
            </h2>
        </template>

        <div class="py-6">
            <div class="mx-auto max-w-3xl px-4 sm:px-6 lg:px-8 space-y-6">
                <!-- Flash Message -->
                <div
                    v-if="$page.props.flash?.success"
                    class="rounded-lg bg-green-50 border border-green-200 p-4 text-green-700"
                >
                    {{ $page.props.flash.success }}
                </div>

                <!-- Avatar Section -->
                <div class="bg-white rounded-xl shadow-sm p-6">
                    <h3 class="font-semibold text-gray-900 mb-4">
                        Foto Profil
                    </h3>
                    <div class="flex items-center gap-6">
                        <div
                            class="w-24 h-24 rounded-full bg-gray-100 overflow-hidden"
                        >
                            <img
                                v-if="avatarPreview"
                                :src="avatarPreview"
                                class="w-full h-full object-cover"
                            />
                            <div
                                v-else
                                class="w-full h-full flex items-center justify-center text-gray-400 text-2xl"
                            >
                                {{ user.name.charAt(0) }}
                            </div>
                        </div>
                        <div>
                            <input
                                ref="avatarInput"
                                type="file"
                                accept="image/*"
                                class="hidden"
                                @change="handleAvatarChange"
                            />
                            <button
                                type="button"
                                @click="avatarInput?.click()"
                                class="px-4 py-2 border border-gray-300 rounded-lg text-sm hover:bg-gray-50"
                            >
                                Pilih Foto
                            </button>
                            <button
                                v-if="avatarForm.avatar"
                                type="button"
                                @click="submitAvatar"
                                :disabled="avatarForm.processing"
                                class="ml-2 px-4 py-2 bg-purple-600 text-white rounded-lg text-sm hover:bg-purple-700 disabled:opacity-50"
                            >
                                {{
                                    avatarForm.processing
                                        ? "Mengupload..."
                                        : "Upload"
                                }}
                            </button>
                            <p class="text-xs text-gray-400 mt-2">
                                JPG, PNG max 2MB
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Basic Info Section -->
                <form
                    @submit.prevent="submitBasicInfo"
                    class="bg-white rounded-xl shadow-sm p-6"
                >
                    <h3 class="font-semibold text-gray-900 mb-4">
                        Informasi Dasar
                    </h3>
                    <div class="space-y-4">
                        <div>
                            <label
                                class="block text-sm font-medium text-gray-700 mb-1"
                                >Nama</label
                            >
                            <input
                                v-model="basicForm.name"
                                type="text"
                                class="w-full rounded-lg border-gray-300 focus:border-purple-500 focus:ring-purple-500"
                            />
                            <p
                                v-if="basicForm.errors.name"
                                class="mt-1 text-sm text-red-500"
                            >
                                {{ basicForm.errors.name }}
                            </p>
                        </div>
                        <div>
                            <label
                                class="block text-sm font-medium text-gray-700 mb-1"
                                >Email</label
                            >
                            <input
                                :value="user.email"
                                type="email"
                                disabled
                                class="w-full rounded-lg border-gray-300 bg-gray-50 text-gray-500"
                            />
                            <p class="text-xs text-gray-400 mt-1">
                                Email tidak dapat diubah
                            </p>
                        </div>
                        <div>
                            <label
                                class="block text-sm font-medium text-gray-700 mb-1"
                                >Nomor Telepon</label
                            >
                            <input
                                v-model="basicForm.phone"
                                type="text"
                                class="w-full rounded-lg border-gray-300 focus:border-purple-500 focus:ring-purple-500"
                            />
                        </div>
                        <div class="flex justify-end">
                            <button
                                type="submit"
                                :disabled="basicForm.processing"
                                class="px-4 py-2 bg-purple-600 text-white rounded-lg hover:bg-purple-700 disabled:opacity-50"
                            >
                                {{
                                    basicForm.processing
                                        ? "Menyimpan..."
                                        : "Simpan"
                                }}
                            </button>
                        </div>
                    </div>
                </form>

                <!-- Professional Info Section -->
                <form
                    @submit.prevent="submitProfessional"
                    class="bg-white rounded-xl shadow-sm p-6"
                >
                    <h3 class="font-semibold text-gray-900 mb-4">
                        Informasi Profesional
                    </h3>
                    <div class="space-y-4">
                        <div>
                            <label
                                class="block text-sm font-medium text-gray-700 mb-1"
                                >Bio</label
                            >
                            <textarea
                                v-model="professionalForm.bio"
                                rows="4"
                                class="w-full rounded-lg border-gray-300 focus:border-purple-500 focus:ring-purple-500"
                                placeholder="Ceritakan tentang pengalaman dan keahlian Anda..."
                            />
                            <p class="text-xs text-gray-400 mt-1">
                                {{ professionalForm.bio.length }}/2000 karakter
                                (min. 100)
                            </p>
                            <p
                                v-if="professionalForm.errors.bio"
                                class="mt-1 text-sm text-red-500"
                            >
                                {{ professionalForm.errors.bio }}
                            </p>
                        </div>
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label
                                    class="block text-sm font-medium text-gray-700 mb-1"
                                    >Pengalaman (tahun)</label
                                >
                                <input
                                    v-model.number="
                                        professionalForm.experience_years
                                    "
                                    type="number"
                                    min="0"
                                    max="50"
                                    class="w-full rounded-lg border-gray-300 focus:border-purple-500 focus:ring-purple-500"
                                />
                            </div>
                            <div>
                                <label
                                    class="block text-sm font-medium text-gray-700 mb-1"
                                    >Pendidikan</label
                                >
                                <input
                                    v-model="professionalForm.education"
                                    type="text"
                                    class="w-full rounded-lg border-gray-300 focus:border-purple-500 focus:ring-purple-500"
                                    placeholder="S1 Teknik Informatika"
                                />
                            </div>
                        </div>
                        <div>
                            <label
                                class="block text-sm font-medium text-gray-700 mb-1"
                                >Sertifikasi</label
                            >
                            <input
                                v-model="professionalForm.certifications"
                                type="text"
                                class="w-full rounded-lg border-gray-300 focus:border-purple-500 focus:ring-purple-500"
                                placeholder="AWS Certified, Google Cloud Certified"
                            />
                        </div>
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label
                                    class="block text-sm font-medium text-gray-700 mb-1"
                                    >Portfolio URL</label
                                >
                                <input
                                    v-model="professionalForm.portfolio_url"
                                    type="url"
                                    class="w-full rounded-lg border-gray-300 focus:border-purple-500 focus:ring-purple-500"
                                    placeholder="https://portfolio.com"
                                />
                            </div>
                            <div>
                                <label
                                    class="block text-sm font-medium text-gray-700 mb-1"
                                    >LinkedIn URL</label
                                >
                                <input
                                    v-model="professionalForm.linkedin_url"
                                    type="url"
                                    class="w-full rounded-lg border-gray-300 focus:border-purple-500 focus:ring-purple-500"
                                    placeholder="https://linkedin.com/in/username"
                                />
                            </div>
                        </div>
                        <div class="flex justify-end">
                            <button
                                type="submit"
                                :disabled="professionalForm.processing"
                                class="px-4 py-2 bg-purple-600 text-white rounded-lg hover:bg-purple-700 disabled:opacity-50"
                            >
                                {{
                                    professionalForm.processing
                                        ? "Menyimpan..."
                                        : "Simpan"
                                }}
                            </button>
                        </div>
                    </div>
                </form>

                <!-- Skills Section -->
                <form
                    @submit.prevent="submitSkills"
                    class="bg-white rounded-xl shadow-sm p-6"
                >
                    <h3 class="font-semibold text-gray-900 mb-4">
                        Keahlian & Tarif
                    </h3>
                    <div class="space-y-4">
                        <div>
                            <label
                                class="block text-sm font-medium text-gray-700 mb-2"
                            >
                                Pilih Keahlian (max. 10)
                            </label>
                            <div class="flex flex-wrap gap-2">
                                <button
                                    v-for="skill in skills"
                                    :key="skill.id"
                                    type="button"
                                    @click="
                                        skillsForm.skill_ids.includes(skill.id)
                                            ? (skillsForm.skill_ids =
                                                  skillsForm.skill_ids.filter(
                                                      (id) => id !== skill.id,
                                                  ))
                                            : skillsForm.skill_ids.length <
                                                  10 &&
                                              skillsForm.skill_ids.push(
                                                  skill.id,
                                              )
                                    "
                                    :class="[
                                        'px-3 py-1.5 rounded-full text-sm transition-colors',
                                        skillsForm.skill_ids.includes(skill.id)
                                            ? 'bg-purple-600 text-white'
                                            : 'bg-gray-100 text-gray-700 hover:bg-gray-200',
                                    ]"
                                >
                                    {{ skill.name }}
                                </button>
                            </div>
                            <p class="text-xs text-gray-400 mt-2">
                                {{ skillsForm.skill_ids.length }}/10 dipilih
                            </p>
                        </div>
                        <div>
                            <label
                                class="block text-sm font-medium text-gray-700 mb-1"
                            >
                                Tarif per Jam
                            </label>
                            <div class="relative">
                                <span
                                    class="absolute left-3 top-1/2 -translate-y-1/2 text-gray-500"
                                >
                                    Rp
                                </span>
                                <input
                                    v-model.number="skillsForm.hourly_rate"
                                    type="number"
                                    min="50000"
                                    max="5000000"
                                    step="10000"
                                    class="w-full pl-10 rounded-lg border-gray-300 focus:border-purple-500 focus:ring-purple-500"
                                />
                            </div>
                        </div>
                        <div class="flex justify-end">
                            <button
                                type="submit"
                                :disabled="skillsForm.processing"
                                class="px-4 py-2 bg-purple-600 text-white rounded-lg hover:bg-purple-700 disabled:opacity-50"
                            >
                                {{
                                    skillsForm.processing
                                        ? "Menyimpan..."
                                        : "Simpan"
                                }}
                            </button>
                        </div>
                    </div>
                </form>

                <!-- Availability Status -->
                <form
                    @submit.prevent="submitAvailability"
                    class="bg-white rounded-xl shadow-sm p-6"
                >
                    <h3 class="font-semibold text-gray-900 mb-4">
                        Status Ketersediaan
                    </h3>
                    <div class="space-y-4">
                        <div class="flex gap-4">
                            <label
                                v-for="status in [
                                    {
                                        value: 'available',
                                        label: 'Tersedia',
                                        color: 'green',
                                    },
                                    {
                                        value: 'busy',
                                        label: 'Sibuk',
                                        color: 'yellow',
                                    },
                                    {
                                        value: 'unavailable',
                                        label: 'Tidak Tersedia',
                                        color: 'red',
                                    },
                                ]"
                                :key="status.value"
                                :class="[
                                    'flex-1 p-4 rounded-lg border-2 cursor-pointer transition-colors',
                                    availabilityForm.availability_status ===
                                    status.value
                                        ? `border-${status.color}-500 bg-${status.color}-50`
                                        : 'border-gray-200 hover:border-gray-300',
                                ]"
                            >
                                <input
                                    type="radio"
                                    v-model="
                                        availabilityForm.availability_status
                                    "
                                    :value="status.value"
                                    class="sr-only"
                                />
                                <div class="text-center">
                                    <div
                                        :class="[
                                            'w-3 h-3 rounded-full mx-auto mb-2',
                                            status.color === 'green' &&
                                                'bg-green-500',
                                            status.color === 'yellow' &&
                                                'bg-yellow-500',
                                            status.color === 'red' &&
                                                'bg-red-500',
                                        ]"
                                    />
                                    <p class="font-medium text-gray-900">
                                        {{ status.label }}
                                    </p>
                                </div>
                            </label>
                        </div>
                        <div class="flex justify-end">
                            <button
                                type="submit"
                                :disabled="availabilityForm.processing"
                                class="px-4 py-2 bg-purple-600 text-white rounded-lg hover:bg-purple-700 disabled:opacity-50"
                            >
                                {{
                                    availabilityForm.processing
                                        ? "Menyimpan..."
                                        : "Simpan"
                                }}
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
