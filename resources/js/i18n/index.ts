import type { PageProps } from "@/types";
import { createI18n } from "vue-i18n";

type SupportedLocale = "id" | "en";

const messages = {
  id: {
    dashboard: {
      pageTitle: "Dashboard User",
      portalLabel: "Portal Klien",
      nav: {
        overview: "Ringkasan",
        myBookings: "Booking Saya",
        profile: "Profil",
        settings: "Pengaturan",
      },
      actions: {
        newConsultation: "Konsultasi Baru",
        expertSearch: "Cari Expert",
        viewAllBookings: "Lihat Semua Booking",
      },
      hero: {
        userFallback: "User",
        greeting: "Selamat datang kembali, {name}",
        snapshot: "Berikut ringkasan sesi konsultasi dan booking Anda.",
      },
      sections: {
        upcomingSession: "Sesi Mendatang",
        recentBookings: "Booking Terbaru",
        recentActivities: "Aktivitas Terbaru",
      },
      empty: {
        upcomingTitle: "Belum ada sesi mendatang",
        upcomingMessage: "Mulai perjalanan konsultasi Anda dengan memilih expert yang sesuai.",
        recentBookings: "Belum ada booking terbaru.",
      },
      sidebar: {
        helpCenter: "Pusat Bantuan",
        logout: "Keluar",
      },
      topbar: {
        openNavigation: "Buka navigasi dashboard",
        messages: "Pesan",
      },
      bookingList: {
        unknownExpert: "Expert Konekto",
        unknownStatus: "Status tidak diketahui",
        continuePayment: "Lanjut Bayar",
        joinMeeting: "Join Meeting",
        openDetails: "Buka detail booking {code}",
        booking: "Booking",
        schedule: "Jadwal",
        status: "Status",
        action: "Aksi",
      },
      upcoming: {
        status: {
          overdue: "Butuh eskalasi support",
          urgentH1: "Konfirmasi expert belum masuk",
          warningH24: "Menunggu konfirmasi expert",
          pendingExpert: "Menunggu Konfirmasi Expert",
          countdown: "Sesi segera dimulai",
          fallback: "Sesi Mendatang",
        },
        helper: {
          overdue: "Waktu sesi sudah tiba tanpa konfirmasi expert. Hubungi support agar jadwal, refund, atau reschedule bisa segera ditangani.",
          urgentH1: "Expert belum mengonfirmasi sampai H-1 jam. Chat expert atau hubungi support untuk eskalasi.",
          warningH24: "Pembayaran berhasil. Kami sedang menunggu expert mengonfirmasi sebelum sesi dimulai.",
          pendingExpert: "Pembayaran berhasil. Expert akan menerima notifikasi dan perlu mengonfirmasi booking Anda.",
          countdown: "Siapkan brief dan dokumen pendukung. Tombol join aktif saat sesi masuk window H-5 menit.",
          confirmed: "Jadwal konsultasi sudah terkonfirmasi. Detail booking menyimpan persiapan dan link meeting.",
        },
        countdownLabel: "Countdown",
        countdownText: "Sesi akan dimulai sebentar lagi",
        joinAvailableFallback: "Bisa join H-5 menit",
        joinAvailableAt: "Bisa join {time} WIB",
        joinMeeting: "Join Meeting",
        viewBooking: "Lihat Booking",
        chatExpert: "Chat Expert",
        paymentSuccessful: "Pembayaran berhasil",
        expertNotified: "Expert dinotifikasi",
        supportStandby: "Support standby",
        urgentNotice: "Booking ini perlu perhatian cepat. Buka detail booking untuk chat, support, dan opsi penanganan.",
      },
      support: {
        title: "Butuh Bantuan?",
        message: "Hubungi tim support kami jika Anda mengalami kendala pada sesi konsultasi Anda.",
      },
    },
  },
  en: {
    dashboard: {
      pageTitle: "User Dashboard",
      portalLabel: "Client Portal",
      nav: {
        overview: "Overview",
        myBookings: "My Bookings",
        profile: "Profile",
        settings: "Settings",
      },
      actions: {
        newConsultation: "New Consultation",
        expertSearch: "Expert Search",
        viewAllBookings: "View All Bookings",
      },
      hero: {
        userFallback: "User",
        greeting: "Welcome back, {name}",
        snapshot: "Here is a snapshot of your consulting sessions and bookings.",
      },
      sections: {
        upcomingSession: "Upcoming Session",
        recentBookings: "Recent Bookings",
        recentActivities: "Recent Activities",
      },
      empty: {
        upcomingTitle: "There are no upcoming sessions yet",
        upcomingMessage: "Start your consulting journey by booking your first session with the right expert.",
        recentBookings: "No recent bookings yet.",
      },
      sidebar: {
        helpCenter: "Help Center",
        logout: "Logout",
      },
      topbar: {
        openNavigation: "Open dashboard navigation",
        messages: "Messages",
      },
      bookingList: {
        unknownExpert: "Konekto Expert",
        unknownStatus: "Unknown status",
        continuePayment: "Continue Payment",
        joinMeeting: "Join Meeting",
        openDetails: "Open booking details {code}",
        booking: "Booking",
        schedule: "Schedule",
        status: "Status",
        action: "Action",
      },
      upcoming: {
        status: {
          overdue: "Support escalation needed",
          urgentH1: "Expert confirmation is still pending",
          warningH24: "Waiting for expert confirmation",
          pendingExpert: "Waiting for Expert Confirmation",
          countdown: "Session starts soon",
          fallback: "Upcoming Session",
        },
        helper: {
          overdue: "The session time has arrived without expert confirmation. Contact support so scheduling, refunds, or rescheduling can be handled quickly.",
          urgentH1: "The expert has not confirmed by H-1 hour. Chat with the expert or contact support for escalation.",
          warningH24: "Payment succeeded. We are waiting for the expert to confirm before the session starts.",
          pendingExpert: "Payment succeeded. The expert has been notified and needs to confirm your booking.",
          countdown: "Prepare your brief and supporting documents. The join button becomes active in the H-5 minute window.",
          confirmed: "Your consultation schedule is confirmed. Booking details contain preparation notes and the meeting link.",
        },
        countdownLabel: "Countdown",
        countdownText: "Your session will start soon",
        joinAvailableFallback: "Join opens H-5 minutes",
        joinAvailableAt: "Join opens at {time} WIB",
        joinMeeting: "Join Meeting",
        viewBooking: "View Booking",
        chatExpert: "Chat Expert",
        paymentSuccessful: "Payment succeeded",
        expertNotified: "Expert notified",
        supportStandby: "Support standby",
        urgentNotice: "This booking needs quick attention. Open booking details for chat, support, and handling options.",
      },
      support: {
        title: "Need Help?",
        message: "Contact our support team if you run into any issues with your consultation session.",
      },
    },
  },
} as const;

export const isSupportedLocale = (locale: unknown): locale is SupportedLocale => (
  locale === "id" || locale === "en"
);

export const resolveLocale = (locale: unknown): SupportedLocale => (
  isSupportedLocale(locale) ? locale : "id"
);

export const createAppI18n = (pageProps: PageProps) => createI18n({
  legacy: false,
  locale: resolveLocale(pageProps.auth.user?.locale),
  fallbackLocale: "en",
  messages,
});
