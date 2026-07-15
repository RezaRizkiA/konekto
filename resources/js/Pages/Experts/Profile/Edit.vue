<script setup lang="ts">
import { ref, computed } from 'vue';
import { Head, useForm, usePage, router } from '@inertiajs/vue3';
import DashboardShell from '@/Components/Dashboard/DashboardShell.vue';
import AuthField from '@/Components/Auth/AuthField.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import InputError from '@/Components/InputError.vue';
import { useLogout } from '@/composables/auth/useLogout';
import { useExpertDashboardNav } from '@/Pages/Experts/useExpertDashboardNav';
import { 
  User as UserIcon, 
  Mail,
  Phone,
  Upload, 
  Trash2, 
  CheckCircle2, 
  Sparkles,
  Calendar
} from 'lucide-vue-next';
import type { PageProps } from '@/types';
import type { ProfileUserProps } from '@/types/profile';

const props = defineProps<{
    mustVerifyEmail?: boolean;
    status?: string;
}>();

const page = usePage<PageProps<{ user?: ProfileUserProps }>>();
const authUser = computed(() => page.props.auth.user);
const userProps = computed<ProfileUserProps | undefined>(() => page.props.user ?? (page.props.auth.user as any));

const { logout } = useLogout();
const { navGroups, navItems, primaryAction } = useExpertDashboardNav();

// Basic User Profile Form
const userForm = useForm({
    _method: 'POST',
    name: userProps.value?.name ?? '',
    email: userProps.value?.email ?? '',
    phone: userProps.value?.phone ?? '',
    avatar: null as File | null,
});

const fileInput = ref<HTMLInputElement | null>(null);
const previewUrl = ref<string | null>(null);

const displayAvatarUrl = computed(() => {
    if (previewUrl.value) return previewUrl.value;
    return userProps.value?.avatar_url ?? null;
});

const triggerFileInput = () => {
    fileInput.value?.click();
};

const handleFileChange = (event: Event) => {
    const target = event.target as HTMLInputElement;
    if (target.files && target.files[0]) {
        const file = target.files[0];
        userForm.avatar = file;
        previewUrl.value = URL.createObjectURL(file);
    }
};

const removeSelectedFile = () => {
    userForm.avatar = null;
    previewUrl.value = null;
    if (fileInput.value) fileInput.value.value = '';
};

const submitUserProfile = () => {
    userForm.post(route('expert.profile.update'), {
        preserveScroll: true,
        onSuccess: () => {
            previewUrl.value = null;
            userForm.avatar = null;
        },
    });
};

const disconnectCalendar = () => {
    if (confirm('Apakah Anda yakin ingin memutuskan koneksi Google Calendar? Sinkronisasi jadwal otomatis akan terhenti.')) {
        router.delete(route('expert.google-calendar.disconnect'), {
            preserveScroll: true,
        });
    }
};
</script>

