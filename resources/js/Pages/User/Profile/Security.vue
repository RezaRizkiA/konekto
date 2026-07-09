<script setup lang="ts">
import { ref, computed, watch, onUnmounted } from 'vue';
import { Head, useForm, usePage } from '@inertiajs/vue3';
import DashboardShell from '@/Components/Dashboard/DashboardShell.vue';
import AuthField from '@/Components/Auth/AuthField.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import DangerButton from '@/Components/DangerButton.vue';
import UpdatePasswordForm from '@/Pages/Profile/Partials/UpdatePasswordForm.vue';
import { useLogout } from '@/composables/auth/useLogout';
import { useUserDashboardNav } from '@/Pages/User/useUserDashboardNav';
import { 
  Lock, 
  Trash2, 
  X,
  ShieldAlert
} from 'lucide-vue-next';
import type { PageProps } from '@/types';

const page = usePage<PageProps>();
const authUser = computed(() => page.props.auth.user);

const { logout } = useLogout();
const { navGroups, primaryAction } = useUserDashboardNav();

// Account Deletion Modal State with Teleport & Transition
const confirmingUserDeletion = ref(false);
const deletePasswordInput = ref<any>(null);
const deleteForm = useForm({
    password: '',
});

const handleKeyDown = (e: KeyboardEvent) => {
    if (e.key === 'Escape' && confirmingUserDeletion.value && !deleteForm.processing) {
        closeModal();
    }
};

watch(confirmingUserDeletion, (isOpen) => {
    if (isOpen) {
        document.body.style.overflow = 'hidden';
        window.addEventListener('keydown', handleKeyDown);
        // Auto-focus the password field
        setTimeout(() => {
            if (deletePasswordInput.value) {
                // Focus either the wrapper focus method or the inner input
                if (typeof deletePasswordInput.value.focus === 'function') {
                    deletePasswordInput.value.focus();
                } else if (deletePasswordInput.value.$el) {
                    const input = deletePasswordInput.value.$el.querySelector('input');
                    input?.focus();
                }
            }
        }, 150);
    } else {
        document.body.style.overflow = 'unset';
        window.removeEventListener('keydown', handleKeyDown);
    }
});

onUnmounted(() => {
    document.body.style.overflow = 'unset';
    window.removeEventListener('keydown', handleKeyDown);
});

const confirmUserDeletion = () => {
    confirmingUserDeletion.value = true;
};

const deleteUser = () => {
    if (!deleteForm.password || deleteForm.processing) return;
    deleteForm.delete(route('user.profile.destroy'), {
        preserveScroll: true,
        onSuccess: () => closeModal(),
        onError: () => {
            setTimeout(() => {
                if (typeof deletePasswordInput.value?.focus === 'function') {
                    deletePasswordInput.value.focus();
                } else if (deletePasswordInput.value?.$el) {
                    const input = deletePasswordInput.value.$el.querySelector('input');
                    input?.focus();
                }
            }, 100);
        },
        onFinish: () => deleteForm.reset(),
    });
};

const closeModal = () => {
    if (deleteForm.processing) return;
    confirmingUserDeletion.value = false;
    deleteForm.reset();
};
</script>

