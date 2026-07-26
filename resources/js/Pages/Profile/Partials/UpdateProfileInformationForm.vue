<script setup lang="ts">
import { computed } from 'vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import { Link, useForm, usePage } from '@inertiajs/vue3';
import { User as UserIcon, CheckCircle2 } from 'lucide-vue-next';
import type { PageProps } from '@/types';
import type { ProfileUserProps } from '@/types/profile';

defineProps<{
    mustVerifyEmail?: boolean;
    status?: string;
}>();

const page = usePage<PageProps<{ user?: ProfileUserProps }>>();
const user = computed<ProfileUserProps | undefined>(() => page.props.user ?? (page.props.auth.user as any));

const form = useForm({
    name: user.value?.name ?? '',
    username: user.value?.username ?? '',
    email: user.value?.email ?? '',
    phone: user.value?.phone ?? '',
    gender: user.value?.gender ?? '',
    address: user.value?.address ?? '',
    timezone: user.value?.timezone ?? 'Asia/Jakarta',
});

const timezones = [
    { value: 'Asia/Jakarta', label: 'Asia/Jakarta (WIB - UTC+7)' },
    { value: 'Asia/Makassar', label: 'Asia/Makassar (WITA - UTC+8)' },
    { value: 'Asia/Jayapura', label: 'Asia/Jayapura (WIT - UTC+9)' },
    { value: 'UTC', label: 'UTC (Coordinated Universal Time)' },
];

const submitBasicInfo = () => {
    const targetRoute = route().current('user.*') ? 'user.profile.update-basic' : 'profile.update-basic';
    form.put(route(targetRoute));
};
</script>

<template>
    <section class="space-y-6">
        <header>
            <h2 class="text-lg font-semibold text-ink dark:text-canvas flex items-center gap-2">
                <UserIcon class="w-5 h-5 text-indigo-600" />
                Informasi Pengguna
            </h2>
            <p class="mt-1 text-sm text-gray-600">
                Perbarui data akun dasar, kontak, dan alamat Anda.
            </p>
        </header>

        <form @submit.prevent="submitBasicInfo" class="mt-6 space-y-6">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <!-- Name -->
                <div>
                    <InputLabel for="name" value="Nama Lengkap" />
                    <TextInput
                        id="name"
                        type="text"
                        class="mt-1 block w-full"
                        v-model="form.name"
                        required
                        autocomplete="name"
                    />
                    <InputError class="mt-2" :message="form.errors.name" />
                </div>

                <!-- Username -->
                <div>
                    <InputLabel for="username" value="Username" />
                    <TextInput
                        id="username"
                        type="text"
                        class="mt-1 block w-full"
                        v-model="form.username"
                        required
                        autocomplete="username"
                    />
                    <InputError class="mt-2" :message="form.errors.username" />
                </div>

                <!-- Email -->
                <div>
                    <InputLabel for="email" value="Alamat Email" />
                    <TextInput
                        id="email"
                        type="email"
                        class="mt-1 block w-full"
                        v-model="form.email"
                        required
                        autocomplete="email"
                    />
                    <InputError class="mt-2" :message="form.errors.email" />
                </div>

                <!-- Phone -->
                <div>
                    <InputLabel for="phone" value="No. Telepon / Whatsapp" />
                    <TextInput
                        id="phone"
                        type="text"
                        class="mt-1 block w-full"
                        v-model="form.phone"
                        placeholder="e.g. 081234567890"
                        autocomplete="tel"
                    />
                    <InputError class="mt-2" :message="form.errors.phone" />
                </div>

                <!-- Gender -->
                <div>
                    <InputLabel for="gender" value="Jenis Kelamin" />
                    <select
                        id="gender"
                        v-model="form.gender"
                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm"
                    >
                        <option value="">Pilih Jenis Kelamin</option>
                        <option value="male">Laki-laki</option>
                        <option value="female">Perempuan</option>
                        <option value="other">Lainnya</option>
                    </select>
                    <InputError class="mt-2" :message="form.errors.gender" />
                </div>

                <!-- Timezone -->
                <div>
                    <InputLabel for="timezone" value="Zona Waktu" />
                    <select
                        id="timezone"
                        v-model="form.timezone"
                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm"
                    >
                        <option v-for="tz in timezones" :key="tz.value" :value="tz.value">
                            {{ tz.label }}
                        </option>
                    </select>
                    <InputError class="mt-2" :message="form.errors.timezone" />
                </div>
            </div>

            <!-- Address -->
            <div>
                <InputLabel for="address" value="Alamat Lengkap" />
                <textarea
                    id="address"
                    v-model="form.address"
                    rows="3"
                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm"
                    placeholder="Masukkan alamat lengkap Anda..."
                ></textarea>
                <InputError class="mt-2" :message="form.errors.address" />
            </div>

            <!-- Email Verification Notice -->
            <div v-if="mustVerifyEmail && user?.email_verified_at === null" class="rounded-md bg-amber-50 p-4 border border-amber-200">
                <div class="flex">
                    <div class="ml-3">
                        <p class="text-sm text-amber-800">
                            Alamat email Anda belum diverifikasi.
                            <Link
                                :href="route('verification.send')"
                                method="post"
                                as="button"
                                class="font-medium underline hover:text-amber-900 focus:outline-none"
                            >
                                Klik di sini untuk mengirim ulang email verifikasi.
                            </Link>
                        </p>
                        <div v-show="status === 'verification-link-sent'" class="mt-2 text-sm font-medium text-emerald-600">
                            Tautan verifikasi baru telah dikirimkan ke email Anda.
                        </div>
                    </div>
                </div>
            </div>

            <div class="flex items-center gap-4">
                <PrimaryButton :disabled="form.processing">
                    <span v-if="form.processing">Menyimpan...</span>
                    <span v-else>Simpan Perubahan</span>
                </PrimaryButton>

                <Transition
                    enter-active-class="transition ease-in-out duration-300"
                    enter-from-class="opacity-0 transform -translate-y-1"
                    leave-active-class="transition ease-in-out duration-200"
                    leave-to-class="opacity-0"
                >
                    <p v-if="form.recentlySuccessful" class="text-sm font-medium text-emerald-600 flex items-center gap-1.5">
                        <CheckCircle2 class="w-4 h-4" /> Informasi profil berhasil disimpan.
                    </p>
                </Transition>
            </div>
        </form>
    </section>
</template>
