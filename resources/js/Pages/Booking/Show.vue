<script setup lang="ts">
import { Head, router } from "@inertiajs/vue3";
import { ref } from "vue";
import { Icon } from "@iconify/vue";
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";

defineOptions({ layout: AuthenticatedLayout });

const props = defineProps<{
    booking: {
        id: number;
        title: string;
        packageName: string;
        description: string;
        formattedDate: string;
        timeStr: string;
        durationMinutes: number;
        price: number;
        serviceFee: number;
        totalPayment: number;
    };
    expert: {
        name: string;
        title: string;
        avatar: string | null;
        rating: number;
        totalReviews: number;
        yearsOfExperience: number;
    };
}>();

// Currency formatter
const formatCurrency = (amount: number) =>
    new Intl.NumberFormat("id-ID", {
        style: "currency",
        currency: "IDR",
        minimumFractionDigits: 0,
        maximumFractionDigits: 0,
    }).format(amount);

// Payment method logic
const isSelectingPayment = ref(false);
const selectedPaymentMethod = ref<string | null>(null);

const paymentMethods = [
    { id: "gopay", name: "GoPay", icon: "mdi:wallet" },
    { id: "shopeepay", name: "ShopeePay", icon: "solar:wallet-bold-duotone" },
    { id: "tf_bca", name: "Transfer Bank BCA", icon: "solar:bank-bold-duotone" },
    { id: "cc", name: "Kartu Kredit", icon: "solar:card-bold-duotone" },
];

const selectPaymentMethod = (method: typeof paymentMethods[0]) => {
    selectedPaymentMethod.value = method.name;
    isSelectingPayment.value = false;
};

// Confirm payment logic
const isConfirming = ref(false);
const showSuccessModal = ref(false);

const handlePayment = () => {
    if (!selectedPaymentMethod.value) {
        alert("Silakan pilih metode pembayaran terlebih dahulu!");
        return;
    }
    
    isConfirming.value = true;
    setTimeout(() => {
        isConfirming.value = false;
        showSuccessModal.value = true;
    }, 2000);
};

const goToDashboard = () => {
    showSuccessModal.value = false;
    router.visit(route('dashboard'));
};
</script>

