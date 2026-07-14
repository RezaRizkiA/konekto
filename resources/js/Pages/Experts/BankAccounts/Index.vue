<script setup lang="ts">
import { computed, ref } from "vue";
import { Head, useForm, usePage, router } from "@inertiajs/vue3";
import {
  Building2,
  CheckCircle2,
  Trash2,
  Plus,
  Loader2,
  ShieldCheck,
  AlertCircle,
  Star,
  CreditCard,
  ArrowRight
} from "lucide-vue-next";
import DashboardShell from "@/Components/Dashboard/DashboardShell.vue";
import InputError from "@/Components/InputError.vue";
import { useLogout } from "@/composables/auth/useLogout";
import { useExpertDashboardNav } from "@/Pages/Experts/useExpertDashboardNav";
import type { PageProps, User } from "@/types";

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

const page = usePage<PageProps>();
const user = computed<User | null>(() => page.props.auth.user);
const { logout } = useLogout();
const { navGroups, navItems, primaryAction } = useExpertDashboardNav();

// Form setup
const form = useForm({
  bank_name: "",
  custom_bank_name: "",
  account_number: "",
  account_holder_name: "",
  branch: "",
});

const commonBanks = [
  "Bank Central Asia (BCA)",
  "Bank Mandiri",
  "Bank Rakyat Indonesia (BRI)",
  "Bank Negara Indonesia (BNI)",
  "Bank Syariah Indonesia (BSI)",
  "Bank CIMB Niaga",
  "Bank Permata",
  "Lainnya"
];

const isLainnyaSelected = computed(() => form.bank_name === "Lainnya");

const handleAccountNumberInput = (event: Event) => {
  const input = event.target as HTMLInputElement;
  form.account_number = input.value.replace(/[^0-9]/g, "");
};

const submitForm = () => {
  const payloadBankName = isLainnyaSelected.value 
    ? form.custom_bank_name 
    : form.bank_name;

  form.transform((data) => ({
    ...data,
    bank_name: payloadBankName,
  })).post(route("expert.bank-accounts.store"), {
    onSuccess: () => {
      form.reset();
    },
  });
};

const setPrimary = (id: number) => {
  router.put(route("expert.bank-accounts.set-primary", { bankAccount: id }), {}, {
    preserveScroll: true,
  });
};

const deleteAccount = (id: number) => {
  if (confirm("Apakah Anda yakin ingin menghapus rekening bank ini?")) {
    router.delete(route("expert.bank-accounts.destroy", { bankAccount: id }), {
      preserveScroll: true,
    });
  }
};
</script>

