<script setup lang="ts">
import AdminLayout from "@/Layouts/AdminLayout.vue";
import { Head, Link, useForm } from "@inertiajs/vue3";
import {
  ArrowLeft,
  CalendarDays,
  CreditCard,
  History,
  LifeBuoy,
  MessageSquareText,
  Save,
  ShieldAlert,
  UserRound,
} from "lucide-vue-next";

interface UserDetail {
  id: number;
  name: string;
  username: string | null;
  email: string;
  phone: string | null;
  status: string;
  roles: string[];
  emailVerifiedAt: string | null;
  lastLoginAt: string | null;
  createdAt: string | null;
  deletedAt: string | null;
  inactiveAt: string | null;
  suspendedAt: string | null;
  suspensionReason: string | null;
  bannedAt: string | null;
  bannedReason: string | null;
  timezone: string;
  locale: "id" | "en";
}

interface Counts {
  appointments: number;
  transactions: number;
  reviews: number;
  supportCases: number;
  auditEvents: number;
}

interface AppointmentRow {
  id: number;
  bookingCode: string;
  title: string | null;
  expertName: string | null;
  appointmentDate: string | null;
  startTime: string | null;
  status: string | null;
  price: number;
  currency: string;
}

interface TransactionRow {
  id: number;
  appointmentId: number;
  appointmentTitle: string | null;
  amount: number;
  currency: string;
  paymentStatus: string | null;
  paymentGateway: string | null;
  paidAt: string | null;
  createdAt: string | null;
}

interface ReviewRow {
  id: number;
  expertName: string | null;
  rating: number;
  comment: string | null;
  isPublished: boolean;
  createdAt: string | null;
}

interface SupportCaseRow {
  id: number;
  appointmentId: number;
  type: string;
  status: string;
  subject: string | null;
  createdAt: string | null;
  resolvedAt: string | null;
}

interface AuditEventRow {
  id: number;
  action: string;
  reason: string | null;
  actorName: string;
  actorEmail: string | null;
  occurredAt: string | null;
}

interface Option {
  value: string;
  label: string;
}

interface ProfileForm {
  name: string;
  phone: string;
  timezone: string;
  locale: "id" | "en";
}

const props = defineProps<{
  user: UserDetail;
  counts: Counts;
  recentAppointments: AppointmentRow[];
  recentTransactions: TransactionRow[];
  recentReviews: ReviewRow[];
  supportCases: SupportCaseRow[];
  auditEvents: AuditEventRow[];
  localeOptions: Option[];
}>();

const profileForm = useForm<ProfileForm>({
  name: props.user.name,
  phone: props.user.phone ?? "",
  timezone: props.user.timezone,
  locale: props.user.locale,
});

const submitProfile = (): void => {
  profileForm.patch(route("admin.users.update", props.user.id), {
    preserveScroll: true,
  });
};

const formatCurrency = (value: number, currency: string): string =>
  new Intl.NumberFormat("id-ID", {
    style: "currency",
    currency,
    minimumFractionDigits: 0,
    maximumFractionDigits: 0,
  }).format(value);

const statusClasses = (status: string): string => {
  if (status === "active") {
    return "bg-success/10 text-success border-success/20";
  }

  if (status === "inactive") {
    return "bg-warning/10 text-warning border-warning/20";
  }

  return "bg-error/10 text-error border-error/20";
};
</script>

