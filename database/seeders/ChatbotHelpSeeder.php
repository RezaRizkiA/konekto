<?php

namespace Database\Seeders;

use App\Models\ChatbotHelpCategory;
use App\Models\ChatbotHelpQuestion;
use Illuminate\Database\Seeder;

class ChatbotHelpSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $categories = [
            [
                'name' => 'Pemesanan Konsultasi',
                'slug' => 'pemesanan-konsultasi',
                'description' => 'Panduan memilih expert, paket, dan membuat booking.',
                'sort_order' => 10,
                'questions' => [
                    [
                        'question' => 'Bagaimana cara memilih konsultan?',
                        'answer' => 'Buka daftar expert, bandingkan bidang keahlian, rating, pengalaman, dan paket konsultasi yang tersedia. Pilih expert yang paling sesuai dengan kebutuhan konsultasi Anda.',
                        'steps' => [
                            'Buka halaman daftar expert.',
                            'Gunakan kategori atau pencarian untuk mempersempit pilihan.',
                            'Buka profil expert untuk melihat detail layanan dan ulasan.',
                        ],
                        'cta_label' => 'Lihat expert',
                        'cta_route_name' => 'experts.index',
                        'sort_order' => 10,
                    ],
                    [
                        'question' => 'Bagaimana cara memesan konsultasi?',
                        'answer' => 'Pemesanan dimulai dari profil expert. Pilih paket konsultasi, pilih jadwal yang tersedia, lengkapi detail kebutuhan, lalu lanjutkan ke pembayaran Midtrans Snap.',
                        'steps' => [
                            'Pilih expert dari halaman daftar expert.',
                            'Pilih paket dan jadwal konsultasi.',
                            'Isi ringkasan kebutuhan konsultasi.',
                            'Lanjutkan ke pembayaran.',
                        ],
                        'cta_label' => 'Mulai dari daftar expert',
                        'cta_route_name' => 'experts.index',
                        'sort_order' => 20,
                    ],
                    [
                        'question' => 'Bagaimana cara memilih paket konsultasi?',
                        'answer' => 'Paket konsultasi ditampilkan di profil expert. Pilih paket berdasarkan durasi, ruang lingkup bantuan, dan harga yang sesuai dengan kebutuhan Anda.',
                        'steps' => [
                            'Buka profil expert.',
                            'Baca deskripsi dan fitur setiap paket.',
                            'Pilih paket sebelum memilih jadwal.',
                        ],
                        'cta_label' => 'Cari expert',
                        'cta_route_name' => 'experts.index',
                        'sort_order' => 30,
                    ],
                ],
            ],
            [
                'name' => 'Jadwal Konsultasi',
                'slug' => 'jadwal-konsultasi',
                'description' => 'Panduan melihat jadwal dan status pemesanan.',
                'sort_order' => 20,
                'questions' => [
                    [
                        'question' => 'Bagaimana cara melihat jadwal konsultan?',
                        'answer' => 'Jadwal tersedia dapat dilihat di halaman profil expert saat Anda memilih paket konsultasi. Slot yang dapat dipilih adalah slot yang masih tersedia.',
                        'steps' => [
                            'Buka profil expert.',
                            'Pilih paket konsultasi.',
                            'Lihat daftar slot jadwal yang tersedia.',
                        ],
                        'cta_label' => 'Lihat expert',
                        'cta_route_name' => 'experts.index',
                        'sort_order' => 10,
                    ],
                    [
                        'question' => 'Bagaimana cara melihat status pemesanan?',
                        'answer' => 'Status pemesanan dapat dilihat dari halaman booking. Status yang mungkin muncul antara lain pending_payment, pending_expert, confirmed, in_progress, completed, cancelled, rejected, dan expired.',
                        'steps' => [
                            'Buka halaman booking.',
                            'Cari booking yang ingin dicek.',
                            'Lihat badge status pada daftar atau detail booking.',
                        ],
                        'cta_label' => 'Lihat booking',
                        'cta_route_name' => 'user.appointments.index',
                        'sort_order' => 20,
                    ],
                    [
                        'question' => 'Bagaimana cara membatalkan pemesanan?',
                        'answer' => 'Pembatalan hanya tersedia pada kondisi booking tertentu. Jika tombol batal tersedia di halaman booking, ikuti konfirmasi yang ditampilkan. Untuk kasus refund atau dispute, hubungi support/admin.',
                        'steps' => [
                            'Buka halaman booking.',
                            'Pilih booking terkait.',
                            'Gunakan aksi batal jika tersedia.',
                            'Hubungi support/admin untuk kasus refund atau dispute.',
                        ],
                        'cta_label' => 'Lihat booking',
                        'cta_route_name' => 'user.appointments.index',
                        'sort_order' => 30,
                    ],
                ],
            ],
            [
                'name' => 'Pembayaran',
                'slug' => 'pembayaran',
                'description' => 'Panduan pembayaran Midtrans Snap dan kendala umum.',
                'sort_order' => 30,
                'questions' => [
                    [
                        'question' => 'Bagaimana cara melakukan pembayaran?',
                        'answer' => 'Setelah booking dibuat, sistem akan mengarahkan Anda ke pembayaran Midtrans Snap. Pilih metode pembayaran yang tersedia, selesaikan instruksi dari Midtrans, lalu kembali ke aplikasi.',
                        'steps' => [
                            'Selesaikan form pemesanan.',
                            'Klik lanjutkan pembayaran.',
                            'Pilih metode pembayaran di Midtrans Snap.',
                            'Ikuti instruksi pembayaran sampai selesai.',
                        ],
                        'cta_label' => 'Lihat booking',
                        'cta_route_name' => 'user.appointments.index',
                        'sort_order' => 10,
                    ],
                    [
                        'question' => 'Apa yang harus dilakukan jika pembayaran belum berhasil?',
                        'answer' => 'Cek kembali halaman booking dan status pembayaran. Jika pembayaran sudah terdebet tetapi status belum berubah, atau muncul kendala pembayaran serius, hubungi support/admin agar dapat diperiksa.',
                        'steps' => [
                            'Tunggu beberapa saat lalu refresh halaman booking.',
                            'Pastikan instruksi pembayaran dari Midtrans sudah selesai.',
                            'Hubungi support/admin jika dana terdebet, pembayaran gagal berulang, refund, atau dispute.',
                        ],
                        'cta_label' => 'Lihat booking',
                        'cta_route_name' => 'user.appointments.index',
                        'sort_order' => 20,
                    ],
                ],
            ],
            [
                'name' => 'Dokumen Pendukung',
                'slug' => 'dokumen-pendukung',
                'description' => 'Panduan menyiapkan dan mengunggah dokumen konsultasi.',
                'sort_order' => 40,
                'questions' => [
                    [
                        'question' => 'Bagaimana cara mengunggah dokumen pendukung?',
                        'answer' => 'Dokumen pendukung dapat diunggah dari detail booking jika fitur persiapan sesi tersedia untuk booking tersebut.',
                        'steps' => [
                            'Buka halaman booking.',
                            'Pilih booking terkait.',
                            'Cari bagian persiapan atau dokumen pendukung.',
                            'Unggah file sesuai petunjuk yang ditampilkan.',
                        ],
                        'cta_label' => 'Lihat booking',
                        'cta_route_name' => 'user.appointments.index',
                        'sort_order' => 10,
                    ],
                ],
            ],
            [
                'name' => 'Sesi Konsultasi',
                'slug' => 'sesi-konsultasi',
                'description' => 'Panduan akses link dan mengikuti sesi konsultasi.',
                'sort_order' => 50,
                'questions' => [
                    [
                        'question' => 'Di mana saya bisa melihat link konsultasi?',
                        'answer' => 'Link konsultasi dapat dilihat dari detail booking setelah booking dikonfirmasi dan link tersedia. Jika link belum muncul mendekati jadwal sesi, hubungi support/admin.',
                        'steps' => [
                            'Buka halaman booking.',
                            'Pilih booking yang sudah confirmed.',
                            'Cek bagian informasi sesi atau meeting link.',
                        ],
                        'cta_label' => 'Lihat booking',
                        'cta_route_name' => 'user.appointments.index',
                        'sort_order' => 10,
                    ],
                ],
            ],
            [
                'name' => 'Riwayat dan Ulasan',
                'slug' => 'riwayat-dan-ulasan',
                'description' => 'Panduan riwayat booking dan ulasan setelah sesi selesai.',
                'sort_order' => 60,
                'questions' => [
                    [
                        'question' => 'Bagaimana cara memberi ulasan setelah konsultasi selesai?',
                        'answer' => 'Ulasan dapat diberikan dari detail booking setelah sesi berstatus completed dan aksi ulasan tersedia.',
                        'steps' => [
                            'Buka halaman booking.',
                            'Pilih booking yang sudah completed.',
                            'Gunakan aksi beri ulasan jika tersedia.',
                        ],
                        'cta_label' => 'Lihat booking',
                        'cta_route_name' => 'user.appointments.index',
                        'sort_order' => 10,
                    ],
                ],
            ],
            [
                'name' => 'Bantuan Akun',
                'slug' => 'bantuan-akun',
                'description' => 'Panduan dasar profil dan akun pengguna.',
                'sort_order' => 70,
                'questions' => [
                    [
                        'question' => 'Bagaimana cara mengubah profil akun?',
                        'answer' => 'Anda dapat memperbarui informasi profil dari halaman profil akun. Pastikan data kontak yang digunakan masih aktif.',
                        'steps' => [
                            'Buka halaman profil.',
                            'Perbarui informasi yang diperlukan.',
                            'Simpan perubahan.',
                        ],
                        'cta_label' => 'Buka profil',
                        'cta_route_name' => 'profile.edit',
                        'sort_order' => 10,
                    ],
                ],
            ],
            [
                'name' => 'Kendala Umum',
                'slug' => 'kendala-umum',
                'description' => 'Panduan awal untuk kendala yang perlu bantuan manusia.',
                'sort_order' => 80,
                'questions' => [
                    [
                        'question' => 'Kapan saya perlu menghubungi support/admin?',
                        'answer' => 'Hubungi support/admin untuk refund, dispute, dana terdebet tetapi status belum berubah, kendala pembayaran serius, atau masalah sesi yang tidak bisa diselesaikan dari halaman booking.',
                        'steps' => [
                            'Catat kode booking dan kronologi singkat.',
                            'Siapkan bukti pembayaran atau screenshot jika ada.',
                            'Hubungi support/admin melalui kanal yang tersedia di aplikasi.',
                        ],
                        'sort_order' => 10,
                    ],
                ],
            ],
        ];

        foreach ($categories as $categoryData) {
            $questions = $categoryData['questions'];
            unset($categoryData['questions']);

            $category = ChatbotHelpCategory::query()->updateOrCreate(
                ['slug' => $categoryData['slug']],
                $categoryData + ['is_active' => true],
            );

            foreach ($questions as $questionData) {
                ChatbotHelpQuestion::query()->updateOrCreate(
                    [
                        'chatbot_help_category_id' => $category->id,
                        'question' => $questionData['question'],
                    ],
                    $questionData + [
                        'chatbot_help_category_id' => $category->id,
                        'steps' => $questionData['steps'] ?? [],
                        'cta_label' => $questionData['cta_label'] ?? null,
                        'cta_route_name' => $questionData['cta_route_name'] ?? null,
                        'cta_route_params' => null,
                        'is_active' => true,
                    ],
                );
            }
        }
    }
}
