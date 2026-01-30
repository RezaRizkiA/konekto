<script setup lang="ts">
import { Head, useForm } from "@inertiajs/vue3";
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";
import { ref } from "vue";

interface BankAccount {
    id: number;
    bank_name: string;
    account_number_masked: string;
    account_holder_name: string;
    branch: string | null;
    is_primary: boolean;
    is_verified: boolean;
}

const props = defineProps<{
    bankAccounts: BankAccount[];
}>();

const showAddModal = ref(false);

const form = useForm({
    bank_name: "",
    account_number: "",
    account_holder_name: "",
    branch: "",
});

const bankOptions = [
    "Bank Central Asia (BCA)",
    "Bank Mandiri",
    "Bank Negara Indonesia (BNI)",
    "Bank Rakyat Indonesia (BRI)",
    "Bank CIMB Niaga",
    "Bank Danamon",
    "Bank Permata",
    "Bank OCBC NISP",
    "Bank Panin",
    "Bank Mega",
    "Bank Syariah Indonesia (BSI)",
    "Bank Jago",
    "Bank Digital BCA",
    "Lainnya",
];

const submit = () => {
    form.post(route("expert.bank-accounts.store"), {
        preserveScroll: true,
        onSuccess: () => {
            showAddModal.value = false;
            form.reset();
        },
    });
};

const setPrimary = (id: number) => {
    useForm({}).put(route("expert.bank-accounts.set-primary", id));
};

const deleteAccount = (id: number) => {
    if (confirm("Yakin ingin menghapus rekening ini?")) {
        useForm({}).delete(route("expert.bank-accounts.destroy", id));
    }
};
</script>

