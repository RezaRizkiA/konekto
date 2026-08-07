# Konteks Proyek: Narapatih — Platform Konsultasi Profesional Holistik

> File ini adalah ringkasan keputusan produk dari PRD (`PRD.md`), ditulis khusus untuk dibaca AI coding agent (Claude Code) di setiap sesi kerja. Jika ada perubahan keputusan produk, update file ini juga — jangan biarkan file ini basi sementara PRD berubah.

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

### 1. Transaksional unified untuk semua kategori (model Halodoc) — BUKAN jalur ganda
Semua 6 kategori pakai **satu model flow**: pilih kategori → isi filter kebutuhan → lihat daftar konsultan relevan → booking langsung. **Tidak ada** tombol/pilihan eksplisit "ngobrol dulu vs langsung transaksional" — ini keputusan final, revisi dari draft PRD sebelumnya.

Kompensasi untuk kategori sensitif (bukan jalur terpisah, tapi **kedalaman filter berbeda**):

| Kategori | Jenis filter |
|---|---|
| Psikologi | Keluhan/gejala (kolom semi-terbuka singkat) + preferensi (gender psikolog, riwayat konsultasi) |
| Hipnoterapi | Tujuan + penjelasan inline soal proses (kurangi keraguan skeptis) |
| Business/Career Coaching | Level & tujuan (belum tahu arah / berpengalaman / taktis) — pilihan tunggal terstruktur |
| Financial | Kondisi & urgensi (baru mulai / optimasi / mendesak) — opsi "mendesak" memicu penanda prioritas, BUKAN flow terpisah |
| Pajak | Filter teknis murni (jenis usaha, omzet, NPWP) |
| Health/Nutrition | Tujuan (berat badan / kondisi medis / preventif) |

**Kolom semi-terbuka** (misal "ceritakan singkat keluhan kamu") tetap bagian dari form filter transaksional — BUKAN chat/percakapan bebas dengan admin. Hasilnya otomatis dipakai untuk matching & tersalur ke konsultan sebelum sesi.

Peran admin sebagai "matcher manual" tergantikan sebagian oleh filter ini — admin hanya menangani eskalasi kasus ambigu, bukan matching rutin.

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

- Jangan bangun jalur ganda "ngobrol dulu vs transaksional" — ini keputusan lama yang sudah di-override. Model final: transaksional unified dengan filter berbeda kedalaman per kategori.
- Jangan buat filter kategori sensitif jadi dropdown spesialisasi kosong tanpa kolom keluhan/gejala — klien butuh merasa "didengar" meski prosesnya transaksional (lihat catatan microcopy di 6.5).
- Jangan jadikan FAQ/artikel edukasi statis sebagai prioritas tinggi untuk kategori hipnoterapi — klien terbukti jarang membaca, lebih suka bertanya langsung.
- Jangan asumsikan semua data sensitif butuh perlakuan privasi yang sama — psikologi butuh privasi sosial, pajak butuh keamanan dokumen, ini beda solusi teknis.
- Jangan retrofit fitur privasi/keamanan di akhir — bangun dari awal arsitektur (autentikasi, enkripsi, akses kontrol).
- Jangan build fitur B2B/organisasi di Fase 1 — di luar scope saat ini.

## Urutan Pengerjaan yang Disarankan

1. Fondasi: struktur proyek, skema data inti (user, konsultan, kategori, booking, sesi, komisi), autentikasi dasar
2. Filter kebutuhan per kategori (struktur pilihan + kolom semi-terbuka untuk kategori sensitif) — flow-nya sama untuk semua kategori, yang beda cuma isi/kedalaman filter
3. Booking & payment dengan split komisi otomatis
4. Fitur privasi (3 jenis di atas) — built-in sejak awal, bukan modul terpisah belakangan
5. Dashboard admin: verifikasi konsultan + tools pendukungnya
6. Dashboard konsultan: sesi, data intake klien, rincian komisi
7. Fitur pendukung per sub-persona (tracking makanan, progress report, konten self-serve, dst.) — prioritas setelah alur inti jalan

## Referensi

Dokumen sumber lengkap: `PRD.md` (v2.0) — baca bagian 6 dan 10 untuk detail lengkap temuan riset & rasional di balik tiap keputusan di atas. Bagian 13 berisi open question yang belum final (besaran komisi, SOP verifikasi detail) — cek status terbaru sebelum implementasi fitur terkait.