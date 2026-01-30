<script setup lang="ts">
import GuestLayout from "@/Layouts/GuestLayout.vue";
import InputError from "@/Components/InputError.vue";
import InputLabel from "@/Components/InputLabel.vue";
import PrimaryButton from "@/Components/PrimaryButton.vue";
import TextInput from "@/Components/TextInput.vue";
import PasswordStrengthIndicator from "@/Components/PasswordStrengthIndicator.vue";
import { Head, Link, useForm } from "@inertiajs/vue3";
import { ref } from "vue";

interface Skill {
    id: number;
    name: string;
}

interface SubCategory {
    id: number;
    name: string;
    skills: Skill[];
}

interface Category {
    id: number;
    name: string;
    sub_categories: SubCategory[];
}

const props = defineProps<{
    categories: Category[];
}>();

const step = ref(1);
const showSkillPicker = ref(false);

const form = useForm({
    // User fields (Step 1)
    name: "",
    email: "",
    password: "",
    password_confirmation: "",
    // Company fields (Step 2)
    company_name: "",
    company_type: "",
    company_website: "",
    company_about: "",
    skill_ids: [] as number[],
    terms: false,
    // Honeypot field - should remain empty
    website: "",
});

const companyTypes = [
    { value: "pt", label: "Perseroan Terbatas (PT)" },
    { value: "cv", label: "Commanditaire Vennootschap (CV)" },
    { value: "umk", label: "Usaha Mikro Kecil (UMK)" },
    { value: "government", label: "Instansi Pemerintah" },
];

const toggleSkill = (skillId: number) => {
    const index = form.skill_ids.indexOf(skillId);
    if (index > -1) {
        form.skill_ids.splice(index, 1);
    } else {
        form.skill_ids.push(skillId);
    }
};

const isSkillSelected = (skillId: number) => form.skill_ids.includes(skillId);

const nextStep = () => {
    if (step.value < 2) step.value++;
};

const prevStep = () => {
    if (step.value > 1) step.value--;
};

const submit = () => {
    form.post(route("register.client"), {
        onFinish: () => {
            form.reset("password", "password_confirmation");
        },
    });
};
</script>

