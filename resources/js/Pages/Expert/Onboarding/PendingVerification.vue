<script setup lang="ts">
import { Head, Link, useForm } from "@inertiajs/vue3";
import { computed, ref, onMounted, onUnmounted } from "vue";
import {
  Podcast,
  User,
  FileText,
  Headset,
  Check,
  AlertCircle,
  Mail,
  Loader2,
  Clock,
} from "lucide-vue-next";

interface Props {
  auth: {
    user: {
      id: number;
      name: string;
      email: string;
      email_verified_at: string | null;
    };
  };
  expert: {
    id: number;
    status: "pending" | "active" | "rejected";
    is_verified: boolean;
    current_position: string | null;
    bio: string | null;
  };
}

const props = defineProps<Props>();

// Form untuk resend email & simulate approval
const form = useForm({});

const cooldownSeconds = ref(0);
const emailSentSuccess = ref(false);
let timerInterval: ReturnType<typeof setInterval> | null = null;

// Computed: Email verification status
const emailVerified = computed(
  () => props.auth.user.email_verified_at !== null,
);

// Computed: Profile completion status
const profileCompleted = computed(() => {
  return !!props.expert.current_position && !!props.expert.bio;
});

// Computed: Admin approval status
const adminApproved = computed(() => props.expert.is_verified);

// Computed: Progress steps
const progress = computed(() => [
  {
    title: "Account Created",
    completed: true,
    icon: "check",
  },
  {
    title: "Email Verified",
    completed: emailVerified.value,
    icon: emailVerified.value ? "check" : "2",
  },
  {
    title: "Profile Completion",
    completed: profileCompleted.value,
    icon: profileCompleted.value ? "check" : "3",
  },
  {
    title: "Admin Approval",
    completed: adminApproved.value,
    icon: adminApproved.value ? "check" : "4",
  },
]);

// Computed: Overall progress percentage
const completionPercentage = computed(() => {
  const completed = progress.value.filter(step => step.completed).length;
  return Math.round((completed / progress.value.length) * 100);
});

const formattedCooldown = computed(() => {
  const mins = Math.floor(cooldownSeconds.value / 60);
  const secs = cooldownSeconds.value % 60;
  return `${mins.toString().padStart(2, "0")}:${secs.toString().padStart(2, "0")}`;
});

const isOnCooldown = computed(() => cooldownSeconds.value > 0);

onMounted(() => {
  const savedTime = localStorage.getItem("resendCooldown");
  if (savedTime) {
    const elapsed = Math.floor((Date.now() - parseInt(savedTime)) / 1000);
    const remaining = Math.max(0, 60 - elapsed);
    if (remaining > 0) {
      cooldownSeconds.value = remaining;
      startCooldown(false);
    }
  }
});

const startCooldown = (saveToStorage = true) => {
  if (saveToStorage) {
    localStorage.setItem("resendCooldown", Date.now().toString());
  }

  if (timerInterval) clearInterval(timerInterval);

  timerInterval = setInterval(() => {
    if (cooldownSeconds.value > 0) {
      cooldownSeconds.value--;
    } else {
      if (timerInterval) clearInterval(timerInterval);
      timerInterval = null;
      localStorage.removeItem("resendCooldown");
      emailSentSuccess.value = false;
    }
  }, 1000);
};

// Method: Resend verification email
const resendVerification = () => {
  form.post(route("verification.send"), {
    onSuccess: () => {
      emailSentSuccess.value = true;
      cooldownSeconds.value = 60; // Langsung set 60 detik
      startCooldown();
    },
    onError: errors => {
      console.error("Resend failed:", errors);
    },
  });
};

// Method: Logout
const logout = () => {
  form.post(route("logout"));
};

// Cleanup
onUnmounted(() => {
  if (timerInterval) clearInterval(timerInterval);
});
</script>

