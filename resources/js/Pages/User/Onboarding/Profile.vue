<script setup lang="ts">
import GuestCardLayout from "@/Layouts/GuestCardLayout.vue";
import InputError from "@/Components/InputError.vue";
import InputLabel from "@/Components/InputLabel.vue";
import PrimaryButton from "@/Components/PrimaryButton.vue";
import TextInput from "@/Components/TextInput.vue";
import { Head, useForm } from "@inertiajs/vue3";
import { ref, onMounted } from "vue";

interface Props {
    user: {
        phone: string | null;
        timezone: string;
        avatar: string | null;
    };
    timezones: Record<string, string>;
}

const props = defineProps<Props>();

const form = useForm({
    phone: props.user.phone || "",
    timezone: props.user.timezone || "Asia/Jakarta",
    avatar: null as File | null,
});

const avatarPreview = ref<string | null>(
    props.user.avatar ? `/storage/${props.user.avatar}` : null,
);
const fileInput = ref<HTMLInputElement | null>(null);

// Auto-detect timezone
onMounted(() => {
    if (!props.user.timezone) {
        const detected = Intl.DateTimeFormat().resolvedOptions().timeZone;
        if (detected && props.timezones[detected]) {
            form.timezone = detected;
        }
    }
});

const selectAvatar = () => {
    fileInput.value?.click();
};

const handleFileChange = (event: Event) => {
    const target = event.target as HTMLInputElement;
    const file = target.files?.[0];

    if (file) {
        form.avatar = file;
        // Create preview
        const reader = new FileReader();
        reader.onload = (e) => {
            avatarPreview.value = e.target?.result as string;
        };
        reader.readAsDataURL(file);
    }
};

const submit = () => {
    form.post(route("onboarding.profile"), {
        forceFormData: true,
    });
};
</script>

<template>
    <GuestCardLayout>
        <Head title="Lengkapi Profil - Step 1" />

        <!-- Progress Bar -->
        <div class="mb-6">
            <div class="flex items-center gap-2 mb-2">
                <div class="h-2 flex-1 rounded-full bg-indigo-600"></div>
                <div class="h-2 flex-1 rounded-full bg-gray-200"></div>
                <div class="h-2 flex-1 rounded-full bg-gray-200"></div>
            </div>
            <p class="text-sm text-gray-500">Langkah 1 dari 3: Profil Anda</p>
        </div>

        <h2 class="text-xl font-bold text-gray-900 mb-2">
            Lengkapi Profil Anda
        </h2>
        <p class="text-sm text-gray-600 mb-6">
            Data ini akan membantu kami menjadwalkan konsultasi dengan tepat.
        </p>

        <form @submit.prevent="submit" class="space-y-6">
            <!-- Avatar Upload -->
            <div class="flex flex-col items-center">
                <div
                    @click="selectAvatar"
                    class="relative w-24 h-24 rounded-full bg-gray-100 border-2 border-dashed border-gray-300 hover:border-indigo-500 cursor-pointer overflow-hidden flex items-center justify-center transition-colors"
                >
                    <img
                        v-if="avatarPreview"
                        :src="avatarPreview"
                        alt="Avatar"
                        class="w-full h-full object-cover"
                    />
                    <div v-else class="text-center">
                        <svg
                            class="w-8 h-8 mx-auto text-gray-400"
                            fill="none"
                            viewBox="0 0 24 24"
                            stroke-width="1.5"
                            stroke="currentColor"
                        >
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                d="M6.827 6.175A2.31 2.31 0 015.186 7.23c-.38.054-.757.112-1.134.175C2.999 7.58 2.25 8.507 2.25 9.574V18a2.25 2.25 0 002.25 2.25h15A2.25 2.25 0 0021.75 18V9.574c0-1.067-.75-1.994-1.802-2.169a47.865 47.865 0 00-1.134-.175 2.31 2.31 0 01-1.64-1.055l-.822-1.316a2.192 2.192 0 00-1.736-1.039 48.774 48.774 0 00-5.232 0 2.192 2.192 0 00-1.736 1.039l-.821 1.316z"
                            />
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                d="M16.5 12.75a4.5 4.5 0 11-9 0 4.5 4.5 0 019 0zM18.75 10.5h.008v.008h-.008V10.5z"
                            />
                        </svg>
                    </div>
                    <div
                        class="absolute inset-0 bg-black bg-opacity-40 flex items-center justify-center opacity-0 hover:opacity-100 transition-opacity"
                    >
                        <span class="text-white text-xs">Upload</span>
                    </div>
                </div>
                <input
                    ref="fileInput"
                    type="file"
                    accept="image/*"
                    class="hidden"
                    @change="handleFileChange"
                />
                <p class="mt-2 text-xs text-gray-500">
                    Klik untuk upload foto (opsional)
                </p>
                <InputError class="mt-1" :message="form.errors.avatar" />
            </div>

            <!-- Phone -->
            <div>
                <InputLabel for="phone" value="Nomor Telepon" />
                <TextInput
                    id="phone"
                    type="tel"
                    class="mt-1 block w-full"
                    v-model="form.phone"
                    required
                    placeholder="08xxxxxxxxxx"
                />
                <InputError class="mt-2" :message="form.errors.phone" />
            </div>

            <!-- Timezone -->
            <div>
                <InputLabel for="timezone" value="Zona Waktu" />
                <select
                    id="timezone"
                    v-model="form.timezone"
                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                    required
                >
                    <option
                        v-for="(label, value) in timezones"
                        :key="value"
                        :value="value"
                    >
                        {{ label }}
                    </option>
                </select>
                <p class="mt-1 text-xs text-gray-500">
                    Penting untuk penjadwalan yang akurat
                </p>
                <InputError class="mt-2" :message="form.errors.timezone" />
            </div>

            <div class="pt-4">
                <PrimaryButton
                    :class="{ 'opacity-25': form.processing }"
                    :disabled="form.processing"
                    class="w-full justify-center"
                >
                    Lanjut
                </PrimaryButton>
            </div>
        </form>
    </GuestCardLayout>
</template>
