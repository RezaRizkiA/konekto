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
          overdue: "Sesi ini melewati waktu mulai tanpa konfirmasi expert. Buka detail booking untuk melihat opsi bantuan.",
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
        bookingCode: "{code}",
        paymentStatus: "Pembayaran: {status}",
        paymentSuccessful: "Pembayaran berhasil",
        expertNotified: "Expert dinotifikasi",
        supportStandby: "Support standby",
        urgentNotice: "Booking ini perlu perhatian cepat. Buka detail booking untuk chat, support, dan opsi penanganan.",
      },
      metrics: {
        emptyValue: "Tidak ada",
        nextSession: {
          label: "Sesi berikutnya",
          empty: "Belum ada jadwal",
        },
        activeBookings: {
          label: "Booking aktif",
          helper: "Dalam proses",
        },
        pendingPayment: {
          label: "Perlu dibayar",
          helper: "Menunggu pembayaran",
        },
        actionItems: {
          label: "Tindakan",
          helper: "Prioritas saat ini",
        },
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
          continuePayment: "Lanjut bayar",
        },
        prep: {
          title: "Persiapan",
          heading: "Siapkan sesi",
          items: {
            brief: "Tinjau kembali tujuan konsultasi dan konteks utama.",
            notes: "Siapkan catatan, pertanyaan, atau dokumen pendukung.",
            connection: "Pastikan koneksi dan perangkat siap sebelum sesi dimulai.",
          },
          action: "Buka detail sesi",
        },
        payments: {
          title: "Pembayaran",
          heading: "Status pembayaran",
          pending: "Perlu dibayar",
          paid: "Sudah dibayar",
          action: "Lihat pembayaran",
        },
        updates: {
          title: "Update",
          heading: "Aktivitas terbaru",
          empty: "Belum ada update booking terbaru.",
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
          overdue: "This session passed its start time without expert confirmation. Open the booking details to review support options.",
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
        bookingCode: "{code}",
        paymentStatus: "Payment: {status}",
        paymentSuccessful: "Payment succeeded",
        expertNotified: "Expert notified",
        supportStandby: "Support standby",
        urgentNotice: "This booking needs quick attention. Open booking details for chat, support, and handling options.",
      },
      metrics: {
        emptyValue: "None",
        nextSession: {
          label: "Next session",
          empty: "No schedule yet",
        },
        activeBookings: {
          label: "Active bookings",
          helper: "In progress",
        },
        pendingPayment: {
          label: "Needs payment",
          helper: "Waiting for payment",
        },
        actionItems: {
          label: "Actions",
          helper: "Current priorities",
        },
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
          continuePayment: "Continue payment",
        },
        prep: {
          title: "Preparation",
          heading: "Prepare session",
          items: {
            brief: "Review your consultation goal and key context.",
            notes: "Prepare notes, questions, or supporting documents.",
            connection: "Check your connection and device before the session starts.",
          },
          action: "Open session details",
        },
        payments: {
          title: "Payments",
          heading: "Payment status",
          pending: "Needs payment",
          paid: "Paid",
          action: "View payments",
        },
        updates: {
          title: "Updates",
          heading: "Recent activity",
          empty: "There are no recent booking updates yet.",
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
