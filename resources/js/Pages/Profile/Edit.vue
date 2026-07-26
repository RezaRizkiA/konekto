<script setup lang="ts">
import AppLayout from '@/Layouts/AppLayout.vue';
import DeleteUserForm from './Partials/DeleteUserForm.vue';
import UpdatePasswordForm from './Partials/UpdatePasswordForm.vue';
import UpdateProfileInformationForm from './Partials/UpdateProfileInformationForm.vue';
import UpdateAvatarForm from './Partials/UpdateAvatarForm.vue';
import { Head } from '@inertiajs/vue3';

defineOptions({ layout: AppLayout });

defineProps<{
    mustVerifyEmail?: boolean;
    status?: string;
}>();
</script>

<template>
    <Head title="Pengaturan Profil" />

    <header class="bg-canvas dark:bg-surface-dark border-b border-hairline">
        <div class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
            <h1 class="text-2xl font-bold tracking-tight text-ink dark:text-canvas">
                Pengaturan Akun & Profil
            </h1>
            <p class="mt-1 text-sm text-muted">
                Kelola informasi pribadi, foto profil, dan kata sandi akun Anda.
            </p>
        </div>
    </header>

    <div class="py-10 bg-surface dark:bg-surface-dim min-h-[calc(100vh-12rem)]">
        <div class="mx-auto max-w-7xl space-y-8 px-4 sm:px-6 lg:px-8">
            <!-- Avatar Section -->
            <div class="bg-canvas dark:bg-surface-dark p-6 shadow-sm ring-1 ring-outline-variant sm:rounded-xl sm:p-8">
                <UpdateAvatarForm />
            </div>

            <!-- Basic Information Section -->
            <div class="bg-canvas dark:bg-surface-dark p-6 shadow-sm ring-1 ring-outline-variant sm:rounded-xl sm:p-8">
                <UpdateProfileInformationForm
                    :must-verify-email="mustVerifyEmail"
                    :status="status"
                />
            </div>

            <!-- Security Section -->
            <div class="bg-canvas dark:bg-surface-dark p-6 shadow-sm ring-1 ring-outline-variant sm:rounded-xl sm:p-8">
                <UpdatePasswordForm class="max-w-2xl" />
            </div>

            <!-- Danger Zone Section -->
            <div class="bg-canvas dark:bg-surface-dark p-6 shadow-sm ring-1 ring-outline-variant sm:rounded-xl sm:p-8 border-l-4 border-red-500">
                <DeleteUserForm class="max-w-2xl" />
            </div>
        </div>
    </div>
</template>
