<script setup lang="ts">
import { computed, onMounted, onUnmounted, ref, watch } from "vue";
import type { Component } from "vue";
import { Head, Link, router, usePage } from "@inertiajs/vue3";
import { useI18n } from "vue-i18n";
import {
    ArrowRight,
    Bell,
    Calendar,
    CreditCard,
    Grid2X2,
    Headphones,
    MessageCircle,
    Search,
    Settings,
    ShieldQuestion,
    UserCircle,
    Plus,
    Video,
} from "lucide-vue-next";
import DashboardBookingList from "@/Components/Dashboard/DashboardBookingList.vue";
import DashboardShell from "@/Components/Dashboard/DashboardShell.vue";
import DashboardUpcomingSessionCard from "@/Components/Dashboard/DashboardUpcomingSessionCard.vue";
import { useLogout } from "@/composables/auth/useLogout";
import { useUserDashboardNav } from "@/Pages/User/useUserDashboardNav";
import type {
    BookingListItem,
    DashboardUpcomingSession,
    PageProps,
    User,
} from "@/types";

interface DashboardActionItem {
    id: string;
    label: string;
    description: string;
    href: string;
    icon: Component;
    external?: boolean;
    tone?: "danger" | "warning" | "success" | "primary";
}

interface DashboardActivityItem {
    id: string;
    title: string;
    description: string;
    tone: "danger" | "warning" | "success" | "primary";
}

const props = defineProps<{
    upcomingSession: DashboardUpcomingSession | null;
    recentBookings: BookingListItem[];
}>();

const page = usePage<PageProps>();
const { t } = useI18n();
const { logout } = useLogout();
const { navGroups, primaryAction } = useUserDashboardNav();
const localUpcomingSession = ref<DashboardUpcomingSession | null>(
    props.upcomingSession,
);

const user = computed<User | null>(() => page.props.auth.user);

const greetingName = computed<string>(
    () => user.value?.name ?? t("dashboard.hero.userFallback"),
);

const pendingPaymentBookings = computed<BookingListItem[]>(() =>
    props.recentBookings.filter((booking) => booking.canContinuePayment),
);

const paidBookings = computed<BookingListItem[]>(() =>
    props.recentBookings.filter((booking) => booking.paymentStatus === "paid"),
);

const supportReviewBookings = computed<BookingListItem[]>(() =>
    props.recentBookings.filter((booking) => booking.requiresSupportReview),
);

const dashboardActions = computed<DashboardActionItem[]>(() => {
    const actions: DashboardActionItem[] = [];
    const upcomingSession = localUpcomingSession.value;

    if (upcomingSession?.expertResponseState === "overdue") {
        actions.push({
            id: `support-${upcomingSession.id}`,
            label: t("dashboard.bento.actions.contactSupport"),
            description: upcomingSession.expertName,
            href: `${route("user.appointment.show", { appointment: upcomingSession.id })}#support-workflow`,
            icon: Headphones,
            tone: "danger",
        });
    } else if (upcomingSession?.expertResponseState === "urgent_h1") {
        actions.push({
            id: `message-${upcomingSession.id}`,
            label: t("dashboard.bento.actions.messageExpert"),
            description: upcomingSession.expertName,
            href: `${route("user.appointment.show", { appointment: upcomingSession.id })}#appointment-chat`,
            icon: MessageCircle,
            tone: "warning",
        });
    }

    supportReviewBookings.value
        .filter((booking) => booking.id !== upcomingSession?.id)
        .slice(0, 1)
        .forEach((booking) => {
            actions.push({
                id: `review-booking-${booking.id}`,
                label: t("dashboard.bento.actions.reviewBooking"),
                description: `${booking.expert.name ?? t("dashboard.bookingList.unknownExpert")} • ${booking.timeRange}`,
                href: `${booking.showUrl}#support-workflow`,
                icon: ShieldQuestion,
                tone: "danger",
            });
        });

    pendingPaymentBookings.value.slice(0, 2).forEach((booking) => {
        actions.push({
            id: `pay-${booking.id}`,
            label: t("dashboard.bento.actions.continuePayment"),
            description: `${booking.expert.name ?? t("dashboard.bookingList.unknownExpert")} • ${booking.title}`,
            href: booking.checkoutUrl,
            icon: CreditCard,
            tone: "warning",
        });
    });

    props.recentBookings
        .filter(
            (booking) =>
                booking.canJoinMeeting && booking.id !== upcomingSession?.id,
        )
        .slice(0, 2)
        .forEach((booking) => {
            if (!booking.meetingLink) {
                return;
            }

            actions.push({
                id: `join-booking-${booking.id}`,
                label: t("dashboard.bento.actions.joinSession"),
                description: `${booking.expert.name ?? t("dashboard.bookingList.unknownExpert")} • ${booking.timeRange}`,
                href: booking.meetingLink,
                icon: Video,
                external: true,
                tone: "success",
            });
        });

    return actions.slice(0, 3);
});

