<script setup lang="ts">
import { ref } from "vue";
import { Head, Link, router } from "@inertiajs/vue3";
import { User, Building2, Medal, ArrowLeft, ArrowRight } from "lucide-vue-next";

interface RoleOption {
    id: string;
    number: string;
    title: string;
    subtitle: string;
    description: string;
    href: string;
    icon: any;
}

const roles: RoleOption[] = [
    {
        id: "user",
        number: "01",
        title: "Individual",
        subtitle: "Find an Expert",
        description: "For personal growth, learning, and 1:1 mentorship.",
        href: route("register.user"),
        icon: User,
    },
    {
        id: "client",
        number: "02",
        title: "Enterprise",
        subtitle: "Business Solutions",
        description: "Scale your team with on-demand industry consultants.",
        href: route("register.client"),
        icon: Building2,
    },
    {
        id: "expert",
        number: "03",
        title: "Partner",
        subtitle: "Join as Expert",
        description:
            "Monetize your expertise and build your professional brand.",
        href: route("register.expert"),
        icon: Medal,
    },
];

const selectedRole = ref<string | null>(null);
const isSubmitting = ref(false);

const handleContinue = () => {
    const role = roles.find((r) => r.id === selectedRole.value);
    if (!role) return;

    isSubmitting.value = true;
    router.visit(role.href);
};
</script>

