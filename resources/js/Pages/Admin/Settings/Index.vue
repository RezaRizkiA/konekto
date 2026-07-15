<script setup lang="ts">
import AdminLayout from "@/Layouts/AdminLayout.vue";
import { Head, Link } from "@inertiajs/vue3";
import { Key, Bot, ChevronRight, Settings, Globe } from "lucide-vue-next";
</script>

<template>
  <Head title="Admin Settings" />

  <AdminLayout>
    <div class="py-6">
      <div class="space-y-6">
        <!-- Header -->
        <div class="flex items-center gap-3">
          <div class="rounded-xl bg-primary/10 p-3 text-primary">
            <Settings class="h-6 w-6" />
          </div>
          <div>
            <h1 class="text-3xl font-extrabold tracking-tight text-on-surface">Settings</h1>
            <p class="mt-1 text-sm text-on-surface-variant">
              Pusat pengaturan admin dan konten bantuan.
            </p>
          </div>
        </div>

        <!-- Settings Options Grid -->
        <div class="grid gap-4 md:grid-cols-2">
          <!-- Role Access Settings Link -->
          <Link
            :href="route('admin.roles.index')"
            class="flex items-start justify-between rounded-xl border border-outline-variant bg-surface-container-lowest p-6 shadow-modern-sm transition-all hover:bg-surface-container-low"
          >
            <div class="flex items-start gap-4">
              <div class="rounded-xl bg-primary/10 p-3 text-primary mt-0.5">
                <Key class="h-5 w-5" />
              </div>
              <div>
                <h2 class="font-bold text-on-surface text-base">Role Access</h2>
                <p class="mt-1 text-sm text-on-surface-variant">
                  Kelola hak akses dan permission untuk setiap role di sistem.
                </p>
              </div>
            </div>
            <ChevronRight class="h-5 w-5 text-on-surface-variant mt-1.5 shrink-0" />
          </Link>

          <!-- Help Chatbot Settings Link -->
          <Link
            :href="route('admin.help-chatbot.index')"
            class="flex items-start justify-between rounded-xl border border-outline-variant bg-surface-container-lowest p-6 shadow-modern-sm transition-all hover:bg-surface-container-low"
          >
            <div class="flex items-start gap-4">
              <div class="rounded-xl bg-tertiary/10 p-3 text-tertiary mt-0.5">
                <Bot class="h-5 w-5" />
              </div>
              <div>
                <h2 class="font-bold text-on-surface text-base">Help Chatbot</h2>
                <p class="mt-1 text-sm text-on-surface-variant">
                  Kelola kategori, langkah-langkah, dan jawaban bantuan widget.
                </p>
              </div>
            </div>
            <ChevronRight class="h-5 w-5 text-on-surface-variant mt-1.5 shrink-0" />
          </Link>

          <!-- Third-Party Integrations Link -->
          <Link
            :href="route('admin.settings.integrations.index')"
            class="flex items-start justify-between rounded-xl border border-outline-variant bg-surface-container-lowest p-6 shadow-modern-sm transition-all hover:bg-surface-container-low"
          >
            <div class="flex items-start gap-4">
              <div class="rounded-xl bg-primary/10 p-3 text-primary mt-0.5">
                <Globe class="h-5 w-5" />
              </div>
              <div>
                <h2 class="font-bold text-on-surface text-base">Third-Party Integrations</h2>
                <p class="mt-1 text-sm text-on-surface-variant">
                  Kelola kredensial dan status integrasi eksternal platform Konekto.
                </p>
              </div>
            </div>
            <ChevronRight class="h-5 w-5 text-on-surface-variant mt-1.5 shrink-0" />
          </Link>
        </div>
      </div>
    </div>
  </AdminLayout>
</template>
