<script setup lang="ts">
import GuestLayout from "@/Layouts/GuestLayout.vue";
import InputError from "@/Components/InputError.vue";
import InputLabel from "@/Components/InputLabel.vue";
import PrimaryButton from "@/Components/PrimaryButton.vue";
import TextInput from "@/Components/TextInput.vue";
import { Head, Link, useForm } from "@inertiajs/vue3";
import { ref } from "vue";

const step = ref(1);

const form = useForm({
    // User fields
    name: "",
    username: "",
    email: "",
    phone: "",
    password: "",
    password_confirmation: "",
    // Company fields
    company_name: "",
    company_type: "",
    company_website: "",
    company_about: "",
});

const companyTypes = [
    { value: "pt", label: "Perseroan Terbatas (PT)" },
    { value: "cv", label: "Commanditaire Vennootschap (CV)" },
    { value: "umk", label: "Usaha Mikro Kecil (UMK)" },
    { value: "government", label: "Instansi Pemerintah" },
];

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
                    <InputLabel for="username" value="Username" />
                    <TextInput
                        id="username"
                        type="text"
                        class="mt-1 block w-full"
                        v-model="form.username"
                        required
                    />
                    <InputError class="mt-2" :message="form.errors.username" />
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
                    <InputLabel for="phone" value="No. Telepon" />
                    <TextInput
                        id="phone"
                        type="tel"
                        class="mt-1 block w-full"
                        v-model="form.phone"
                    />
                    <InputError class="mt-2" :message="form.errors.phone" />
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

            <!-- Step 2: Company Info -->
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
