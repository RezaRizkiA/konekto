<script setup lang="ts">
import { ref, computed } from 'vue';
import { useForm, usePage } from '@inertiajs/vue3';
import InputError from '@/Components/InputError.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import { Camera, Upload, CheckCircle2 } from 'lucide-vue-next';
import type { PageProps } from '@/types';
import type { ProfileUserProps } from '@/types/profile';

const page = usePage<PageProps<{ user?: ProfileUserProps }>>();
const user = computed<ProfileUserProps | undefined>(() => page.props.user ?? (page.props.auth.user as any));

const previewUrl = ref<string | null>(null);
const fileInput = ref<HTMLInputElement | null>(null);

const form = useForm({
    avatar: null as File | null,
});

const currentAvatar = computed(() => {
    if (previewUrl.value) return previewUrl.value;
    if (user.value?.avatar_url) return user.value.avatar_url;
    if (user.value?.avatar) return `/storage/${user.value.avatar}`;
    return null;
});

const userInitial = computed(() => {
    return user.value?.name ? user.value.name.charAt(0).toUpperCase() : 'U';
});

const handleFileChange = (e: Event) => {
    const target = e.target as HTMLInputElement;
    if (target.files && target.files[0]) {
        const file = target.files[0];
        form.avatar = file;
        previewUrl.value = URL.createObjectURL(file);
    }
};

const triggerFileInput = () => {
    fileInput.value?.click();
};

const submitAvatar = () => {
    if (!form.avatar) return;

    const targetRoute = route().current('user.*') ? 'user.profile.update-avatar' : 'profile.update-avatar';

    form.post(route(targetRoute), {
        preserveScroll: true,
        onSuccess: () => {
            previewUrl.value = null;
            form.reset('avatar');
        },
    });
};
</script>

<template>
    <section class="space-y-6">
        <header>
            <h2 class="text-lg font-semibold text-gray-900 flex items-center gap-2">
                <Camera class="w-5 h-5 text-indigo-600" />
                Foto Profil
            </h2>
            <p class="mt-1 text-sm text-gray-600">
                Perbarui foto profil Anda. Format yang didukung: JPG, PNG, WEBP (Maks 2 MB).
            </p>
        </header>

        <form @submit.prevent="submitAvatar" class="mt-6 flex flex-col sm:flex-row sm:items-center gap-6">
            <div class="relative group">
                <div class="w-24 h-24 rounded-full overflow-hidden bg-gradient-to-br from-indigo-500 to-purple-600 flex items-center justify-center text-white text-3xl font-bold shadow-md border-4 border-white">
                    <img v-if="currentAvatar" :src="currentAvatar" alt="Avatar" class="w-full h-full object-cover" />
                    <span v-else>{{ userInitial }}</span>
                </div>
                <button
                    type="button"
                    @click="triggerFileInput"
                    class="absolute bottom-0 right-0 p-2 bg-indigo-600 text-white rounded-full shadow-lg hover:bg-indigo-700 transition-colors focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2"
                    title="Pilih foto"
                >
                    <Upload class="w-4 h-4" />
                </button>
            </div>

            <div class="space-y-3 flex-1">
                <input
                    ref="fileInput"
                    type="file"
                    accept="image/jpeg,image/png,image/webp"
                    class="hidden"
                    @change="handleFileChange"
                />

                <div class="flex items-center gap-3">
                    <SecondaryButton type="button" @click="triggerFileInput">
                        Pilih Gambar Baru
                    </SecondaryButton>

                    <PrimaryButton v-if="form.avatar" :disabled="form.processing">
                        <span v-if="form.processing">Mengunggah...</span>
                        <span v-else>Simpan Foto</span>
                    </PrimaryButton>
                </div>

                <InputError :message="form.errors.avatar" class="mt-2" />

                <Transition
                    enter-active-class="transition ease-in-out duration-300"
                    enter-from-class="opacity-0 transform -translate-y-1"
                    leave-active-class="transition ease-in-out duration-200"
                    leave-to-class="opacity-0"
                >
                    <p v-if="form.recentlySuccessful" class="text-sm font-medium text-emerald-600 flex items-center gap-1.5 mt-2">
                        <CheckCircle2 class="w-4 h-4" /> Foto profil berhasil disimpan.
                    </p>
                </Transition>
            </div>
        </form>
    </section>
</template>