<template>
    <Head title="Konfirmasi Detail Booking" />

    <div class="app-container py-8 md:py-12 lg:py-16 max-w-5xl">
        <!-- Back Link -->
        <button
            @click="router.visit(route('expert.index'))"
            class="inline-flex items-center gap-1.5 text-sm font-semibold text-secondary hover:text-primary transition-colors group mb-6"
        >
            <Icon
                icon="solar:arrow-left-linear"
                class="w-4 h-4 group-hover:-translate-x-0.5 transition-transform"
            />
            Kembali ke Expert
        </button>

        <h1 class="text-3xl font-extrabold tracking-tight text-primary mb-8">
            Konfirmasi Detail Booking
        </h1>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
            <!-- Left Column: Booking Details -->
            <div class="lg:col-span-8 space-y-6">
                <!-- Expert Card -->
                <div class="bg-surface-container-lowest border border-outline-variant rounded-2xl p-6 flex flex-col sm:flex-row gap-5 items-center sm:items-start shadow-modern-sm">
                    <div class="w-20 h-20 rounded-2xl overflow-hidden bg-surface-container shrink-0 border border-outline-variant">
                        <img
                            v-if="expert.avatar"
                            :src="expert.avatar"
                            :alt="expert.name"
                            class="w-full h-full object-cover"
                        />
                        <div v-else class="w-full h-full flex items-center justify-center bg-primary/10 text-primary">
                            <Icon icon="solar:user-bold" class="w-8 h-8" />
                        </div>
                    </div>
                    
                    <div class="text-center sm:text-left space-y-2">
                        <h2 class="text-lg font-bold text-primary flex items-center justify-center sm:justify-start gap-1.5">
                            {{ expert.name }}
                            <Icon
                                icon="solar:verified-check-bold-duotone"
                                class="w-5 h-5 text-info"
                            />
                        </h2>
                        <p class="text-sm font-medium text-secondary">
                            {{ expert.title }}
                        </p>
                        
                        <div class="flex flex-wrap justify-center sm:justify-start items-center gap-x-4 gap-y-1.5 pt-1 text-xs font-semibold text-on-surface-variant">
                            <div class="flex items-center gap-1">
                                <Icon icon="solar:star-bold-duotone" class="w-4 h-4 text-warning" />
                                <span>{{ expert.rating }} ({{ expert.totalReviews }}+ Ulasan)</span>
                            </div>
                            <div class="flex items-center gap-1 border-l border-outline-variant pl-4">
                                <Icon icon="solar:case-bold-duotone" class="w-4 h-4 text-primary" />
                                <span>{{ expert.yearsOfExperience }}+ Tahun Pengalaman</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Session Details -->
                <div class="bg-surface-container-lowest border border-outline-variant rounded-2xl p-6 shadow-modern-sm space-y-6">
                    <h3 class="text-lg font-bold text-primary pb-3 border-b border-outline-variant">
                        Detail Sesi
                    </h3>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-x-6 gap-y-4">
                        <div class="space-y-1">
                            <p class="text-[10px] font-bold text-secondary uppercase tracking-widest">Layanan</p>
                            <p class="text-base font-bold text-primary">{{ booking.packageName }}</p>
                        </div>
                        <div class="space-y-1">
                            <p class="text-[10px] font-bold text-secondary uppercase tracking-widest">Jadwal Terpilih</p>
                            <p class="text-base font-bold text-primary">{{ booking.formattedDate }}</p>
                            <p class="text-sm font-semibold text-secondary">{{ booking.timeStr }}</p>
                        </div>
                        <div class="space-y-1">
                            <p class="text-[10px] font-bold text-secondary uppercase tracking-widest">Durasi</p>
                            <p class="text-base font-bold text-primary">
                                {{ booking.durationMinutes >= 60 ? `${booking.durationMinutes / 60} Jam` : '' }} 
                                ({{ booking.durationMinutes }} Menit)
                            </p>
                        </div>
                    </div>

                    <div class="space-y-2 pt-2">
                        <p class="text-[10px] font-bold text-secondary uppercase tracking-widest">Catatan Booking</p>
                        <div class="p-4 rounded-xl border border-outline-variant bg-surface-container-low/40 text-sm text-on-surface leading-relaxed">
                            "{{ booking.description }}"
                        </div>
                    </div>
                </div>

                <!-- Guarantees Grid -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="bg-surface-container-lowest border border-outline-variant rounded-2xl p-5 flex gap-4 items-start shadow-modern-sm">
                        <div class="p-2.5 rounded-xl bg-info/10 text-info shrink-0">
                            <Icon icon="solar:shield-check-bold-duotone" class="w-6 h-6" />
                        </div>
                        <div class="space-y-1">
                            <h4 class="text-sm font-bold text-primary">Verified Expert</h4>
                            <p class="text-xs text-on-surface-variant leading-relaxed">
                                Identitas dan kredensial ahli ini telah diverifikasi secara manual oleh tim Konekto.
                            </p>
                        </div>
                    </div>
                    <div class="bg-surface-container-lowest border border-outline-variant rounded-2xl p-5 flex gap-4 items-start shadow-modern-sm">
                        <div class="p-2.5 rounded-xl bg-primary/10 text-primary shrink-0">
                            <Icon icon="solar:refresh-circle-bold-duotone" class="w-6 h-6" />
                        </div>
                        <div class="space-y-1">
                            <h4 class="text-sm font-bold text-primary">Refund Protection</h4>
                            <p class="text-xs text-on-surface-variant leading-relaxed">
                                Jaminan pengembalian dana 100% jika ahli tidak hadir atau sesi dibatalkan.
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right Column: Checkout Summary -->
            <div class="lg:col-span-4 space-y-4">
                <div class="bg-surface-container-lowest border border-outline-variant rounded-2xl p-6 shadow-modern-sm space-y-6">
                    <h3 class="text-lg font-bold text-primary">
                        Ringkasan Pembayaran
                    </h3>

                    <div class="space-y-3.5 pb-5 border-b border-outline-variant">
                        <div class="flex justify-between items-start text-sm">
                            <span class="text-on-surface-variant font-medium">
                                {{ booking.packageName }} ({{ booking.durationMinutes >= 60 ? `${booking.durationMinutes / 60} Jam` : `${booking.durationMinutes} Menit` }})
                            </span>
                            <span class="text-primary font-bold">
                                {{ formatCurrency(booking.price) }}
                            </span>
                        </div>
                        <div class="flex justify-between items-center text-sm">
                            <span class="text-on-surface-variant font-medium">Service Fee</span>
                            <span class="text-primary font-bold">
                                {{ formatCurrency(booking.serviceFee) }}
                            </span>
                        </div>
                    </div>

                    <!-- Payment Method Selector -->
                    <div class="space-y-2">
                        <p class="text-[10px] font-bold text-secondary uppercase tracking-widest">Metode Pembayaran</p>
                        <div class="relative">
                            <button
                                @click="isSelectingPayment = !isSelectingPayment"
                                class="w-full flex items-center justify-between p-3.5 rounded-xl border border-outline-variant bg-surface-container-low hover:bg-surface-container transition-colors text-left text-sm font-bold text-primary"
                            >
                                <span class="flex items-center gap-2">
                                    <Icon icon="solar:wallet-money-bold-duotone" class="w-5 h-5 text-secondary" />
                                    {{ selectedPaymentMethod || 'Pilih Metode Pembayaran' }}
                                </span>
                                <Icon
                                    icon="solar:alt-arrow-down-linear"
                                    class="w-4 h-4 text-secondary transition-transform duration-200"
                                    :class="{ 'rotate-180': isSelectingPayment }"
                                />
                            </button>

                            <div
                                v-if="isSelectingPayment"
                                class="absolute top-full left-0 right-0 mt-2 p-1.5 rounded-xl border border-outline-variant bg-surface-container-lowest shadow-modern-lg z-20 space-y-0.5"
                            >
                                <button
                                    v-for="method in paymentMethods"
                                    :key="method.id"
                                    @click="selectPaymentMethod(method)"
                                    class="w-full flex items-center gap-2.5 p-3 rounded-lg text-left text-xs font-semibold text-on-surface hover:bg-surface-container transition-colors"
                                >
                                    <Icon :icon="method.icon" class="w-4.5 h-4.5 text-secondary" />
                                    {{ method.name }}
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Total -->
                    <div class="space-y-1 pt-2">
                        <p class="text-[10px] font-bold text-secondary uppercase tracking-widest">Total Pembayaran</p>
                        <p class="text-2xl font-black text-primary">
                            {{ formatCurrency(booking.totalPayment) }}
                        </p>
                    </div>

                    <!-- CTA -->
                    <button
                        @click="handlePayment"
                        :disabled="isConfirming"
                        class="w-full py-4 rounded-xl bg-on-surface text-surface text-sm font-bold hover:bg-on-surface/90 active:scale-[0.98] transition-all flex items-center justify-center gap-2 shadow-modern-sm"
                    >
                        <span>{{ isConfirming ? 'Memproses Transaksi...' : 'Konfirmasi & Bayar' }}</span>
                        <Icon icon="solar:arrow-right-linear" class="w-4 h-4" />
                    </button>

                    <p class="text-center text-[10px] text-outline leading-relaxed">
                        Dengan menekan tombol di atas, Anda menyetujui <a href="#" class="underline hover:text-primary transition-colors">Syarat & Ketentuan</a> yang berlaku.
                    </p>
                </div>

                <!-- End to End encryption info -->
                <div class="flex gap-2.5 items-center p-4 rounded-xl border border-outline-variant bg-surface-container-low/40">
                    <Icon icon="solar:lock-bold-duotone" class="w-5 h-5 text-secondary shrink-0" />
                    <p class="text-[11px] font-semibold text-secondary leading-normal">
                        Transaksi aman dan terenkripsi secara end-to-end.
                    </p>
                </div>
            </div>
        </div>
    </div>

    <!-- Success Modal -->
    <Transition
        enter-active-class="transition duration-200 ease-out"
        enter-from-class="opacity-0 scale-95"
        enter-to-class="opacity-100 scale-100"
        leave-active-class="transition duration-150 ease-in"
        leave-from-class="opacity-100 scale-100"
        leave-to-class="opacity-0 scale-95"
    >
        <div
            v-if="showSuccessModal"
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-on-surface/50 backdrop-blur-sm"
        >
            <div class="w-full max-w-105 bg-surface-container-lowest border border-outline-variant rounded-2xl p-6 shadow-modern-lg text-center space-y-5">
                <div class="w-16 h-16 rounded-full bg-success/10 text-success flex items-center justify-center mx-auto">
                    <Icon icon="solar:check-circle-bold-duotone" class="w-10 h-10" />
                </div>
                
                <div class="space-y-2">
                    <h3 class="text-lg font-bold text-primary">Booking Berhasil Dibuat!</h3>
                    <p class="text-xs text-on-surface-variant leading-relaxed">
                        Permintaan jadwal Anda telah berhasil terkirim. Anda dapat melacak status persetujuan oleh Expert di Dashboard Anda.
                    </p>
                </div>

                <button
                    @click="goToDashboard"
                    class="w-full py-3.5 rounded-xl bg-primary text-on-primary text-sm font-bold hover:bg-primary/90 active:scale-[0.98] transition-all"
                >
                    Kembali ke Dashboard
                </button>
            </div>
        </div>
    </Transition>
</template>
