<script setup lang="ts">
import { computed, ref } from "vue";
import { Head, useForm, usePage } from "@inertiajs/vue3";
import {
  Award,
  Check,
  Edit3,
  Loader2,
  Plus,
  Sparkles,
  X,
} from "lucide-vue-next";
import DashboardShell from "@/Components/Dashboard/DashboardShell.vue";
import SkillModal from "@/Components/Auth/SkillModal.vue";
import InputError from "@/Components/InputError.vue";
import { useLogout } from "@/composables/auth/useLogout";
import { useExpertDashboardNav } from "@/Pages/Experts/useExpertDashboardNav";
import type { OnboardingSkillCategory } from "@/types/expert-onboarding";
import type { PageProps, User } from "@/types";

interface Props {
  categories: OnboardingSkillCategory[];
  selected_skill_ids: number[];
}

interface SkillsForm {
  skill_ids: number[];
}

const props = defineProps<Props>();

const page = usePage<PageProps>();
const user = computed<User | null>(() => page.props.auth.user);
const { logout } = useLogout();
const { navItems, primaryAction } = useExpertDashboardNav();

const isSkillModalOpen = ref(false);

const form = useForm<SkillsForm>({
  skill_ids: [...props.selected_skill_ids],
});

const selectedCount = computed(() => form.skill_ids.length);

const getSkillName = (skillId: number): string => {
  for (const category of props.categories) {
    for (const subCategory of category.sub_categories) {
      const skill = subCategory.skills.find((item) => item.id === skillId);
      if (skill) return skill.name;
    }
  }
  return "Keahlian Tidak Diketahui";
};

const removeSkill = (skillId: number): void => {
  form.skill_ids = form.skill_ids.filter((id) => id !== skillId);
};

const onModalSave = (skillIds: number[]): void => {
  form.skill_ids = [...skillIds];
  form.clearErrors("skill_ids");
  isSkillModalOpen.value = false;
};

const saveSkills = (): void => {
  form.put(route("expert.skills.update"), {
    preserveScroll: true,
  });
};
</script>

