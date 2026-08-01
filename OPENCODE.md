# Konteks Proyek: Narapatih — Platform Konsultasi Profesional Holistik

> File ini adalah ringkasan keputusan produk dari PRD (`PRD.md`), ditulis khusus untuk dibaca AI coding agent di setiap sesi kerja. Jika ada perubahan keputusan produk, update file ini juga — jangan biarkan file ini basi sementara PRD berubah.

## Ringkasan Produk

Platform web yang menghubungkan **individu** (bukan organisasi/B2B — B2B di luar scope saat ini) dengan konsultan profesional bersertifikat di 6 kategori, semuanya tayang **bersamaan sejak Fase 1**:

1. Psychological Counseling
2. Hypnotherapy
3. Business/Career Coaching
4. Financial Consulting
5. Tax Consulting
6. Health/Nutrition

Model bisnis: **komisi per sesi** ke platform (bukan langganan konsultan, bukan iklan). Sesi berdurasi 60–90 menit, tersedia sebagai sesi tunggal atau paket program berkelanjutan.

## Prinsip Desain Inti — WAJIB Diikuti

### 1. Spektrum urgensi, bukan kategori kaku
Jangan hardcode "kategori psikologi = flow tenang, kategori pajak = flow transaksional" sebagai aturan mati. Setiap kategori punya **default flow**, tapi pengguna **selalu harus bisa berpindah jalur secara manual**:

| Kategori | Default | Catatan |
|---|---|---|
| Psikologi | Didengarkan dulu | Konsisten di semua sub-persona |
| Hipnoterapi | Didengarkan dulu + sesi konsultasi awal wajib sebelum sesi hipnosis | Konsisten |
| Business/Career Coaching | Campuran — klien pilih di awal | Tidak ada default tunggal |
| Financial | Transaksional | Sub-persona krisis WAJIB bisa pindah ke "didengarkan dulu" + respons cepat |
| Pajak | Transaksional | Relatif konsisten |
| Health/Nutrition | Campuran | Kondisi medis spesifik → didengarkan dulu; preventif → self-serve, boleh skip sesi 1-on-1 |

Implementasi Fase 1: deteksi urgensi **manual**, cukup pertanyaan pembuka eksplisit ("Kamu mau cerita dulu, atau sudah tahu butuh apa?") — JANGAN bangun NLP/AI detection otomatis dulu, belum tervalidasi.

### 2. Tiga jenis privasi berbeda — jangan disamakan
- **Privasi sosial** (psikologi, hipnoterapi, financial krisis): nama tampilan generik di notifikasi, opsi sembunyikan riwayat sesi. **Wajib MVP**, bukan nice-to-have.
- **Keamanan dokumen** (pajak, financial, nutrition kondisi medis): enkripsi dokumen/data sensitif, kontrol akses ketat.
- **Kerahasiaan bisnis** (business coaching, sub-persona founder): dukungan NDA informal sebelum share data strategis.

### 3. Kontinuitas data intake → konsultan (kritikal untuk retensi)
Data dari form intake/assessment awal **harus otomatis terbaca oleh konsultan sebelum sesi**, bukan sekadar tersimpan di sistem. Penyebab churn utama (temuan riset) adalah klien harus "menjelaskan diri berulang kali". Kedalaman form intake **adaptif per sub-persona** — minimal untuk kasus mendesak/krisis, lebih detail untuk klien yang sudah stabil.

### 4. CTA paket vs sesi tunggal — bergantung sub-persona, bukan hanya kategori
Contoh: dalam kategori financial saja, klien baru & krisis lebih suka sesi tunggal dulu, sementara klien yang sudah stabil investasi lebih terbuka ke retainer. Jangan pasang satu default paket/single untuk seluruh kategori.

### 5. Verifikasi konsultan — manual oleh admin, butuh tooling pendukung
Bukan diverifikasi otomatis oleh sistem. Bangun tools untuk admin: checklist verifikasi per kategori (dokumen beda per bidang — misal STR/SIP psikolog, Brevet pajak), status tracking (pending/approved/rejected), reminder re-verifikasi berkala.

## Yang TIDAK Boleh Dilakukan

- Jangan bangun satu flow booking generik untuk semua kategori — sudah terbukti gagal secara operasional (staff CS harus "menambal" manual).
- Jangan jadikan FAQ/artikel edukasi statis sebagai prioritas tinggi untuk kategori hipnoterapi — klien terbukti jarang membaca, lebih suka bertanya langsung.
- Jangan asumsikan semua data sensitif butuh perlakuan privasi yang sama — psikologi butuh privasi sosial, pajak butuh keamanan dokumen, ini beda solusi teknis.
- Jangan retrofit fitur privasi/keamanan di akhir — bangun dari awal arsitektur (autentikasi, enkripsi, akses kontrol).
- Jangan build fitur B2B/organisasi di Fase 1 — di luar scope saat ini.

## Urutan Pengerjaan yang Disarankan

1. Fondasi: struktur proyek, skema data inti (user, konsultan, kategori, booking, sesi, komisi), autentikasi dasar
2. Flow discovery + titik cabang jalur (didengarkan dulu / transaksional) — berlaku generik lintas kategori, bukan di-hardcode per kategori
3. Booking & payment dengan split komisi otomatis
4. Fitur privasi (3 jenis di atas) — built-in sejak awal, bukan modul terpisah belakangan
5. Dashboard admin: verifikasi konsultan + tools pendukungnya
6. Dashboard konsultan: sesi, data intake klien, rincian komisi
7. Fitur pendukung per sub-persona (tracking makanan, progress report, konten self-serve, dst.) — prioritas setelah alur inti jalan

## Referensi

Dokumen sumber lengkap: `PRD.md` (v2.0) — baca bagian 6 dan 10 untuk detail lengkap temuan riset & rasional di balik tiap keputusan di atas. Bagian 13 berisi open question yang belum final (besaran komisi, SOP verifikasi detail) — cek status terbaru sebelum implementasi fitur terkait.