<template>
    <Head title="Informasi Akun Expert" />

    <DashboardShell
        v-if="authUser"
        brand-name="Konekto"
        portal-label="Expert Portal"
        :brand-href="route('expert.dashboard')"
        :nav-groups="navGroups"
        :primary-action="primaryAction"
        :user="authUser"
        @logout="logout"
    >
        <div class="p-4 md:p-6 xl:p-8 space-y-8 max-w-4xl mx-auto">
            <!-- Page Header -->
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-on-surface">
                    Informasi Akun
                </h1>
                <p class="mt-1 text-sm text-on-surface-variant">
                    Kelola foto profil, nama lengkap, dan informasi kontak utama Anda.
                </p>
            </div>

            <!-- Basic User Profile Form Card -->
            <div class="rounded-xl border border-outline-variant bg-surface-container-lowest shadow-modern-sm overflow-hidden">
                <div class="p-6 border-b border-outline-variant bg-surface-container-low/30">
                    <h2 class="text-lg font-bold text-on-surface flex items-center gap-2">
                        <UserIcon class="w-5 h-5 text-primary" />
                        Detail Akun
                    </h2>
                    <p class="mt-0.5 text-sm text-on-surface-variant">
                        Kelola data dasar akun Konekto Anda.
                    </p>
                </div>

                <form @submit.prevent="submitUserProfile">
                    <div class="p-6 space-y-6">
                        <!-- Profile Picture Row -->
                        <div class="flex flex-col sm:flex-row sm:items-center gap-6 pb-6 border-b border-outline-variant/60">
                            <div class="relative w-20 h-20 rounded-full overflow-hidden border-2 border-outline-variant bg-surface-container flex-shrink-0 shadow-sm">
                                <img
                                    v-if="displayAvatarUrl"
                                    :src="displayAvatarUrl"
                                    alt="Foto Profil"
                                    class="w-full h-full object-cover"
                                />
                                <div v-else class="w-full h-full flex items-center justify-center bg-primary text-on-primary font-bold text-2xl">
                                    {{ userProps?.name?.charAt(0).toUpperCase() ?? 'E' }}
                                </div>
                            </div>

                            <div class="space-y-2">
                                <label class="block text-sm font-semibold text-on-surface">Foto Profil</label>
                                <input
                                    ref="fileInput"
                                    type="file"
                                    accept="image/jpeg,image/png,image/webp"
                                    class="hidden"
                                    @change="handleFileChange"
                                />
                                <div class="flex flex-wrap items-center gap-3">
                                    <SecondaryButton type="button" @click="triggerFileInput" class="!py-2 !px-3.5 text-xs">
                                        <Upload class="w-3.5 h-3.5 mr-1.5 text-on-surface-variant" />
                                        Unggah Foto Baru
                                    </SecondaryButton>
                                    <button
                                        v-if="previewUrl"
                                        type="button"
                                        @click="removeSelectedFile"
                                        class="text-xs font-semibold text-error hover:underline flex items-center gap-1"
                                    >
                                        <Trash2 class="w-3.5 h-3.5" /> Batalkan
                                    </button>
                                </div>
                                <p class="text-xs text-on-surface-variant">JPG, PNG, atau WEBP. Maksimal 2 MB.</p>
                                <InputError :message="userForm.errors.avatar" class="mt-1" />
                            </div>
                        </div>

                        <!-- Basic Inputs -->
                        <div class="space-y-5">
                            <AuthField
                                id="name"
                                label="Nama Lengkap"
                                v-model="userForm.name"
                                placeholder="Masukkan nama lengkap Anda"
                                autocomplete="name"
                                required
                                :error="userForm.errors.name"
                            >
                                <template #icon>
                                    <UserIcon class="w-5 h-5" />
                                </template>
                            </AuthField>

                            <AuthField
                                id="email"
                                label="Alamat Email"
                                type="email"
                                v-model="userForm.email"
                                placeholder="nama@email.com"
                                autocomplete="username"
                                required
                                :error="userForm.errors.email"
                            >
                                <template #icon>
                                    <Mail class="w-5 h-5" />
                                </template>
                                <template #suffix>
                                    <span class="text-[11px] font-bold uppercase tracking-wider px-2 py-1 rounded bg-primary-container text-on-primary-container">
                                        Utama
                                    </span>
                                </template>
                            </AuthField>

                            <AuthField
                                id="phone"
                                label="Nomor Telepon / WhatsApp"
                                type="tel"
                                v-model="userForm.phone"
                                placeholder="081234567890"
                                autocomplete="tel"
                                :error="userForm.errors.phone"
                            >
                                <template #icon>
                                    <Phone class="w-5 h-5" />
                                </template>
                            </AuthField>
                        </div>
                    </div>

                    <div class="px-6 py-4 bg-surface-container-low/50 border-t border-outline-variant flex items-center justify-between">
                        <Transition
                            enter-active-class="transition ease-in-out duration-300"
                            enter-from-class="opacity-0 -translate-x-2"
                            leave-active-class="transition ease-in-out duration-200"
                            leave-to-class="opacity-0"
                        >
                            <p v-if="userForm.recentlySuccessful" class="text-sm font-semibold text-emerald-600 flex items-center gap-1.5">
                                <CheckCircle2 class="w-4 h-4" /> Informasi akun berhasil diperbarui.
                            </p>
                            <span v-else class="text-xs text-on-surface-variant">Pastikan data akun Anda sudah sesuai.</span>
                        </Transition>

                        <PrimaryButton :disabled="userForm.processing" class="!px-6 !py-2.5 font-bold shadow-modern-sm">
                            <span v-if="userForm.processing">Menyimpan...</span>
                            <span v-else class="flex items-center gap-2">
                                <Sparkles class="w-4 h-4" /> Update Informasi Akun
                            </span>
                        </PrimaryButton>
                    </div>
                </form>
            </div>

            <!-- Third-Party Integration Card -->
            <div class="rounded-xl border border-outline-variant bg-surface-container-lowest shadow-modern-sm overflow-hidden">
                <div class="p-6 border-b border-outline-variant bg-surface-container-low/30">
                    <h2 class="text-lg font-bold text-on-surface flex items-center gap-2">
                        <Calendar class="w-5 h-5 text-primary" />
                        Integrasi Pihak Ketiga
                    </h2>
                    <p class="mt-0.5 text-sm text-on-surface-variant">
                        Hubungkan akun Konekto Anda dengan layanan luar untuk meningkatkan fungsionalitas.
                    </p>
                </div>

                <div class="p-6 space-y-6">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 p-4 rounded-xl border border-outline-variant bg-surface-container-low/30">
                        <div class="space-y-1">
                            <div class="flex items-center gap-2">
                                <span class="font-bold text-on-surface text-sm">Google Calendar</span>
                                <span 
                                    v-if="authUser?.calendar_connected"
                                    class="inline-flex items-center gap-1 rounded bg-success/15 px-2 py-0.5 text-[10px] font-bold text-success"
                                >
                                    Terhubung
                                </span>
                                <span 
                                    v-else
                                    class="inline-flex items-center gap-1 rounded bg-surface-container-high px-2 py-0.5 text-[10px] font-bold text-on-surface-variant"
                                >
                                    Belum Terhubung
                                </span>
                            </div>
                            <p class="text-xs text-on-surface-variant max-w-xl">
                                Hubungkan Google Calendar Anda untuk menyelaraskan jadwal konsultasi di Konekto secara otomatis dan memblokir slot waktu yang sudah terisi di kalender pribadi Anda.
                            </p>
                        </div>

                        <div class="shrink-0">
                            <a
                                v-if="!authUser?.calendar_connected"
                                :href="route('expert.google-calendar.connect')"
                                class="inline-flex h-10 items-center justify-center rounded-lg bg-primary px-4 text-xs font-semibold text-on-primary shadow-modern-sm hover:bg-primary/95 transition-all"
                            >
                                Hubungkan Kalender
                            </a>
                            <button
                                v-else
                                type="button"
                                @click="disconnectCalendar"
                                class="inline-flex h-10 items-center justify-center rounded-lg border border-error/30 bg-surface-container-lowest px-4 text-xs font-semibold text-error hover:bg-error/5 transition-all"
                            >
                                Putuskan Koneksi
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </DashboardShell>
</template>
