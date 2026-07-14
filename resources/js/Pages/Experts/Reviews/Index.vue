<script setup lang="ts">
import { computed } from "vue";
import { Head, usePage } from "@inertiajs/vue3";
import {
  Star,
  MessageSquare,
  User,
  Calendar,
  Sparkles
} from "lucide-vue-next";
import DashboardShell from "@/Components/Dashboard/DashboardShell.vue";
import DataTablePagination from "@/Components/DataTable/DataTablePagination.vue";
import { useLogout } from "@/composables/auth/useLogout";
import { useExpertDashboardNav } from "@/Pages/Experts/useExpertDashboardNav";
import type { PageProps, User as AuthUser } from "@/types";

interface ReviewItem {
  id: number;
  user_name: string;
  user_avatar: string | null;
  rating: number;
  comment: string;
  service_title: string | null;
  skill_name: string | null;
  created_at: string;
  created_at_human: string;
}

interface RatingDistributionDetail {
  count: number;
  percentage: number;
}

interface RatingDistribution {
  [star: string]: RatingDistributionDetail;
}

interface ReviewStats {
  total: number;
  average: number;
  distribution: RatingDistribution;
}

interface PaginatedReviews {
  current_page: number;
  data: ReviewItem[];
  first_page_url: string;
  from: number;
  last_page: number;
  last_page_url: string;
  links: any[];
  next_page_url: string | null;
  path: string;
  per_page: number;
  prev_page_url: string | null;
  to: number;
  total: number;
}

const props = defineProps<{
  reviews: PaginatedReviews;
  stats: ReviewStats;
}>();

const page = usePage<PageProps>();
const user = computed<AuthUser | null>(() => page.props.auth.user);
const { logout } = useLogout();
const { navGroups, navItems, primaryAction } = useExpertDashboardNav();

const starKeys = ["5", "4", "3", "2", "1"];

// Helper to generate a colored fallback avatar name
const getInitials = (name: string) => {
  return name.trim().split(" ").map(n => n[0]).slice(0, 2).join("").toUpperCase();
};
</script>