const externalDashboardActions = computed<DashboardActionItem[]>(() =>
    dashboardActions.value.filter((action) => action.external),
);

const internalDashboardActions = computed<DashboardActionItem[]>(() =>
    dashboardActions.value.filter((action) => !action.external),
);

const dashboardActionClasses = (
    tone: DashboardActionItem["tone"] = "primary",
): string => {
    const classes = {
        danger: "border-2 border-error/75 bg-surface-container-lowest/90 text-on-surface hover:bg-surface-container-lowest",
        warning:
            "border-2 border-warning/75 bg-surface-container-lowest/90 text-on-surface hover:bg-surface-container-lowest",
        success:
            "border-2 border-success/55 bg-surface-container-lowest/90 text-on-surface hover:bg-surface-container-lowest",
        primary:
            "border-primary/10 bg-surface-container-lowest/90 text-on-surface hover:bg-surface-container-lowest",
    };

    return classes[tone];
};

const dashboardActionIconClasses = (
    tone: DashboardActionItem["tone"] = "primary",
): string => {
    const classes = {
        danger: "bg-error/10 text-error",
        warning: "bg-warning/15 text-warning",
        success: "bg-success/15 text-success",
        primary: "bg-primary/10 text-primary",
    };

    return classes[tone];
};

const dashboardActionMetaClasses = (
    _tone: DashboardActionItem["tone"] = "primary",
): string => "text-on-surface-variant";

const accountMetricClasses = (tone: "warning" | "success"): string => {
    const classes = {
        warning: "border-warning/35 bg-surface-container-lowest/80",
        success: "border-success/25 bg-surface-container-lowest/80",
    };

    return classes[tone];
};

const activityTone = (
    booking: BookingListItem,
): DashboardActivityItem["tone"] => {
    if (
        booking.requiresSupportReview ||
        booking.expertResponseState === "overdue" ||
        booking.paymentStatus === "expired"
    ) {
        return "danger";
    }

    if (
        booking.canContinuePayment ||
        booking.expertResponseState === "urgent_h1" ||
        booking.status === "pending_payment" ||
        booking.paymentStatus === "pending"
    ) {
        return "warning";
    }

    if (booking.paymentStatus === "paid" || booking.canJoinMeeting) {
        return "success";
    }

    return "primary";
};

const accountActivityDotClasses = (
    tone: DashboardActivityItem["tone"],
): string => {
    const classes = {
        danger: "bg-error",
        warning: "bg-warning",
        success: "bg-success",
        primary: "bg-primary",
    };

    return classes[tone];
};

const activityItems = computed<DashboardActivityItem[]>(() =>
    props.recentBookings.slice(0, 5).map((booking) => ({
        id: String(booking.id),
        title: booking.statusLabel ?? t("dashboard.bookingList.unknownStatus"),
        description: `${booking.code} • ${booking.expert.name ?? t("dashboard.bookingList.unknownExpert")}`,
        tone: activityTone(booking),
    })),
);

const appointmentChannelName = computed<string | null>(() => {
    if (!localUpcomingSession.value) {
        return null;
    }

    return `appointments.${localUpcomingSession.value.id}`;
});

const reloadDashboardSession = (): void => {
    router.reload({
        only: ["upcomingSession", "recentBookings"],
    });
};

const handleAppointmentPayload = (payload: {
    appointment?: DashboardUpcomingSession;
}): void => {
    if (!payload.appointment) {
        return;
    }

    if (localUpcomingSession.value?.id === payload.appointment.id) {
        localUpcomingSession.value = payload.appointment;
        return;
    }

    reloadDashboardSession();
};

let subscribedAppointmentChannel: string | null = null;

const subscribeAppointmentChannel = (channelName: string | null): void => {
    const echo = window.Echo;

    if (!echo) {
        return;
    }

    if (subscribedAppointmentChannel) {
        echo.leave(subscribedAppointmentChannel);
        subscribedAppointmentChannel = null;
    }

    if (!channelName) {
        return;
    }

    subscribedAppointmentChannel = channelName;
    echo.private(channelName)
        .listen(".appointment.updated", handleAppointmentPayload)
        .listen(".appointment.reminder.triggered", handleAppointmentPayload)
        .listen(".appointment.escalated", handleAppointmentPayload);
};