<template>
  <Head title="Rekening Bank Expert" />

  <DashboardShell
    v-if="user"
    brand-name="Konekto"
    :brand-href="route('expert.dashboard')"
    :nav-groups="navGroups"
    :primary-action="primaryAction"
    :user="user"
    @logout="logout">
    <div class="p-4 md:p-6 xl:p-8 space-y-8 max-w-6xl mx-auto">
      <!-- Header -->
      <div>
        <p class="text-xs font-semibold uppercase tracking-wider text-on-surface-variant">
          Keuangan & Payout
        </p>
        <h1 class="mt-1 text-2xl font-bold tracking-tight text-on-surface md:text-3xl">
          Kelola Rekening Bank
        </h1>
        <p class="mt-1.5 text-sm text-on-surface-variant max-w-2xl leading-relaxed">
          Tambahkan dan atur rekening bank Anda untuk menerima pencairan dana dari sesi konsultasi yang telah selesai.
        </p>
      </div>

      <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
        <!-- List of Accounts -->
        <div class="lg:col-span-2 space-y-6">
          <div class="flex items-center justify-between">
            <h2 class="text-lg font-bold text-on-surface">Daftar Rekening</h2>
            <span class="text-xs text-on-surface-variant font-medium">
              {{ bankAccounts.length }} Rekening Terdaftar
            </span>
          </div>

          <!-- Empty State -->
          <div
            v-if="bankAccounts.length === 0"
            class="flex flex-col items-center justify-center text-center p-8 rounded-2xl border border-dashed border-outline-variant bg-surface-container-lowest min-h-64">
            <div class="flex h-14 w-14 items-center justify-center rounded-full bg-primary/10 text-primary">
              <CreditCard class="h-7 w-7" />
            </div>
            <h3 class="mt-4 text-base font-bold text-on-surface">Belum ada rekening bank</h3>
            <p class="mt-1.5 text-sm text-on-surface-variant max-w-sm">
              Anda belum menambahkan rekening bank. Tambahkan rekening bank utama melalui form di sebelah kanan untuk menerima pembayaran.
            </p>
          </div>

          <!-- Accounts Grid -->
          <div v-else class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div
              v-for="account in bankAccounts"
              :key="account.id"
              :class="[
                'relative p-6 rounded-2xl border transition-all duration-200 bg-surface-container-lowest shadow-modern-sm flex flex-col justify-between min-h-[190px]',
                account.is_primary 
                  ? 'border-primary ring-1 ring-primary' 
                  : 'border-outline-variant hover:border-outline-variant/80'
              ]">
              <div>
                <!-- Top badging -->
                <div class="flex items-start justify-between gap-2">
                  <div class="flex items-center gap-2">
                    <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-primary/10 text-primary">
                      <Building2 class="h-5 w-5" />
                    </div>
                    <div>
                      <h4 class="font-bold text-on-surface leading-tight text-sm md:text-base">
                        {{ account.bank_name }}
                      </h4>
                      <p v-if="account.branch" class="text-xs text-on-surface-variant mt-0.5">
                        Cabang: {{ account.branch }}
                      </p>
                    </div>
                  </div>

                  <!-- Badging -->
                  <div class="flex flex-col items-end gap-1">
                    <span
                      v-if="account.is_primary"
                      class="inline-flex items-center gap-1 rounded-full bg-primary/10 px-2 py-0.5 text-[10px] font-bold text-primary border border-primary/20">
                      <Star class="h-3 w-3 fill-current" />
                      Utama
                    </span>
                    <span
                      v-if="account.is_verified"
                      class="inline-flex items-center gap-0.5 rounded-full bg-emerald-50 dark:bg-emerald-950/40 px-2 py-0.5 text-[10px] font-bold text-emerald-600 border border-emerald-200 dark:border-emerald-800">
                      <ShieldCheck class="h-3 w-3" />
                      Terverifikasi
                    </span>
                    <span
                      v-else
                      class="inline-flex items-center gap-0.5 rounded-full bg-amber-50 dark:bg-amber-950/40 px-2 py-0.5 text-[10px] font-bold text-amber-600 border border-amber-200 dark:border-amber-800"
                      title="Rekening sedang diproses untuk verifikasi">
                      <AlertCircle class="h-3 w-3" />
                      Pending
                    </span>
                  </div>
                </div>

                <!-- Account detail numbers -->
                <div class="mt-6">
                  <span class="block text-xs uppercase tracking-wider text-on-surface-variant font-bold">
                    Nomor Rekening
                  </span>
                  <span class="block text-lg font-mono font-bold text-on-surface mt-0.5">
                    {{ account.account_number_masked }}
                  </span>
                  <span class="block text-sm text-on-surface-variant mt-1">
                    a.n. {{ account.account_holder_name }}
                  </span>
                </div>
              </div>

              <!-- Actions inside card -->
              <div class="mt-6 pt-4 border-t border-outline-variant/60 flex items-center justify-between">
                <button
                  v-if="!account.is_primary"
                  type="button"
                  @click="setPrimary(account.id)"
                  class="text-xs font-semibold text-primary hover:text-tertiary transition-colors flex items-center gap-1">
                  Jadikan Utama
                  <ArrowRight class="h-3.5 w-3.5" />
                </button>
                <span v-else class="text-xs font-semibold text-on-surface-variant/60 flex items-center gap-1 select-none">
                  <CheckCircle2 class="h-3.5 w-3.5 text-primary" /> Rekening utama aktif
                </span>

                <button
                  type="button"
                  @click="deleteAccount(account.id)"
                  class="p-2 rounded-lg text-on-surface-variant/70 hover:text-error hover:bg-error/5 transition-all"
                  aria-label="Hapus rekening">
                  <Trash2 class="h-4 w-4" />
                </button>
              </div>
            </div>
          </div>
        </div>

        <!-- Add Form -->
        <div class="lg:col-span-1">
          <div class="rounded-2xl border border-outline-variant bg-surface-container-lowest p-6 shadow-modern-sm space-y-6">
            <div>
              <h2 class="text-lg font-bold text-on-surface flex items-center gap-2">
                <Plus class="h-5 w-5 text-primary" />
                Tambah Rekening
              </h2>
              <p class="text-xs text-on-surface-variant mt-1 leading-relaxed">
                Pastikan nama pemilik rekening sesuai dengan identitas resmi Anda untuk mempermudah proses pencairan.
              </p>
            </div>

            <form @submit.prevent="submitForm" class="space-y-4">
              <!-- Bank Name -->
              <div class="space-y-1.5">
                <label for="bank_name" class="block text-sm font-semibold text-on-surface">
                  Nama Bank
                </label>
                <select
                  id="bank_name"
                  v-model="form.bank_name"
                  required
                  class="w-full rounded-xl border border-outline-variant bg-surface-container-lowest px-4 py-2.5 text-sm text-on-surface focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary transition-colors">
                  <option value="" disabled>Pilih Bank</option>
                  <option v-for="bank in commonBanks" :key="bank" :value="bank">
                    {{ bank }}
                  </option>
                </select>
                <InputError :message="form.errors.bank_name" />
              </div>

              <!-- Custom Bank Name if Lainnya -->
              <div v-if="isLainnyaSelected" class="space-y-1.5 animate-fadeIn">
                <label for="custom_bank_name" class="block text-sm font-semibold text-on-surface">
                  Nama Bank Kustom
                </label>
                <input
                  id="custom_bank_name"
                  type="text"
                  v-model="form.custom_bank_name"
                  placeholder="Ketik nama bank lainnya..."
                  required
                  class="w-full rounded-xl border border-outline-variant bg-surface-container-lowest px-4 py-2.5 text-sm text-on-surface placeholder:text-on-surface-variant/40 focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary transition-colors" />
                <InputError :message="form.errors.bank_name" />
              </div>

              <!-- Account Number -->
              <div class="space-y-1.5">
                <label for="account_number" class="block text-sm font-semibold text-on-surface">
                  Nomor Rekening
                </label>
                <input
                  id="account_number"
                  type="text"
                  v-model="form.account_number"
                  @input="handleAccountNumberInput"
                  placeholder="Contoh: 883091823"
                  required
                  class="w-full rounded-xl border border-outline-variant bg-surface-container-lowest px-4 py-2.5 text-sm font-mono text-on-surface placeholder:text-on-surface-variant/40 focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary transition-colors" />
                <InputError :message="form.errors.account_number" />
              </div>

              <!-- Account Holder Name -->
              <div class="space-y-1.5">
                <label for="account_holder_name" class="block text-sm font-semibold text-on-surface">
                  Nama Pemilik Rekening
                </label>
                <input
                  id="account_holder_name"
                  type="text"
                  v-model="form.account_holder_name"
                  placeholder="Nama sesuai buku tabungan"
                  required
                  class="w-full rounded-xl border border-outline-variant bg-surface-container-lowest px-4 py-2.5 text-sm text-on-surface placeholder:text-on-surface-variant/40 focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary transition-colors" />
                <InputError :message="form.errors.account_holder_name" />
              </div>

              <!-- Branch -->
              <div class="space-y-1.5">
                <label for="branch" class="block text-sm font-semibold text-on-surface">
                  Cabang Bank (Opsional)
                </label>
                <input
                  id="branch"
                  type="text"
                  v-model="form.branch"
                  placeholder="Contoh: KCP Sudirman Jakarta"
                  class="w-full rounded-xl border border-outline-variant bg-surface-container-lowest px-4 py-2.5 text-sm text-on-surface placeholder:text-on-surface-variant/40 focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary transition-colors" />
                <InputError :message="form.errors.branch" />
              </div>

              <!-- Submit button -->
              <button
                type="submit"
                :disabled="form.processing"
                class="w-full inline-flex h-11 items-center justify-center gap-2 rounded-xl bg-primary px-6 text-sm font-semibold text-on-primary shadow-modern-sm transition-all hover:bg-tertiary active:scale-[0.98] disabled:cursor-not-allowed disabled:opacity-60 mt-2">
                <Loader2 v-if="form.processing" class="h-4 w-4 animate-spin" />
                <CheckCircle2 v-else class="h-4 w-4" />
                <span>{{ form.processing ? "Menyimpan..." : "Tambah Rekening" }}</span>
              </button>
            </form>
          </div>
        </div>
      </div>
    </div>
  </DashboardShell>
</template>