<template>
  <Head title="Ulasan & Feedback Klien" />

  <DashboardShell
    v-if="user"
    brand-name="Konekto"
    :brand-href="route('expert.dashboard')"
    :nav-groups="navGroups"
    :primary-action="primaryAction"
    :user="user"
    @logout="logout">
    <div class="p-4 md:p-6 xl:p-8 space-y-8 max-w-6xl mx-auto">
      <!-- Header -->
      <div>
        <p class="text-xs font-semibold uppercase tracking-wider text-on-surface-variant">
          Reputasi & Feedback
        </p>
        <h1 class="mt-1 text-2xl font-bold tracking-tight text-on-surface md:text-3xl">
          Ulasan Klien
        </h1>
        <p class="mt-1.5 text-sm text-on-surface-variant max-w-2xl leading-relaxed">
          Tinjau ulasan bintang dan feedback yang ditulis oleh klien Anda setelah menyelesaikan sesi konsultasi.
        </p>
      </div>

      <!-- Main Layout Grid -->
      <div class="grid grid-cols-1 lg:grid-cols-3 gap-8 items-start">
        <!-- Sidebar: Aggregate rating metrics -->
        <div class="space-y-6 lg:col-span-1">
          <div class="rounded-2xl border border-outline-variant bg-surface-container-lowest p-6 shadow-modern-sm space-y-6">
            <h2 class="text-base font-bold text-on-surface">Ringkasan Ulasan</h2>

            <!-- Rating Average display -->
            <div class="flex items-center gap-4 border-b border-outline-variant/60 pb-6">
              <div class="text-center">
                <span class="block text-4xl font-extrabold text-on-surface tracking-tight">
                  {{ stats.average }}
                </span>
                <span class="block text-xs font-medium text-on-surface-variant mt-1">
                  dari 5 Bintang
                </span>
              </div>
              <div class="space-y-1">
                <!-- Stars -->
                <div class="flex items-center gap-0.5 text-amber-400">
                  <Star
                    v-for="n in 5"
                    :key="n"
                    :class="[
                      'h-5 w-5',
                      n <= Math.round(stats.average) ? 'fill-current' : 'text-on-surface-variant/20'
                    ]" />
                </div>
                <span class="block text-xs font-semibold text-on-surface-variant">
                  {{ stats.total }} Total Ulasan
                </span>
              </div>
            </div>

            <!-- Distribution breakdown -->
            <div class="space-y-3">
              <div
                v-for="star in starKeys"
                :key="star"
                class="flex items-center gap-3 text-xs">
                <span class="w-6 font-semibold text-on-surface-variant text-right">
                  {{ star }}★
                </span>
                <div class="flex-1 h-2 bg-surface-container-low rounded-full overflow-hidden">
                  <div
                    class="h-full bg-amber-400 rounded-full transition-all duration-500"
                    :style="{ width: `${stats.distribution[star]?.percentage ?? 0}%` }"></div>
                </div>
                <span class="w-8 text-on-surface-variant text-right font-medium">
                  {{ stats.distribution[star]?.percentage ?? 0 }}%
                </span>
                <span class="w-8 text-on-surface-variant/60 text-right">
                  ({{ stats.distribution[star]?.count ?? 0 }})
                </span>
              </div>
            </div>
          </div>
        </div>

        <!-- Main Content: Review log list -->
        <div class="lg:col-span-2 space-y-6">
          <div class="flex items-center justify-between">
            <h2 class="text-lg font-bold text-on-surface flex items-center gap-2">
              <MessageSquare class="h-5 w-5 text-primary" />
              Semua Ulasan Klien
            </h2>
            <span class="text-xs text-on-surface-variant font-medium">
              Menampilkan {{ reviews.data.length }} ulasan
            </span>
          </div>

          <!-- Empty state -->
          <div
            v-if="reviews.data.length === 0"
            class="flex flex-col items-center justify-center text-center p-8 rounded-2xl border border-dashed border-outline-variant bg-surface-container-lowest min-h-64">
            <div class="flex h-14 w-14 items-center justify-center rounded-full bg-primary/10 text-primary">
              <Star class="h-7 w-7" />
            </div>
            <h3 class="mt-4 text-base font-bold text-on-surface">Belum ada ulasan</h3>
            <p class="mt-1.5 text-sm text-on-surface-variant max-w-sm">
              Ulasan dari klien akan muncul di sini setelah mereka memberikan feedback pasca-sesi konsultasi.
            </p>
          </div>

          <!-- Review card list -->
          <div v-else class="space-y-4">
            <div
              v-for="review in reviews.data"
              :key="review.id"
              class="p-6 rounded-2xl border border-outline-variant bg-surface-container-lowest shadow-modern-sm space-y-4">
              
              <!-- Reviewer info row -->
              <div class="flex items-start justify-between gap-4">
                <div class="flex items-center gap-3">
                  <!-- Avatar -->
                  <img
                    v-if="review.user_avatar"
                    :src="review.user_avatar"
                    :alt="review.user_name"
                    class="h-10 w-10 rounded-full object-cover border border-outline-variant" />
                  <div
                    v-else
                    class="h-10 w-10 rounded-full bg-primary/10 text-primary font-bold flex items-center justify-center text-xs border border-primary/20">
                    {{ getInitials(review.user_name) }}
                  </div>

                  <div>
                    <h4 class="font-bold text-on-surface text-sm">
                      {{ review.user_name }}
                    </h4>
                    <!-- Subtext service & skill -->
                    <p v-if="review.service_title" class="text-xs text-on-surface-variant mt-0.5 flex items-center gap-1.5">
                      <Sparkles class="h-3 w-3 text-primary shrink-0" />
                      Layanan: {{ review.service_title }}
                      <span v-if="review.skill_name" class="text-on-surface-variant/40">•</span>
                      <span v-if="review.skill_name" class="font-medium text-primary">{{ review.skill_name }}</span>
                    </p>
                  </div>
                </div>

                <!-- Date & stars -->
                <div class="flex flex-col items-end gap-1.5 shrink-0">
                  <div class="flex items-center gap-0.5 text-amber-400">
                    <Star
                      v-for="n in 5"
                      :key="n"
                      :class="[
                        'h-4 w-4',
                        n <= review.rating ? 'fill-current' : 'text-on-surface-variant/20'
                      ]" />
                  </div>
                  <span class="text-[10px] text-on-surface-variant flex items-center gap-1">
                    <Calendar class="h-3 w-3" />
                    {{ review.created_at_human }}
                  </span>
                </div>
              </div>

              <!-- Review comment text block -->
              <div v-if="review.comment" class="bg-surface-container-low/40 p-4 rounded-xl border border-outline-variant/50">
                <p class="text-sm text-on-surface leading-relaxed italic">
                  "{{ review.comment }}"
                </p>
              </div>
              <div v-else class="text-sm text-on-surface-variant/60 leading-relaxed italic">
                (Klien tidak menulis ulasan teks)
              </div>
            </div>
          </div>

          <!-- Pagination -->
          <div v-if="reviews.total > 0" class="rounded-2xl border border-outline-variant bg-surface-container-lowest">
            <DataTablePagination
              :currentPage="reviews.current_page"
              :lastPage="reviews.last_page"
              :perPage="reviews.per_page"
              :total="reviews.total"
              :previousPageUrl="reviews.prev_page_url"
              :nextPageUrl="reviews.next_page_url"
              itemLabel="ulasan" />
          </div>
        </div>
      </div>
    </div>
  </DashboardShell>
</template>
