<script setup lang="ts">
import InputError from "@/Components/InputError.vue";
import LoginModal from "@/Components/Auth/LoginModal.vue";
import SkillModal from "@/Components/Auth/SkillModal.vue";
import { Head, Link, useForm } from "@inertiajs/vue3";
import { ref, watch } from "vue";
import { useValidator } from "@/Composables/useValidator";
import { step1Schema, step2Schema } from "@/Schemas/expert";
import {
  User,
  Mail,
  Eye,
  EyeOff,
  ArrowLeft,
  ChevronDown,
  ArrowRight,
  Loader2,
  AlertCircle,
  Briefcase,
  Linkedin,
  Link as LinkIcon,
  Clock,
  FileText,
  Plus,
  X,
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
  step: number;
  categories: Category[];
}>();

const currentStep = ref(props.step);
const showPassword = ref(false);
const isLoginModalOpen = ref(false);
const isSkillModalOpen = ref(false);

watch(
  () => props.step,
  newVal => {
    currentStep.value = newVal;
    window.scrollTo({ top: 0, behavior: "smooth" });
  },
);

const form = useForm({
  // Phase 1: Akun Dasar
  name: "",
  email: "",
  password: "",

  // Phase 2: Kredibilitas & Profesional
  current_position: "",
  linkedin_url: "",
  portfolio_url: "",
  cv_file: null as File | null,
  years_of_experience: "",
  bio: "",
  detailed_experience: "",
  skill_ids: [] as number[],
  terms: false,

  // Honeypot field
  website: "",
});

// ==========================================
// METHODS
// ==========================================
const getSkillName = (skillId: number) => {
  for (const category of props.categories) {
    for (const sub of category.sub_categories) {
      const found = sub.skills.find(s => s.id === skillId);
      if (found) return found.name;
    }
  }
  return "Unknown Skill";
};

const removeSkill = (skillId: number) => {
  const index = form.skill_ids.indexOf(skillId);
  if (index > -1) {
    form.skill_ids.splice(index, 1);
  }
};

const nextStep = () => {
  form.clearErrors();

  const step1Data = {
    name: form.name,
    email: form.email,
    password: form.password,
    website: form.website, // Honeypot
  };

  const result = step1Schema.safeParse(step1Data);

  if (!result.success) {
    const formattedErrors: Record<string, string> = {};
    result.error.issues.forEach(issue => {
      const key = issue.path[0] as string;
      if (!formattedErrors[key]) formattedErrors[key] = issue.message;
    });

    form.setError(formattedErrors);
    return;
  }
  form.post(route("register.expert"));
};

// Handle CV File Upload
const handleCvUpload = (event: Event) => {
  const target = event.target as HTMLInputElement;
  const file = target.files?.[0];

  if (!file) return;

  // Validate file type
  if (file.type !== "application/pdf") {
    form.setError("cv_file", "File harus berupa PDF");
    return;
  }

  // Validate file size (max 5MB)
  if (file.size > 5 * 1024 * 1024) {
    form.setError("cv_file", "Ukuran file maksimal 5MB");
    return;
  }

  // Clear error and set file
  form.clearErrors("cv_file");
  form.cv_file = file;
};

// ✅ Remove CV
const removeCv = () => {
  form.cv_file = null;
  form.clearErrors("cv_file");

  // Reset input file
  const input = document.getElementById("cv_file") as HTMLInputElement;
  if (input) input.value = "";
};

// ✅ Format file size
const formatFileSize = (bytes: number): string => {
  if (bytes === 0) return "0 Bytes";
  const k = 1024;
  const sizes = ["Bytes", "KB", "MB", "GB"];
  const i = Math.floor(Math.log(bytes) / Math.log(k));
  return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + " " + sizes[i];
};

// const prevStep = () => {
//   if (step.value > 1) {
//     step.value--;
//     window.scrollTo({ top: 0, behavior: "smooth" });
//   }
// };

