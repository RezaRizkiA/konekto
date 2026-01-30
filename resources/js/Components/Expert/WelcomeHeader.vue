<script setup lang="ts">
interface Expert {
    name: string;
    avatar: string | null;
    hourly_rate: number;
    rating: number | null;
    total_reviews: number;
    is_verified: boolean;
    status: string;
}

interface Stats {
    total_completed: number;
    rating: number | null;
}

const props = defineProps<{
    expert: Expert;
    stats: Stats;
}>();

const formatPrice = (price: number | null) => {
    if (!price) return "Rp 0";
    return new Intl.NumberFormat("id-ID", {
        style: "currency",
        currency: "IDR",
        minimumFractionDigits: 0,
    }).format(price);
};

const formatRating = (rating: number | string | null) => {
    if (rating === null || rating === undefined) return "-";
    const num = typeof rating === "string" ? parseFloat(rating) : rating;
    return isNaN(num) ? "-" : num.toFixed(1);
};
</script>

<template>
    <div
        class="bg-gradient-to-r from-purple-600 to-purple-700 rounded-xl shadow-lg p-6 text-white"
    >
        <div class="flex items-center gap-4">
            <div
                class="w-16 h-16 rounded-full bg-white/20 flex items-center justify-center overflow-hidden"
            >
                <img
                    v-if="expert.avatar"
                    :src="expert.avatar"
                    :alt="expert.name"
                    class="w-full h-full object-cover"
                />
                <span v-else class="text-2xl font-bold">
                    {{ expert.name.charAt(0) }}
                </span>
            </div>
            <div>
                <div class="flex items-center gap-2">
                    <h1 class="text-xl font-bold">Halo, {{ expert.name }}!</h1>
                    <span
                        v-if="expert.is_verified"
                        class="px-2 py-0.5 bg-white/20 text-white text-xs rounded-full"
                    >
                        ✓ Verified
                    </span>
                </div>
                <p class="text-purple-100 text-sm mt-1">
                    Selamat datang kembali di dashboard Anda
                </p>
            </div>
        </div>

        <div class="grid grid-cols-3 gap-4 mt-6 pt-6 border-t border-white/20">
            <div>
                <p class="text-purple-200 text-xs">Tarif/Jam</p>
                <p class="font-bold">
                    {{ formatPrice(expert.hourly_rate) }}
                </p>
            </div>
            <div>
                <p class="text-purple-200 text-xs">Rating</p>
                <p class="font-bold flex items-center gap-1">
                    <span class="text-yellow-300">★</span>
                    {{ formatRating(stats.rating) }}
                    <span class="text-purple-200 text-xs font-normal">
                        ({{ expert.total_reviews }})
                    </span>
                </p>
            </div>
            <div>
                <p class="text-purple-200 text-xs">Total Konsultasi</p>
                <p class="font-bold">{{ stats.total_completed }}</p>
            </div>
        </div>
    </div>
</template>
