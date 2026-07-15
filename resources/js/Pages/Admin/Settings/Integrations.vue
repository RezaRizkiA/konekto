<script setup lang="ts">
import AdminLayout from "@/Layouts/AdminLayout.vue";
import { Head, Link, useForm } from "@inertiajs/vue3";
import { ref } from "vue";
import axios from "axios";
import {
  ChevronLeft,
  Settings,
  Save,
  RefreshCw,
  Eye,
  EyeOff,
  CheckCircle,
  XCircle,
  Copy,
  Check,
  CreditCard,
  Calendar,
  AlertCircle
} from "lucide-vue-next";

const props = defineProps<{
  settings: {
    midtrans_active: boolean;
    midtrans_mode: 'sandbox' | 'production';
    midtrans_server_key: string;
    midtrans_client_key: string;
    midtrans_merchant_id: string;
    google_calendar_active: boolean;
    google_client_id: string;
    google_client_secret: string;
    google_redirect_uri: string;
  };
  webhookUrls: {
    midtrans: string;
    google: string;
  };
}>();

// Form setup using Inertia useForm
const form = useForm({
  midtrans_active: props.settings.midtrans_active,
  midtrans_mode: props.settings.midtrans_mode,
  midtrans_server_key: props.settings.midtrans_server_key,
  midtrans_client_key: props.settings.midtrans_client_key,
  midtrans_merchant_id: props.settings.midtrans_merchant_id,
  google_calendar_active: props.settings.google_calendar_active,
  google_client_id: props.settings.google_client_id,
  google_client_secret: props.settings.google_client_secret,
  google_redirect_uri: props.settings.google_redirect_uri,
});

// UI states for visibility toggles
const showMidtransServerKey = ref(false);
const showMidtransClientKey = ref(false);
const showMidtransMerchantId = ref(false);
const showGoogleClientId = ref(false);
const showGoogleClientSecret = ref(false);

// UI states for connection testing
const testingMidtrans = ref(false);
const midtransTestResult = ref<{ success: boolean; message: string } | null>(null);

const testingGoogle = ref(false);
const googleTestResult = ref<{ success: boolean; message: string } | null>(null);

// UI states for copy actions
const copiedMidtransWebhook = ref(false);
const copiedGoogleRedirect = ref(false);

const copyToClipboard = async (text: string, type: 'midtrans' | 'google') => {
  try {
    await navigator.clipboard.writeText(text);
    if (type === 'midtrans') {
      copiedMidtransWebhook.value = true;
      setTimeout(() => copiedMidtransWebhook.value = false, 2000);
    } else {
      copiedGoogleRedirect.value = true;
      setTimeout(() => copiedGoogleRedirect.value = false, 2000);
    }
  } catch (err) {
    console.error("Gagal menyalin teks: ", err);
  }
};

const handleSave = () => {
  form.put(route("admin.settings.integrations.update"), {
    preserveScroll: true,
  });
};

const testMidtransConnection = async () => {
  testingMidtrans.value = true;
  midtransTestResult.value = null;
  try {
    const response = await axios.post(route("admin.settings.integrations.test"), {
      type: "midtrans",
      midtrans_mode: form.midtrans_mode,
      midtrans_server_key: form.midtrans_server_key,
    });
    midtransTestResult.value = {
      success: response.data.success,
      message: response.data.message,
    };
  } catch (error: any) {
    midtransTestResult.value = {
      success: false,
      message: error.response?.data?.message || "Terjadi kesalahan koneksi ke server Midtrans.",
    };
  } finally {
    testingMidtrans.value = false;
  }
};

const testGoogleConnection = async () => {
  testingGoogle.value = true;
  googleTestResult.value = null;
  try {
    const response = await axios.post(route("admin.settings.integrations.test"), {
      type: "google",
      google_client_id: form.google_client_id,
      google_client_secret: form.google_client_secret,
      google_redirect_uri: form.google_redirect_uri,
    });
    googleTestResult.value = {
      success: response.data.success,
      message: response.data.message,
    };
  } catch (error: any) {
    googleTestResult.value = {
      success: false,
      message: error.response?.data?.message || "Terjadi kesalahan koneksi ke server Google.",
    };
  } finally {
    testingGoogle.value = false;
  }
};
</script>

