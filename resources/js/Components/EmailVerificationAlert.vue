<script setup lang="ts">
import { computed } from "vue";
import { Link, usePage } from "@inertiajs/vue3";
import { Icon } from "@iconify/vue";

const page = usePage();

const needsVerification = computed(
    () => page.props.auth.user !== null && !page.props.auth.user.email_verified_at,
);
</script>

<template>
    <div
        v-if="needsVerification"
        class="rounded-lg border border-yellow-200 bg-yellow-50 p-4"
    >
        <div class="flex">
            <div class="flex-shrink-0">
                <Icon icon="lucide:alert-triangle" class="h-5 w-5 text-yellow-400 shrink-0" />
            </div>
            <div class="ml-3">
                <h3 class="text-sm font-medium text-yellow-800">
                    Email belum diverifikasi
                </h3>
                <div class="mt-2 text-sm text-yellow-700">
                    <p>
                        Silakan verifikasi email Anda untuk mengakses semua
                        fitur.
                        <Link
                            :href="route('verification.send')"
                            method="post"
                            as="button"
                            class="font-medium text-yellow-800 underline hover:text-yellow-900"
                        >
                            Kirim ulang email verifikasi
                        </Link>
                    </p>
                </div>
            </div>
        </div>
    </div>
</template>
