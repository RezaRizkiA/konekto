<script setup lang="ts">
import { ref } from 'vue';
import { useForm } from '@inertiajs/vue3';
import AuthField from '@/Components/Auth/AuthField.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import { Lock, KeyRound, CheckCircle2, ShieldCheck } from 'lucide-vue-next';

const passwordInput = ref<HTMLInputElement | null>(null);
const currentPasswordInput = ref<HTMLInputElement | null>(null);

const form = useForm({
    current_password: '',
    password: '',
    password_confirmation: '',
});

const updatePassword = () => {
    const targetRoute = route().current('expert.*') 
        ? route('expert.profile.update-password') 
        : route('user.profile.update-password');

    form.put(targetRoute, {
        preserveScroll: true,
        onSuccess: () => {
            form.reset();
        },
        onError: () => {
            if (form.errors.password) {
                form.reset('password', 'password_confirmation');
                passwordInput.value?.focus();
            }
            if (form.errors.current_password) {
                form.reset('current_password');
                currentPasswordInput.value?.focus();
            }
        },
    });
};
</script>

<template>
    <div class="rounded-xl border border-outline-variant bg-surface-container-lowest shadow-modern-sm overflow-hidden">
        <!-- Card Header -->
        <div class="p-6 border-b border-outline-variant bg-surface-container-low/30">
            <h2 class="text-lg font-bold text-on-surface flex items-center gap-2">
                <ShieldCheck class="w-5 h-5 text-primary" />
                Ubah Kata Sandi
            </h2>
            <p class="mt-0.5 text-sm text-on-surface-variant">
                Pastikan akun Anda menggunakan kata sandi yang kuat dan acak untuk menjaga keamanan.
            </p>
        </div>

        <!-- Form Content -->
        <form @submit.prevent="updatePassword">
            <div class="p-6 space-y-5">
                <AuthField
                    id="current_password"
                    label="Kata Sandi Saat Ini"
                    type="password"
                    v-model="form.current_password"
                    placeholder="Masukkan kata sandi saat ini"
                    autocomplete="current-password"
                    required
                    :error="form.errors.current_password"
                >
                    <template #icon>
                        <Lock class="w-5 h-5" />
                    </template>
                </AuthField>

                <AuthField
                    id="password"
                    label="Kata Sandi Baru"
                    type="password"
                    v-model="form.password"
                    placeholder="Masukkan kata sandi baru"
                    autocomplete="new-password"
                    required
                    :error="form.errors.password"
                >
                    <template #icon>
                        <KeyRound class="w-5 h-5" />
                    </template>
                </AuthField>

                <AuthField
                    id="password_confirmation"
                    label="Konfirmasi Kata Sandi Baru"
                    type="password"
                    v-model="form.password_confirmation"
                    placeholder="Ulangi kata sandi baru"
                    autocomplete="new-password"
                    required
                    :error="form.errors.password_confirmation"
                >
                    <template #icon>
                        <KeyRound class="w-5 h-5" />
                    </template>
                </AuthField>
            </div>

            <!-- Card Footer -->
            <div class="px-6 py-4 bg-surface-container-low/50 border-t border-outline-variant flex items-center justify-between">
                <Transition
                    enter-active-class="transition ease-in-out duration-300"
                    enter-from-class="opacity-0 -translate-x-2"
                    leave-active-class="transition ease-in-out duration-200"
                    leave-to-class="opacity-0"
                >
                    <p v-if="form.recentlySuccessful" class="text-sm font-semibold text-emerald-600 flex items-center gap-1.5">
                        <CheckCircle2 class="w-4 h-4" /> Kata sandi berhasil diperbarui.
                    </p>
                    <span v-else class="text-xs text-on-surface-variant">Kata sandi minimal 8 karakter.</span>
                </Transition>

                <PrimaryButton :disabled="form.processing" class="!px-6 !py-2.5 font-bold shadow-modern-sm">
                    <span v-if="form.processing">Menyimpan...</span>
                    <span v-else class="flex items-center gap-2">
                        Update Kata Sandi
                    </span>
                </PrimaryButton>
            </div>
        </form>
    </div>
</template>
