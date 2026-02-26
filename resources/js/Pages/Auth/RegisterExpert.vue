<script setup lang="ts">
import InputError from "@/Components/InputError.vue";
import PasswordStrengthIndicator from "@/Components/PasswordStrengthIndicator.vue";
import { Head, Link, useForm } from "@inertiajs/vue3";
import { ref } from "vue";
import {
  User,
  Mail,
  Eye,
  EyeOff,
  ArrowLeft,
  ChevronDown,
  ArrowRight,
} from "lucide-vue-next";

interface Skill {
  id: number;
  name: string;
}

interface SubCategory {
  id: number;
  name: string;
  skills: Skill[];
}

interface Category {
  id: number;
  name: string;
  sub_categories: SubCategory[];
}

const props = defineProps<{
  categories: Category[];
}>();

const step = ref(1);
const showPassword = ref(false);
const showPasswordConfirm = ref(false);

const expandedCategory = ref<string | null>(null);
const expandedSubCategory = ref<string | null>(null);

const form = useForm({
  // User fields (Step 1)
  name: "",
  email: "",
  password: "",
  password_confirmation: "",
  // Expert fields (Step 2)
  phone: "",
  bio: "",
  hourly_rate: "",
  years_of_experience: "",
  education: "",
  skill_ids: [] as number[],
  terms: false,
  // Honeypot field - should remain empty
  website: "",
});

const toggleSkill = (skillId: number) => {
  const index = form.skill_ids.indexOf(skillId);
  if (index > -1) {
    form.skill_ids.splice(index, 1);
  } else {
    form.skill_ids.push(skillId);
  }
};

const isSkillSelected = (skillId: number) => form.skill_ids.includes(skillId);

const nextStep = () => {
  if (step.value < 2) {
    step.value++;
    window.scrollTo({ top: 0, behavior: "smooth" });
  }
};

const prevStep = () => {
  if (step.value > 1) {
    step.value--;
    window.scrollTo({ top: 0, behavior: "smooth" });
  }
};

const submit = () => {
  form.post(route("register.expert"), {
    onFinish: () => {
      form.reset("password", "password_confirmation");
    },
  });
};

const formatCurrency = (value: string) => {
  return new Intl.NumberFormat("id-ID").format(Number(value) || 0);
};
</script>

