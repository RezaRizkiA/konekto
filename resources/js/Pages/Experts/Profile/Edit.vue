<script setup lang="ts">
import { ref, computed, watch, onUnmounted } from 'vue';
import { Head, useForm, usePage } from '@inertiajs/vue3';
import DashboardShell from '@/Components/Dashboard/DashboardShell.vue';
import AuthField from '@/Components/Auth/AuthField.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import DangerButton from '@/Components/DangerButton.vue';
import InputError from '@/Components/InputError.vue';
import UpdatePasswordForm from '@/Pages/Profile/Partials/UpdatePasswordForm.vue';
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
  Lock,
  X,
  Briefcase,
  Award,
  Linkedin,
  Globe,
  GraduationCap,

  Plus,
  BadgeCheck,
  Languages,
  Link as LinkIcon,
  Loader2,
  Check,
  XCircle
} from 'lucide-vue-next';
import type { PageProps } from '@/types';
import type { ProfileUserProps, ProfileExpertProps } from '@/types/profile';

const props = defineProps<{
    mustVerifyEmail?: boolean;
    status?: string;
}>();

const page = usePage<PageProps<{ user?: ProfileUserProps; expert?: ProfileExpertProps | null }>>();
const authUser = computed(() => page.props.auth.user);
const userProps = computed<ProfileUserProps | undefined>(() => page.props.user ?? (page.props.auth.user as any));
const expertProps = computed<ProfileExpertProps | null>(() => page.props.expert ?? null);

const { logout } = useLogout();
const { navItems, primaryAction } = useExpertDashboardNav();

// 1. Basic User Profile Form (Single CTA)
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

// 2. Expert Professional Profile Form (Single CTA)
const professionalForm = useForm({
    slug: expertProps.value?.slug ?? '',
    profession: expertProps.value?.profession ?? '',
    years_of_experience: expertProps.value?.years_of_experience ?? 0,
    linkedin_url: expertProps.value?.linkedin_url ?? '',
    portfolio_url: expertProps.value?.portfolio_url ?? '',
    bio: expertProps.value?.bio ?? '',
    education: expertProps.value?.education ?? '',
    certifications: Array.isArray(expertProps.value?.certifications) ? [...expertProps.value.certifications] : [],
    languages: Array.isArray(expertProps.value?.languages) ? [...expertProps.value.languages] : [],

});

// Real-time Slug Availability Check & Debounce
const slugStatus = ref<{
    checking: boolean;
    available: boolean | null;
    message: string | null;
    suggestions: string[];
}>({
    checking: false,
    available: null,
    message: null,
    suggestions: [],
});

let slugCheckTimer: ReturnType<typeof setTimeout> | null = null;

const onSlugInput = () => {
    // Sanitize input: lowercase letters, numbers, hyphens only
    professionalForm.slug = professionalForm.slug.toLowerCase().replace(/[^a-z0-9-]/g, '');

    if (slugCheckTimer) clearTimeout(slugCheckTimer);

    if (!professionalForm.slug || professionalForm.slug.length < 3) {
        slugStatus.value = {
            checking: false,
            available: null,
            message: professionalForm.slug.length > 0 ? 'Minimal 3 karakter' : null,
            suggestions: [],
        };
        return;
    }

    slugStatus.value.checking = true;

    slugCheckTimer = setTimeout(async () => {
        try {
            const response = await fetch(route('expert.profile.check-slug', { slug: professionalForm.slug }), {
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
            });
            const data = await response.json();
            slugStatus.value = {
                checking: false,
                available: data.available,
                message: data.message,
                suggestions: data.suggestions ?? [],
            };
        } catch (error) {
            slugStatus.value = {
                checking: false,
                available: null,
                message: null,
                suggestions: [],
            };
        }
    }, 500);
};

const applySlugSuggestion = (suggestion: string) => {
    professionalForm.slug = suggestion;
    onSlugInput();
};

// Tags management state
const newCertification = ref('');
const newLanguage = ref('');