<template>
  <Head title="Keahlian Expert" />

  <DashboardShell
    v-if="user"
    brand-name="Konekto"
    :brand-href="route('expert.dashboard')"
    :nav-items="navItems"
    :primary-action="primaryAction"
    :user="user"
    @logout="logout">
    <div class="p-4 md:p-6 xl:p-8 space-y-8">
      <!-- Page header -->
      <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
          <p class="text-xs font-semibold uppercase tracking-wider text-on-surface-variant">
            Profil & Spesialisasi
          </p>
          <h1 class="mt-1 text-2xl font-bold tracking-tight text-on-surface md:text-3xl">
            Manajemen Keahlian
          </h1>
          <p class="mt-1.5 max-w-2xl text-sm leading-6 text-on-surface-variant">
            Pilih keahlian dan topik spesialisasi yang menggambarkan kemampuan Anda. Klien akan menemukan profil Anda berdasarkan topik keahlian ini.
          </p>
        </div>
      </div>

      <!-- Main Skills Card -->
      <form
        class="rounded-2xl border border-outline-variant bg-surface-container-lowest p-6 shadow-modern-sm space-y-6 sm:p-8"
        @submit.prevent="saveSkills">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between border-b border-outline-variant pb-6">
          <div class="flex items-center gap-3">
            <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-primary/10 text-primary">
              <Award class="h-6 w-6" />
            </div>
            <div>
              <h2 class="text-base font-bold text-on-surface">
                Daftar Keahlian Dipilih
              </h2>
              <p class="mt-0.5 text-xs text-on-surface-variant">
                Pilih minimal 1 keahlian dan maksimal 10 keahlian spesialisasi.
              </p>
            </div>
          </div>

          <div class="flex items-center gap-3">
            <span class="inline-flex items-center gap-1.5 rounded-full bg-primary/10 px-3 py-1 text-xs font-bold text-primary border border-primary/20">
              <Sparkles class="h-3.5 w-3.5" />
              {{ selectedCount }} / 10 Dipilih
            </span>
            <button
              type="button"
              class="inline-flex items-center gap-2 rounded-xl border border-outline-variant bg-surface-container-low px-4 py-2 text-xs font-semibold text-on-surface transition-colors hover:bg-surface-container hover:border-primary hover:text-primary"
              @click="isSkillModalOpen = true">
              <Edit3 class="h-3.5 w-3.5" />
              <span>{{ selectedCount > 0 ? "Ubah Keahlian" : "Pilih Keahlian" }}</span>
            </button>
          </div>
        </div>

        <!-- Selected Skills Display Box -->
        <div
          class="min-h-36 rounded-xl border p-5 transition-colors"
          :class="
            form.errors.skill_ids
              ? 'border-error bg-error/5'
              : 'border-outline-variant/80 bg-surface-container-low/50'
          ">
          <div
            v-if="form.skill_ids.length > 0"
            class="flex flex-wrap gap-2.5">
            <span
              v-for="skillId in form.skill_ids"
              :key="skillId"
              class="inline-flex items-center gap-2 rounded-full bg-primary px-3.5 py-2 text-xs font-semibold text-on-primary shadow-modern-xs transition-transform hover:scale-[1.02]">
              {{ getSkillName(skillId) }}
              <button
                type="button"
                class="rounded-full p-0.5 transition-colors hover:bg-on-primary/20 focus:outline-none"
                :aria-label="`Hapus ${getSkillName(skillId)}`"
                @click="removeSkill(skillId)">
                <X class="h-3.5 w-3.5" />
              </button>
            </span>
          </div>

          <div
            v-else
            class="flex min-h-28 flex-col items-center justify-center text-center py-4">
            <Sparkles class="h-8 w-8 text-on-surface-variant/50" />
            <p class="mt-3 text-sm font-bold text-on-surface">
              Belum ada keahlian yang dipilih
            </p>
            <p class="mt-1 text-xs text-on-surface-variant">
              Klik tombol di bawah untuk membuka pemilih keahlian dan menentukan bidang kepakaran Anda.
            </p>
          </div>
        </div>
        <InputError class="mt-1" :message="form.errors.skill_ids" />

        <!-- Quick Add / Picker trigger button -->
        <button
          type="button"
          class="flex h-14 w-full items-center justify-center gap-2 rounded-xl border border-dashed border-outline-variant text-sm font-semibold text-on-surface transition-all hover:border-primary hover:bg-primary/5 hover:text-primary"
          @click="isSkillModalOpen = true">
          <Plus class="h-4 w-4" />
          <span>{{ selectedCount > 0 ? "Kelola / Tambah Keahlian Lainnya" : "Buka Pemilih Keahlian" }}</span>
        </button>

        <!-- Submit Footer -->
        <div class="flex items-center justify-end gap-3 border-t border-outline-variant/60 pt-6">
          <button
            type="submit"
            :disabled="form.processing"
            class="inline-flex h-11 items-center gap-2 rounded-xl bg-primary px-6 text-sm font-semibold text-on-primary shadow-modern-sm transition-all hover:bg-tertiary active:scale-[0.98] disabled:cursor-not-allowed disabled:opacity-60">
            <Loader2 v-if="form.processing" class="h-4 w-4 animate-spin" />
            <Check v-else class="h-4 w-4" />
            <span>{{ form.processing ? "Menyimpan..." : "Simpan Perubahan Keahlian" }}</span>
          </button>
        </div>
      </form>
    </div>

    <!-- Reusable Skill Picker Modal -->
    <SkillModal
      :show="isSkillModalOpen"
      :categories="categories"
      :initial-selected="form.skill_ids"
      @close="isSkillModalOpen = false"
      @save="onModalSave" />
  </DashboardShell>
</template>
