<script setup lang="ts">
import { ref, computed } from "vue";
import { Link, usePage } from "@inertiajs/vue3";
import SidebarLink from "@/Components/Admin/SidebarLink.vue";
import Dropdown from "@/Components/Dropdown.vue";
import DropdownLink from "@/Components/DropdownLink.vue";
import InertiaFlashMessage from "@/Components/Shared/InertiaFlashMessage.vue";
import { useLogout } from "@/composables/auth/useLogout";

const page = usePage();
const sidebarOpen = ref(false);
const authUser = computed(() => page.props.auth.user);
const { logout } = useLogout();

const navigation = computed(() => [
    {
        name: "Dashboard",
        href: route("admin.dashboard"),
        icon: "dashboard",
        current: route().current("admin.dashboard"),
    },
    {
        name: "Users",
        href: route("admin.users.index"),
        icon: "users",
        current: route().current("admin.users.*"),
    },
    {
        name: "Clients",
        href: route("admin.clients.index"),
        icon: "building",
        current: route().current("admin.clients.*"),
    },
    {
        name: "Experts",
        href: route("admin.experts.index"),
        icon: "academic",
        current: route().current("admin.experts.*"),
    },
    {
        name: "Categories",
        href: route("admin.categories.index"),
        icon: "tag",
        current: route().current("admin.categories.*"),
    },
    {
        name: "Appointments",
        href: route("admin.appointments.index"),
        icon: "calendar",
        current: route().current("admin.appointments.*"),
    },
    {
        name: "Transactions",
        href: route("admin.transactions.index"),
        icon: "currency",
        current: route().current("admin.transactions.*"),
    },
    {
        name: "Support Queue",
        href: route("admin.support-queue.index"),
        icon: "calendar",
        current: route().current("admin.support-queue.*"),
    },
    {
        name: "Help Chatbot",
        href: route("admin.help-chatbot.index"),
        icon: "calendar",
        current: route().current("admin.help-chatbot.*"),
    },
    {
        name: "Settings",
        href: route("admin.settings.index"),
        icon: "cog",
        current: route().current("admin.settings.*"),
    },
]);
</script>

