<script setup lang="ts">
import GuestCardLayout from "@/Layouts/GuestCardLayout.vue";
import InputError from "@/Components/InputError.vue";
import PrimaryButton from "@/Components/PrimaryButton.vue";
import { Head, useForm, Link } from "@inertiajs/vue3";

interface Category {
    id: number;
    name: string;
    icon: string | null;
}

const props = defineProps<{
    categories: Category[];
}>();

const form = useForm({
    category_ids: [] as number[],
});

const toggleCategory = (categoryId: number) => {
    const index = form.category_ids.indexOf(categoryId);
    if (index > -1) {
        form.category_ids.splice(index, 1);
    } else {
        form.category_ids.push(categoryId);
    }
};

const isSelected = (categoryId: number) =>
    form.category_ids.includes(categoryId);

const submit = () => {
    form.post(route("onboarding.interests"));
};

// Default category icons
const getCategoryIcon = (category: Category) => {
    const icons: Record<string, string> = {
        IT: "💻",
        Legal: "⚖️",
        Health: "🏥",
        Business: "📊",
        Lifestyle: "✨",
        Finance: "💰",
        Marketing: "📢",
        Design: "🎨",
        Education: "📚",
    };
    return category.icon || icons[category.name] || "📋";
};
</script>

<template>
    <GuestCardLayout>
        <Head title="Minat Anda - Step 2" />

        <!-- Progress Bar -->
        <div class="mb-6">
            <div class="flex items-center gap-2 mb-2">
                <div class="h-2 flex-1 rounded-full bg-indigo-600"></div>
                <div class="h-2 flex-1 rounded-full bg-indigo-600"></div>
                <div class="h-2 flex-1 rounded-full bg-gray-200"></div>
            </div>
            <p class="text-sm text-gray-500">Langkah 2 dari 3: Minat Anda</p>
        </div>

        <h2 class="text-xl font-bold text-gray-900 mb-2">
            Apa yang Anda butuhkan?
        </h2>
        <p class="text-sm text-gray-600 mb-6">
            Pilih kategori yang sesuai dengan kebutuhan Anda. Ini akan membantu
            kami merekomendasikan expert yang tepat.
        </p>

        <form @submit.prevent="submit" class="space-y-6">
            <!-- Category Grid -->
            <div class="grid grid-cols-2 gap-3">
                <button
                    v-for="category in categories"
                    :key="category.id"
                    type="button"
                    @click="toggleCategory(category.id)"
                    :class="[
                        isSelected(category.id)
                            ? 'border-indigo-600 bg-indigo-50 ring-2 ring-indigo-600'
                            : 'border-gray-200 bg-white hover:border-indigo-300',
                        'relative flex flex-col items-center justify-center p-4 rounded-xl border-2 transition-all duration-200',
                    ]"
                >
                    <span class="text-3xl mb-2">{{
                        getCategoryIcon(category)
                    }}</span>
                    <span
                        :class="[
                            isSelected(category.id)
                                ? 'text-indigo-700 font-semibold'
                                : 'text-gray-700',
                            'text-sm',
                        ]"
                    >
                        {{ category.name }}
                    </span>
                    <!-- Checkmark -->
                    <div
                        v-if="isSelected(category.id)"
                        class="absolute top-2 right-2"
                    >
                        <svg
                            class="w-5 h-5 text-indigo-600"
                            fill="currentColor"
                            viewBox="0 0 20 20"
                        >
                            <path
                                fill-rule="evenodd"
                                d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z"
                                clip-rule="evenodd"
                            />
                        </svg>
                    </div>
                </button>
            </div>

            <InputError :message="form.errors.category_ids" />

            <p class="text-center text-sm text-gray-500">
                {{ form.category_ids.length }} kategori dipilih
            </p>

            <div class="pt-4">
                <PrimaryButton
                    :class="{ 'opacity-25': form.processing }"
                    :disabled="
                        form.processing || form.category_ids.length === 0
                    "
                    class="w-full justify-center"
                >
                    Lanjut
                </PrimaryButton>
            </div>
        </form>
    </GuestCardLayout>
</template>