const submit = () => {
  form.clearErrors();

  const step2Data = {
    current_position: form.current_position,
    linkedin_url: form.linkedin_url,
    portfolio_url: form.portfolio_url,
    years_of_experience: form.years_of_experience,
    bio: form.bio,
    detailed_experience: form.detailed_experience,
    skill_ids: form.skill_ids,
    terms: form.terms,
    cv_file: form.cv_file,
  };

  const result = step2Schema.safeParse(step2Data);

  if (!result.success) {
    const formattedErrors: Record<string, string> = {};
    result.error.issues.forEach(issue => {
      const key = issue.path[0] as string;
      if (!formattedErrors[key]) formattedErrors[key] = issue.message;
    });

    form.setError(formattedErrors);
    return;
  }

  // Jika sukses, tembak ke backend
  form.post(route("register.expert.onboarding"), {
    forceFormData: true,
    onSuccess: () => {},
  });
};
</script>

<template>
  <div :key="currentStep">
    <Head title="Join as Expert" />

    <div
      class="min-h-screen w-full bg-[#FDFCF8] flex flex-col relative font-sans overflow-hidden text-black">
      <div
        class="fixed inset-0 z-0 flex items-center justify-center overflow-hidden pointer-events-none select-none opacity-[0.03]">
        <div
          class="flex flex-col items-center justify-center -rotate-12 scale-150 whitespace-nowrap leading-none">
          <span
            v-for="i in 20"
            :key="i"
            class="text-[15vh] font-black text-black tracking-tighter">
            KONEKTO KONEKTO KONEKTO
          </span>
        </div>
      </div>

      <header
        class="sticky top-0 z-50 w-full bg-[#FDFCF8] border-b-2 border-black px-6 py-4 flex items-center justify-between">
        <Link
          href="/"
          class="flex items-center gap-2 cursor-pointer hover:opacity-80 transition-opacity">
          <div
            class="flex h-10 w-10 items-center justify-center bg-primary text-white border border-black shadow-[2px_2px_0px_0px_rgba(0,0,0,1)]">
            <span class="material-symbols-outlined text-[24px]">hub</span>
          </div>
          <h1
            class="text-xl font-black tracking-tight uppercase text-black hidden sm:block">
            Konekto.
          </h1>
        </Link>

        <!-- <div class="flex items-center gap-4">
        <button
          v-if="step === 2"
          @click="prevStep"
          type="button"
          class="font-bold text-sm uppercase tracking-wide flex items-center gap-2 hover:text-primary transition-colors">
          <ArrowLeft class="w-4 h-4" />
          <span class="hidden sm:inline">Back to Step 1</span>
        </button>
        <div
          v-else
          class="text-xs font-mono font-bold uppercase tracking-widest text-gray-500">
          Registering as:
          <span class="text-black bg-yellow-300 px-1 border border-black"
            >Partner Access</span
          >
        </div>
      </div> -->
      </header>

      <main
        class="flex-1 w-full max-w-4xl mx-auto px-4 py-12 md:py-16 relative z-10">
        <div
          class="bg-white border-2 border-black shadow-[8px_8px_0px_0px_#000000] p-8 md:p-12 relative">
          <div class="mb-10 text-center">
            <h1
              class="text-4xl md:text-6xl font-black uppercase tracking-tighter leading-none mb-4">
              Join The
              <span
                class="text-transparent"
                style="-webkit-text-stroke: 2px black"
                >Network</span
              >
            </h1>
            <p class="text-gray-600 font-medium max-w-lg mx-auto">
              Complete your partner profile to be discovered by top clients.
            </p>
          </div>

          <div class="mb-12 flex items-center justify-center">
            <div class="flex items-center w-full max-w-md">
              <div
                class="relative flex flex-col items-center"
                :class="step >= 1 ? 'text-black' : 'text-gray-400'">
                <div
                  class="w-10 h-10 border-2 border-black flex items-center justify-center font-bold text-lg"
                  :class="
                    step >= 1
                      ? 'bg-primary text-white shadow-[4px_4px_0px_0px_#000]'
                      : 'bg-gray-100'
                  ">
                  1
                </div>
                <span
                  class="text-[10px] font-bold uppercase tracking-widest mt-2 absolute -bottom-6 w-max text-center"
                  >Account Setup</span
                >
              </div>
              <div class="flex-1 h-0.5 bg-black mx-4"></div>
              <div
                class="relative flex flex-col items-center"
                :class="step >= 2 ? 'text-black' : 'text-gray-400'">
                <div
                  class="w-10 h-10 border-2 border-black flex items-center justify-center font-bold text-lg"
                  :class="
                    step >= 2
                      ? 'bg-primary text-white shadow-[4px_4px_0px_0px_#000]'
                      : 'bg-white'
                  ">
                  2
                </div>
                <span
                  class="text-[10px] font-bold uppercase tracking-widest mt-2 absolute -bottom-6 w-max text-center"
                  >Professional Profile</span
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
                autocomplete="off" />
            </div>

            <div
              v-show="currentStep === 1"
              class="space-y-6 animate-in fade-in slide-in-from-bottom-4 duration-500">
              <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div class="space-y-2">
                  <label
                    class="font-mono text-xs font-bold uppercase tracking-widest text-black"
                    for="name"
                    >Full Name</label
                  >
                  <div class="relative group">
                    <input
                      type="text"
                      id="name"
                      v-model="form.name"
                      class="block w-full border-2 border-black bg-white p-4 text-sm font-bold placeholder:font-normal placeholder:text-gray-400 focus:outline-none focus:shadow-[4px_4px_0px_0px_#135bec] transition-all"
                      :class="{
                        'border-red-500 ring-2 ring-red-200': form.errors.name,
                      }"
                      placeholder="E.g. John Doe" />
                    <div
                      class="absolute inset-y-0 right-0 pr-4 flex items-center pointer-events-none">
                      <User class="h-5 w-5 text-black" />
                    </div>
                  </div>
                  <p
                    v-if="form.errors.name"
                    class="text-xs text-red-500 font-bold flex items-center gap-1 mt-1">
                    <AlertCircle class="h-3 w-3" /> {{ form.errors.name }}
                  </p>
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
                      v-model="form.email"
                      class="block w-full border-2 border-black bg-white p-4 text-sm font-bold placeholder:font-normal placeholder:text-gray-400 focus:outline-none focus:shadow-[4px_4px_0px_0px_#135bec] transition-all"
                      :class="{
                        'border-red-500 ring-2 ring-red-200': form.errors.email,
                      }"
                      placeholder="name@email.com" />
                    <div
                      class="absolute inset-y-0 right-0 pr-4 flex items-center pointer-events-none">
                      <Mail class="h-5 w-5 text-black" />
                    </div>
                  </div>
                  <p
                    v-if="form.errors.email"
                    class="text-xs text-red-500 font-bold flex items-center gap-1 mt-1">
                    <AlertCircle class="h-3 w-3" /> {{ form.errors.email }}
                  </p>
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
                    v-model="form.password"
                    class="block w-full border-2 border-black bg-white p-4 text-sm font-bold placeholder:font-normal placeholder:text-gray-400 focus:outline-none focus:shadow-[4px_4px_0px_0px_#135bec] transition-all"
                    :class="{
                      'border-red-500 ring-2 ring-red-200':
                        form.errors.password,
                    }"
                    placeholder="Create a strong password" />
                  <button
                    type="button"
                    @click="showPassword = !showPassword"
                    class="absolute inset-y-0 right-0 pr-4 flex items-center text-gray-400 hover:text-black transition-colors cursor-pointer">
                    <EyeOff v-if="showPassword" class="h-5 w-5" />
                    <Eye v-else class="h-5 w-5" />
                  </button>
                </div>
                <p
                  v-if="form.errors.password"
                  class="text-xs text-red-500 font-bold flex items-center gap-1 mt-1">
                  <AlertCircle class="h-3 w-3" /> {{ form.errors.password }}
                </p>
                <p class="text-[10px] font-mono text-gray-500 mt-2 uppercase">
                  MUST BE AT LEAST 8 CHARACTERS WITH SYMBOLS.
                </p>
              </div>

              <div class="pt-6">
                <button
                  type="button"
                  @click="nextStep"
                  class="w-full bg-primary border-2 border-black p-5 text-white font-black uppercase tracking-widest shadow-[6px_6px_0px_0px_#000000] hover:shadow-[8px_8px_0px_0px_#000000] hover:-translate-y-1 transition-all active:translate-y-0 active:shadow-none group">
                  <span class="flex items-center justify-center gap-3">
                    Next: Professional Profile
                    <ArrowRight
                      class="h-6 w-6 group-hover:translate-x-2 transition-transform" />
                  </span>
                </button>
              </div>

              <div
                class="animate-in fade-in slide-in-from-bottom-2 duration-700">
                <div class="relative flex py-5 items-center">
                  <div class="grow border-t-2 border-black"></div>
                  <span
                    class="shrink-0 mx-4 text-xs font-bold uppercase tracking-widest text-gray-500"
                    >Or Join With</span
                  >
                  <div class="grow border-t-2 border-black"></div>
                </div>

                <a
                  href="/auth/google"
                  class="flex items-center justify-center gap-3 w-full bg-white border-2 border-black p-4 font-bold uppercase tracking-wide shadow-[4px_4px_0px_0px_#000000] hover:shadow-[6px_6px_0px_0px_#000000] hover:-translate-y-0.5 transition-all group cursor-pointer">
                  <svg
                    class="h-5 w-5 grayscale group-hover:grayscale-0 transition-all"
                    viewBox="0 0 24 24">
                    <path
                      d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"
                      fill="#4285F4" />
                    <path
                      d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"
                      fill="#34A853" />
                    <path
                      d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l2.85-2.22.81-.62z"
                      fill="#FBBC05" />
                    <path
                      d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z"
                      fill="#EA4335" />
                  </svg>
                  <span>Continue with Google</span>
                </a>

                <div class="mt-8 text-center">
                  <p class="text-sm font-medium text-gray-600">
                    Already have an account?
                    <button
                      type="button"
                      @click="isLoginModalOpen = true"
                      class="ml-2 font-black text-black uppercase underline hover:text-primary transition-colors decoration-2 underline-offset-4">
                      Log In
                    </button>
                  </p>
                </div>
              </div>
            </div>

            <div
              v-show="currentStep === 2"
              class="space-y-8 animate-in fade-in slide-in-from-right-4 duration-500">
              <div class="space-y-6">
                <!-- Row 1: Current Position + Years of Experience -->
                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                  <!-- Current Position -->
                  <div class="space-y-2 md:col-span-2">
                    <label
                      class="font-mono text-xs font-bold uppercase tracking-widest text-black"
                      for="current_position">
                      Headline / Current Role
                    </label>
                    <div class="relative group">
                      <input
                        type="text"
                        id="current_position"
                        v-model="form.current_position"
                        class="block w-full border-2 border-black bg-white p-4 text-sm font-bold placeholder:font-normal placeholder:text-gray-400 focus:outline-none focus:shadow-[4px_4px_0px_0px_#135bec] transition-all"
                        :class="{
                          'border-red-500 ring-2 ring-red-200':
                            form.errors.current_position,
                        }"
                        placeholder="E.g. Senior Product Manager at TechCorp" />
                      <div
                        class="absolute inset-y-0 right-0 pr-4 flex items-center pointer-events-none">
                        <Briefcase class="h-5 w-5 text-black" />
                      </div>
                    </div>
                    <p
                      v-if="form.errors.current_position"
                      class="text-xs text-red-500 font-bold flex items-center gap-1 mt-1">
                      <AlertCircle class="h-3 w-3" />
                      {{ form.errors.current_position }}
                    </p>
                  </div>

                  <!-- Years of Experience -->
                  <div class="space-y-2">
                    <label
                      class="font-mono text-xs font-bold uppercase tracking-widest text-black"
                      for="years_of_experience">
                      Experience (Yrs)
                    </label>
                    <div class="relative group">
                      <input
                        type="number"
                        id="years_of_experience"
                        v-model="form.years_of_experience"
                        class="block w-full border-2 border-black bg-white p-4 text-sm font-bold placeholder:font-normal placeholder:text-gray-400 focus:outline-none focus:shadow-[4px_4px_0px_0px_#135bec] transition-all"
                        :class="{
                          'border-red-500 ring-2 ring-red-200':
                            form.errors.years_of_experience,
                        }"
                        placeholder="5"
                        min="1"
                        max="50" />
                      <div
                        class="absolute inset-y-0 right-0 pr-4 flex items-center pointer-events-none">
                        <Clock class="h-5 w-5 text-black" />
                      </div>
                    </div>
                    <p
                      v-if="form.errors.years_of_experience"
                      class="text-xs text-red-500 font-bold flex items-center gap-1 mt-1">
                      <AlertCircle class="h-3 w-3" />
                      {{ form.errors.years_of_experience }}
                    </p>
                  </div>
                </div>

                <!-- Row 2: LinkedIn + Portfolio -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                  <!-- LinkedIn URL -->
                  <div class="space-y-2">
                    <label
                      class="font-mono text-xs font-bold uppercase tracking-widest text-black"
                      for="linkedin_url">
                      LinkedIn Profile
                    </label>
                    <div class="relative group">
                      <input
                        type="url"
                        id="linkedin_url"
                        v-model="form.linkedin_url"
                        class="block w-full border-2 border-black bg-white p-4 text-sm font-bold placeholder:font-normal placeholder:text-gray-400 focus:outline-none focus:shadow-[4px_4px_0px_0px_#135bec] transition-all"
                        :class="{
                          'border-red-500 ring-2 ring-red-200':
                            form.errors.linkedin_url,
                        }"
                        placeholder="https://linkedin.com/in/username" />
                      <div
                        class="absolute inset-y-0 right-0 pr-4 flex items-center pointer-events-none">
                        <Linkedin class="h-5 w-5 text-black" />
                      </div>
                    </div>
                    <p
                      v-if="form.errors.linkedin_url"
                      class="text-xs text-red-500 font-bold flex items-center gap-1 mt-1">
                      <AlertCircle class="h-3 w-3" />
                      {{ form.errors.linkedin_url }}
                    </p>
                  </div>

                  <!-- Portfolio URL -->
                  <div class="space-y-2">
                    <label
                      class="font-mono text-xs font-bold uppercase tracking-widest text-black"
                      for="portfolio_url">
                      Portfolio / Website
                      <span class="text-gray-400 font-normal">(Optional)</span>
                    </label>
                    <div class="relative group">
                      <input
                        type="url"
                        id="portfolio_url"
                        v-model="form.portfolio_url"
                        class="block w-full border-2 border-black bg-white p-4 text-sm font-bold placeholder:font-normal placeholder:text-gray-400 focus:outline-none focus:shadow-[4px_4px_0px_0px_#135bec] transition-all"
                        :class="{
                          'border-red-500 ring-2 ring-red-200':
                            form.errors.portfolio_url,
                        }"
                        placeholder="https://yourwebsite.com" />
                      <div
                        class="absolute inset-y-0 right-0 pr-4 flex items-center pointer-events-none">
                        <LinkIcon class="h-5 w-5 text-black" />
                      </div>
                    </div>
                    <p
                      v-if="form.errors.portfolio_url"
                      class="text-xs text-red-500 font-bold flex items-center gap-1 mt-1">
                      <AlertCircle class="h-3 w-3" />
                      {{ form.errors.portfolio_url }}
                    </p>
                  </div>
                </div>

                <!-- Bio -->
                <div class="space-y-2">
                  <label
                    class="font-mono text-xs font-bold uppercase tracking-widest text-black"
                    for="bio">
                    Bio / About You
                  </label>
                  <textarea
                    id="bio"
                    v-model="form.bio"
                    rows="3"
                    class="block w-full border-2 border-black bg-white p-4 text-sm font-bold placeholder:font-normal placeholder:text-gray-400 focus:outline-none focus:shadow-[4px_4px_0px_0px_#135bec] transition-all resize-none"
                    :class="{
                      'border-red-500 ring-2 ring-red-200': form.errors.bio,
                    }"
                    placeholder="I help companies scale their product strategy and build high-performing teams..."></textarea>
                  <p
                    v-if="form.errors.bio"
                    class="text-xs text-red-500 font-bold flex items-center gap-1 mt-1">
                    <AlertCircle class="h-3 w-3" /> {{ form.errors.bio }}
                  </p>
                  <p
                    class="text-[10px] font-mono text-gray-500 mt-1 uppercase text-right">
                    MINIMUM 50 CHARACTERS
                  </p>
                </div>

                <!-- ✅ CV Upload (REPLACE detailed_experience) -->
                <div class="space-y-2">
                  <label
                    class="font-mono text-xs font-bold uppercase tracking-widest text-black"
                    for="cv_file">
                    Upload CV / Resume
                    <span class="text-gray-400 font-normal"
                      >(PDF, Max 5MB)</span
                    >
                  </label>
                  <div
                    class="border-2 border-black bg-white p-6 transition-all hover:shadow-[4px_4px_0px_0px_#000]"
                    :class="{
                      'border-red-500 bg-red-50': form.errors.cv_file,
                    }">
                    <!-- Upload Area -->
                    <label
                      for="cv_file"
                      class="flex flex-col items-center justify-center cursor-pointer">
                      <input
                        type="file"
                        id="cv_file"
                        @change="handleCvUpload"
                        accept=".pdf,application/pdf"
                        class="hidden" />

                      <!-- Icon -->
                      <div
                        class="w-16 h-16 border-2 border-black bg-white flex items-center justify-center mb-4 shadow-[4px_4px_0px_0px_#000]">
                        <FileText class="h-8 w-8 text-black" />
                      </div>

                      <!-- Text -->
                      <p
                        class="text-sm font-bold uppercase tracking-wide text-black mb-2">
                        {{
                          form.cv_file
                            ? form.cv_file.name
                            : "Click to Upload CV"
                        }}
                      </p>
                      <p class="text-xs text-gray-500 font-mono uppercase">
                        {{
                          form.cv_file
                            ? formatFileSize(form.cv_file.size)
                            : "PDF format only • Max 5MB"
                        }}
                      </p>
                    </label>

                    <!-- File Preview (if selected) -->
                    <div
                      v-if="form.cv_file"
                      class="mt-4 pt-4 border-t-2 border-black">
                      <div class="flex items-center justify-between">
                        <div class="flex items-center gap-3">
                          <FileText class="h-5 w-5 text-black" />
                          <span class="text-sm font-bold">{{
                            form.cv_file.name
                          }}</span>
                          <span class="text-xs text-gray-500 font-mono">
                            ({{ formatFileSize(form.cv_file.size) }})
                          </span>
                        </div>
                        <button
                          type="button"
                          @click="removeCv"
                          class="text-red-500 hover:text-red-700 font-bold text-xs uppercase flex items-center gap-1">
                          <X class="h-4 w-4" />
                          Remove
                        </button>
                      </div>
                    </div>
                  </div>
                  <p
                    v-if="form.errors.cv_file"
                    class="text-xs text-red-500 font-bold flex items-center gap-1 mt-1">
                    <AlertCircle class="h-3 w-3" />
                    {{ form.errors.cv_file }}
                  </p>
                </div>
              </div>

              <!-- Skills Section -->
              <div class="space-y-2 mt-8">
                <label
                  class="font-mono text-xs font-bold uppercase tracking-widest text-black">
                  Your Expertise
                </label>

                <div
                  class="border-2 border-black bg-white p-4 min-h-25 flex flex-wrap gap-2 items-start transition-colors"
                  :class="{
                    'border-red-500 bg-red-50': form.errors.skill_ids,
                  }">
                  <template v-if="form.skill_ids.length > 0">
                    <span
                      v-for="id in form.skill_ids"
                      :key="id"
                      class="bg-black text-white px-3 py-1.5 text-xs font-bold uppercase tracking-wide border border-black flex items-center gap-2 shadow-[2px_2px_0px_0px_rgba(0,0,0,0.2)]">
                      {{ getSkillName(id) }}
                      <button
                        type="button"
                        @click="removeSkill(id)"
                        class="hover:text-red-400 transition-colors">
                        <X class="w-3 h-3" />
                      </button>
                    </span>
                  </template>

                  <template v-else>
                    <p
                      class="text-sm font-bold text-gray-400 uppercase tracking-widest flex items-center justify-center w-full h-full opacity-50 py-4">
                      No expertise selected yet.
                    </p>
                  </template>
                </div>

                <p
                  v-if="form.errors.skill_ids"
                  class="text-xs text-red-500 font-bold flex items-center gap-1 mt-1">
                  <AlertCircle class="h-3 w-3" /> {{ form.errors.skill_ids }}
                </p>

                <button
                  type="button"
                  @click="isSkillModalOpen = true"
                  class="w-full border-2 border-black border-dashed p-4 font-bold uppercase tracking-widest hover:bg-primary hover:text-white hover:border-solid hover:border-primary transition-all flex items-center justify-center gap-2 mt-2">
                  <Plus class="w-5 h-5" />
                  Select Skills ({{ form.skill_ids.length }} / 10)
                </button>
              </div>

              <!-- Terms & Privacy -->
              <div
                class="flex items-start bg-gray-50 border-2 border-black p-4 mt-8">
                <div class="flex items-center h-5 mt-0.5 relative">
                  <input
                    id="terms"
                    type="checkbox"
                    v-model="form.terms"
                    class="peer appearance-none h-6 w-6 border-2 border-black bg-white checked:bg-primary transition-all cursor-pointer shadow-[2px_2px_0px_0px_#000]" />
                  <svg
                    class="absolute w-4 h-4 top-1 left-1 pointer-events-none opacity-0 peer-checked:opacity-100 text-white stroke-black stroke-2"
                    xmlns="http://www.w3.org/2000/svg"
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke-linecap="round"
                    stroke-linejoin="round">
                    <polyline points="20 6 9 17 4 12"></polyline>
                  </svg>
                </div>
                <div class="ml-4 text-sm">
                  <label
                    for="terms"
                    class="font-bold text-black cursor-pointer leading-tight block">
                    I agree to the
                    <a
                      href="/terms"
                      target="_blank"
                      class="text-primary hover:text-black underline decoration-2 underline-offset-2 mx-1">
                      Terms of Service
                    </a>
                    and
                    <a
                      href="/privacy"
                      target="_blank"
                      class="text-primary hover:text-black underline decoration-2 underline-offset-2 mx-1">
                      Privacy Policy
                    </a>
                  </label>
                  <p
                    v-if="form.errors.terms"
                    class="text-xs text-red-500 font-bold flex items-center gap-1 mt-1">
                    <AlertCircle class="h-3 w-3" /> {{ form.errors.terms }}
                  </p>
                </div>
              </div>

              <!-- Submit Button -->
              <button
                type="submit"
                :disabled="form.processing"
                class="w-full bg-primary border-2 border-black p-5 text-white font-black uppercase tracking-widest shadow-[6px_6px_0px_0px_#000000] hover:shadow-[8px_8px_0px_0px_#000000] hover:-translate-y-1 transition-all active:translate-y-0 active:shadow-none disabled:opacity-70 disabled:cursor-not-allowed group relative overflow-hidden mt-6">
                <span
                  class="relative z-10 flex items-center justify-center gap-3">
                  <Loader2
                    v-if="form.processing"
                    class="h-5 w-5 animate-spin" />
                  <span>
                    {{
                      form.processing ? "Processing..." : "Submit Application"
                    }}
                  </span>
                  <span
                    v-if="!form.processing"
                    class="group-hover:translate-x-2 transition-transform">
                    <ArrowRight class="h-6 w-6" />
                  </span>
                </span>
              </button>
              <p
                class="text-center text-xs font-bold text-gray-400 mt-2 uppercase tracking-widest">
                YOUR PROFILE WILL BE REVIEWED BY OUR CURATION TEAM.
              </p>
            </div>
          </form>
        </div>
      </main>

      <LoginModal :show="isLoginModalOpen" @close="isLoginModalOpen = false" />
      <SkillModal
        :show="isSkillModalOpen"
        :categories="categories"
        :initial-selected="form.skill_ids"
        @close="isSkillModalOpen = false"
        @save="
          newSkills => {
            form.skill_ids = newSkills;
            form.clearErrors('skill_ids');
            isSkillModalOpen = false;
          }
        " />
    </div>
  </div>
</template>