<template>
    <Head title="Get Started" />

    <div
        class="flex min-h-screen flex-col overflow-hidden bg-white font-sans text-black"
    >
        <!-- Top Bar -->
        <div
            class="z-10 flex items-center justify-between border-b border-gray-100 bg-white px-6 py-6 md:px-12"
        >
            <Link
                href="/"
                class="group flex items-center gap-3 text-xs font-bold uppercase tracking-widest text-black transition-colors hover:text-primary"
            >
                <div
                    class="flex h-8 w-8 items-center justify-center rounded-full border border-gray-200 transition-all group-hover:border-primary group-hover:bg-primary group-hover:text-white"
                >
                    <ArrowLeft class="h-4 w-4" />
                </div>
                <span>Back</span>
            </Link>

            <div
                class="hidden items-center gap-2 font-mono text-[10px] font-medium uppercase tracking-widest text-gray-400 sm:flex"
            >
                <span
                    class="h-2 w-2 animate-pulse rounded-full bg-green-500"
                ></span>
                System Online // v2.4.0
            </div>
        </div>

        <div class="relative flex flex-1 flex-col lg:flex-row">
            <!-- Background Grid Pattern (Subtle) -->
            <div
                class="pointer-events-none absolute inset-0 z-0 opacity-[0.03]"
                style="
                    background-image:
                        linear-gradient(#000 1px, transparent 1px),
                        linear-gradient(90deg, #000 1px, transparent 1px);
                    background-size: 40px 40px;
                "
            ></div>

            <!-- Left Section: Massive Typography -->
            <div
                class="relative z-10 flex w-full flex-col justify-between border-b border-gray-100 bg-white/50 p-6 backdrop-blur-sm md:p-12 lg:w-1/2 lg:border-b-0 lg:border-r lg:p-16"
            >
                <div>
                    <div class="mb-8 flex items-center gap-3">
                        <span class="h-px w-8 bg-primary"></span>
                        <span
                            class="text-xs font-bold uppercase tracking-widest text-primary"
                            >Onboarding Sequence</span
                        >
                    </div>

                    <h1
                        class="text-6xl font-black leading-[0.85] tracking-tighter text-black sm:text-7xl xl:text-8xl"
                    >
                        NICE<br />
                        TO<br />
                        <span
                            class="bg-linear-to-r from-primary to-blue-400 bg-clip-text text-transparent"
                            >MEET</span
                        ><br />
                        YOU.
                    </h1>
                </div>

                <div class="mt-12 lg:mt-0">
                    <p
                        class="mb-8 max-w-md text-lg font-medium leading-relaxed text-gray-500"
                    >
                        Crafting seamless digital experiences starts here.
                        Select your role to access the ecosystem tailored to
                        your needs.
                    </p>

                    <div
                        class="flex items-center gap-6 font-mono text-xs font-bold uppercase text-gray-400"
                    >
                        <div>
                            <span class="mb-1 block text-gray-900"
                                >Based in</span
                            >
                            IDN / JKT
                        </div>
                        <div class="h-8 w-px bg-gray-200"></div>
                        <div>
                            <span class="mb-1 block text-gray-900"
                                >Coordinates</span
                            >
                            -6.2088° S, 106.8456° E
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right Section: Role Selection -->
            <div
                class="relative z-10 flex w-full flex-col justify-center bg-gray-50/50 p-6 md:p-12 lg:w-1/2 lg:p-16"
            >
                <div class="mx-auto w-full max-w-md space-y-4">
                    <div
                        v-for="role in roles"
                        :key="role.id"
                        @click="selectedRole = role.id"
                        class="group relative cursor-pointer transition-all duration-300 ease-out"
                        :class="
                            selectedRole === role.id
                                ? 'translate-x-2'
                                : 'hover:translate-x-1'
                        "
                    >
                        <!-- Card Body -->
                        <div
                            class="relative z-10 flex border-2 transition-all duration-300"
                            :class="
                                selectedRole === role.id
                                    ? 'border-black bg-black text-white shadow-xl'
                                    : 'border-gray-200 bg-white hover:border-gray-300'
                            "
                        >
                            <!-- Number Indicator -->
                            <div
                                class="flex w-14 items-center justify-center border-r font-mono text-lg font-bold"
                                :class="
                                    selectedRole === role.id
                                        ? 'border-gray-700 text-gray-500'
                                        : 'border-gray-100 text-gray-300'
                                "
                            >
                                {{ role.number }}
                            </div>

                            <!-- Content -->
                            <div class="flex-1 p-5">
                                <div
                                    class="mb-1 flex items-start justify-between"
                                >
                                    <h3
                                        class="text-lg font-bold uppercase tracking-tight"
                                    >
                                        {{ role.title }}
                                    </h3>
                                    <!-- Icon -->
                                    <div
                                        class="transition-colors duration-300"
                                        :class="
                                            selectedRole === role.id
                                                ? 'text-primary'
                                                : 'text-gray-300 group-hover:text-primary'
                                        "
                                    >
                                        <component
                                            :is="role.icon"
                                            class="h-6 w-6"
                                        />
                                    </div>
                                </div>

                                <div class="mb-2">
                                    <span
                                        class="rounded-sm px-2 py-0.5 text-xs font-bold uppercase tracking-wider"
                                        :class="
                                            selectedRole === role.id
                                                ? 'bg-primary text-white'
                                                : 'bg-gray-100 text-gray-500'
                                        "
                                    >
                                        {{ role.subtitle }}
                                    </span>
                                </div>

                                <p
                                    class="text-sm leading-relaxed"
                                    :class="
                                        selectedRole === role.id
                                            ? 'text-gray-400'
                                            : 'text-gray-500'
                                    "
                                >
                                    {{ role.description }}
                                </p>
                            </div>

                            <!-- Selection Corner Marker -->
                            <div
                                v-if="selectedRole === role.id"
                                class="absolute right-0 top-0"
                            >
                                <div
                                    class="h-0 w-0 border-r-20px border-t-20px border-r-primary border-t-transparent"
                                ></div>
                            </div>
                        </div>

                        <!-- Shadow Element for Depth -->
                        <div
                            class="absolute inset-0 border-2 border-black bg-transparent transition-all duration-300"
                            :class="
                                selectedRole === role.id
                                    ? 'translate-x-2 translate-y-2 opacity-20'
                                    : 'translate-x-0 translate-y-0 opacity-0'
                            "
                        ></div>
                    </div>

                    <!-- Continue Button -->
                    <div class="pt-8">
                        <button
                            @click="handleContinue"
                            :disabled="!selectedRole || isSubmitting"
                            class="relative flex h-16 w-full items-center justify-between overflow-hidden px-8 transition-all duration-300"
                            :class="
                                selectedRole
                                    ? 'cursor-pointer bg-primary shadow-lg hover:shadow-primary/30'
                                    : 'cursor-not-allowed bg-gray-100 text-gray-300'
                            "
                        >
                            <span
                                class="z-10 text-lg font-bold uppercase tracking-widest text-white"
                            >
                                {{
                                    isSubmitting ? "Processing..." : "Continue"
                                }}
                            </span>

                            <!-- Arrow Animation -->
                            <div
                                class="z-10 transition-transform duration-300"
                                :class="
                                    selectedRole
                                        ? 'translate-x-0'
                                        : '-translate-x-4 opacity-0'
                                "
                            >
                                <ArrowRight class="h-6 w-6 text-white" />
                            </div>

                            <!-- Background Hover Effect -->
                            <div
                                v-if="selectedRole"
                                class="absolute inset-0 translate-y-full bg-white/10 transition-transform duration-300 hover:translate-y-0"
                            ></div>
                        </button>

                        <p class="mt-4 text-center text-[10px] text-gray-400">
                            BY CONTINUING, YOU AGREE TO OUR TERMS OF SERVICE AND
                            PRIVACY POLICY.
                        </p>

                        <div class="flex justify-center mt-2">
                            <Link
                                href="/"
                                :data="{ login: true }"
                                class="text-xs font-bold text-gray-500 hover:text-black uppercase tracking-wider"
                            >
                                Already have an account? Log In
                            </Link>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