<template>
  <Head title="Onboarding - Expert Dashboard" />

  <div
    class="min-h-screen bg-[#FDFCF8] flex flex-col font-sans text-black selection:bg-primary selection:text-white">
    <!-- Navbar -->
    <header
      class="w-full border-b-2 border-black bg-white px-6 lg:px-12 h-20 flex items-center justify-between sticky top-0 z-50">
      <Link
        href="/"
        class="flex items-center gap-2 cursor-pointer hover:opacity-80 transition-opacity">
        <div
          class="flex h-10 w-10 items-center justify-center bg-primary text-white border border-black shadow-[2px_2px_0px_0px_rgba(0,0,0,1)]">
          <Podcast class="w-6 h-6" />
        </div>
        <h1 class="text-2xl font-black tracking-tight uppercase">Konekto.</h1>
      </Link>

      <div class="flex items-center gap-4">
        <span class="font-bold text-sm hidden sm:inline-block"
          >Hello, {{ auth.user.name }}</span
        >
        <button
          @click="logout"
          class="h-10 px-4 bg-white border-2 border-black shadow-[2px_2px_0px_0px_rgba(0,0,0,1)] hover:bg-black hover:text-white hover:translate-y-px hover:shadow-[1px_1px_0px_0px_rgba(0,0,0,1)] transition-all font-bold text-sm uppercase">
          Logout
        </button>
      </div>
    </header>

    <!-- Main Content -->
    <main class="grow p-6 lg:p-12 max-w-7xl mx-auto w-full flex flex-col gap-8">
      <!-- Header Banner -->
      <div
        class="bg-primary text-white border-2 border-black shadow-[8px_8px_0px_0px_rgba(0,0,0,1)] p-8 lg:p-12 relative overflow-hidden">
        <div class="relative z-10">
          <div
            class="inline-flex items-center gap-2 bg-black text-white px-3 py-1 text-xs font-bold uppercase tracking-widest mb-6">
            <span
              class="w-2 h-2 bg-yellow-400 rounded-full animate-pulse"></span>
            Status: Under Review
          </div>
          <h2
            class="text-4xl lg:text-6xl font-black uppercase tracking-tighter mb-4 leading-none">
            Welcome to your<br />Limited Dashboard
          </h2>
          <p class="text-lg lg:text-xl font-medium max-w-2xl opacity-90 mb-6">
            Your partner account is currently being reviewed by our team. While
            you wait, you can complete your profile and explore our resources.
          </p>

          <!--  Email Verification Status -->
          <div
            v-if="!emailVerified"
            class="mt-6 bg-yellow-400 text-black border-2 border-black px-6 py-4 shadow-[4px_4px_0px_0px_rgba(0,0,0,1)]">
            <div class="flex items-start gap-3">
              <AlertCircle class="w-5 h-5 text-black shrink-0 mt-0.5" />
              <div class="grow">
                <p class="font-bold uppercase text-sm mb-2">
                  Email Not Verified
                </p>
                <p class="text-sm text-gray-600 mb-3">
                  Please verify your email to unlock full access to the
                  platform.
                </p>
                <div
                  v-if="emailSentSuccess"
                  class="bg-green-100 border-2 border-black px-4 py-3 mb-3 flex items-center gap-2">
                  <Check class="w-4 h-4 text-green-700" />
                  <span class="text-sm font-medium text-green-700">
                    Verification email sent! Please check your inbox and spam
                    folder.
                  </span>
                </div>
                <div class="flex items-center gap-2">
                  <button
                    v-if="!isOnCooldown"
                    @click="resendVerification"
                    :disabled="form.processing"
                    class="bg-black text-white border-2 border-black px-4 py-2 font-bold uppercase tracking-widest text-xs hover:bg-white hover:text-black transition-colors disabled:opacity-50 disabled:cursor-not-allowed flex items-center gap-2">
                    <Loader2
                      v-if="form.processing"
                      class="w-4 h-4 animate-spin" />
                    <Mail v-else class="w-4 h-4" />
                    <span>{{
                      form.processing
                        ? "Sending..."
                        : "Resend Verification Email"
                    }}</span>
                  </button>
                  <div
                    v-else
                    class="bg-white border-2 border-black px-4 py-2 font-bold uppercase tracking-widest text-xs flex items-center gap-2">
                    <Clock class="w-4 h-4 animate-pulse" />
                    <span>Resend in {{ formattedCooldown }}</span>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <!-- Email Verified Success -->
          <div
            v-else
            class="mt-6 bg-green-400 text-black border-2 border-black px-6 py-4 shadow-[4px_4px_0px_0px_rgba(0,0,0,1)]">
            <div class="flex items-center gap-3">
              <Check class="w-5 h-5 text-black" />
              <div>
                <p class="font-bold uppercase text-sm">Email Verified</p>
                <p class="text-sm text-gray-700">
                  Your email has been successfully verified.
                </p>
              </div>
            </div>
          </div>
        </div>

        <!-- Decorative Background -->
        <span
          class="material-symbols-outlined absolute -right-10 -bottom-10 text-[250px] text-black opacity-10 rotate-12 pointer-events-none select-none">
          verified_user
        </span>
      </div>

      <!-- Action Cards Grid -->
      <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
        <!-- Card 1: Complete Profile -->
        <div
          class="bg-white border-2 border-black shadow-[6px_6px_0px_0px_rgba(0,0,0,1)] p-6 flex flex-col h-full hover:-translate-y-1 hover:shadow-[8px_8px_0px_0px_rgba(0,0,0,1)] transition-all">
          <div
            class="h-12 w-12 bg-black text-white flex items-center justify-center mb-6">
            <User class="w-6 h-6" />
          </div>
          <h3 class="text-2xl font-black uppercase mb-2">Complete Profile</h3>
          <p class="text-gray-600 font-medium mb-6 grow">
            Add your experience, skills, and portfolio to stand out once your
            account is approved.
          </p>
          <Link
            class="w-full h-12 bg-white border-2 border-black font-bold uppercase tracking-widest hover:bg-black hover:text-white transition-colors flex items-center justify-center">
            Edit Profile
          </Link>
        </div>

        <!-- Card 2: Submit Documents -->
        <div
          class="bg-white border-2 border-black shadow-[6px_6px_0px_0px_rgba(0,0,0,1)] p-6 flex flex-col h-full hover:-translate-y-1 hover:shadow-[8px_8px_0px_0px_rgba(0,0,0,1)] transition-all">
          <div
            class="h-12 w-12 bg-black text-white flex items-center justify-center mb-6">
            <FileText class="w-6 h-6" />
          </div>
          <h3 class="text-2xl font-black uppercase mb-2">Submit Documents</h3>
          <p class="text-gray-600 font-medium mb-6 grow">
            Upload your verification documents to expedite the approval process.
          </p>
          <button
            class="w-full h-12 bg-white border-2 border-black font-bold uppercase tracking-widest hover:bg-black hover:text-white transition-colors">
            Upload Docs
          </button>
        </div>

        <!-- Card 3: Need Help -->
        <div
          class="bg-white border-2 border-black shadow-[6px_6px_0px_0px_rgba(0,0,0,1)] p-6 flex flex-col h-full hover:-translate-y-1 hover:shadow-[8px_8px_0px_0px_rgba(0,0,0,1)] transition-all">
          <div
            class="h-12 w-12 bg-black text-white flex items-center justify-center mb-6">
            <Headset class="w-6 h-6" />
          </div>
          <h3 class="text-2xl font-black uppercase mb-2">Need Help?</h3>
          <p class="text-gray-600 font-medium mb-6 grow">
            Have questions about the onboarding process? Our partner success
            team is here to help.
          </p>
          <button
            class="w-full h-12 bg-white border-2 border-black font-bold uppercase tracking-widest hover:bg-black hover:text-white transition-colors">
            Contact Support
          </button>
        </div>
      </div>

      <!-- Progress Section -->
      <div
        class="bg-white border-2 border-black shadow-[6px_6px_0px_0px_rgba(0,0,0,1)] p-6 lg:p-8 mt-4">
        <h3 class="text-2xl font-black uppercase mb-6">Onboarding Progress</h3>

        <!-- Progress Steps -->
        <div class="flex flex-col gap-4">
          <template v-for="(step, index) in progress" :key="index">
            <div class="flex items-center gap-4">
              <div
                class="h-8 w-8 rounded-full flex items-center justify-center shrink-0 border-2 border-black"
                :class="
                  step.completed ? 'bg-black text-white' : 'bg-white text-black'
                ">
                <Check v-if="step.completed" class="w-4 h-4" />
                <span v-else class="font-bold text-xs">{{ step.icon }}</span>
              </div>
              <div class="grow">
                <p
                  class="font-bold uppercase"
                  :class="step.completed ? 'text-black' : 'text-gray-400'">
                  {{ step.title }}
                </p>
              </div>
              <div
                v-if="step.title === 'Email Verified' && !step.completed"
                class="text-xs">
                <button
                  @click="resendVerification"
                  :disabled="form.processing"
                  class="text-primary hover:text-black underline font-bold disabled:opacity-50">
                  {{ form.processing ? "Sending..." : "Resend Email" }}
                </button>
              </div>
            </div>

            <!-- Connector Line -->
            <div
              v-if="index < progress.length - 1"
              class="w-0.5 h-6 bg-black ml-4"
              :class="!step.completed ? 'bg-gray-300' : ''"></div>
          </template>
        </div>

        <!-- Progress Bar -->
        <div class="mt-8 pt-6 border-t-2 border-black">
          <div class="flex items-center justify-between mb-2">
            <span class="font-bold uppercase">Overall Progress</span>
            <span class="font-bold">{{ completionPercentage }}%</span>
          </div>
          <div class="w-full h-4 border-2 border-black bg-white">
            <div
              class="h-full bg-primary transition-all duration-500"
              :style="{ width: completionPercentage + '%' }"></div>
          </div>
        </div>
      </div>
    </main>
  </div>
</template>

<style scoped>
.bg-primary {
  background-color: #135bec;
}
.text-primary {
  color: #135bec;
}
</style>