<template>
    <Head title="Rekening Bank" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center justify-between">
                <div>
                    <h2
                        class="text-xl font-semibold leading-tight text-gray-800"
                    >
                        Rekening Bank
                    </h2>
                    <p class="text-sm text-gray-500">
                        Kelola rekening bank untuk pencairan pendapatan
                    </p>
                </div>
                <button
                    @click="showAddModal = true"
                    class="px-4 py-2 bg-purple-600 text-white text-sm font-medium rounded-lg hover:bg-purple-700 transition-colors"
                >
                    + Tambah Rekening
                </button>
            </div>
        </template>

        <div class="py-6">
            <div class="mx-auto max-w-3xl px-4 sm:px-6 lg:px-8">
                <!-- Flash Messages -->
                <div
                    v-if="$page.props.flash?.success"
                    class="mb-6 rounded-lg bg-green-50 border border-green-200 p-4 text-green-700"
                >
                    {{ $page.props.flash.success }}
                </div>
                <div
                    v-if="$page.props.flash?.error"
                    class="mb-6 rounded-lg bg-red-50 border border-red-200 p-4 text-red-700"
                >
                    {{ $page.props.flash.error }}
                </div>

                <!-- Bank Accounts List -->
                <div class="bg-white rounded-xl shadow-sm overflow-hidden">
                    <div v-if="bankAccounts.length > 0" class="divide-y">
                        <div
                            v-for="account in bankAccounts"
                            :key="account.id"
                            class="px-6 py-5"
                        >
                            <div class="flex items-start justify-between">
                                <div class="flex items-start gap-4">
                                    <div
                                        class="w-12 h-12 bg-gray-100 rounded-lg flex items-center justify-center"
                                    >
                                        <svg
                                            class="w-6 h-6 text-gray-400"
                                            fill="none"
                                            viewBox="0 0 24 24"
                                            stroke="currentColor"
                                        >
                                            <path
                                                stroke-linecap="round"
                                                stroke-linejoin="round"
                                                stroke-width="2"
                                                d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"
                                            />
                                        </svg>
                                    </div>
                                    <div>
                                        <div class="flex items-center gap-2">
                                            <p
                                                class="font-medium text-gray-900"
                                            >
                                                {{ account.bank_name }}
                                            </p>
                                            <span
                                                v-if="account.is_primary"
                                                class="px-2 py-0.5 bg-purple-100 text-purple-700 text-xs rounded-full"
                                            >
                                                Utama
                                            </span>
                                            <span
                                                v-if="account.is_verified"
                                                class="px-2 py-0.5 bg-green-100 text-green-700 text-xs rounded-full"
                                            >
                                                Terverifikasi
                                            </span>
                                        </div>
                                        <p class="text-sm text-gray-600 mt-1">
                                            {{ account.account_number_masked }}
                                        </p>
                                        <p class="text-sm text-gray-500">
                                            {{ account.account_holder_name }}
                                        </p>
                                    </div>
                                </div>

                                <div class="flex items-center gap-2">
                                    <button
                                        v-if="!account.is_primary"
                                        @click="setPrimary(account.id)"
                                        class="px-3 py-1.5 text-xs text-purple-600 hover:bg-purple-50 rounded-lg transition-colors"
                                    >
                                        Jadikan Utama
                                    </button>
                                    <button
                                        @click="deleteAccount(account.id)"
                                        class="px-3 py-1.5 text-xs text-red-600 hover:bg-red-50 rounded-lg transition-colors"
                                    >
                                        Hapus
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div v-else class="px-6 py-12 text-center text-gray-400">
                        <svg
                            class="w-12 h-12 mx-auto mb-3 text-gray-200"
                            fill="none"
                            viewBox="0 0 24 24"
                            stroke="currentColor"
                        >
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                stroke-width="1.5"
                                d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"
                            />
                        </svg>
                        <p>Belum ada rekening bank</p>
                        <p class="text-sm mt-1">
                            Tambahkan rekening untuk menerima pencairan
                            pendapatan
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Add Modal -->
        <div
            v-if="showAddModal"
            class="fixed inset-0 bg-black/50 flex items-center justify-center z-50 p-4"
        >
            <div class="bg-white rounded-xl w-full max-w-md">
                <div class="px-6 py-4 border-b">
                    <h3 class="font-semibold text-gray-900">
                        Tambah Rekening Bank
                    </h3>
                </div>

                <form @submit.prevent="submit" class="p-6 space-y-4">
                    <div>
                        <label
                            class="block text-sm font-medium text-gray-700 mb-1"
                        >
                            Nama Bank
                        </label>
                        <select
                            v-model="form.bank_name"
                            class="w-full rounded-lg border-gray-300 focus:border-purple-500 focus:ring-purple-500"
                        >
                            <option value="">Pilih bank</option>
                            <option
                                v-for="bank in bankOptions"
                                :key="bank"
                                :value="bank"
                            >
                                {{ bank }}
                            </option>
                        </select>
                        <p
                            v-if="form.errors.bank_name"
                            class="mt-1 text-sm text-red-500"
                        >
                            {{ form.errors.bank_name }}
                        </p>
                    </div>

                    <div>
                        <label
                            class="block text-sm font-medium text-gray-700 mb-1"
                        >
                            Nomor Rekening
                        </label>
                        <input
                            v-model="form.account_number"
                            type="text"
                            class="w-full rounded-lg border-gray-300 focus:border-purple-500 focus:ring-purple-500"
                            placeholder="1234567890"
                        />
                        <p
                            v-if="form.errors.account_number"
                            class="mt-1 text-sm text-red-500"
                        >
                            {{ form.errors.account_number }}
                        </p>
                    </div>

                    <div>
                        <label
                            class="block text-sm font-medium text-gray-700 mb-1"
                        >
                            Nama Pemilik Rekening
                        </label>
                        <input
                            v-model="form.account_holder_name"
                            type="text"
                            class="w-full rounded-lg border-gray-300 focus:border-purple-500 focus:ring-purple-500"
                            placeholder="Sesuai dengan buku tabungan"
                        />
                        <p
                            v-if="form.errors.account_holder_name"
                            class="mt-1 text-sm text-red-500"
                        >
                            {{ form.errors.account_holder_name }}
                        </p>
                    </div>

                    <div>
                        <label
                            class="block text-sm font-medium text-gray-700 mb-1"
                        >
                            Cabang (Opsional)
                        </label>
                        <input
                            v-model="form.branch"
                            type="text"
                            class="w-full rounded-lg border-gray-300 focus:border-purple-500 focus:ring-purple-500"
                            placeholder="Contoh: KCP Jakarta Pusat"
                        />
                    </div>

                    <div class="flex justify-end gap-3 pt-4">
                        <button
                            type="button"
                            @click="showAddModal = false"
                            class="px-4 py-2 text-gray-600 hover:bg-gray-100 rounded-lg transition-colors"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            :disabled="form.processing"
                            class="px-4 py-2 bg-purple-600 text-white rounded-lg hover:bg-purple-700 disabled:opacity-50 transition-colors"
                        >
                            {{ form.processing ? "Menyimpan..." : "Simpan" }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
