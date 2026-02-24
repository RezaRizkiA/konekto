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
    description: "Monetize your expertise and build your professional brand.",
    href: route("register.expert"),
    icon: Medal,
  },
];

const selectedRole = ref<string | null>(null);
const isSubmitting = ref(false);

const handleContinue = () => {
  const role = roles.find(r => r.id === selectedRole.value);
  if (!role) return;

  isSubmitting.value = true;
  router.visit(role.href);
};
</script>

<template>
  <Head title="Get Started" />

  <div
    class="min-h-screen w-full flex flex-col lg:flex-row overflow-hidden font-sans text-black">
    <!-- Left Section -->
    <div
      class="relative w-full lg:w-1/2 bg-white bg-grid-pattern border-r border-gray-200 flex flex-col justify-between p-8 lg:p-12">
      <div class="flex justify-between items-start">
        <Link
          href="/"
          class="group flex items-center gap-3 text-black transition-colors hover:text-primary">
          <div
            class="flex h-10 w-10 items-center justify-center border border-gray-200 transition-all group-hover:border-black group-hover:bg-primary`">
            <ArrowLeft class="h-4 w-4" />
          </div>
          <span class="text-xs font-bold uppercase tracking-widest">BACK</span>
        </Link>
      </div>

      <div class="my-12! lg:my-0">
        <div class="flex items-center gap-4 mb-8">
          <span class="h-0.5 w-8 bg-primary"></span>
          <span class="text-xs font-bold uppercase tracking-widest text-primary"
            >Onboarding Sequence</span
          >
        </div>

        <h1
          class="text-7xl font-black leading-[0.85] tracking-tighter text-black sm:text-7xl xl:text-9xl">
          NICE<br />
          TO<br />
          <span
            class="bg-linear-to-r from-primary to-blue-400 bg-clip-text text-transparent"
            >MEET</span
          ><br />
          YOU.
        </h1>
      </div>

      <div class="space-y-8">
        <p class="max-w-md font-medium leading-relaxed text-gray-500">
          Crafting seamless digital experiences starts here. Select your role to
          access the ecosystem tailored to your needs.
        </p>

        <div class="pt-8 border-t border-gray-200 flex gap-12">
          <div class="text-xs text-gray-500">
            <div class="font-bold uppercase tracking-wider mb-1">Based in</div>
            <div class="font-mono">IDN / JKT</div>
          </div>
          <div class="text-xs text-gray-500">
            <div class="font-bold uppercase tracking-wider mb-1">
              Coordinates
            </div>
            <div class="font-mono">-6.2088° S, 106.8456° E</div>
          </div>
        </div>
      </div>
    </div>

    <!-- Right Section: Role Selection -->
    <div class="w-full lg:w-1/2 bg-white p-8 lg:p-12 flex flex-col">
      <div class="w-full flex justify-end mb-12">
        <div
          class="flex items-center gap-2 text-[10px] font-mono tracking-widest text-gray-400">
          <div class="w-2 h-2 rounded-full bg-green-400 animate-pulse"></div>
          SYSTEM ONLINE // V2.4.0
        </div>
      </div>

      <div
        class="max-w-lg mx-auto w-full flex-1 flex flex-col justify-center space-y-4">
        <div class="md space-y-6">
          <div
            v-for="role in roles"
            :key="role.id"
            @click="selectedRole = role.id"
            class="group relative cursor-pointer transition-all duration-300 ease-out"
            :class="
              selectedRole === role.id ? 'translate-x-2' : 'hover:translate-x-1'
            ">
            <!-- Card Body -->
            <div
              class="relative z-10 flex border-2 transition-all duration-300"
              :class="
                selectedRole === role.id
                  ? 'border-black bg-black text-white shadow-xl'
                  : 'border-gray-200 bg-white hover:border-black hover:shadow-neo-sm hover:shadow-black'
              ">
              <!-- Number Indicator -->
              <div
                class="flex w-14 items-center justify-center border-r font-mono text-lg font-bold"
                :class="
                  selectedRole === role.id
                    ? 'border-gray-700 text-gray-500'
                    : 'border-gray-100 text-gray-300'
                ">
                {{ role.number }}
              </div>

              <!-- Content -->
              <div class="flex-1 p-5">
                <div class="mb-1 flex items-start justify-between">
                  <h3 class="text-lg font-bold uppercase tracking-tight">
                    {{ role.title }}
                  </h3>
                  <!-- Icon -->
                  <div
                    class="transition-colors duration-300"
                    :class="
                      selectedRole === role.id
                        ? 'text-primary'
                        : 'text-gray-300 '
                    ">
                    <component :is="role.icon" class="h-6 w-6" />
                  </div>
                </div>

                <div class="mb-2">
                  <span
                    class="rounded-sm px-2 py-0.5 text-xs font-bold uppercase tracking-wider"
                    :class="
                      selectedRole === role.id
                        ? 'bg-primary text-white'
                        : 'bg-gray-100 text-gray-500'
                    ">
                    {{ role.subtitle }}
                  </span>
                </div>

                <p
                  class="text-sm leading-relaxed"
                  :class="
                    selectedRole === role.id ? 'text-gray-400' : 'text-gray-500'
                  ">
                  {{ role.description }}
                </p>
              </div>

              <!-- Selection Corner Marker -->
              <div
                v-if="selectedRole === role.id"
                class="absolute right-0 top-0">
                <div
                  class="h-0 w-0 border-r-20px border-t-20px border-r-primary border-t-transparent"></div>
              </div>
            </div>

            <!-- Shadow Element for Depth -->
            <div
              class="absolute inset-0 border-2 border-black bg-transparent transition-all duration-300"
              :class="
                selectedRole === role.id
                  ? 'translate-x-2 translate-y-2 opacity-20'
                  : 'translate-x-0 translate-y-0 opacity-0'
              "></div>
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
              ">
              <span
                class="z-10 text-lg font-bold uppercase tracking-widest text-white">
                {{ isSubmitting ? "Processing..." : "Continue" }}
              </span>

              <!-- Arrow Animation -->
              <div
                class="z-10 transition-transform duration-300"
                :class="
                  selectedRole ? 'translate-x-0' : '-translate-x-4 opacity-0'
                ">
                <ArrowRight class="h-6 w-6 text-white" />
              </div>

              <!-- Background Hover Effect -->
              <div
                v-if="selectedRole"
                class="absolute inset-0 translate-y-full bg-white/10 transition-transform duration-300 hover:translate-y-0"></div>
            </button>

            <p class="mt-4 text-center text-[10px] text-gray-400">
              BY CONTINUING, YOU AGREE TO OUR TERMS OF SERVICE AND PRIVACY
              POLICY.
            </p>

            <div class="flex justify-center mt-2">
              <Link
                href="/"
                :data="{ login: true }"
                class="text-xs font-bold text-gray-500 hover:text-black uppercase tracking-wider">
                Already have an account? Log In
              </Link>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>