<template>
    <div class="min-h-screen bg-gray-100">
        <InertiaFlashMessage />

        <!-- Mobile sidebar overlay -->
        <div
            v-show="sidebarOpen"
            class="fixed inset-0 z-40 bg-gray-900/80 lg:hidden"
            @click="sidebarOpen = false"
        ></div>

        <!-- Mobile sidebar -->
        <div
            :class="[
                sidebarOpen ? 'translate-x-0' : '-translate-x-full',
                'fixed inset-y-0 left-0 z-50 w-72 transform bg-gray-900 transition-transform duration-300 ease-in-out lg:hidden',
            ]"
        >
            <div class="flex h-16 items-center justify-between px-6">
                <Link
                    :href="route('admin.dashboard')"
                    class="flex items-center gap-2"
                >
                    <div
                        class="flex h-8 w-8 items-center justify-center rounded-lg bg-indigo-600"
                    >
                        <span class="text-lg font-bold text-white">K</span>
                    </div>
                    <span class="text-lg font-semibold text-white"
                        >Konekto</span
                    >
                </Link>
                <button
                    @click="sidebarOpen = false"
                    class="text-gray-400 hover:text-white"
                >
                    <svg
                        class="h-6 w-6"
                        fill="none"
                        viewBox="0 0 24 24"
                        stroke-width="1.5"
                        stroke="currentColor"
                    >
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            d="M6 18L18 6M6 6l12 12"
                        />
                    </svg>
                </button>
            </div>
            <nav class="mt-4 px-4">
                <ul class="space-y-1">
                    <li v-for="item in navigation" :key="item.name">
                        <SidebarLink
                            :href="item.href"
                            :icon="item.icon"
                            :active="item.current"
                        >
                            {{ item.name }}
                        </SidebarLink>
                    </li>
                </ul>
            </nav>
        </div>

        <!-- Desktop sidebar -->
        <div
            class="hidden lg:fixed lg:inset-y-0 lg:z-50 lg:flex lg:w-72 lg:flex-col"
        >
            <div
                class="flex grow flex-col gap-y-5 overflow-y-auto bg-gray-900 px-6 pb-4"
            >
                <div class="flex h-16 shrink-0 items-center">
                    <Link
                        :href="route('admin.dashboard')"
                        class="flex items-center gap-2"
                    >
                        <div
                            class="flex h-8 w-8 items-center justify-center rounded-lg bg-indigo-600"
                        >
                            <span class="text-lg font-bold text-white">K</span>
                        </div>
                        <span class="text-lg font-semibold text-white"
                            >Konekto Admin</span
                        >
                    </Link>
                </div>
                <nav class="flex flex-1 flex-col">
                    <ul class="flex flex-1 flex-col gap-y-7">
                        <li>
                            <ul class="-mx-2 space-y-1">
                                <li v-for="item in navigation" :key="item.name">
                                    <SidebarLink
                                        :href="item.href"
                                        :icon="item.icon"
                                        :active="item.current"
                                    >
                                        {{ item.name }}
                                    </SidebarLink>
                                </li>
                            </ul>
                        </li>
                    </ul>
                </nav>
            </div>
        </div>

        <!-- Main content -->
        <div class="lg:pl-72">
            <!-- Top bar -->
            <div
                class="sticky top-0 z-40 flex h-16 shrink-0 items-center gap-x-4 border-b border-gray-200 bg-white px-4 shadow-sm sm:gap-x-6 sm:px-6 lg:px-8"
            >
                <!-- Mobile menu button -->
                <button
                    @click="sidebarOpen = true"
                    class="-m-2.5 p-2.5 text-gray-700 lg:hidden"
                >
                    <svg
                        class="h-6 w-6"
                        fill="none"
                        viewBox="0 0 24 24"
                        stroke-width="1.5"
                        stroke="currentColor"
                    >
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5"
                        />
                    </svg>
                </button>

                <!-- Separator -->
                <div class="h-6 w-px bg-gray-200 lg:hidden"></div>

                <div
                    class="flex flex-1 justify-end gap-x-4 self-stretch lg:gap-x-6"
                >
                    <!-- Profile dropdown -->
                    <div class="flex items-center gap-x-4 lg:gap-x-6">
                        <Dropdown align="right" width="48">
                            <template #trigger>
                                <button class="-m-1.5 flex items-center p-1.5">
                                    <span class="sr-only">Open user menu</span>
                                    <div
                                        class="flex h-8 w-8 items-center justify-center rounded-full bg-gray-200 text-sm font-medium text-gray-600"
                                    >
                                        {{
                                            authUser?.name
                                                .charAt(0)
                                                .toUpperCase()
                                        }}
                                    </div>
                                    <span
                                        class="hidden lg:flex lg:items-center"
                                    >
                                        <span
                                            class="ml-4 text-sm font-semibold text-gray-900"
                                        >
                                            {{ authUser?.name }}
                                        </span>
                                        <svg
                                            class="ml-2 h-5 w-5 text-gray-400"
                                            viewBox="0 0 20 20"
                                            fill="currentColor"
                                        >
                                            <path
                                                fill-rule="evenodd"
                                                d="M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.938a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z"
                                                clip-rule="evenodd"
                                            />
                                        </svg>
                                    </span>
                                </button>
                            </template>

                            <template #content>
                                <DropdownLink :href="route('profile.edit')"
                                    >Profile</DropdownLink
                                >
                                <DropdownLink :href="route('dashboard')"
                                    >User Dashboard</DropdownLink
                                >
                                <button
                                    type="button"
                                    class="block w-full px-4 py-2 text-left text-sm leading-5 text-gray-700 transition duration-150 ease-in-out hover:bg-gray-100 focus:bg-gray-100 focus:outline-none"
                                    @click="logout"
                                >
                                    Logout
                                </button>
                            </template>
                        </Dropdown>
                    </div>
                </div>
            </div>

            <!-- Page content -->
            <main class="py-10">
                <div class="px-4 sm:px-6 lg:px-8">
                    <!-- Page header -->
                    <header v-if="$slots.header" class="mb-8">
                        <slot name="header" />
                    </header>

                    <!-- Page content -->
                    <slot />
                </div>
            </main>
        </div>
    </div>
</template>
