<script setup lang="ts">
import GuestLayout from "@/Layouts/GuestLayout.vue";
import InputError from "@/Components/InputError.vue";
import InputLabel from "@/Components/InputLabel.vue";
import PrimaryButton from "@/Components/PrimaryButton.vue";
import TextInput from "@/Components/TextInput.vue";
import PasswordStrengthIndicator from "@/Components/PasswordStrengthIndicator.vue";
import { Head, Link, useForm } from "@inertiajs/vue3";

const form = useForm({
    name: "",
    email: "",
    password: "",
    password_confirmation: "",
    terms: false,
    // Honeypot field - should remain empty
    website: "",
});

const submit = () => {
    form.post(route("register.user"), {
        onFinish: () => {
            form.reset("password", "password_confirmation");
        },
    });
};
</script>

<template>
    <GuestLayout>
        <Head title="Daftar User" />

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

        <h2 class="text-xl font-bold text-gray-900 mb-6">
            Daftar sebagai User
        </h2>

        <form @submit.prevent="submit" class="space-y-4">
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

            <div class="flex items-center justify-between pt-4">
                <Link
                    :href="route('login')"
                    class="text-sm text-gray-600 underline hover:text-gray-900"
                >
                    Sudah punya akun?
                </Link>

                <PrimaryButton
                    :class="{ 'opacity-25': form.processing }"
                    :disabled="form.processing"
                >
                    Daftar
                </PrimaryButton>
            </div>
        </form>
    </GuestLayout>
</template>