<template>
    <GuestLayout>
        <Head title="Daftar Perusahaan" />

        <div class="mb-6">
            <Link
                :href="route('register')"
                class="inline-flex items-center text-sm text-gray-500 hover:text-gray-700"
            >
                <svg
                    class="mr-1 h-4 w-4"
                    fill="none"
                    viewBox="0 0 24 24"
                    stroke-width="1.5"
                    stroke="currentColor"
                >
                    <path
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        d="M15.75 19.5L8.25 12l7.5-7.5"
                    />
                </svg>
                Kembali
            </Link>
        </div>

        <h2 class="text-xl font-bold text-gray-900 mb-2">Daftar Perusahaan</h2>

        <!-- Step indicator -->
        <div class="mb-6 flex items-center gap-2">
            <div
                :class="[
                    step >= 1 ? 'bg-indigo-600' : 'bg-gray-200',
                    'h-2 flex-1 rounded-full transition-colors',
                ]"
            ></div>
            <div
                :class="[
                    step >= 2 ? 'bg-indigo-600' : 'bg-gray-200',
                    'h-2 flex-1 rounded-full transition-colors',
                ]"
            ></div>
        </div>
        <p class="text-sm text-gray-500 mb-6">
            Langkah {{ step }} dari 2:
            {{ step === 1 ? "Data Diri" : "Data Perusahaan" }}
        </p>

        <form @submit.prevent="submit" class="space-y-4">
            <!-- Honeypot field - hidden from real users, bots will fill it -->
            <div class="hidden" aria-hidden="true">
                <label for="website">Website</label>
                <input
                    type="text"
                    id="website"
                    name="website"
                    v-model="form.website"
                    tabindex="-1"
                    autocomplete="off"
                />
            </div>

            <!-- Step 1: User Info -->
            <template v-if="step === 1">
                <div>
                    <InputLabel for="name" value="Nama Lengkap" />
                    <TextInput
                        id="name"
                        type="text"
                        class="mt-1 block w-full"
                        v-model="form.name"
                        required
                        autofocus
                    />
                    <InputError class="mt-2" :message="form.errors.name" />
                </div>

                <div>
                    <InputLabel for="email" value="Email" />
                    <TextInput
                        id="email"
                        type="email"
                        class="mt-1 block w-full"
                        v-model="form.email"
                        required
                    />
                    <InputError class="mt-2" :message="form.errors.email" />
                </div>

                <div>
                    <InputLabel for="password" value="Password" />
                    <TextInput
                        id="password"
                        type="password"
                        class="mt-1 block w-full"
                        v-model="form.password"
                        required
                    />
                    <InputError class="mt-2" :message="form.errors.password" />
                    <PasswordStrengthIndicator :password="form.password" />
                </div>

                <div>
                    <InputLabel
                        for="password_confirmation"
                        value="Konfirmasi Password"
                    />
                    <TextInput
                        id="password_confirmation"
                        type="password"
                        class="mt-1 block w-full"
                        v-model="form.password_confirmation"
                        required
                    />
                    <InputError
                        class="mt-2"
                        :message="form.errors.password_confirmation"
                    />
                </div>

                <div class="pt-4">
                    <PrimaryButton
                        type="button"
                        @click="nextStep"
                        class="w-full justify-center"
                    >
                        Lanjut
                    </PrimaryButton>
                </div>
            </template>

            <!-- Step 2: Company Info + Skills -->
            <template v-if="step === 2">
                <div>
                    <InputLabel for="company_name" value="Nama Perusahaan" />
                    <TextInput
                        id="company_name"
                        type="text"
                        class="mt-1 block w-full"
                        v-model="form.company_name"
                        required
                        autofocus
                    />
                    <InputError
                        class="mt-2"
                        :message="form.errors.company_name"
                    />
                </div>

                <div>
                    <InputLabel for="company_type" value="Tipe Perusahaan" />
                    <select
                        id="company_type"
                        v-model="form.company_type"
                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                        required
                    >
                        <option value="">Pilih tipe perusahaan</option>
                        <option
                            v-for="type in companyTypes"
                            :key="type.value"
                            :value="type.value"
                        >
                            {{ type.label }}
                        </option>
                    </select>
                    <InputError
                        class="mt-2"
                        :message="form.errors.company_type"
                    />
                </div>

                <div>
                    <InputLabel
                        for="company_website"
                        value="Website (opsional)"
                    />
                    <TextInput
                        id="company_website"
                        type="url"
                        class="mt-1 block w-full"
                        v-model="form.company_website"
                        placeholder="https://"
                    />
                    <InputError
                        class="mt-2"
                        :message="form.errors.company_website"
                    />
                </div>

                <div>
                    <InputLabel
                        for="company_about"
                        value="Tentang Perusahaan (opsional)"
                    />
                    <textarea
                        id="company_about"
                        v-model="form.company_about"
                        rows="3"
                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                        placeholder="Deskripsikan bisnis perusahaan Anda..."
                    ></textarea>
                    <InputError
                        class="mt-2"
                        :message="form.errors.company_about"
                    />
                </div>

                <!-- Skills Picker (Collapsible) -->
                <div class="border border-gray-200 rounded-lg overflow-hidden">
                    <button
                        type="button"
                        @click="showSkillPicker = !showSkillPicker"
                        class="w-full flex items-center justify-between px-4 py-3 bg-gray-50 hover:bg-gray-100 transition-colors"
                    >
                        <div class="flex items-center gap-2">
                            <span class="text-sm font-medium text-gray-700"
                                >Keahlian yang Dibutuhkan</span
                            >
                            <span class="text-xs text-gray-500"
                                >(Opsional)</span
                            >
                            <span
                                v-if="form.skill_ids.length > 0"
                                class="inline-flex items-center rounded-full bg-green-100 px-2 py-0.5 text-xs font-medium text-green-800"
                            >
                                {{ form.skill_ids.length }} dipilih
                            </span>
                        </div>
                        <svg
                            :class="[
                                showSkillPicker ? 'rotate-180' : '',
                                'h-5 w-5 text-gray-400 transition-transform',
                            ]"
                            fill="none"
                            viewBox="0 0 24 24"
                            stroke-width="1.5"
                            stroke="currentColor"
                        >
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                d="M19.5 8.25l-7.5 7.5-7.5-7.5"
                            />
                        </svg>
                    </button>

                    <div
                        v-show="showSkillPicker"
                        class="p-4 border-t border-gray-200"
                    >
                        <p class="text-xs text-gray-500 mb-3">
                            Pilih keahlian yang dibutuhkan untuk membantu
                            mencarikan expert yang tepat.
                        </p>

                        <div class="max-h-48 overflow-y-auto">
                            <div
                                v-for="category in categories"
                                :key="category.id"
                                class="mb-4 last:mb-0"
                            >
                                <h4
                                    class="text-sm font-semibold text-gray-700 mb-2"
                                >
                                    {{ category.name }}
                                </h4>
                                <div
                                    v-for="subCategory in category.sub_categories"
                                    :key="subCategory.id"
                                    class="ml-2 mb-2"
                                >
                                    <h5
                                        class="text-xs font-medium text-gray-500 mb-1"
                                    >
                                        {{ subCategory.name }}
                                    </h5>
                                    <div class="flex flex-wrap gap-1.5 ml-2">
                                        <button
                                            v-for="skill in subCategory.skills"
                                            :key="skill.id"
                                            type="button"
                                            @click="toggleSkill(skill.id)"
                                            :class="[
                                                isSkillSelected(skill.id)
                                                    ? 'bg-green-600 text-white border-green-600'
                                                    : 'bg-white text-gray-700 border-gray-300 hover:border-green-400',
                                                'rounded-full border px-2.5 py-0.5 text-xs transition-colors',
                                            ]"
                                        >
                                            {{ skill.name }}
                                        </button>
                                    </div>
                                </div>
                            </div>
                            <p
                                v-if="categories.length === 0"
                                class="text-sm text-gray-500 text-center py-4"
                            >
                                Belum ada kategori keahlian
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Terms & Conditions -->
                <div class="flex items-start">
                    <div class="flex items-center h-5">
                        <input
                            id="terms"
                            type="checkbox"
                            v-model="form.terms"
                            class="h-4 w-4 rounded border-gray-300 text-indigo-600 focus:ring-indigo-500"
                            required
                        />
                    </div>
                    <div class="ml-3 text-sm">
                        <label for="terms" class="text-gray-600">
                            Saya menyetujui
                            <a
                                href="/terms"
                                target="_blank"
                                class="text-indigo-600 hover:text-indigo-500 underline"
                            >
                                Syarat & Ketentuan
                            </a>
                            dan
                            <a
                                href="/privacy"
                                target="_blank"
                                class="text-indigo-600 hover:text-indigo-500 underline"
                            >
                                Kebijakan Privasi
                            </a>
                        </label>
                        <InputError class="mt-1" :message="form.errors.terms" />
                    </div>
                </div>

                <div class="flex gap-3 pt-4">
                    <button
                        type="button"
                        @click="prevStep"
                        class="flex-1 rounded-md border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50"
                    >
                        Kembali
                    </button>
                    <PrimaryButton
                        :class="{ 'opacity-25': form.processing }"
                        :disabled="form.processing"
                        class="flex-1 justify-center"
                    >
                        Daftar
                    </PrimaryButton>
                </div>
            </template>
        </form>

        <div class="mt-6 text-center">
            <Link
                :href="route('login')"
                class="text-sm text-gray-600 underline hover:text-gray-900"
            >
                Sudah punya akun? Login
            </Link>
        </div>
    </GuestLayout>
</template>
