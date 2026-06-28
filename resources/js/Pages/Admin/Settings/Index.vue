<script setup lang="ts">
import AdminLayout from "@/Layouts/AdminLayout.vue";
import { Head, Link } from "@inertiajs/vue3";
</script>

<template>
  <Head title="Admin Settings" />

  <AdminLayout>
    <div class="py-6">
      <div class="mx-auto max-w-4xl px-4 sm:px-6 lg:px-8">
        <div class="mb-6">
          <h1 class="text-2xl font-bold text-gray-900">Settings</h1>
          <p class="text-sm text-gray-500">Pusat pengaturan admin dan konten bantuan.</p>
        </div>

        <div class="grid gap-4 md:grid-cols-2">
          <Link :href="route('admin.roles.index')" class="rounded-lg bg-white p-5 shadow-sm hover:bg-gray-50">
            <h2 class="font-semibold text-gray-900">Role Access</h2>
            <p class="mt-1 text-sm text-gray-500">Atur hak akses operations admin.</p>
          </Link>
          <Link :href="route('admin.help-chatbot.index')" class="rounded-lg bg-white p-5 shadow-sm hover:bg-gray-50">
            <h2 class="font-semibold text-gray-900">Help Chatbot</h2>
            <p class="mt-1 text-sm text-gray-500">Kelola kategori dan jawaban bantuan.</p>
          </Link>
        </div>
      </div>
    </div>
  </AdminLayout>
</template>