<template>
  <Head :title="`Admin User - ${props.user.name}`" />

  <AdminLayout>
    <div class="py-6">
      <div class="space-y-6">
        <header class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
          <div>
            <Link
              :href="route('admin.users.index')"
              class="inline-flex items-center gap-2 text-sm font-semibold text-primary hover:text-primary-hover">
              <ArrowLeft class="h-4 w-4" />
              Back to users
            </Link>
            <div class="mt-4 flex items-start gap-4">
              <span class="flex h-14 w-14 shrink-0 items-center justify-center rounded-lg bg-primary/10 text-primary">
                <UserRound class="h-7 w-7" />
              </span>
              <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-on-surface-variant">
                  B2C User Detail
                </p>
                <h1 class="mt-1 text-3xl font-extrabold tracking-tight text-on-surface">
                  {{ props.user.name }}
                </h1>
                <p class="mt-1 text-sm text-on-surface-variant">
                  {{ props.user.email }}<span v-if="props.user.username"> - @{{ props.user.username }}</span>
                </p>
              </div>
            </div>
          </div>
          <div class="flex flex-wrap gap-2">
            <span
              :class="[
                'inline-flex rounded-full border px-3 py-1 text-xs font-semibold capitalize',
                statusClasses(props.user.status),
              ]">
              {{ props.user.status }}
            </span>
            <span
              v-if="props.user.deletedAt"
              class="inline-flex rounded-full border border-error/20 bg-error/10 px-3 py-1 text-xs font-semibold text-error">
              Deleted {{ props.user.deletedAt }}
            </span>
          </div>
        </header>

        <section class="grid gap-4 md:grid-cols-2 xl:grid-cols-5">
          <article class="rounded-xl border border-outline-variant bg-surface-container-lowest p-5 shadow-modern-sm">
            <CalendarDays class="h-5 w-5 text-primary" />
            <p class="mt-3 text-2xl font-extrabold text-on-surface">{{ props.counts.appointments }}</p>
            <p class="text-sm font-medium text-on-surface-variant">Appointments</p>
          </article>
          <article class="rounded-xl border border-outline-variant bg-surface-container-lowest p-5 shadow-modern-sm">
            <CreditCard class="h-5 w-5 text-primary" />
            <p class="mt-3 text-2xl font-extrabold text-on-surface">{{ props.counts.transactions }}</p>
            <p class="text-sm font-medium text-on-surface-variant">Transactions</p>
          </article>
          <article class="rounded-xl border border-outline-variant bg-surface-container-lowest p-5 shadow-modern-sm">
            <MessageSquareText class="h-5 w-5 text-primary" />
            <p class="mt-3 text-2xl font-extrabold text-on-surface">{{ props.counts.reviews }}</p>
            <p class="text-sm font-medium text-on-surface-variant">Reviews</p>
          </article>
          <article class="rounded-xl border border-outline-variant bg-surface-container-lowest p-5 shadow-modern-sm">
            <LifeBuoy class="h-5 w-5 text-primary" />
            <p class="mt-3 text-2xl font-extrabold text-on-surface">{{ props.counts.supportCases }}</p>
            <p class="text-sm font-medium text-on-surface-variant">Support cases</p>
          </article>
          <article class="rounded-xl border border-outline-variant bg-surface-container-lowest p-5 shadow-modern-sm">
            <History class="h-5 w-5 text-primary" />
            <p class="mt-3 text-2xl font-extrabold text-on-surface">{{ props.counts.auditEvents }}</p>
            <p class="text-sm font-medium text-on-surface-variant">Audit events</p>
          </article>
        </section>

        <section class="grid gap-6 xl:grid-cols-[minmax(0,0.9fr)_minmax(0,1.1fr)]">
          <div class="space-y-6">
            <section class="rounded-xl border border-outline-variant bg-surface-container-lowest p-5 shadow-modern-sm">
              <h2 class="text-lg font-bold text-on-surface">Account Lifecycle</h2>
              <dl class="mt-4 space-y-3 text-sm">
                <div class="flex justify-between gap-4">
                  <dt class="font-medium text-on-surface-variant">Email verified</dt>
                  <dd class="text-right font-semibold text-on-surface">{{ props.user.emailVerifiedAt ?? "-" }}</dd>
                </div>
                <div class="flex justify-between gap-4">
                  <dt class="font-medium text-on-surface-variant">Last login</dt>
                  <dd class="text-right font-semibold text-on-surface">{{ props.user.lastLoginAt ?? "-" }}</dd>
                </div>
                <div class="flex justify-between gap-4">
                  <dt class="font-medium text-on-surface-variant">Registered</dt>
                  <dd class="text-right font-semibold text-on-surface">{{ props.user.createdAt ?? "-" }}</dd>
                </div>
                <div v-if="props.user.inactiveAt" class="flex justify-between gap-4">
                  <dt class="font-medium text-on-surface-variant">Inactive at</dt>
                  <dd class="text-right font-semibold text-on-surface">{{ props.user.inactiveAt }}</dd>
                </div>
                <div v-if="props.user.suspendedAt" class="flex justify-between gap-4">
                  <dt class="font-medium text-on-surface-variant">Suspended at</dt>
                  <dd class="text-right font-semibold text-on-surface">{{ props.user.suspendedAt }}</dd>
                </div>
                <div v-if="props.user.bannedAt" class="flex justify-between gap-4">
                  <dt class="font-medium text-on-surface-variant">Banned at</dt>
                  <dd class="text-right font-semibold text-on-surface">{{ props.user.bannedAt }}</dd>
                </div>
              </dl>
              <div
                v-if="props.user.suspensionReason || props.user.bannedReason"
                class="mt-4 rounded-lg border border-warning/20 bg-warning/10 p-4 text-sm text-on-surface">
                <div class="flex items-start gap-2">
                  <ShieldAlert class="mt-0.5 h-4 w-4 shrink-0 text-warning" />
                  <p>{{ props.user.suspensionReason ?? props.user.bannedReason }}</p>
                </div>
              </div>
            </section>

            <section class="rounded-xl border border-outline-variant bg-surface-container-lowest p-5 shadow-modern-sm">
              <h2 class="text-lg font-bold text-on-surface">Limited Edit</h2>
              <form class="mt-4 space-y-4" @submit.prevent="submitProfile">
                <label class="block text-sm font-semibold text-on-surface">
                  Name
                  <input
                    v-model="profileForm.name"
                    class="mt-1 h-11 w-full rounded-lg border border-outline-variant bg-surface-container-low px-3 text-sm font-normal text-on-surface focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/15"
                    :disabled="props.user.deletedAt !== null"
                  />
                </label>
                <p v-if="profileForm.errors.name" class="text-sm font-medium text-error">{{ profileForm.errors.name }}</p>

                <label class="block text-sm font-semibold text-on-surface">
                  Phone
                  <input
                    v-model="profileForm.phone"
                    class="mt-1 h-11 w-full rounded-lg border border-outline-variant bg-surface-container-low px-3 text-sm font-normal text-on-surface focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/15"
                    :disabled="props.user.deletedAt !== null"
                  />
                </label>
                <p v-if="profileForm.errors.phone" class="text-sm font-medium text-error">{{ profileForm.errors.phone }}</p>

                <div class="grid gap-4 sm:grid-cols-2">
                  <label class="block text-sm font-semibold text-on-surface">
                    Timezone
                    <input
                      v-model="profileForm.timezone"
                      class="mt-1 h-11 w-full rounded-lg border border-outline-variant bg-surface-container-low px-3 text-sm font-normal text-on-surface focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/15"
                      :disabled="props.user.deletedAt !== null"
                    />
                  </label>
                  <label class="block text-sm font-semibold text-on-surface">
                    Locale
                    <select
                      v-model="profileForm.locale"
                      class="mt-1 h-11 w-full rounded-lg border border-outline-variant bg-surface-container-low px-3 text-sm font-normal text-on-surface focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/15"
                      :disabled="props.user.deletedAt !== null">
                      <option v-for="option in props.localeOptions" :key="option.value" :value="option.value">
                        {{ option.label }}
                      </option>
                    </select>
                  </label>
                </div>
                <p v-if="profileForm.errors.timezone" class="text-sm font-medium text-error">{{ profileForm.errors.timezone }}</p>
                <p v-if="profileForm.errors.locale" class="text-sm font-medium text-error">{{ profileForm.errors.locale }}</p>

                <button
                  type="submit"
                  class="inline-flex h-11 items-center justify-center gap-2 rounded-lg bg-primary px-4 text-sm font-semibold text-on-primary hover:bg-primary-hover disabled:cursor-not-allowed disabled:opacity-60"
                  :disabled="profileForm.processing || props.user.deletedAt !== null">
                  <Save class="h-4 w-4" />
                  {{ profileForm.processing ? "Menyimpan..." : "Simpan Profil" }}
                </button>
              </form>
            </section>
          </div>

          <div class="space-y-6">
            <section class="rounded-xl border border-outline-variant bg-surface-container-lowest p-5 shadow-modern-sm">
              <h2 class="text-lg font-bold text-on-surface">Recent Appointments</h2>
              <div class="mt-4 divide-y divide-outline-variant">
                <div v-for="appointment in props.recentAppointments" :key="appointment.id" class="py-3">
                  <div class="flex justify-between gap-4">
                    <p class="font-semibold text-on-surface">{{ appointment.bookingCode }} - {{ appointment.title ?? "Untitled" }}</p>
                    <p class="text-sm font-semibold text-on-surface">{{ formatCurrency(appointment.price, appointment.currency) }}</p>
                  </div>
                  <p class="mt-1 text-sm text-on-surface-variant">
                    {{ appointment.expertName ?? "Expert unavailable" }} - {{ appointment.appointmentDate ?? "-" }} {{ appointment.startTime ?? "" }}
                  </p>
                </div>
                <p v-if="props.recentAppointments.length === 0" class="py-6 text-sm font-medium text-on-surface-variant">
                  Belum ada appointment.
                </p>
              </div>
            </section>

            <section class="rounded-xl border border-outline-variant bg-surface-container-lowest p-5 shadow-modern-sm">
              <h2 class="text-lg font-bold text-on-surface">Recent Transactions</h2>
              <div class="mt-4 divide-y divide-outline-variant">
                <div v-for="transaction in props.recentTransactions" :key="transaction.id" class="py-3">
                  <div class="flex justify-between gap-4">
                    <p class="font-semibold text-on-surface">#{{ transaction.id }} - {{ transaction.appointmentTitle ?? "Appointment" }}</p>
                    <p class="text-sm font-semibold text-on-surface">{{ formatCurrency(transaction.amount, transaction.currency) }}</p>
                  </div>
                  <p class="mt-1 text-sm text-on-surface-variant">
                    {{ transaction.paymentStatus ?? "-" }} via {{ transaction.paymentGateway ?? "-" }} - {{ transaction.createdAt ?? "-" }}
                  </p>
                </div>
                <p v-if="props.recentTransactions.length === 0" class="py-6 text-sm font-medium text-on-surface-variant">
                  Belum ada transaksi.
                </p>
              </div>
            </section>

            <section class="grid gap-6 lg:grid-cols-2">
              <div class="rounded-xl border border-outline-variant bg-surface-container-lowest p-5 shadow-modern-sm">
                <h2 class="text-lg font-bold text-on-surface">Reviews</h2>
                <div class="mt-4 space-y-3">
                  <div v-for="review in props.recentReviews" :key="review.id" class="rounded-lg bg-surface-container-low p-3">
                    <p class="font-semibold text-on-surface">{{ review.rating }}/5 - {{ review.expertName ?? "Expert" }}</p>
                    <p class="mt-1 line-clamp-2 text-sm text-on-surface-variant">{{ review.comment ?? "No comment" }}</p>
                  </div>
                  <p v-if="props.recentReviews.length === 0" class="text-sm font-medium text-on-surface-variant">
                    Belum ada review.
                  </p>
                </div>
              </div>

              <div class="rounded-xl border border-outline-variant bg-surface-container-lowest p-5 shadow-modern-sm">
                <h2 class="text-lg font-bold text-on-surface">Support Cases</h2>
                <div class="mt-4 space-y-3">
                  <div v-for="supportCase in props.supportCases" :key="supportCase.id" class="rounded-lg bg-surface-container-low p-3">
                    <p class="font-semibold text-on-surface">{{ supportCase.subject ?? supportCase.type }}</p>
                    <p class="mt-1 text-sm text-on-surface-variant">
                      {{ supportCase.status }} - {{ supportCase.createdAt ?? "-" }}
                    </p>
                  </div>
                  <p v-if="props.supportCases.length === 0" class="text-sm font-medium text-on-surface-variant">
                    Belum ada support case.
                  </p>
                </div>
              </div>
            </section>

            <section class="rounded-xl border border-outline-variant bg-surface-container-lowest p-5 shadow-modern-sm">
              <h2 class="text-lg font-bold text-on-surface">Admin Audit Timeline</h2>
              <div class="mt-4 space-y-3">
                <div v-for="event in props.auditEvents" :key="event.id" class="rounded-lg bg-surface-container-low p-4">
                  <div class="flex flex-col gap-1 sm:flex-row sm:items-center sm:justify-between">
                    <p class="font-semibold text-on-surface">{{ event.action.replaceAll("_", " ") }}</p>
                    <p class="text-xs font-semibold text-on-surface-variant">{{ event.occurredAt ?? "-" }}</p>
                  </div>
                  <p class="mt-1 text-sm text-on-surface-variant">
                    {{ event.actorName }}<span v-if="event.actorEmail"> - {{ event.actorEmail }}</span>
                  </p>
                  <p v-if="event.reason" class="mt-2 text-sm text-on-surface">{{ event.reason }}</p>
                </div>
                <p v-if="props.auditEvents.length === 0" class="text-sm font-medium text-on-surface-variant">
                  Belum ada audit event.
                </p>
              </div>
            </section>
          </div>
        </section>
      </div>
    </div>
  </AdminLayout>
</template>