<template>
    <Head title="Keamanan Akun" />

    <DashboardShell
        v-if="authUser"
        brand-name="Konekto"
        portal-label="User Portal"
        :brand-href="route('user.dashboard')"
        :nav-groups="navGroups"
        :primary-action="primaryAction"
        :user="authUser"
        @logout="logout"
    >
        <div class="p-4 md:p-6 xl:p-8 space-y-8 max-w-4xl mx-auto">
            <!-- Page Header -->
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-on-surface">
                    Keamanan Akun
                </h1>
                <p class="mt-1 text-sm text-on-surface-variant">
                    Kelola kata sandi Anda dan hapus akun Konekto Anda jika diperlukan.
                </p>
            </div>

            <!-- 1. Security Section (Password) -->
            <UpdatePasswordForm />

            <!-- 2. Danger Zone Section (Cal.com Exact Design) -->
            <div class="rounded-xl border border-outline-variant bg-surface-container-lowest shadow-modern-sm overflow-hidden">
                <div class="p-6">
                    <h3 class="text-base font-bold text-error flex items-center gap-2">
                        <ShieldAlert class="w-5 h-5 text-error" />
                        Danger zone
                    </h3>
                    <p class="mt-1 text-sm text-on-surface-variant">
                        Hati-hati. Penghapusan akun tidak dapat dibatalkan.
                    </p>
                </div>
                <div class="px-6 py-4 bg-surface-container-low/50 border-t border-outline-variant flex items-center justify-end">
                    <DangerButton @click="confirmUserDeletion" class="!px-4 !py-2 font-semibold">
                        <Trash2 class="w-4 h-4 mr-2" /> Hapus akun
                    </DangerButton>
                </div>
            </div>
        </div>

        <!-- Account Deletion Confirmation Dialog (Custom Teleport & Transition) -->
        <Teleport to="body">
            <Transition
                enter-active-class="transition duration-300 ease-out"
                enter-from-class="opacity-0"
                enter-to-class="opacity-100"
                leave-active-class="transition duration-200 ease-in"
                leave-from-class="opacity-100"
                leave-to-class="opacity-0"
            >
                <div
                    v-if="confirmingUserDeletion"
                    class="fixed inset-0 z-100 flex items-center justify-center p-4"
                >
                    <!-- Backdrop -->
                    <div
                        class="absolute inset-0 bg-on-surface/45 backdrop-blur-sm transition-opacity"
                        @click="closeModal"
                    ></div>

                    <!-- Dialog Container -->
                    <div class="relative w-full max-w-lg transform overflow-hidden rounded-2xl border border-outline-variant bg-surface-container-lowest shadow-modern-lg transition-all">
                        <!-- Content Header -->
                        <div class="flex items-center justify-between border-b border-outline-variant px-6 py-4 bg-surface-container-low/30">
                            <h2 class="text-lg font-bold text-on-surface">
                                Hapus Akun Saya
                            </h2>
                            <button
                                type="button"
                                :disabled="deleteForm.processing"
                                @click="closeModal"
                                class="text-on-surface-variant hover:text-on-surface transition-colors p-1 rounded-lg hover:bg-surface-container disabled:opacity-50 disabled:cursor-not-allowed"
                            >
                                <X class="w-5 h-5" />
                            </button>
                        </div>

                        <!-- Body Content -->
                        <div class="p-6 space-y-5">
                            <p class="text-sm text-on-surface-variant leading-relaxed">
                                Apakah Anda yakin ingin menghapus akun Konekto Anda? Siapapun yang memiliki tautan akun Anda tidak akan dapat lagi melakukan pemesanan dan seluruh pengaturan yang disimpan akan hilang.
                            </p>

                            <form @submit.prevent="deleteUser" class="space-y-4">
                                <AuthField
                                    id="delete_password"
                                    ref="deletePasswordInput"
                                    label="Password"
                                    type="password"
                                    v-model="deleteForm.password"
                                    placeholder="Masukkan kata sandi akun Anda"
                                    autocomplete="current-password"
                                    required
                                    :error="deleteForm.errors.password"
                                    @keyup.enter="deleteUser"
                                >
                                    <template #icon>
                                        <Lock class="w-5 h-5" />
                                    </template>
                                </AuthField>
                            </form>
                        </div>

                        <!-- Footer -->
                        <div class="px-6 py-4 bg-surface-container-low/60 border-t border-outline-variant flex items-center justify-end gap-3">
                            <SecondaryButton :disabled="deleteForm.processing" @click="closeModal" class="!px-4 !py-2 font-semibold">
                                Batal
                            </SecondaryButton>
                            <DangerButton :disabled="!deleteForm.password || deleteForm.processing" @click="deleteUser" class="!px-5 !py-2 font-semibold shadow-modern-sm flex items-center justify-center gap-2">
                                <span v-if="deleteForm.processing" class="flex items-center gap-2">
                                    <svg class="animate-spin h-4 w-4 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                    </svg>
                                    Menghapus Akun...
                                </span>
                                <span v-else>Hapus Akun Saya</span>
                            </DangerButton>
                        </div>
                    </div>
                </div>
            </Transition>
        </Teleport>
    </DashboardShell>
</template>