const addCertification = () => {
    const trimmed = newCertification.value.trim();
    if (trimmed && !professionalForm.certifications.includes(trimmed)) {
        professionalForm.certifications.push(trimmed);
        newCertification.value = '';
    }
};

const removeCertification = (index: number) => {
    professionalForm.certifications.splice(index, 1);
};

const addLanguage = () => {
    const trimmed = newLanguage.value.trim();
    if (trimmed && !professionalForm.languages.includes(trimmed)) {
        professionalForm.languages.push(trimmed);
        newLanguage.value = '';
    }
};

const removeLanguage = (index: number) => {
    professionalForm.languages.splice(index, 1);
};

const submitProfessionalProfile = () => {
    professionalForm.put(route('expert.profile.update-professional'), {
        preserveScroll: true,
    });
};

// 3. Account Deletion Modal State
const confirmingUserDeletion = ref(false);
const deletePasswordInput = ref<HTMLInputElement | null>(null);
const deleteForm = useForm({
    password: '',
});

watch(confirmingUserDeletion, (isOpen) => {
    if (isOpen) {
        document.body.style.overflow = 'hidden';
    } else {
        document.body.style.overflow = 'unset';
    }
});

onUnmounted(() => {
    document.body.style.overflow = 'unset';
});

const confirmUserDeletion = () => {
    confirmingUserDeletion.value = true;
};

const deleteUser = () => {
    deleteForm.delete(route('expert.profile.destroy'), {
        preserveScroll: true,
        onSuccess: () => closeModal(),
        onError: () => deletePasswordInput.value?.focus(),
        onFinish: () => deleteForm.reset(),
    });
};

const closeModal = () => {
    confirmingUserDeletion.value = false;
    deleteForm.reset();
};
</script>