watch(
    () => props.upcomingSession,
    (session) => {
        localUpcomingSession.value = session;
    },
);

watch(appointmentChannelName, (channelName) => {
    subscribeAppointmentChannel(channelName);
});

onMounted(() => {
    const echo = window.Echo;

    if (!echo || !user.value) {
        return;
    }

    echo.private(`user.${user.value.id}`)
        .listen(".appointment.updated", handleAppointmentPayload)
        .listen(".appointment.reminder.triggered", handleAppointmentPayload)
        .listen(".appointment.escalated", handleAppointmentPayload);

    subscribeAppointmentChannel(appointmentChannelName.value);
});

onUnmounted(() => {
    const echo = window.Echo;

    if (!echo) {
        return;
    }

    if (user.value) {
        echo.leave(`user.${user.value.id}`);
    }

    if (subscribedAppointmentChannel) {
        echo.leave(subscribedAppointmentChannel);
    }
});
</script>

<template>
    <Head :title="t('dashboard.pageTitle')" />

    <DashboardShell
        v-if="user"
        brand-name="Konekto"
        :portal-label="t('dashboard.portalLabel')"
        :nav-groups="navGroups"
        :primary-action="primaryAction"
        :user="user"
        @logout="logout"
    >
        <div class="p-4 md:p-6 xl:p-8">
            <header
                class="flex flex-col gap-4 xl:flex-row xl:items-end xl:justify-between"
            >
                <div>
                    <p
                        class="text-xs font-medium uppercase tracking-wider text-on-surface-variant"
                    >
                        {{ t("dashboard.portalLabel") }}
                    </p>
                    <h1
                        class="mt-1 text-2xl font-semibold tracking-normal text-on-surface md:text-3xl"
                    >
                        {{
                            t("dashboard.hero.greeting", { name: greetingName })
                        }}
                    </h1>
                    <p
                        class="mt-2 max-w-2xl text-sm leading-6 text-on-surface-variant"
                    >
                        {{ t("dashboard.hero.snapshot") }}
                    </p>
                </div>
            </header>

            <section class="mt-6 grid gap-5 xl:grid-cols-12 xl:items-start">
                <div class="grid min-w-0 gap-5 xl:col-span-8">

                    <!-- upcoming bookings -->
                    <section
                        class="flex min-h-92 min-w-0 flex-col rounded-lg border border-outline-variant bg-surface-container-lowest p-5 shadow-modern-sm"
                    >
                        <div class="flex items-center justify-between gap-4">
                            <div>
                                <p
                                    class="text-xs font-semibold uppercase tracking-wider text-on-surface-variant"
                                >
                                    {{
                                        t("dashboard.sections.upcomingSession")
                                    }}
                                </p>
                                <h2
                                    class="mt-1 text-lg font-semibold text-on-surface"
                                >
                                    {{ t("dashboard.bento.upcoming.heading") }}
                                </h2>
                            </div>
                            <div
                                class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-primary/10 text-primary"
                            >
                                <Calendar
                                    class="h-4 w-4 shrink-0 text-primary"
                                />
                            </div>
                        </div>

                        <div class="mt-5 flex flex-1">
                            <DashboardUpcomingSessionCard
                                v-if="localUpcomingSession"
                                :session="localUpcomingSession"
                                class="w-full"
                                embedded
                                @refresh-session="reloadDashboardSession"
                            />
                            <div
                                v-else
                                class="flex min-h-72 w-full flex-col justify-center rounded-lg bg-surface-container-low p-5"
                            >
                                <div
                                    class="flex flex-1 flex-col items-center justify-center gap-5 text-center"
                                >
                                    <div class="min-w-0">
                                        <h3
                                            class="text-base font-semibold text-on-surface"
                                        >
                                            {{
                                                t(
                                                    "dashboard.empty.upcomingTitle",
                                                )
                                            }}
                                        </h3>
                                        <p
                                            class="mt-1 text-sm leading-6 text-on-surface-variant"
                                        >
                                            {{
                                                t(
                                                    "dashboard.empty.upcomingMessage",
                                                )
                                            }}
                                        </p>
                                    </div>
                                    <Link
                                        :href="route('experts.index')"
                                        class="mt-auto inline-flex min-h-10 items-center justify-center gap-2 rounded-lg bg-primary px-4 py-2 text-sm font-semibold text-on-primary shadow-modern-sm transition-colors hover:bg-tertiary"
                                    >
                                        {{
                                            t("dashboard.actions.expertSearch")
                                        }}
                                        <Search class="h-4 w-4" />
                                    </Link>
                                </div>
                            </div>
                        </div>
                    </section>

                    <!-- recent bookings -->
                    <section
                        id="my-bookings"
                        class="flex min-h-96 min-w-0 flex-col rounded-lg border border-outline-variant bg-surface-container-lowest p-5 shadow-modern-sm"
                    >
                        <div class="flex items-center justify-between gap-4">
                            <div>
                                <p
                                    class="text-xs font-semibold uppercase tracking-wider text-on-surface-variant"
                                >
                                    {{ t("dashboard.sections.recentBookings") }}
                                </p>
                                <h2
                                    class="mt-1 text-lg font-semibold text-on-surface"
                                >
                                    {{ t("dashboard.bento.bookings.heading") }}
                                </h2>
                            </div>
                            <Link
                                :href="route('user.appointments.index')"
                                class="inline-flex items-center gap-2 text-sm font-semibold text-primary hover:text-tertiary active:text-tertiary"
                            >
                                {{ t("dashboard.actions.viewAllBookings") }}
                            </Link>
                        </div>

                        <div class="mt-5 flex-1">
                            <DashboardBookingList
                                :bookings="props.recentBookings"
                                embedded
                            />
                        </div>
                    </section>
                </div>

                <aside class="grid gap-5 xl:col-span-4">
                    <section
                        class="flex min-h-76 flex-col rounded-lg border border-outline-variant bg-surface-container-lowest p-4 shadow-modern-sm"
                    >
                        <div class="flex items-center justify-between gap-3">
                            <div>
                                <p
                                    class="text-xs font-semibold uppercase tracking-wider text-on-surface-variant"
                                >
                                    {{
                                        t("dashboard.bento.actionCenter.title")
                                    }}
                                </p>
                                <h2
                                    class="mt-1 text-lg font-semibold tracking-normal text-on-surface"
                                >
                                    {{
                                        t(
                                            "dashboard.bento.actionCenter.heading",
                                        )
                                    }}
                                </h2>
                            </div>
                            <div
                                class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-primary/10 text-primary"
                            >
                                <Bell class="h-4 w-4" />
                            </div>
                        </div>

                        <div class="mt-4 flex flex-1 flex-col gap-2">
                            <template v-if="dashboardActions.length > 0">
                                <a
                                    v-for="item in externalDashboardActions"
                                    :key="item.id"
                                    :href="item.href"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    :class="[
                                        'flex min-h-16 items-center gap-3 rounded-lg border p-3 shadow-modern-sm transition-colors',
                                        dashboardActionClasses(item.tone),
                                    ]"
                                >
                                    <span
                                        :class="[
                                            'flex h-9 w-9 shrink-0 items-center justify-center rounded-lg',
                                            dashboardActionIconClasses(
                                                item.tone,
                                            ),
                                        ]"
                                    >
                                        <component
                                            :is="item.icon"
                                            class="h-4 w-4"
                                        />
                                    </span>
                                    <span class="min-w-0 flex-1">
                                        <span
                                            class="block truncate text-sm font-semibold"
                                            >{{ item.label }}</span
                                        >
                                        <span
                                            :class="[
                                                'mt-0.5 block truncate text-sm',
                                                dashboardActionMetaClasses(
                                                    item.tone,
                                                ),
                                            ]"
                                        >
                                            {{ item.description }}
                                        </span>
                                    </span>
                                    <ArrowRight
                                        :class="[
                                            'h-4 w-4 shrink-0',
                                            dashboardActionMetaClasses(
                                                item.tone,
                                            ),
                                        ]"
                                    />
                                </a>

                                <Link
                                    v-for="item in internalDashboardActions"
                                    :key="item.id"
                                    :href="item.href"
                                    :class="[
                                        'flex min-h-16 items-center gap-3 rounded-lg border p-3 shadow-modern-sm transition-colors',
                                        dashboardActionClasses(item.tone),
                                    ]"
                                >
                                    <span
                                        :class="[
                                            'flex h-9 w-9 shrink-0 items-center justify-center rounded-lg',
                                            dashboardActionIconClasses(
                                                item.tone,
                                            ),
                                        ]"
                                    >
                                        <component
                                            :is="item.icon"
                                            class="h-4 w-4"
                                        />
                                    </span>
                                    <span class="min-w-0 flex-1">
                                        <span
                                            class="block truncate text-sm font-semibold"
                                            >{{ item.label }}</span
                                        >
                                        <span
                                            :class="[
                                                'mt-0.5 block truncate text-sm',
                                                dashboardActionMetaClasses(
                                                    item.tone,
                                                ),
                                            ]"
                                        >
                                            {{ item.description }}
                                        </span>
                                    </span>
                                    <ArrowRight
                                        :class="[
                                            'h-4 w-4 shrink-0',
                                            dashboardActionMetaClasses(
                                                item.tone,
                                            ),
                                        ]"
                                    />
                                </Link>
                            </template>

                            <p
                                v-else
                                class="flex min-h-16 items-center rounded-lg bg-surface-container-low p-3 text-sm leading-6 text-on-surface-variant"
                            >
                                {{ t("dashboard.bento.actionCenter.empty") }}
                            </p>
                        </div>
                    </section>

                    <section
                        class="flex min-h-88 flex-col rounded-lg border border-outline-variant bg-surface-container-lowest p-4 shadow-modern-sm"
                    >
                        <div class="flex items-center justify-between gap-3">
                            <div>
                                <p
                                    class="text-xs font-semibold uppercase tracking-wider text-on-surface-variant"
                                >
                                    {{
                                        t("dashboard.bento.accountStatus.title")
                                    }}
                                </p>
                                <h2
                                    class="mt-1 text-lg font-semibold tracking-normal text-on-surface"
                                >
                                    {{
                                        t(
                                            "dashboard.bento.accountStatus.heading",
                                        )
                                    }}
                                </h2>
                            </div>
                            <div
                                class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-primary/10 text-primary"
                            >
                                <CreditCard
                                    class="h-4 w-4 shrink-0 text-primary"
                                />
                            </div>
                        </div>

                        <div class="mt-4 grid grid-cols-2 gap-3">
                            <div
                                :class="[
                                    'rounded-lg border p-3',
                                    accountMetricClasses('warning'),
                                ]"
                            >
                                <p
                                    class="text-2xl font-semibold text-on-surface"
                                >
                                    {{ pendingPaymentBookings.length }}
                                </p>
                                <p class="mt-1 text-sm text-on-surface-variant">
                                    {{
                                        t(
                                            "dashboard.bento.accountStatus.pending",
                                        )
                                    }}
                                </p>
                            </div>
                            <div
                                :class="[
                                    'rounded-lg border p-3',
                                    accountMetricClasses('success'),
                                ]"
                            >
                                <p
                                    class="text-2xl font-semibold text-on-surface"
                                >
                                    {{ paidBookings.length }}
                                </p>
                                <p class="mt-1 text-sm text-on-surface-variant">
                                    {{
                                        t("dashboard.bento.accountStatus.paid")
                                    }}
                                </p>
                            </div>
                        </div>

                        <div class="mt-4 border-t border-outline-variant pt-4">
                            <p
                                class="text-xs font-semibold uppercase tracking-wider text-on-surface-variant"
                            >
                                {{ t("dashboard.bento.accountStatus.updates") }}
                            </p>
                        </div>

                        <div class="mt-3 flex flex-1 flex-col gap-3">
                            <div
                                v-for="item in activityItems"
                                :key="item.id"
                                class="flex min-h-11 gap-3"
                            >
                                <span
                                    :class="[
                                        'mt-1 h-2 w-2 shrink-0 rounded-full',
                                        accountActivityDotClasses(item.tone),
                                    ]"
                                ></span>
                                <span class="min-w-0">
                                    <span
                                        class="block truncate text-sm font-semibold text-on-surface"
                                        >{{ item.title }}</span
                                    >
                                    <span
                                        class="mt-0.5 block truncate text-sm text-on-surface-variant"
                                        >{{ item.description }}</span
                                    >
                                </span>
                            </div>

                            <p
                                v-if="activityItems.length === 0"
                                class="flex min-h-16 items-center rounded-lg bg-surface-container-low p-3 text-sm leading-6 text-on-surface-variant"
                            >
                                {{
                                    t(
                                        "dashboard.bento.accountStatus.emptyUpdates",
                                    )
                                }}
                            </p>
                        </div>

                        <Link
                            :href="route('user.appointments.index')"
                            class="mt-4 inline-flex items-center gap-2 text-sm font-semibold text-primary hover:text-tertiary active:text-tertiary"
                        >
                            {{ t("dashboard.bento.accountStatus.action") }}
                        </Link>
                    </section>
                </aside>
            </section>
        </div>
    </DashboardShell>
</template>