<template>
  <Head title="Third-Party Integrations" />

  <AdminLayout>
    <div class="py-6 max-w-6xl mx-auto space-y-6">
      <!-- Breadcrumb & Header -->
      <div class="space-y-4">
        <Link
          :href="route('admin.settings.index')"
          class="inline-flex items-center gap-2 text-sm font-medium text-on-surface-variant hover:text-primary transition-colors"
        >
          <ChevronLeft class="h-4 w-4" />
          Kembali ke Settings
        </Link>

        <div class="flex items-center justify-between gap-4 flex-wrap">
          <div class="flex items-center gap-3">
            <div class="rounded-xl bg-primary/10 p-3 text-primary">
              <Settings class="h-6 w-6" />
            </div>
            <div>
              <h1 class="text-3xl font-extrabold tracking-tight text-on-surface">Third-Party Integrations</h1>
              <p class="mt-1 text-sm text-on-surface-variant">
                Kelola kredensial dan status integrasi eksternal platform Konekto.
              </p>
            </div>
          </div>

          <button
            @click="handleSave"
            :disabled="form.processing"
            class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-primary text-on-primary font-semibold text-sm shadow-modern hover:bg-primary-hover transition-all disabled:opacity-50"
          >
            <Save v-if="!form.processing" class="h-4 w-4" />
            <RefreshCw v-else class="h-4 w-4 animate-spin" />
            Simpan Perubahan
          </button>
        </div>
      </div>

      <!-- Flash Notification -->
      <div
        v-if="$page.props.flash?.success"
        class="flex items-center gap-3 p-4 rounded-xl border border-success/20 bg-success/10 text-success text-sm"
      >
        <CheckCircle class="h-5 w-5 shrink-0" />
        <div>{{ $page.props.flash.success }}</div>
      </div>

      <!-- Main Form -->
      <form @submit.prevent="handleSave" class="grid gap-6 md:grid-cols-2">
        
        <!-- MIDTRANS INTEGRATION CARD -->
        <div class="rounded-xl border border-outline-variant bg-surface-container-lowest p-6 shadow-modern-sm flex flex-col justify-between">
          <div class="space-y-5">
            <!-- Header Card -->
            <div class="flex items-center justify-between pb-3 border-b border-outline-variant">
              <div class="flex items-center gap-3">
                <div class="rounded-lg bg-primary/10 p-2 text-primary">
                  <CreditCard class="h-5 w-5" />
                </div>
                <div>
                  <h2 class="font-bold text-on-surface text-lg">Midtrans Payment Gateway</h2>
                  <p class="text-xs text-on-surface-variant">Kelola pemrosesan pembayaran klien.</p>
                </div>
              </div>
              
              <!-- Toggle Active Switch -->
              <label class="relative inline-flex items-center cursor-pointer">
                <input
                  type="checkbox"
                  v-model="form.midtrans_active"
                  class="sr-only peer"
                />
                <div class="w-11 h-6 bg-outline rounded-full peer peer-focus:ring-2 peer-focus:ring-primary/20 peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-0.5 after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-primary"></div>
              </label>
            </div>

            <!-- Inputs Group -->
            <div class="space-y-4" :class="{ 'opacity-60 pointer-events-none': !form.midtrans_active }">
              <!-- Environment Selector -->
              <div>
                <label class="block text-xs font-semibold text-on-surface-variant uppercase tracking-wider mb-1.5">Environment Mode</label>
                <select
                  v-model="form.midtrans_mode"
                  class="w-full rounded-lg border border-outline bg-surface-container-lowest text-on-surface text-sm p-2.5 focus:border-primary focus:ring-1 focus:ring-primary"
                >
                  <option value="sandbox">Sandbox (Testing)</option>
                  <option value="production">Production (Live)</option>
                </select>
              </div>

              <!-- Merchant ID -->
              <div>
                <label class="block text-xs font-semibold text-on-surface-variant uppercase tracking-wider mb-1.5">Merchant ID</label>
                <div class="relative">
                  <input
                    :type="showMidtransMerchantId ? 'text' : 'password'"
                    v-model="form.midtrans_merchant_id"
                    placeholder="Masukkan Midtrans Merchant ID"
                    class="w-full rounded-lg border border-outline bg-surface-container-lowest text-on-surface text-sm p-2.5 pr-10 focus:border-primary focus:ring-1 focus:ring-primary"
                  />
                  <button
                    type="button"
                    @click="showMidtransMerchantId = !showMidtransMerchantId"
                    class="absolute inset-y-0 right-0 pr-3 flex items-center text-on-surface-variant hover:text-on-surface"
                  >
                    <Eye v-if="!showMidtransMerchantId" class="h-4 w-4" />
                    <EyeOff v-else class="h-4 w-4" />
                  </button>
                </div>
                <div v-if="form.errors.midtrans_merchant_id" class="text-xs text-error mt-1">{{ form.errors.midtrans_merchant_id }}</div>
              </div>

              <!-- Client Key -->
              <div>
                <label class="block text-xs font-semibold text-on-surface-variant uppercase tracking-wider mb-1.5">Client Key</label>
                <div class="relative">
                  <input
                    :type="showMidtransClientKey ? 'text' : 'password'"
                    v-model="form.midtrans_client_key"
                    placeholder="Masukkan Midtrans Client Key"
                    class="w-full rounded-lg border border-outline bg-surface-container-lowest text-on-surface text-sm p-2.5 pr-10 focus:border-primary focus:ring-1 focus:ring-primary"
                  />
                  <button
                    type="button"
                    @click="showMidtransClientKey = !showMidtransClientKey"
                    class="absolute inset-y-0 right-0 pr-3 flex items-center text-on-surface-variant hover:text-on-surface"
                  >
                    <Eye v-if="!showMidtransClientKey" class="h-4 w-4" />
                    <EyeOff v-else class="h-4 w-4" />
                  </button>
                </div>
                <div v-if="form.errors.midtrans_client_key" class="text-xs text-error mt-1">{{ form.errors.midtrans_client_key }}</div>
              </div>

              <!-- Server Key -->
              <div>
                <label class="block text-xs font-semibold text-on-surface-variant uppercase tracking-wider mb-1.5">Server Key</label>
                <div class="relative">
                  <input
                    :type="showMidtransServerKey ? 'text' : 'password'"
                    v-model="form.midtrans_server_key"
                    placeholder="Masukkan Midtrans Server Key"
                    class="w-full rounded-lg border border-outline bg-surface-container-lowest text-on-surface text-sm p-2.5 pr-10 focus:border-primary focus:ring-1 focus:ring-primary"
                  />
                  <button
                    type="button"
                    @click="showMidtransServerKey = !showMidtransServerKey"
                    class="absolute inset-y-0 right-0 pr-3 flex items-center text-on-surface-variant hover:text-on-surface"
                  >
                    <Eye v-if="!showMidtransServerKey" class="h-4 w-4" />
                    <EyeOff v-else class="h-4 w-4" />
                  </button>
                </div>
                <div v-if="form.errors.midtrans_server_key" class="text-xs text-error mt-1">{{ form.errors.midtrans_server_key }}</div>
              </div>

              <!-- Webhook URL Display -->
              <div class="p-3.5 rounded-lg border border-outline-variant bg-surface-container-low space-y-1">
                <div class="text-[10px] font-bold text-on-surface-variant uppercase tracking-widest">Midtrans Webhook URL</div>
                <div class="flex items-center justify-between gap-3">
                  <span class="text-xs text-on-surface font-mono truncate select-all">{{ webhookUrls.midtrans }}</span>
                  <button
                    type="button"
                    @click="copyToClipboard(webhookUrls.midtrans, 'midtrans')"
                    class="p-1.5 rounded-md hover:bg-surface-container-high text-on-surface-variant hover:text-on-surface transition-all shrink-0"
                    title="Salin Webhook URL"
                  >
                    <Check v-if="copiedMidtransWebhook" class="h-3.5 w-3.5 text-success" />
                    <Copy v-else class="h-3.5 w-3.5" />
                  </button>
                </div>
              </div>
            </div>
          </div>

          <!-- Connection Test Section -->
          <div class="mt-6 pt-5 border-t border-outline-variant space-y-3" :class="{ 'opacity-60 pointer-events-none': !form.midtrans_active }">
            <div class="flex items-center justify-between gap-4">
              <span class="text-xs text-on-surface-variant">Uji fungsionalitas kunci API:</span>
              <button
                type="button"
                @click="testMidtransConnection"
                :disabled="testingMidtrans"
                class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg border border-outline bg-surface-container-lowest text-on-surface font-medium text-xs hover:bg-surface-container-low transition-all disabled:opacity-50"
              >
                <RefreshCw v-if="testingMidtrans" class="h-3 w-3 animate-spin" />
                <span>Uji Koneksi</span>
              </button>
            </div>

            <!-- Connection Test Result -->
            <div
              v-if="midtransTestResult"
              :class="[
                'flex items-start gap-2.5 p-3 rounded-lg border text-xs',
                midtransTestResult.success
                  ? 'border-success/20 bg-success/5 text-success'
                  : 'border-error/20 bg-error/5 text-error'
              ]"
            >
              <CheckCircle v-if="midtransTestResult.success" class="h-4 w-4 shrink-0 mt-0.5" />
              <AlertCircle v-else class="h-4 w-4 shrink-0 mt-0.5" />
              <div>{{ midtransTestResult.message }}</div>
            </div>
          </div>
        </div>

        <!-- GOOGLE API INTEGRATION CARD -->
        <div class="rounded-xl border border-outline-variant bg-surface-container-lowest p-6 shadow-modern-sm flex flex-col justify-between">
          <div class="space-y-5">
            <!-- Header Card -->
            <div class="flex items-center justify-between pb-3 border-b border-outline-variant">
              <div class="flex items-center gap-3">
                <div class="rounded-lg bg-tertiary/10 p-2 text-tertiary">
                  <Calendar class="h-5 w-5" />
                </div>
                <div>
                  <h2 class="font-bold text-on-surface text-lg">Google Workspace & Calendar</h2>
                  <p class="text-xs text-on-surface-variant">Autentikasi OAuth & sinkronisasi jadwal.</p>
                </div>
              </div>
              
              <!-- Toggle Active Switch -->
              <label class="relative inline-flex items-center cursor-pointer">
                <input
                  type="checkbox"
                  v-model="form.google_calendar_active"
                  class="sr-only peer"
                />
                <div class="w-11 h-6 bg-outline rounded-full peer peer-focus:ring-2 peer-focus:ring-tertiary/20 peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-0.5 after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-tertiary"></div>
              </label>
            </div>

            <!-- Inputs Group -->
            <div class="space-y-4" :class="{ 'opacity-60 pointer-events-none': !form.google_calendar_active }">
              <!-- Client ID -->
              <div>
                <label class="block text-xs font-semibold text-on-surface-variant uppercase tracking-wider mb-1.5">Client ID</label>
                <div class="relative">
                  <input
                    :type="showGoogleClientId ? 'text' : 'password'"
                    v-model="form.google_client_id"
                    placeholder="Masukkan Google Client ID"
                    class="w-full rounded-lg border border-outline bg-surface-container-lowest text-on-surface text-sm p-2.5 pr-10 focus:border-tertiary focus:ring-1 focus:ring-tertiary"
                  />
                  <button
                    type="button"
                    @click="showGoogleClientId = !showGoogleClientId"
                    class="absolute inset-y-0 right-0 pr-3 flex items-center text-on-surface-variant hover:text-on-surface"
                  >
                    <Eye v-if="!showGoogleClientId" class="h-4 w-4" />
                    <EyeOff v-else class="h-4 w-4" />
                  </button>
                </div>
                <div v-if="form.errors.google_client_id" class="text-xs text-error mt-1">{{ form.errors.google_client_id }}</div>
              </div>

              <!-- Client Secret -->
              <div>
                <label class="block text-xs font-semibold text-on-surface-variant uppercase tracking-wider mb-1.5">Client Secret</label>
                <div class="relative">
                  <input
                    :type="showGoogleClientSecret ? 'text' : 'password'"
                    v-model="form.google_client_secret"
                    placeholder="Masukkan Google Client Secret"
                    class="w-full rounded-lg border border-outline bg-surface-container-lowest text-on-surface text-sm p-2.5 pr-10 focus:border-tertiary focus:ring-1 focus:ring-tertiary"
                  />
                  <button
                    type="button"
                    @click="showGoogleClientSecret = !showGoogleClientSecret"
                    class="absolute inset-y-0 right-0 pr-3 flex items-center text-on-surface-variant hover:text-on-surface"
                  >
                    <Eye v-if="!showGoogleClientSecret" class="h-4 w-4" />
                    <EyeOff v-else class="h-4 w-4" />
                  </button>
                </div>
                <div v-if="form.errors.google_client_secret" class="text-xs text-error mt-1">{{ form.errors.google_client_secret }}</div>
              </div>

              <!-- Redirect URI Input -->
              <div>
                <label class="block text-xs font-semibold text-on-surface-variant uppercase tracking-wider mb-1.5">Authorized Redirect URI</label>
                <input
                  type="text"
                  v-model="form.google_redirect_uri"
                  placeholder="Masukkan Google Redirect URI (e.g. https://yourdomain.com/auth/google/callback)"
                  class="w-full rounded-lg border border-outline bg-surface-container-lowest text-on-surface text-sm p-2.5 focus:border-tertiary focus:ring-1 focus:ring-tertiary"
                />
                <div v-if="form.errors.google_redirect_uri" class="text-xs text-error mt-1">{{ form.errors.google_redirect_uri }}</div>
              </div>

              <!-- Copy Redirect URI Helper -->
              <div class="p-3.5 rounded-lg border border-outline-variant bg-surface-container-low space-y-1">
                <div class="text-[10px] font-bold text-on-surface-variant uppercase tracking-widest">Recommended Redirect URI</div>
                <div class="flex items-center justify-between gap-3">
                  <span class="text-xs text-on-surface font-mono truncate select-all">{{ webhookUrls.google }}/auth/google/callback</span>
                  <button
                    type="button"
                    @click="copyToClipboard(webhookUrls.google + '/auth/google/callback', 'google')"
                    class="p-1.5 rounded-md hover:bg-surface-container-high text-on-surface-variant hover:text-on-surface transition-all shrink-0"
                    title="Salin Redirect URI"
                  >
                    <Check v-if="copiedGoogleRedirect" class="h-3.5 w-3.5 text-success" />
                    <Copy v-else class="h-3.5 w-3.5" />
                  </button>
                </div>
              </div>
            </div>
          </div>

          <!-- Connection Test Section -->
          <div class="mt-6 pt-5 border-t border-outline-variant space-y-3" :class="{ 'opacity-60 pointer-events-none': !form.google_calendar_active }">
            <div class="flex items-center justify-between gap-4">
              <span class="text-xs text-on-surface-variant">Uji fungsionalitas kunci API Google:</span>
              <button
                type="button"
                @click="testGoogleConnection"
                :disabled="testingGoogle"
                class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg border border-outline bg-surface-container-lowest text-on-surface font-medium text-xs hover:bg-surface-container-low transition-all disabled:opacity-50"
              >
                <RefreshCw v-if="testingGoogle" class="h-3 w-3 animate-spin" />
                <span>Uji Koneksi</span>
              </button>
            </div>

            <!-- Connection Test Result -->
            <div
              v-if="googleTestResult"
              :class="[
                'flex items-start gap-2.5 p-3 rounded-lg border text-xs',
                googleTestResult.success
                  ? 'border-success/20 bg-success/5 text-success'
                  : 'border-error/20 bg-error/5 text-error'
              ]"
            >
              <CheckCircle v-if="googleTestResult.success" class="h-4 w-4 shrink-0 mt-0.5" />
              <AlertCircle v-else class="h-4 w-4 shrink-0 mt-0.5" />
              <div>{{ googleTestResult.message }}</div>
            </div>
          </div>
        </div>

      </form>
    </div>
  </AdminLayout>
</template>