<template>
    <Head title="Pengaturan Profil Expert" />

    <DashboardShell
        v-if="authUser"
        brand-name="Konekto"
        portal-label="Expert Portal"
        :brand-href="route('expert.dashboard')"
        :nav-items="navItems"
        :primary-action="primaryAction"
        :user="authUser"
        @logout="logout"
    >
        <div class="p-4 md:p-6 xl:p-8 space-y-8 max-w-4xl mx-auto">
            <!-- Page Header -->
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-on-surface">
                    Pengaturan Profil Expert
                </h1>
                <p class="mt-1 text-sm text-on-surface-variant">
                    Kelola identitas akun Konekto Anda, informasi profesional expert, dan pengaturan keamanan.
                </p>
            </div>

            <!-- 1. Basic User Profile Form Card -->
            <div class="rounded-xl border border-outline-variant bg-surface-container-lowest shadow-modern-sm overflow-hidden">
                <div class="p-6 border-b border-outline-variant bg-surface-container-low/30">
                    <h2 class="text-lg font-bold text-on-surface flex items-center gap-2">
                        <UserIcon class="w-5 h-5 text-primary" />
                        Informasi Akun
                    </h2>
                    <p class="mt-0.5 text-sm text-on-surface-variant">
                        Kelola foto profil, nama lengkap, dan informasi kontak utama Anda.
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

            <!-- 2. Expert Professional Profile Form Card -->
            <div class="rounded-xl border border-outline-variant bg-surface-container-lowest shadow-modern-sm overflow-hidden">
                <div class="p-6 border-b border-outline-variant bg-surface-container-low/30">
                    <h2 class="text-lg font-bold text-on-surface flex items-center gap-2">
                        <Briefcase class="w-5 h-5 text-primary" />
                        Profil Profesional Expert
                    </h2>
                    <p class="mt-0.5 text-sm text-on-surface-variant">
                        Kelola keahlian, pengalaman kerja, portofolio yang ditampilkan pada profil publik Anda.
                    </p>
                </div>

                <form @submit.prevent="submitProfessionalProfile">
                    <div class="p-6 space-y-6">
                        <!-- Custom Slug Input Row with Realtime Validation & Suggestions -->
                        <div class="space-y-2 pb-4 border-b border-outline-variant/60">
                            <label for="slug" class="block text-sm font-semibold text-on-surface flex items-center justify-between">
                                <span class="flex items-center gap-2">
                                    <LinkIcon class="w-4 h-4 text-primary" />
                                    URL Profil Publik (Slug)
                                </span>
                                <span v-if="slugStatus.checking" class="text-xs text-on-surface-variant flex items-center gap-1">
                                    <Loader2 class="w-3.5 h-3.5 animate-spin text-primary" /> Memeriksa...
                                </span>
                                <span v-else-if="slugStatus.available === true" class="text-xs font-bold text-emerald-600 flex items-center gap-1 bg-emerald-50 dark:bg-emerald-950/40 px-2 py-0.5 rounded-md border border-emerald-200 dark:border-emerald-800">
                                    <Check class="w-3.5 h-3.5" /> ✓ Available
                                </span>
                                <span v-else-if="slugStatus.available === false" class="text-xs font-bold text-error flex items-center gap-1 bg-error-container/40 px-2 py-0.5 rounded-md border border-error/30">
                                    <XCircle class="w-3.5 h-3.5" /> ✗ Already taken
                                </span>
                            </label>

                            <div class="relative flex rounded-lg border border-outline-variant bg-surface-container-lowest overflow-hidden focus-within:border-primary focus-within:ring-1 focus-within:ring-primary transition-colors">
                                <span class="inline-flex items-center px-3.5 bg-surface-container-low text-on-surface-variant text-xs font-mono border-r border-outline-variant select-none">
                                    konekto.com/experts/
                                </span>
                                <input
                                    id="slug"
                                    type="text"
                                    v-model="professionalForm.slug"
                                    @input="onSlugInput"
                                    placeholder="muhammad-rizki"
                                    maxlength="60"
                                    required
                                    class="flex-1 border-0 bg-transparent px-3.5 py-2.5 text-sm font-mono text-on-surface placeholder:text-on-surface-variant/40 focus:outline-none focus:ring-0"
                                />
                            </div>

                            <p class="text-xs text-on-surface-variant">
                                Hanya huruf kecil, angka, dan tanda hubung (-). Minimal 3 karakter, maksimal 60 karakter.
                            </p>
                            <InputError :message="professionalForm.errors.slug" />

                            <!-- Dynamic Suggestions List if Taken -->
                            <div v-if="slugStatus.available === false && slugStatus.suggestions.length > 0" class="mt-3 p-3 rounded-lg bg-surface-container-low border border-outline-variant/80 space-y-1.5 animate-fadeIn">
                                <p class="text-xs font-semibold text-on-surface">Suggestions:</p>
                                <ul class="space-y-1 pl-1">
                                    <li v-for="suggestion in slugStatus.suggestions" :key="suggestion">
                                        <button
                                            type="button"
                                            @click="applySlugSuggestion(suggestion)"
                                            class="text-xs font-mono text-primary hover:underline flex items-center gap-1.5 transition-colors"
                                        >
                                            <span class="text-on-surface-variant">•</span> {{ suggestion }}
                                        </button>
                                    </li>
                                </ul>
                            </div>
                        </div>

                        <!-- Row 1: Profession & Experience -->
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <AuthField
                                id="profession"
                                label="Profesi / Judul Keahlian"
                                v-model="professionalForm.profession"
                                placeholder="Contoh: Senior Cloud Architect & AI Specialist"
                                :error="professionalForm.errors.profession"
                            >
                                <template #icon>
                                    <Briefcase class="w-5 h-5" />
                                </template>
                            </AuthField>

                            <AuthField
                                id="years_of_experience"
                                label="Pengalaman Kerja (Tahun)"
                                type="number"
                                v-model.number="professionalForm.years_of_experience"
                                placeholder="10"
                                :error="professionalForm.errors.years_of_experience"
                            >
                                <template #icon>
                                    <Award class="w-5 h-5" />
                                </template>
                            </AuthField>
                        </div>

                        <!-- Row 2: LinkedIn & Portfolio -->
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <AuthField
                                id="linkedin_url"
                                label="URL Profil LinkedIn"
                                type="url"
                                v-model="professionalForm.linkedin_url"
                                placeholder="https://linkedin.com/in/username"
                                :error="professionalForm.errors.linkedin_url"
                            >
                                <template #icon>
                                    <Linkedin class="w-5 h-5" />
                                </template>
                            </AuthField>

                            <AuthField
                                id="portfolio_url"
                                label="URL Portofolio / Website"
                                type="url"
                                v-model="professionalForm.portfolio_url"
                                placeholder="https://yourwebsite.com"
                                :error="professionalForm.errors.portfolio_url"
                            >
                                <template #icon>
                                    <Globe class="w-5 h-5" />
                                </template>
                            </AuthField>
                        </div>

                        <!-- Bio Textarea -->
                        <div class="space-y-1.5">
                            <label for="bio" class="block text-sm font-semibold text-on-surface">
                                Bio / Deskripsi Pengalaman
                            </label>
                            <textarea
                                id="bio"
                                v-model="professionalForm.bio"
                                rows="4"
                                class="w-full rounded-lg border border-outline-variant bg-surface-container-lowest px-4 py-3 text-sm text-on-surface placeholder:text-on-surface-variant/50 focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary transition-colors"
                                placeholder="Ceritakan latar belakang profesional, pencapaian utama, serta keahlian spesifik yang Anda miliki..."
                            ></textarea>
                            <InputError :message="professionalForm.errors.bio" />
                        </div>

                        <!-- Education -->
                        <AuthField
                            id="education"
                            label="Pendidikan Terakhir"
                            v-model="professionalForm.education"
                            placeholder="Contoh: S1 Teknik Informatika, Universitas Indonesia"
                            :error="professionalForm.errors.education"
                        >
                            <template #icon>
                                <GraduationCap class="w-5 h-5" />
                            </template>
                        </AuthField>

                        <!-- Row 4: Certifications Tag Input -->
                        <div class="space-y-2">
                            <label class="block text-sm font-semibold text-on-surface flex items-center gap-2">
                                <BadgeCheck class="w-4 h-4 text-primary" />
                                Sertifikasi & Lisensi
                            </label>
                            <div class="flex items-center gap-2">
                                <input
                                    type="text"
                                    v-model="newCertification"
                                    @keyup.enter.prevent="addCertification"
                                    placeholder="Ketik sertifikasi (misal: AWS Certified) lalu tekan Enter"
                                    class="flex-1 rounded-lg border border-outline-variant bg-surface-container-lowest px-4 py-2.5 text-sm text-on-surface placeholder:text-on-surface-variant/50 focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary"
                                />
                                <SecondaryButton type="button" @click="addCertification" class="!py-2.5 !px-4 shrink-0">
                                    <Plus class="w-4 h-4 mr-1" /> Tambah
                                </SecondaryButton>
                            </div>
                            <div v-if="professionalForm.certifications.length > 0" class="flex flex-wrap gap-2 pt-2">
                                <span
                                    v-for="(cert, index) in professionalForm.certifications"
                                    :key="index"
                                    class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-primary-container text-on-primary-container border border-primary/20"
                                >
                                    {{ cert }}
                                    <button type="button" @click="removeCertification(index)" class="hover:text-error transition-colors">
                                        <X class="w-3.5 h-3.5" />
                                    </button>
                                </span>
                            </div>
                            <InputError :message="professionalForm.errors.certifications" />
                        </div>

                        <!-- Row 5: Languages Tag Input -->
                        <div class="space-y-2">
                            <label class="block text-sm font-semibold text-on-surface flex items-center gap-2">
                                <Languages class="w-4 h-4 text-primary" />
                                Bahasa yang Dikuasai
                            </label>
                            <div class="flex items-center gap-2">
                                <input
                                    type="text"
                                    v-model="newLanguage"
                                    @keyup.enter.prevent="addLanguage"
                                    placeholder="Ketik bahasa (misal: Bahasa Indonesia, English) lalu tekan Enter"
                                    class="flex-1 rounded-lg border border-outline-variant bg-surface-container-lowest px-4 py-2.5 text-sm text-on-surface placeholder:text-on-surface-variant/50 focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary"
                                />
                                <SecondaryButton type="button" @click="addLanguage" class="!py-2.5 !px-4 shrink-0">
                                    <Plus class="w-4 h-4 mr-1" /> Tambah
                                </SecondaryButton>
                            </div>
                            <div v-if="professionalForm.languages.length > 0" class="flex flex-wrap gap-2 pt-2">
                                <span
                                    v-for="(lang, index) in professionalForm.languages"
                                    :key="index"
                                    class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-surface-container-high text-on-surface border border-outline-variant"
                                >
                                    {{ lang }}
                                    <button type="button" @click="removeLanguage(index)" class="hover:text-error transition-colors">
                                        <X class="w-3.5 h-3.5" />
                                    </button>
                                </span>
                            </div>
                            <InputError :message="professionalForm.errors.languages" />
                        </div>
                    </div>

                    <div class="px-6 py-4 bg-surface-container-low/50 border-t border-outline-variant flex items-center justify-between">
                        <Transition
                            enter-active-class="transition ease-in-out duration-300"
                            enter-from-class="opacity-0 -translate-x-2"
                            leave-active-class="transition ease-in-out duration-200"
                            leave-to-class="opacity-0"
                        >
                            <p v-if="professionalForm.recentlySuccessful" class="text-sm font-semibold text-emerald-600 flex items-center gap-1.5">
                                <CheckCircle2 class="w-4 h-4" /> Profil profesional berhasil diperbarui.
                            </p>
                            <span v-else class="text-xs text-on-surface-variant">Profil profesional ini akan ditampilkan kepada calon klien Anda.</span>
                        </Transition>

                        <PrimaryButton :disabled="professionalForm.processing" class="!px-6 !py-2.5 font-bold shadow-modern-sm">
                            <span v-if="professionalForm.processing">Menyimpan...</span>
                            <span v-else class="flex items-center gap-2">
                                <Sparkles class="w-4 h-4" /> Update Profil Profesional
                            </span>
                        </PrimaryButton>
                    </div>
                </form>
            </div>

            <!-- 3. Security Section (Password) -->
            <UpdatePasswordForm />

            <!-- 4. Danger Zone Section (Cal.com Exact Design) -->
            <div class="rounded-xl border border-outline-variant bg-surface-container-lowest shadow-modern-sm overflow-hidden">
                <div class="p-6">
                    <h3 class="text-base font-bold text-error flex items-center gap-2">
                        Danger zone
                    </h3>
                    <p class="mt-1 text-sm text-on-surface-variant">
                        Hati-hati. Penghapusan akun tidak dapat dibatalkan.
                    </p>
                </div>
                <div class="px-6 py-4 bg-surface-container-low/50 border-t border-outline-variant flex items-center justify-end">
                    <DangerButton @click="confirmUserDeletion" class="!px-4 !py-2 font-semibold">
                        <Trash2 class="w-4 h-4 mr-2" /> Delete account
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
                                Delete Account
                            </h2>
                            <button
                                type="button"
                                @click="closeModal"
                                class="text-on-surface-variant hover:text-on-surface transition-colors p-1 rounded-lg hover:bg-surface-container"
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
                            <SecondaryButton @click="closeModal" class="!px-4 !py-2 font-semibold">
                                Close
                            </SecondaryButton>
                            <DangerButton :disabled="deleteForm.processing" @click="deleteUser" class="!px-5 !py-2 font-semibold shadow-modern-sm">
                                <span v-if="deleteForm.processing">Deleting...</span>
                                <span v-else>Delete my account</span>
                            </DangerButton>
                        </div>
                    </div>
                </div>
            </Transition>
        </Teleport>
    </DashboardShell>
</template>
