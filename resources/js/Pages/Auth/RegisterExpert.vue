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

const form = useForm({
    // User fields (Step 1)
    name: "",
    email: "",
    password: "",
    password_confirmation: "",
    // Expert fields (Step 2)
    phone: "",
    bio: "",
    hourly_rate: "",
    years_of_experience: "",
    education: "",
    skill_ids: [] as number[],
    terms: false,
    // Honeypot field - should remain empty
    website: "",
});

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
    form.post(route("register.expert"), {
        onFinish: () => {
            form.reset("password", "password_confirmation");
        },
    });
};

const formatCurrency = (value: string) => {
    return new Intl.NumberFormat("id-ID").format(Number(value) || 0);
};
</script>

<template>
    <GuestLayout>
        <Head title="Daftar Expert" />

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

        <h2 class="text-xl font-bold text-gray-900 mb-2">
            Daftar sebagai Expert
        </h2>

        <!-- Step indicator -->
        <div class="mb-6 flex items-center gap-2">
            <div
                :class="[
                    step >= 1 ? 'bg-purple-600' : 'bg-gray-200',
                    'h-2 flex-1 rounded-full transition-colors',
                ]"
            ></div>
            <div
                :class="[
                    step >= 2 ? 'bg-purple-600' : 'bg-gray-200',
                    'h-2 flex-1 rounded-full transition-colors',
                ]"
            ></div>
        </div>
        <p class="text-sm text-gray-500 mb-6">
            Langkah {{ step }} dari 2:
            {{ step === 1 ? "Data Diri" : "Profil Expert" }}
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

            <!-- Step 2: Expert Profile -->
            <template v-if="step === 2">
                <div>
                    <InputLabel for="bio" value="Bio / Tentang Anda" />
                    <textarea
                        id="bio"
                        v-model="form.bio"
                        rows="3"
                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                        required
                        placeholder="Ceritakan pengalaman dan keahlian Anda..."
                    ></textarea>
                    <InputError class="mt-2" :message="form.errors.bio" />
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <InputLabel
                            for="hourly_rate"
                            value="Tarif per Jam (IDR)"
                        />
                        <TextInput
                            id="hourly_rate"
                            type="number"
                            class="mt-1 block w-full"
                            v-model="form.hourly_rate"
                            required
                            min="0"
                        />
                        <p class="mt-1 text-xs text-gray-500">
                            Rp {{ formatCurrency(form.hourly_rate) }}
                        </p>
                        <InputError
                            class="mt-2"
                            :message="form.errors.hourly_rate"
                        />
                    </div>

                    <div>
                        <InputLabel
                            for="years_of_experience"
                            value="Pengalaman (tahun)"
                        />
                        <TextInput
                            id="years_of_experience"
                            type="number"
                            class="mt-1 block w-full"
                            v-model="form.years_of_experience"
                            required
                            min="0"
                            max="50"
                        />
                        <InputError
                            class="mt-2"
                            :message="form.errors.years_of_experience"
                        />
                    </div>
                </div>

                <div>
                    <InputLabel for="phone" value="No. Telepon (opsional)" />
                    <TextInput
                        id="phone"
                        type="tel"
                        class="mt-1 block w-full"
                        v-model="form.phone"
                        placeholder="08xxxxxxxxxx"
                    />
                    <InputError class="mt-2" :message="form.errors.phone" />
                </div>

                <div>
                    <InputLabel for="education" value="Pendidikan (opsional)" />
                    <TextInput
                        id="education"
                        type="text"
                        class="mt-1 block w-full"
                        v-model="form.education"
                        placeholder="S1 Teknik Informatika, ITB"
                    />
                    <InputError class="mt-2" :message="form.errors.education" />
                </div>

                <div>
                    <InputLabel value="Keahlian (pilih minimal 1)" />
                    <InputError class="mt-2" :message="form.errors.skill_ids" />

                    <div
                        class="mt-2 max-h-48 overflow-y-auto rounded-md border border-gray-300 p-3"
                    >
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
                                                ? 'bg-purple-600 text-white border-purple-600'
                                                : 'bg-white text-gray-700 border-gray-300 hover:border-purple-400',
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
                    <p class="mt-1 text-xs text-gray-500">
                        {{ form.skill_ids.length }} keahlian dipilih
                    </p>
                </div>

                <!-- Terms & Conditions -->
                <div class="flex items-start">
                    <div class="flex items-center h-5">
                        <input
                            id="terms"
                            type="checkbox"
                            v-model="form.terms"
                            class="h-4 w-4 rounded border-gray-300 text-purple-600 focus:ring-purple-500"
                            required
                        />
                    </div>
                    <div class="ml-3 text-sm">
                        <label for="terms" class="text-gray-600">
                            Saya menyetujui
                            <a
                                href="/terms"
                                target="_blank"
                                class="text-purple-600 hover:text-purple-500 underline"
                            >
                                Syarat & Ketentuan
                            </a>
                            dan
                            <a
                                href="/privacy"
                                target="_blank"
                                class="text-purple-600 hover:text-purple-500 underline"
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