<template>
  <Head title="Join as Expert" />

  <div
    class="min-h-screen w-full bg-[#FDFCF8] flex flex-col relative font-sans overflow-hidden text-black"
  >
    <!-- <div class="absolute inset-0 z-0 opacity-[0.03] pointer-events-none mix-blend-multiply noise-bg"></div> -->

    <div
      class="fixed inset-0 z-0 flex items-center justify-center overflow-hidden pointer-events-none select-none opacity-[0.03]"
    >
      <div
        class="flex flex-col items-center justify-center -rotate-12 scale-150 whitespace-nowrap leading-none"
      >
        <span
          v-for="i in 20"
          :key="i"
          class="text-[15vh] font-black text-black tracking-tighter"
        >
          KONEKTO KONEKTO KONEKTO
        </span>
      </div>
    </div>

    <header
      class="sticky top-0 z-50 w-full bg-[#FDFCF8] border-b-2 border-black px-6 py-4 flex items-center justify-between"
    >
      <Link
        href="/"
        class="flex items-center gap-2 cursor-pointer hover:opacity-80 transition-opacity"
      >
        <div
          class="flex h-10 w-10 items-center justify-center bg-primary text-white border border-black shadow-[2px_2px_0px_0px_rgba(0,0,0,1)]"
        >
          <span class="material-symbols-outlined text-[24px]">hub</span>
        </div>
        <h1
          class="text-xl font-black tracking-tight uppercase text-black hidden sm:block"
        >
          Konekto.
        </h1>
      </Link>

      <div class="flex items-center gap-4">
        <button
          v-if="step === 2"
          @click="prevStep"
          type="button"
          class="font-bold text-sm uppercase tracking-wide flex items-center gap-2 hover:text-primary transition-colors"
        >
          <ArrowLeft class="w-4 h-4" />
          <span class="hidden sm:inline">Back to Step 1</span>
        </button>
        <div
          v-else
          class="text-xs font-mono font-bold uppercase tracking-widest text-gray-500"
        >
          Registering as:
          <span class="text-black bg-yellow-300 px-1 border border-black"
            >Partner Access</span
          >
        </div>
      </div>
    </header>

    <main class="flex-1 w-full max-w-4xl mx-auto px-4 py-12 md:py-16 relative z-10">
      <div
        class="bg-white border-2 border-black shadow-[8px_8px_0px_0px_#000000] p-8 md:p-12 relative"
      >
        <div class="mb-10 text-center">
          <h1
            class="text-4xl md:text-6xl font-black uppercase tracking-tighter leading-none mb-4"
          >
            Join The
            <span class="text-transparent" style="-webkit-text-stroke: 2px black"
              >Network</span
            >
          </h1>
          <p class="text-gray-600 font-medium max-w-lg mx-auto">
            Complete your partner profile to monetize your expertise.
          </p>
        </div>

        <div class="mb-12 flex items-center justify-center">
          <div class="flex items-center w-full max-w-md">
            <div
              class="relative flex flex-col items-center"
              :class="step >= 1 ? 'text-black' : 'text-gray-400'"
            >
              <div
                class="w-10 h-10 border-2 border-black flex items-center justify-center font-bold text-lg"
                :class="
                  step >= 1
                    ? 'bg-primary text-white shadow-[4px_4px_0px_0px_#000]'
                    : 'bg-gray-100'
                "
              >
                1
              </div>
              <span
                class="text-[10px] font-bold uppercase tracking-widest mt-2 absolute -bottom-6 w-32 text-center"
                >Personal Info</span
              >
            </div>
            <div class="flex-1 h-0.5 bg-black mx-4"></div>
            <div
              class="relative flex flex-col items-center"
              :class="step >= 2 ? 'text-black' : 'text-gray-400'"
            >
              <div
                class="w-10 h-10 border-2 border-black flex items-center justify-center font-bold text-lg"
                :class="
                  step >= 2
                    ? 'bg-primary text-white shadow-[4px_4px_0px_0px_#000]'
                    : 'bg-white'
                "
              >
                2
              </div>
              <span
                class="text-[10px] font-bold uppercase tracking-widest mt-2 absolute -bottom-6 w-32 text-center"
                >Expert Profile</span
              >
            </div>
          </div>
        </div>

        <form @submit.prevent="submit" class="space-y-8 mt-8">
          <div class="hidden" aria-hidden="true">
            <input
              type="text"
              id="website"
              name="website"
              v-model="form.website"
              tabindex="-1"
              autocomplete="off"
            />
          </div>

          <div
            v-show="step === 1"
            class="space-y-6 animate-in fade-in slide-in-from-bottom-4 duration-500"
          >
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
              <div class="space-y-2">
                <label
                  class="font-mono text-xs font-bold uppercase tracking-widest text-black"
                  for="name"
                  >User Name</label
                >
                <div class="relative group">
                  <input
                    type="text"
                    id="name"
                    required
                    v-model="form.name"
                    class="block w-full border-2 border-black bg-white p-4 text-sm font-bold placeholder:font-normal placeholder:text-gray-400 focus:outline-none focus:shadow-[4px_4px_0px_0px_#135bec] transition-all"
                    placeholder="E.g. John Doe"
                  />
                  <div
                    class="absolute inset-y-0 right-0 pr-4 flex items-center pointer-events-none"
                  >
                    <User class="h-5 w-5 text-black" />
                  </div>
                </div>
                <InputError class="mt-2" :message="form.errors.name" />
              </div>

              <div class="space-y-2">
                <label
                  class="font-mono text-xs font-bold uppercase tracking-widest text-black"
                  for="email"
                  >Email Address</label
                >
                <div class="relative group">
                  <input
                    type="email"
                    id="email"
                    required
                    v-model="form.email"
                    class="block w-full border-2 border-black bg-white p-4 text-sm font-bold placeholder:font-normal placeholder:text-gray-400 focus:outline-none focus:shadow-[4px_4px_0px_0px_#135bec] transition-all"
                    placeholder="name@company.com"
                  />
                  <div
                    class="absolute inset-y-0 right-0 pr-4 flex items-center pointer-events-none"
                  >
                    <Mail class="h-5 w-5 text-black" />
                  </div>
                </div>
                <InputError class="mt-2" :message="form.errors.email" />
              </div>
            </div>

            <div class="space-y-2">
              <label
                class="font-mono text-xs font-bold uppercase tracking-widest text-black"
                for="password"
                >Password</label
              >
              <div class="relative group">
                <input
                  :type="showPassword ? 'text' : 'password'"
                  id="password"
                  required
                  v-model="form.password"
                  class="block w-full border-2 border-black bg-white p-4 text-sm font-bold placeholder:font-normal placeholder:text-gray-400 focus:outline-none focus:shadow-[4px_4px_0px_0px_#135bec] transition-all"
                  placeholder="Create a strong password"
                />
                <button
                  type="button"
                  @click="showPassword = !showPassword"
                  class="absolute inset-y-0 right-0 pr-4 flex items-center text-gray-400 hover:text-black transition-colors cursor-pointer"
                >
                  <EyeOff v-if="showPassword" class="h-5 w-5" />
                  <Eye v-else class="h-5 w-5" />
                </button>
              </div>
              <InputError class="mt-2" :message="form.errors.password" />
              <PasswordStrengthIndicator :password="form.password" class="mt-2" />
            </div>

            <div class="pt-6">
              <button
                type="button"
                @click="nextStep"
                class="w-full bg-primary border-2 border-black p-5 text-white font-black uppercase tracking-widest shadow-[6px_6px_0px_0px_#000000] hover:shadow-[8px_8px_0px_0px_#000000] hover:-translate-y-1 transition-all active:translate-y-0 active:shadow-none group"
              >
                <span class="flex items-center justify-center gap-3">
                  Next: Professional Profile
                  <ArrowRight
                    class="h-6 w-6 group-hover:translate-x-2 transition-transform"
                  />
                </span>
              </button>
            </div>

            <div class="mt-8 text-center">
              <p class="text-sm font-medium text-gray-600">
                Already have an account?
                <Link
                  :href="route('login')"
                  class="ml-2 font-black text-black uppercase underline hover:text-primary transition-colors decoration-2 underline-offset-4"
                >
                  Log In
                </Link>
              </p>
            </div>
          </div>

          <div
            v-show="step === 2"
            class="space-y-8 animate-in fade-in slide-in-from-right-4 duration-500"
          >
            <div class="space-y-6">
              <div class="space-y-2">
                <label
                  class="font-mono text-xs font-bold uppercase tracking-widest text-black"
                  for="bio"
                  >Bio / About You</label
                >
                <textarea
                  id="bio"
                  required
                  v-model="form.bio"
                  rows="3"
                  class="block w-full border-2 border-black bg-white p-4 text-sm font-bold placeholder:font-normal placeholder:text-gray-400 focus:outline-none focus:shadow-[4px_4px_0px_0px_#135bec] transition-all resize-none"
                  placeholder="Share your experience and expertise..."
                ></textarea>
                <InputError class="mt-2" :message="form.errors.bio" />
              </div>

              <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div class="space-y-2">
                  <label
                    class="font-mono text-xs font-bold uppercase tracking-widest text-black"
                    for="hourly_rate"
                    >Hourly Rate (IDR)</label
                  >
                  <input
                    type="number"
                    id="hourly_rate"
                    required
                    min="0"
                    v-model="form.hourly_rate"
                    class="block w-full border-2 border-black bg-white p-4 text-sm font-bold placeholder:font-normal placeholder:text-gray-400 focus:outline-none focus:shadow-[4px_4px_0px_0px_#135bec] transition-all"
                    placeholder="e.g. 500000"
                  />
                  <p
                    class="text-[11px] font-bold text-gray-500 uppercase tracking-wider mt-1"
                  >
                    Rp {{ formatCurrency(form.hourly_rate) }} / Hour
                  </p>
                  <InputError class="mt-2" :message="form.errors.hourly_rate" />
                </div>

                <div class="space-y-2">
                  <label
                    class="font-mono text-xs font-bold uppercase tracking-widest text-black"
                    for="years_of_experience"
                    >Experience (Years)</label
                  >
                  <input
                    type="number"
                    id="years_of_experience"
                    required
                    min="0"
                    max="50"
                    v-model="form.years_of_experience"
                    class="block w-full border-2 border-black bg-white p-4 text-sm font-bold placeholder:font-normal placeholder:text-gray-400 focus:outline-none focus:shadow-[4px_4px_0px_0px_#135bec] transition-all"
                    placeholder="e.g. 5"
                  />
                  <InputError class="mt-2" :message="form.errors.years_of_experience" />
                </div>
              </div>

              <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div class="space-y-2">
                  <label
                    class="font-mono text-xs font-bold uppercase tracking-widest text-black"
                    for="phone"
                    >Phone Number
                    <span class="text-gray-400 font-normal">(Optional)</span></label
                  >
                  <input
                    type="tel"
                    id="phone"
                    v-model="form.phone"
                    class="block w-full border-2 border-black bg-white p-4 text-sm font-bold placeholder:font-normal placeholder:text-gray-400 focus:outline-none focus:shadow-[4px_4px_0px_0px_#135bec] transition-all"
                    placeholder="08xxxxxxxxxx"
                  />
                  <InputError class="mt-2" :message="form.errors.phone" />
                </div>

                <div class="space-y-2">
                  <label
                    class="font-mono text-xs font-bold uppercase tracking-widest text-black"
                    for="education"
                    >Education
                    <span class="text-gray-400 font-normal">(Optional)</span></label
                  >
                  <input
                    type="text"
                    id="education"
                    v-model="form.education"
                    class="block w-full border-2 border-black bg-white p-4 text-sm font-bold placeholder:font-normal placeholder:text-gray-400 focus:outline-none focus:shadow-[4px_4px_0px_0px_#135bec] transition-all"
                    placeholder="e.g. B.Sc Computer Science"
                  />
                  <InputError class="mt-2" :message="form.errors.education" />
                </div>
              </div>
            </div>

            <div class="p-6 bg-white border-2 border-black relative">
              <div
                class="absolute -top-3 left-4 bg-primary text-white px-2 py-1 text-xs font-bold uppercase tracking-widest border border-black"
              >
                Your Expertise
              </div>
              <p class="text-sm text-gray-500 mb-4 mt-2">
                Select the categories that match your skills (Minimum 1).
              </p>
              <InputError class="mt-2 mb-4" :message="form.errors.skill_ids" />

              <div class="space-y-3">
                <div
                  v-if="categories.length === 0"
                  class="text-sm text-gray-500 text-center py-4 italic border-2 border-dashed border-gray-300"
                >
                  Belum ada kategori keahlian tersedia.
                </div>

                <div
                  v-for="category in categories"
                  :key="category.id"
                  class="border-2 border-black bg-gray-50 transition-all"
                >
                  <button
                    type="button"
                    @click="
                      expandedCategory =
                        expandedCategory === category.name ? null : category.name
                    "
                    class="w-full flex items-center justify-between p-4 bg-white hover:bg-gray-50 transition-colors text-left border-b-2 border-transparent hover:border-black"
                  >
                    <span class="text-base font-black uppercase tracking-tight">{{
                      category.name
                    }}</span>
                    <div
                      class="border-2 border-black p-1 transition-transform"
                      :class="
                        expandedCategory === category.name
                          ? 'rotate-180 bg-black text-white'
                          : 'bg-white'
                      "
                    >
                      <ChevronDown class="w-4 h-4" />
                    </div>
                  </button>

                  <div
                    v-show="expandedCategory === category.name"
                    class="p-4 border-t-2 border-black bg-[#FDFCF8]"
                  >
                    <div
                      v-for="subCategory in category.sub_categories"
                      :key="subCategory.id"
                      class="mb-4 last:mb-0"
                    >
                      <div
                        class="flex items-center gap-2 mb-3 cursor-pointer"
                        @click="
                          expandedSubCategory =
                            expandedSubCategory === subCategory.name
                              ? null
                              : subCategory.name
                        "
                      >
                        <span class="w-2 h-2 bg-primary"></span>
                        <h4 class="font-bold text-sm uppercase">
                          {{ subCategory.name }}
                        </h4>
                      </div>

                      <div
                        v-show="expandedSubCategory === subCategory.name"
                        class="flex flex-wrap gap-2 pl-4 animate-in fade-in slide-in-from-top-1"
                      >
                        <button
                          v-for="skill in subCategory.skills"
                          :key="skill.id"
                          type="button"
                          @click="toggleSkill(skill.id)"
                          class="px-4 py-2 text-xs font-bold uppercase tracking-wide border-2 transition-all shadow-[2px_2px_0px_0px_rgba(0,0,0,0.1)] hover:shadow-none hover:translate-x-[2px] hover:translate-y-[2px]"
                          :class="
                            isSkillSelected(skill.id)
                              ? 'bg-black border-black text-white'
                              : 'bg-white border-black text-black hover:bg-gray-100'
                          "
                        >
                          {{ skill.name }}
                        </button>
                      </div>
                    </div>
                  </div>
                </div>
              </div>

              <div
                v-if="form.skill_ids.length > 0"
                class="mt-4 p-3 bg-yellow-100 border-2 border-black flex items-center justify-between"
              >
                <span class="text-xs font-bold uppercase">Selected Skills</span>
                <span class="font-black text-lg">{{ form.skill_ids.length }}</span>
              </div>
            </div>

            <div class="flex items-start bg-gray-50 border-2 border-black p-4">
              <div class="flex items-center h-5 mt-0.5 relative">
                <input
                  id="terms"
                  type="checkbox"
                  required
                  v-model="form.terms"
                  class="peer appearance-none h-6 w-6 border-2 border-black bg-white checked:bg-primary transition-all cursor-pointer shadow-[2px_2px_0px_0px_#000]"
                />
                <svg
                  class="absolute w-4 h-4 top-1 left-1 pointer-events-none opacity-0 peer-checked:opacity-100 text-white stroke-black stroke-2"
                  xmlns="http://www.w3.org/2000/svg"
                  viewBox="0 0 24 24"
                  fill="none"
                  stroke-linecap="round"
                  stroke-linejoin="round"
                >
                  <polyline points="20 6 9 17 4 12"></polyline>
                </svg>
              </div>
              <div class="ml-4 text-sm">
                <label
                  for="terms"
                  class="font-bold text-black cursor-pointer leading-tight block"
                >
                  I agree to the
                  <a
                    href="/terms"
                    target="_blank"
                    class="text-primary hover:text-black underline decoration-2 underline-offset-2 mx-1"
                    >Terms of Service</a
                  >
                  and
                  <a
                    href="/privacy"
                    target="_blank"
                    class="text-primary hover:text-black underline decoration-2 underline-offset-2 mx-1"
                    >Privacy Policy</a
                  >
                </label>
                <InputError class="mt-1" :message="form.errors.terms" />
              </div>
            </div>

            <button
              type="submit"
              :disabled="form.processing"
              class="w-full bg-primary border-2 border-black p-5 text-white font-black uppercase tracking-widest shadow-[6px_6px_0px_0px_#000000] hover:shadow-[8px_8px_0px_0px_#000000] hover:-translate-y-1 transition-all active:translate-y-0 active:shadow-none disabled:opacity-70 disabled:cursor-not-allowed group"
            >
              <span class="flex items-center justify-center gap-3">
                {{ form.processing ? "Processing..." : "Complete Registration" }}
                <ArrowRight
                  v-if="!form.processing"
                  class="h-6 w-6 group-hover:translate-x-2 transition-transform"
                />
              </span>
            </button>
          </div>
        </form>
      </div>
    </main>
  </div>
</template>
