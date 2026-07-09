<script setup lang="ts">
import { ref, computed } from 'vue';
import { Head, useForm, usePage } from '@inertiajs/vue3';
import DashboardShell from '@/Components/Dashboard/DashboardShell.vue';
import AuthField from '@/Components/Auth/AuthField.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import InputError from '@/Components/InputError.vue';
import { useLogout } from '@/composables/auth/useLogout';
import { useUserDashboardNav } from '@/Pages/User/useUserDashboardNav';
import { 
  User as UserIcon, 
  Mail,
  Phone,
  Upload, 
  Trash2, 
  CheckCircle2, 
  Sparkles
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
const { navGroups, primaryAction } = useUserDashboardNav();

// Cal.com style Unified Profile Form
const form = useForm({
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
        form.avatar = file;
        previewUrl.value = URL.createObjectURL(file);
    }
};

const removeSelectedFile = () => {
    form.avatar = null;
    previewUrl.value = null;
    if (fileInput.value) fileInput.value.value = '';
};

const submitProfile = () => {
    form.post(route('user.profile.update'), {
        preserveScroll: true,
        onSuccess: () => {
            previewUrl.value = null;
            form.avatar = null;
        },
    });
};
</script>

<template>
    <Head title="Pengaturan Profil" />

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
                    Pengaturan Profil
                </h1>
                <p class="mt-1 text-sm text-on-surface-variant">
                    Kelola identitas akun Konekto Anda dan informasi kontak.
                </p>
            </div>

            <!-- 1. Cal.com Style Unified Profile Form Card -->
            <div class="rounded-xl border border-outline-variant bg-surface-container-lowest shadow-modern-sm overflow-hidden">
                <!-- Card Header -->
                <div class="p-6 border-b border-outline-variant bg-surface-container-low/30">
                    <h2 class="text-lg font-bold text-on-surface flex items-center gap-2">
                        <UserIcon class="w-5 h-5 text-primary" />
                        Informasi Profil
                    </h2>
                    <p class="mt-0.5 text-sm text-on-surface-variant">
                        Kelola data personal dan informasi kontak Anda.
                    </p>
                </div>

                <!-- Form Content -->
                <form @submit.prevent="submitProfile">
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
                                    {{ userProps?.name?.charAt(0).toUpperCase() ?? 'U' }}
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
                                <InputError :message="form.errors.avatar" class="mt-1" />
                            </div>
                        </div>

                        <!-- Premium Styled Inputs using AuthField -->
                        <div class="space-y-5">
                            <AuthField
                                id="name"
                                label="Nama Lengkap"
                                v-model="form.name"
                                placeholder="Masukkan nama lengkap Anda"
                                autocomplete="name"
                                required
                                :error="form.errors.name"
                            >
                                <template #icon>
                                    <UserIcon class="w-5 h-5" />
                                </template>
                            </AuthField>

                            <AuthField
                                id="email"
                                label="Alamat Email"
                                type="email"
                                v-model="form.email"
                                placeholder="nama@email.com"
                                autocomplete="username"
                                required
                                :error="form.errors.email"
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
                                v-model="form.phone"
                                placeholder="081234567890"
                                autocomplete="tel"
                                :error="form.errors.phone"
                            >
                                <template #icon>
                                    <Phone class="w-5 h-5" />
                                </template>
                            </AuthField>
                        </div>
                    </div>

                    <!-- Cal.com Style Card Footer with 1 Unified Update CTA -->
                    <div class="px-6 py-4 bg-surface-container-low/50 border-t border-outline-variant flex items-center justify-between">
                        <Transition
                            enter-active-class="transition ease-in-out duration-300"
                            enter-from-class="opacity-0 -translate-x-2"
                            leave-active-class="transition ease-in-out duration-200"
                            leave-to-class="opacity-0"
                        >
                            <p v-if="form.recentlySuccessful" class="text-sm font-semibold text-emerald-600 flex items-center gap-1.5">
                                <CheckCircle2 class="w-4 h-4" /> Profil berhasil diperbarui.
                            </p>
                            <span v-else class="text-xs text-on-surface-variant">Pastikan data yang Anda masukkan sudah benar.</span>
                        </Transition>

                        <PrimaryButton :disabled="form.processing" class="!px-6 !py-2.5 font-bold shadow-modern-sm">
                            <span v-if="form.processing">Menyimpan...</span>
                            <span v-else class="flex items-center gap-2">
                                <Sparkles class="w-4 h-4" /> Update Profil
                            </span>
                        </PrimaryButton>
                    </div>
                </form>
            </div>
        </div>
    </DashboardShell>
</template>
