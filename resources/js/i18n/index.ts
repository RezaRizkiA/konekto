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
        upcomingMessage: "Pilih expert dan jadwalkan konsultasi baru saat Anda siap.",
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
        reviewOptions: "Lihat opsi",
        reviewMessage: "Jadwal sudah lewat tanpa konfirmasi expert. Pilih opsi support, reschedule, atau refund.",
        openDetails: "Buka detail booking {code}",
        booking: "Booking",
        schedule: "Jadwal",
        status: "Status",
        action: "Aksi",
      },
      upcoming: {
        status: {
          overdue: "Perlu ditinjau",
          urgentH1: "Menunggu konfirmasi",
          warningH24: "Menunggu konfirmasi",
          pendingExpert: "Menunggu konfirmasi",
          countdown: "Sesi segera dimulai",
          ready: "Siap bergabung",
          confirmed: "Terkonfirmasi",
          fallback: "Sesi Mendatang",
        },
        helper: {
          overdue: "Sesi ini melewati waktu mulai tanpa konfirmasi expert. Hubungi support agar tim kami membantu penanganan jadwal, refund, atau reschedule.",
          urgentH1: "Sesi sudah dekat dan konfirmasi expert belum masuk. Anda dapat membuka detail atau mengirim pesan singkat.",
          warningH24: "Pembayaran berhasil. Kami sedang menunggu expert mengonfirmasi jadwal Anda.",
          pendingExpert: "Pembayaran berhasil. Kami akan memberi tahu Anda saat expert mengonfirmasi sesi ini.",
          countdown: "Sesi akan segera dimulai. Siapkan catatan dan dokumen pendukung jika diperlukan.",
          confirmed: "Jadwal konsultasi sudah terkonfirmasi. Link meeting tersedia menjelang waktu sesi.",
          ready: "Sesi sudah masuk waktu join. Anda dapat bergabung dari tombol di bawah.",
          fallback: "Detail sesi tersedia di halaman booking.",
        },
        countdownLabel: "Countdown",
        countdownText: "Sesi akan dimulai sebentar lagi",
        joinAvailableFallback: "Bisa join H-5 menit",
        joinAvailableAt: "Bisa join {time} WIB",
        joinMeeting: "Join Meeting",
        viewBooking: "Lihat Booking",
        chatExpert: "Chat Expert",
        contactSupport: "Hubungi support",
        supportLoading: "Membuka support",
        supportError: "Gagal membuka support case. Silakan coba lagi.",
        supportDescription: "User meminta bantuan dari dashboard karena sesi melewati waktu mulai tanpa konfirmasi expert.",
        bookingCode: "{code}",
      },
      bento: {
        upcoming: {
          heading: "Agenda terdekat",
        },
        bookings: {
          heading: "Riwayat terbaru",
        },
        actionCenter: {
          title: "Perlu Tindakan",
          heading: "Prioritas Anda",
          empty: "Tidak ada tindakan yang perlu diselesaikan saat ini.",
        },
        actions: {
          joinSession: "Join sesi",
          messageExpert: "Chat expert",
          contactSupport: "Hubungi support",
          requestReschedule: "Ajukan reschedule",
          requestRefund: "Ajukan refund",
          reviewBooking: "Tinjau booking",
          continuePayment: "Lanjut bayar",
        },
        accountStatus: {
          title: "Status Akun",
          heading: "Pembayaran & update",
          pending: "Perlu dibayar",
          paid: "Sudah dibayar",
          updates: "Update terbaru",
          emptyUpdates: "Belum ada update booking terbaru.",
          action: "Lihat booking",
        },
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
        upcomingMessage: "Choose an expert and schedule a new consultation when you are ready.",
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
        reviewOptions: "View options",
        reviewMessage: "The schedule has passed without expert confirmation. Choose support, reschedule, or refund.",
        openDetails: "Open booking details {code}",
        booking: "Booking",
        schedule: "Schedule",
        status: "Status",
        action: "Action",
      },
      upcoming: {
        status: {
          overdue: "Needs review",
          urgentH1: "Waiting for confirmation",
          warningH24: "Waiting for confirmation",
          pendingExpert: "Waiting for confirmation",
          countdown: "Session starts soon",
          ready: "Ready to join",
          confirmed: "Confirmed",
          fallback: "Upcoming Session",
        },
        helper: {
          overdue: "This session passed its start time without expert confirmation. Contact support so our team can help with scheduling, refunds, or rescheduling.",
          urgentH1: "The session is close and expert confirmation is still pending. You can open the details or send a short message.",
          warningH24: "Payment succeeded. We are waiting for the expert to confirm your schedule.",
          pendingExpert: "Payment succeeded. We will notify you when the expert confirms this session.",
          countdown: "Your session will start soon. Prepare your notes and supporting documents if needed.",
          confirmed: "Your consultation schedule is confirmed. The meeting link will be available near the session time.",
          ready: "This session is now in the join window. You can enter from the button below.",
          fallback: "Session details are available on the booking page.",
        },
        countdownLabel: "Countdown",
        countdownText: "Your session will start soon",
        joinAvailableFallback: "Join opens H-5 minutes",
        joinAvailableAt: "Join opens at {time} WIB",
        joinMeeting: "Join Meeting",
        viewBooking: "View Booking",
        chatExpert: "Chat Expert",
        contactSupport: "Contact support",
        supportLoading: "Opening support",
        supportError: "Could not open a support case. Please try again.",
        supportDescription: "User requested help from the dashboard because the session passed its start time without expert confirmation.",
        bookingCode: "{code}",
      },
      bento: {
        upcoming: {
          heading: "Nearest agenda",
        },
        bookings: {
          heading: "Recent history",
        },
        actionCenter: {
          title: "Action Needed",
          heading: "Your priorities",
          empty: "There are no actions to complete right now.",
        },
        actions: {
          joinSession: "Join session",
          messageExpert: "Chat expert",
          contactSupport: "Contact support",
          requestReschedule: "Request reschedule",
          requestRefund: "Request refund",
          reviewBooking: "Review booking",
          continuePayment: "Continue payment",
        },
        accountStatus: {
          title: "Account Status",
          heading: "Payments & updates",
          pending: "Needs payment",
          paid: "Paid",
          updates: "Recent updates",
          emptyUpdates: "There are no recent booking updates yet.",
          action: "View bookings",
        },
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
