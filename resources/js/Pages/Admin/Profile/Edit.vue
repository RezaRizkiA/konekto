<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import UpdateAvatarForm from '@/Pages/Profile/Partials/UpdateAvatarForm.vue';
import UpdateProfileInformationForm from '@/Pages/Profile/Partials/UpdateProfileInformationForm.vue';
import UpdatePasswordForm from '@/Pages/Profile/Partials/UpdatePasswordForm.vue';

defineProps<{
    mustVerifyEmail?: boolean;
    status?: string;
}>();
</script>

<template>
    <Head title="Pengelolaan Profil Admin" />

    <AdminLayout>
        <template #header>
            <h1 class="text-2xl font-bold tracking-tight text-gray-900">
                Pengelolaan Profil Admin
            </h1>
            <p class="mt-1 text-sm text-gray-500">
                Kelola data akun administrator, foto profil, dan kata sandi Anda.
            </p>
        </template>

        <div class="space-y-8 max-w-7xl">
            <!-- Avatar Section -->
            <div class="bg-white p-6 shadow sm:rounded-lg sm:p-8">
                <UpdateAvatarForm />
            </div>

            <!-- Basic Information Section -->
            <div class="bg-white p-6 shadow sm:rounded-lg sm:p-8">
                <UpdateProfileInformationForm
                    :must-verify-email="mustVerifyEmail"
                    :status="status"
                />
            </div>

            <!-- Security Section -->
            <div class="bg-white p-6 shadow sm:rounded-lg sm:p-8">
                <UpdatePasswordForm class="max-w-2xl" />
            </div>
        </div>
    </AdminLayout>
</template>
