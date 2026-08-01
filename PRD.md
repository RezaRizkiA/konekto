# Product Requirements Document (PRD)
## Platform Layanan Konsultasi Profesional Holistik

**Versi:** 2.0
**Tanggal:** 1 Agustus 2026
**Status:** Draft tervalidasi sebagian — keputusan target pengguna, cakupan kategori, model bisnis, dan tanggung jawab verifikasi sudah disetujui. Beberapa item masih terbuka (lihat bagian 13).

---

## 1. Latar Belakang & Ringkasan

Produk ini adalah platform konsultasi digital yang menghubungkan individu maupun organisasi dengan konsultan profesional bersertifikat di berbagai bidang: psikologi, hipnoterapi, karier/bisnis, keuangan, pajak, dan kesehatan/nutrisi.

Alih-alih menjadi platform tunggal berbasis satu jenis layanan, produk ini diposisikan sebagai **"one-stop wellness & growth consultation platform"** — tempat orang bisa menyelesaikan masalah lintas aspek kehidupan (mental, karier, finansial, kesehatan) melalui satu pintu masuk yang sama.

---

## 2. Tujuan Produk (Objective)

| Tujuan | Deskripsi |
|---|---|
| Holistik | Menyediakan layanan konsultasi yang mendukung kesejahteraan mental, profesional, dan finansial secara terintegrasi |
| Akses ahli | Mempertemukan pengguna dengan konsultan bersertifikat sesuai kebutuhan spesifik mereka |
| Personalisasi | Sesi bersifat personal & confidential, disesuaikan dengan kondisi masing-masing pengguna |
| Fleksibilitas | Mendukung sesi tunggal (one-off) maupun program berkelanjutan (ongoing) |

---

## 3. Target Pengguna

**Keputusan produk:** Fase awal fokus penuh ke **segmen individu (B2C)**. Segmen organisasi/B2B (employee wellness program, corporate coaching, dsb.) sengaja **tidak digarap dulu** — dijadikan fase lanjutan setelah model B2C tervalidasi, karena B2B biasanya butuh proses sales-led/kustom yang berbeda dari flow self-serve (lihat bagian 11, Out of Scope).

### 3.1 Segmen Individu (B2C) — fokus utama

- Profesional yang mengalami stres kerja, burnout, atau kebutuhan psikologis lain
- Individu yang butuh bantuan terkait kebiasaan/fobia (hipnoterapi)
- Individu yang butuh panduan karier/transisi kerja atau growth bisnis pribadi
- Individu yang butuh perencanaan keuangan atau konsultasi pajak pribadi/UKM kecil
- Individu yang ingin memperbaiki pola hidup/nutrisi

> **Catatan penting:** Karena layanan mencakup 6 bidang yang sangat berbeda (dari psikologi klinis sampai pajak), sangat mungkin **persona dan journey tiap kategori berbeda signifikan** bahkan di dalam segmen individu ini — sudah terkonfirmasi sebagian lewat temuan di bagian 10 (psikologi vs pajak).

### 3.2 Segmen Organisasi (B2B) — fase lanjutan, di luar cakupan awal

Dicatat sebagai arah masa depan, bukan bagian dari scope pengembangan saat ini:
- Perusahaan yang ingin menyediakan employee wellness program
- Startup/UKM yang butuh business coaching untuk founder/leadership team
- Perusahaan yang butuh dukungan konsultasi pajak/finansial korporat

---

## 4. Lingkup Layanan (Service Catalog)

| No | Layanan | Sifat | Contoh Use Case |
|---|---|---|---|
| 1 | Psychological Counseling | Sensitif, butuh privasi tinggi | Kecemasan, depresi ringan, masalah relasi |
| 2 | Hypnotherapy | Sensitif, butuh edukasi awal (masih awam) | Berhenti merokok, fobia, insomnia |
| 3 | Business/Career Coaching | **Campuran** — dari butuh didengar (bingung arah) sampai transaksional (career switcher, founder) | Transisi karier, kepemimpinan, growth bisnis |
| 4 | Financial Consulting | Transaksional secara umum, **dengan sub-persona krisis yang butuh didengar dulu** | Perencanaan investasi, budgeting |
| 5 | Tax Consulting | Teknis, regulasi, transaksional | Pelaporan pajak pribadi/bisnis |
| 6 | Health/Nutrition | **Campuran** — dari personal/berkelanjutan (kondisi medis, penurunan berat badan) sampai self-serve (preventif) | Program diet, manajemen berat badan |

> Kolom "Sifat" direvisi dari versi awal untuk mencerminkan temuan riset di bagian 10 — sifat layanan tidak seragam di dalam satu kategori (lihat 10.7 & 10.8 untuk detail per sub-persona).

**Format sesi:**
- Durasi: 60–90 menit per sesi
- Model: Single session ATAU Program berkelanjutan (paket multi-sesi)
- Semua sesi bersifat **personal & confidential**, dipandu konsultan bersertifikat

---

## 4.1 Model Bisnis

**Keputusan produk:** Platform menggunakan model **komisi per sesi** — bukan biaya langganan tetap dari konsultan, bukan pula model iklan.

Implikasi ke desain & operasional:
- Sistem pembayaran harus bisa **split otomatis** antara pendapatan konsultan dan komisi platform di setiap transaksi sesi (bukan direkap manual per periode)
- Struktur komisi kemungkinan perlu **fleksibel per kategori/konsultan** (misalnya komisi psikolog senior vs junior bisa berbeda) — ini perlu diputuskan lebih lanjut oleh tim bisnis
- Dashboard konsultan (lihat 7.2) perlu menampilkan rincian komisi secara transparan per sesi, untuk menghindari perselisihan soal payout
- Karena pendapatan platform terikat langsung ke volume sesi, **retensi & konversi booking jadi metrik yang sangat langsung berkorelasi ke revenue** — memperkuat pentingnya temuan di bagian 10.6 (kontinuitas data intake ke konsultan) karena churn di titik itu langsung berdampak ke pendapatan

**Belum diputuskan (perlu ditindaklanjuti bersama tim bisnis):**
- Berapa persentase komisi per kategori/sesi tunggal vs paket
- Apakah ada perbedaan skema komisi untuk sesi tunggal vs program berkelanjutan
- Kebijakan refund/reschedule dan dampaknya ke perhitungan komisi

## 5. Masalah yang Ingin Diselesaikan (Problem Statement)

1. Orang sering tidak tahu ke mana harus mencari bantuan profesional yang tepat & terpercaya untuk masalah non-teknis (psikologis, karier, finansial)
2. Proses mencari konsultan tepercaya (verifikasi sertifikasi, kredibilitas) memakan waktu dan berisiko salah pilih
3. Kebutuhan konsultasi sering lintas kategori (contoh: masalah finansial yang berdampak ke stres mental) tapi platform yang ada biasanya silo per kategori
4. Kekhawatiran privasi/kerahasiaan menjadi barrier utama, khususnya untuk kategori sensitif (psikologi, hipnoterapi)

---

## 6. User Journey Utama (Revisi — Berbasis Temuan Riset)

> Direvisi dari versi hipotesis awal. Kerangka lama membagi flow secara kaku per kategori ("psikologi = flow A", "pajak = flow B"). Temuan di bagian 10 (khususnya 10.8) menunjukkan pembeda yang lebih akurat adalah **level urgensi/kebutuhan didengar**, yang muncul di dalam tiap kategori — bukan hanya di antaranya. Journey di bawah ini dirancang mengikuti prinsip itu: **default per kategori, tapi selalu ada jalur pindah manual**.

### 6.1 Prinsip Desain

1. Setiap kategori punya **default flow** berdasarkan pola paling umum yang ditemukan di riset (lihat tabel 6.2).
2. Titik masuk (chat pertama/pesan awal) dipakai sebagai **sinyal awal urgensi** — cara klien membuka percakapan (cerita panjang vs pertanyaan teknis langsung) menjadi indikator, bukan penentu mutlak.
3. Klien **selalu bisa berpindah jalur secara manual** — baik dari flow "didengarkan dulu" ke transaksional (klien yang sebenarnya sudah tahu kebutuhannya), maupun sebaliknya (klien di kategori "teknis" yang ternyata butuh didengar dulu, misal sub-persona krisis finansial).
4. Fase 1 (MVP): deteksi urgensi masih **manual/berbasis pilihan eksplisit pengguna**, bukan otomatis dari NLP/AI — ini konsisten dengan catatan bagian 10.8 bahwa deteksi otomatis butuh eksperimen lanjutan, belum siap untuk MVP.

### 6.2 Default Flow per Kategori (Titik Awal, Bukan Jalur Kaku)

| Kategori | Default awal | Sub-persona yang butuh jalur berbeda dari default |
|---|---|---|
| Psikologi | Didengarkan dulu | — (relatif konsisten butuh didengar) |
| Hipnoterapi | Didengarkan dulu + sesi konsultasi awal wajib sebelum sesi hipnosis | — (konsisten di 3 sub-persona) |
| Business/Career Coaching | **Campuran** — tidak ada default tunggal, klien memilih di awal | Founder/berpengalaman → transaksional (portofolio, custom pricing); career switcher → transaksional (paket harga tetap); bingung arah → didengarkan dulu |
| Financial | Transaksional dengan opsi pindah | Krisis finansial → wajib jalur "didengarkan dulu" + respons cepat, meski kategori defaultnya transaksional |
| Pajak | Transaksional | — (relatif konsisten transaksional) |
| Health/Nutrition | **Campuran** | Kondisi medis spesifik → didengarkan dulu + butuh koordinasi dokter; preventif/gaya hidup → self-serve (konten mandiri), bisa skip sesi 1-on-1 sepenuhnya |

### 6.3 Alur Umum (Berlaku untuk Semua Kategori, dengan Titik Cabang)

1. **Entry point** — pengguna memilih kategori layanan, ATAU masuk lewat cerita masalah bebas (chat/form terbuka) yang kemudian diarahkan ke kategori
2. **Penentuan jalur** — sistem menampilkan default berdasarkan kategori (tabel 6.2), dengan opsi eksplisit dan mudah terlihat: *"Saya ingin ngobrol dulu"* vs *"Saya sudah tahu kebutuhan saya, langsung ke pilihan layanan"*
3a. **Jalur "didengarkan dulu"**:
   - Form/chat penggalian kebutuhan (semi-terbuka, bukan pilihan ganda kaku — lihat 10.2)
   - Sistem/admin mengarahkan ke konsultan yang cocok berdasarkan hasil penggalian
   - Untuk hipnoterapi: **sesi konsultasi awal wajib** sebelum booking sesi inti
3b. **Jalur transaksional**:
   - Filter kebutuhan teknis (jenis usaha, kondisi spesifik, dsb.)
   - Langsung ke pilihan konsultan/paket
4. **Profil Konsultan** — kredensial, sertifikasi, pengalaman; untuk business coaching B2 tambahkan portofolio/track record
5. **Booking** — pilih jadwal, durasi, format (single/paket) — **default paket vs single mengikuti sub-persona**, bukan hanya kategori (lihat ringkasan implikasi 10, poin 5)
6. **Kontrol privasi & rekaman** — pengguna memilih preferensi rekaman sesi (terutama krusial untuk hipnoterapi & kategori sensitif lain), serta opsi privasi sosial (nama generik di notifikasi) jika relevan
7. **Pra-sesi** — form intake, dengan kedalaman berbeda sesuai sub-persona (misal financial krisis butuh form minimal + respons cepat, financial stabil bisa isi form lebih detail)
8. **Sesi** — via video call terintegrasi atau tautan eksternal
9. **Pasca-sesi** — evaluasi/progress singkat (penting untuk hipnoterapi tujuan spesifik & nutrition), opsi booking ulang/lanjut program, data tersalur otomatis ke sesi berikutnya (lihat 10.6)

### 6.4 Catatan Implementasi Fase 1

Karena deteksi urgensi otomatis belum realistis untuk MVP, cukup dengan:
- Menyediakan pertanyaan pembuka sederhana di awal setiap kategori: *"Kamu mau cerita dulu, atau sudah tahu butuh apa?"*
- Memastikan opsi ini **tidak tersembunyi** — mengingat temuan bahwa klien jarang membaca FAQ/konten tertulis dan lebih memilih bertanya langsung (10.7, hipnoterapi)
- Untuk sub-persona berisiko tinggi terlewat (krisis finansial, kondisi medis spesifik) — pertimbangkan penanda visual/CTA berbeda di kategori tersebut agar jalur "didengarkan dulu" terlihat jelas meski defaultnya transaksional

---

## 7. Kebutuhan Fungsional (Functional Requirements)

### 7.1 Untuk Pengguna (Klien)
- [ ] Registrasi & login (email, Google/social login)
- [ ] Pencarian & filter konsultan (kategori, spesialisasi, harga, jadwal, rating)
- [ ] Halaman profil konsultan (kredensial, sertifikasi, bio, ulasan; untuk business coaching tambahkan portofolio/track record — lihat 10.7)
- [ ] **Pilihan jalur eksplisit di setiap kategori**: "ngobrol dulu" vs "langsung ke pilihan layanan", dengan default per kategori (lihat 6.2) tapi selalu bisa dipindah manual oleh klien
- [ ] Form/chat penggalian kebutuhan dengan **input semi-terbuka** (bukan pilihan ganda kaku) untuk jalur "didengarkan dulu"
- [ ] Form filter kebutuhan teknis terstruktur untuk jalur transaksional (jenis usaha, kondisi medis, dsb.)
- [ ] Sistem booking & kalender (pilih tanggal/jam, durasi 60–90 menit)
- [ ] Pembayaran (single session & paket program) — **CTA default single/paket disesuaikan per sub-persona**, bukan hanya kategori (lihat 10.3, 10.7)
- [ ] Form intake pra-konsultasi dengan **kedalaman adaptif** — form minimal untuk sub-persona krisis/mendesak (respons cepat), form lebih detail untuk sub-persona yang sudah stabil/berpengalaman
- [ ] **Data intake tersalur otomatis ke konsultan sebelum sesi** — bukan sekadar tersimpan di sistem, harus benar-benar terbaca konsultan (lihat 10.6, prasyarat retensi)
- [ ] **Kontrol preferensi rekaman sesi** — pilihan eksplisit klien untuk mengizinkan atau menolak rekaman/catatan sesi (krusial untuk hipnoterapi, lihat 10.7)
- [ ] **Fitur privasi sosial**: nama tampilan generik di notifikasi, opsi sembunyikan riwayat sesi (wajib MVP untuk psikologi/hipnoterapi/financial krisis — lihat 10.4)
- [ ] **Opsi NDA informal/kerahasiaan bisnis** sebelum sesi untuk business coaching, khususnya sub-persona founder/berpengalaman (lihat 10.7)
- [ ] Video call terintegrasi atau redirect ke platform video call
- [ ] Riwayat sesi & dokumen/catatan (dengan kontrol privasi ketat)
- [ ] Reminder otomatis (email/notifikasi sebelum sesi)
- [ ] Opsi reschedule/cancel dengan kebijakan yang jelas
- [ ] **Progress report singkat pasca-sesi** dari konsultan (relevan untuk hipnoterapi tujuan spesifik & nutrition — lebih disukai klien dibanding self-report journal, lihat 10.7)
- [ ] **Konten mandiri/self-serve** (meal plan template, kelas online) sebagai alternatif sesi 1-on-1 penuh untuk sub-persona preventif (nutrition, business coaching pemula)
- [ ] **Fitur tracking harian & reminder** (misal tracking makanan) untuk kategori nutrition

### 7.2 Untuk Konsultan
- [ ] Profil & manajemen kredensial (upload sertifikasi untuk verifikasi)
- [ ] Manajemen jadwal & ketersediaan
- [ ] Dashboard sesi (klien, catatan sesi, riwayat) — **menampilkan data intake klien yang sudah tersalur otomatis** sebelum sesi dimulai
- [ ] Dashboard komisi/payout — rincian transparan per sesi (lihat 4.1)
- [ ] Opsi menandai preferensi rekaman sesi sesuai pilihan klien

### 7.3 Untuk Admin/Platform
- [ ] **Verifikasi & approval konsultan baru**, dengan tools pendukung: checklist verifikasi per kategori (dokumen berbeda per bidang — misal STR/SIP untuk psikolog, sertifikasi Brevet untuk konsultan pajak), status tracking (pending/approved/rejected), dan reminder re-verifikasi berkala (lihat catatan di bagian 13)
- [ ] Manajemen kategori layanan & harga, termasuk struktur komisi per kategori/konsultan (lihat 4.1)
- [ ] Monitoring transaksi & payout konsultan
- [ ] Manajemen konten (artikel edukasi, FAQ per kategori) — **prioritas rendah untuk hipnoterapi**, karena klien terbukti jarang membaca FAQ dan lebih memilih bertanya langsung (lihat 10.7)
- [ ] Sistem pelaporan & analitik (booking, retensi, kategori terpopuler, revenue per komisi)
- [ ] Panel eskalasi manual untuk kasus assessment ambigu (terutama kategori sensitif, lihat 10.2)

---

## 8. Kebutuhan Non-Fungsional

| Aspek | Kebutuhan |
|---|---|
| **Privasi Sosial** | Nama tampilan generik di notifikasi, opsi sembunyikan riwayat sesi dari device bersama — untuk psikologi, hipnoterapi, financial (sub-persona krisis) |
| **Keamanan Dokumen** | Enkripsi dokumen finansial/pajak (NPWP, laporan keuangan) dan data medis (nutrition kondisi spesifik); kontrol akses ketat berbasis peran |
| **Kerahasiaan Bisnis** | Dukungan NDA informal untuk data strategis bisnis (business coaching, sub-persona founder/berpengalaman) |
| **Kepatuhan Regulasi** | Kepatuhan terhadap regulasi perlindungan data pribadi (UU PDP) untuk seluruh kategori |
| **Kerahasiaan Sesi** | Identitas & isi sesi tidak dapat diakses pihak lain di luar klien & konsultan yang bersangkutan |
| **Reliabilitas** | Video call/sistem booking harus stabil (uptime tinggi), mengingat sesi bersifat time-sensitive — kritikal untuk sub-persona krisis yang butuh respons cepat |
| **Skalabilitas** | Sistem harus mendukung penambahan kategori layanan baru maupun sub-persona/jalur baru di masa depan |
| **Aksesibilitas** | UI/UX harus ramah untuk berbagai usia & tingkat literasi digital, mengingat variasi target pengguna |

---

## 9. Metrik Keberhasilan (Success Metrics)

- **Aktivasi:** % pengunjung yang berhasil melakukan booking sesi pertama
- **Konversi per kategori:** Rasio booking per jenis layanan (menunjukkan kategori mana yang paling diminati)
- **Retensi:** % klien yang melanjutkan ke sesi kedua / program berkelanjutan
- **Kepuasan:** Rating rata-rata pasca sesi, NPS
- **Waktu ke booking:** Rata-rata waktu dari landing hingga booking selesai — pantau terpisah untuk jalur "didengarkan dulu" vs "transaksional", karena keduanya punya ekspektasi durasi berbeda
- **Tingkat verifikasi konsultan:** % konsultan yang lolos proses verifikasi kredensial, serta waktu rata-rata proses verifikasi (SLA admin)
- **Revenue per komisi:** Total komisi terkumpul per kategori/periode — metrik ini langsung berkorelasi ke retensi (lihat 4.1), jadi penting dipantau bersamaan dengan metrik retensi
- **Tingkat perpindahan jalur manual:** % klien yang mengganti default jalur kategori (misal financial krisis memilih "ngobrol dulu") — indikator seberapa akurat default per kategori mencerminkan kebutuhan riil, berguna untuk evaluasi Fase 3 (assessment adaptif)

---

## 10. Temuan Riset — Tervalidasi dari Wawancara Internal (Staff Admin)

> **Sumber:** Wawancara dengan staff admin Narapatih yang selama ini menangani proses booking manual (WhatsApp, telepon, Google Form/spreadsheet). Karena admin ini secara efektif sudah menjalankan "versi manual" dari sistem yang akan dibangun, temuan berikut punya bobot validasi tinggi — bukan lagi hipotesis, tapi pola nyata yang perlu direfleksikan langsung ke desain produk.

### 10.1 Cara klien mencari — psikologi vs pajak sangat berbeda

| | Psikologi | Pajak |
|---|---|---|
| Cara buka percakapan | Cerita masalah dulu ("susah tidur beberapa minggu ini") | Langsung kebutuhan teknis ("mau lapor SPT tahunan") |
| Tahu kebutuhan spesifik? | Umumnya **tidak** — perlu digali | Umumnya **sudah tahu** — butuh eksekutor, bukan penggalian |
| Implikasi produk | Perlu **flow percakapan/penggalian kebutuhan** sebelum diarahkan ke konsultan | Bisa **langsung ke pilihan layanan/paket** tanpa basa-basi |

**Konklusi:** Hipotesis awal soal "pola pencarian beda per kategori" **terkonfirmasi**. Satu flow generik untuk searching/discovery akan gagal memenuhi salah satu sisi.

### 10.2 Matching/assessment — krusial untuk psikologi, tidak untuk pajak

- Untuk psikologi, admin selama ini berperan sebagai **"matcher" manual**: menggali keluhan utama, preferensi (misal gender psikolog), riwayat konsultasi sebelumnya, lalu mencocokkan secara manual ke psikolog yang dianggap cocok. Ini pekerjaan bernilai tinggi bagi klien, sehingga **assessment otomatis punya justifikasi kuat untuk psikologi**.
- **Risiko yang diangkat admin sendiri:** assessment berbasis pilihan ganda yang terlalu kaku berisiko kalah akurat dibanding manusia yang bisa menangkap nuansa dari chat bebas. → Desain assessment perlu mengakomodasi **input semi-terbuka** (bukan cuma multiple choice), atau di fase awal tetap ada jalur eskalasi ke manusia untuk kasus ambigu.
- Untuk pajak, "matching" bukan soal kecocokan personal, melainkan **filter kebutuhan teknis** (jenis usaha, omzet, status NPWP). Ini cukup dengan form terstruktur — tidak perlu pendekatan "lembut".

**Implikasi desain:** Assessment/matching engine sebaiknya **spesifik per kategori**, bukan satu formulir generik untuk semua layanan.

### 10.3 Paket vs sesi tunggal — pola trigger-nya berbeda

- **Psikologi:** klien baru hampir selalu mau coba **1 sesi dulu**, bahkan sering bertanya soal opsi ganti psikolog sebelum booking (indikasi kekhawatiran soal "chemistry"/kecocokan). Paket baru diambil oleh klien lama yang **sudah kenal & cocok dengan psikolognya**.
- **Pajak:** klien cenderung lebih terbuka ambil **paket dari awal**, khususnya menjelang periode musiman (deadline SPT) — motivasinya "beres sekali jalan", bukan mencoba dulu.

**Implikasi desain:** Jangan pasang paket sebagai default/CTA utama untuk psikologi di kunjungan pertama. Untuk pajak, paket bisa ditawarkan lebih awal dan lebih agresif, terutama menjelang musim pelaporan pajak.

### 10.4 Privasi — jenis kekhawatirannya beda, solusinya pun harus beda

| | Psikologi | Pajak |
|---|---|---|
| Jenis kekhawatiran | **Sosial** — takut ketahuan orang di sekitar (HP dipakai bersama pasangan/ortu) | **Keamanan data** — takut dokumen finansial (NPWP, laporan keuangan) bocor/disalahgunakan |
| Contoh nyata di lapangan | Minta nama layanan tidak disebut di WA, reschedule mendadak karena "ada orang di rumah", minta riwayat chat dihapus | Kekhawatiran soal penyimpanan & akses dokumen sensitif |
| Kebutuhan fitur | Nama tampilan generik di notifikasi, opsi "sembunyikan riwayat" | Enkripsi dokumen, kontrol akses yang ketat |

**Catatan penting:** Admin secara eksplisit menyebut fitur privasi sosial (nama generik di notifikasi, sembunyikan riwayat) **bukan nice-to-have, tapi krusial** — sudah ada kasus nyata klien nyaris batal booking karena takut ketahuan. Ini sebaiknya masuk MVP untuk kategori psikologi/hipnoterapi, bukan fase belakangan.

### 10.5 Flow booking — harus terasa berbeda, meski dalam satu aplikasi

- Psikologi: proses idealnya terasa **"didengarkan" dulu** sebelum sampai ke pembayaran — pelan, banyak bertanya, baru mengarahkan.
- Pajak: proses **transaksional** — klien kasih requirement, dapat quote, deal, lanjut. Klien pajak justru menyukai kecepatan.
- Admin secara eksplisit khawatir: kalau dipaksa satu flow generik, staff CS akan tetap harus "menambal" secara manual seperti sekarang — artinya digitalisasi gagal mengurangi beban operasional.
- **Bisa digabung dalam satu aplikasi**, tapi harus terasa seperti **ruang yang berbeda secara visual/nuansa** — area psikologi terasa tenang, area pajak/legal terasa profesional-transaksional. Kalau disamaratakan, klien psikologi berisiko merasa "kok kayak beli jasa aja" — yang bertentangan dengan kebutuhan emosional mereka.

### 10.6 Temuan tambahan (di luar 5 pertanyaan awal) — soal informasi yang hilang antar tahap

Insight paling kritikal dari admin: penyebab utama klien churn (tidak lanjut sesi berikutnya atau uninstall) bukan soal fitur, tapi soal **harus menjelaskan diri berkali-kali** — misal isi form panjang di awal, tapi informasi itu tidak sampai ke konsultan, sehingga klien harus mengulang cerita dari nol saat sesi.

**Ini requirement baru yang perlu ditambahkan ke bagian 7 (Kebutuhan Fungsional):**
> Data dari form intake/assessment awal **harus otomatis tersalur ke konsultan** sebelum sesi dimulai — bukan sekadar tersimpan di sistem klien, tapi benar-benar terbaca oleh konsultan yang menangani. Ini prasyarat retensi, bukan fitur tambahan.

---

### Ringkasan implikasi ke desain produk

1. **Sumbu desain utama adalah spektrum urgensi/emosi, bukan sekadar kategori layanan** (lihat 10.8) — "didengarkan dulu" vs "transaksional" muncul di dalam tiap kategori, bukan hanya di antaranya. Kategori tetap dipakai sebagai default awal, tapi harus selalu ada opsi bagi klien untuk berpindah jalur secara manual.
2. **Assessment engine perlu adaptif terhadap level urgensi**, tidak cukup bercabang kaku per kategori — dan khusus kategori sensitif, perlu ruang input semi-terbuka + opsi eskalasi ke manusia untuk kasus ambigu.
3. **Fitur privasi ternyata punya lebih dari 2 jenis** — privasi sosial (psikologi/financial krisis: takut ketahuan orang dekat), keamanan dokumen (pajak/financial: takut data bocor), **dan privasi kerahasiaan bisnis** (business coaching B2/founder: butuh NDA informal) — ketiganya butuh solusi teknis berbeda, bukan satu fitur privasi generik.
4. **Kontrol atas rekaman/catatan sesi harus jadi pilihan eksplisit pengguna**, karena preferensinya terbukti terbelah bahkan di dalam kategori yang sama (hipnoterapi).
5. **CTA paket vs sesi tunggal tidak bisa ditentukan hanya dari kategori** — harus mempertimbangkan sub-persona (contoh: dalam financial, klien baru vs krisis vs sudah stabil punya preferensi berbeda meski satu kategori).
6. **Fitur pendukung non-konsultasi** juga penting untuk sebagian sub-persona — misalnya tracking makanan harian & reminder WA (nutrition), progress report verbal tiap sesi (hipnoterapi tujuan spesifik), dan konten mandiri/self-serve untuk klien preventif (nutrition, mungkin juga business coaching pemula) yang belum butuh sesi 1-on-1 penuh.
7. **Kontinuitas data intake → konsultan** tetap jadi requirement kritikal (lihat 10.6), makin penting karena sekarang terbukti data intake per sub-persona bisa sangat berbeda kedalamannya (misal financial krisis vs financial stabil).

### 10.7 Temuan Persona — 4 Kategori Tambahan (Hipnoterapi, Business/Career Coaching, Financial, Health/Nutrition)

> Sumber: wawancara lanjutan dengan admin yang sama. Ditemukan **3 sub-persona per kategori**, total 12 persona baru. Alih-alih membedah semua di sini, bagian ini fokus ke pola yang berdampak langsung ke desain produk. Detail penuh tiap persona bisa dijadikan lampiran terpisah bila dibutuhkan tim desain.

**Hipnoterapi** — konsisten dengan hipotesis awal (mirip psikologi, sensitif):
- Klien cenderung **cerita keraguan secara terbuka duluan** (bukan menyembunyikannya), sehingga produk perlu ruang untuk skeptisisme, bukan cuma testimoni.
- Kekhawatiran dominan soal **kontrol** ("bisa dikendalikan nggak", "bisa keceplosan cerita rahasia nggak") — ini kekhawatiran spesifik hipnoterapi yang tidak identik dengan psikologi umum.
- **Sesi konsultasi awal (bukan langsung hipnosis)** terbukti jadi penentu utama klien lanjut atau tidak — pola ini konsisten di ketiga sub-persona hipnoterapi.
- Preferensi rekaman sesi **terbelah** antar sub-persona (sebagian minta bisa direkam untuk pegangan, sebagian minta dijamin tidak ada jejak) — artinya kontrol atas rekaman sesi harus jadi **pilihan eksplisit pengguna**, bukan kebijakan satu arah dari platform.
- FAQ/konten edukasi tertulis **jarang dibuka duluan** — klien lebih memilih bertanya langsung. Ini sinyal bahwa investasi ke artikel FAQ statis mungkin kurang efektif dibanding chat/live-Q&A untuk kategori ini.

**Business/Career Coaching** — ternyata **tidak seragam**, terbelah jelas berdasarkan level pengalaman & urgensi:
- Klien baru/bingung arah (mirip pola B): mau **coba 1 sesi dulu**, assessment/tes minat responnya campur (sebagian suka, sebagian mau ngobrol dulu).
- Klien berpengalaman/founder: masuk lewat **rekomendasi personal**, mementingkan **track record/portofolio** dibanding chemistry, terbuka konsultasi ke **banyak coach berbeda** (beda dari psikologi yang cenderung 1 terapis konsisten), dan butuh **NDA informal** untuk data bisnis sensitif — sebuah kebutuhan privasi yang berbeda jenis dari privasi sosial (psikologi) maupun keamanan dokumen (pajak/financial).
- Career switcher/fresh grad: kebutuhan **taktis & sekali selesai** (review CV, mock interview), sangat sensitif harga, dan lebih suka **paket harga tetap** dibanding harga custom.
- → **Implikasi:** kategori ini butuh 3 varian flow/pricing berbeda dalam satu kategori, bukan satu flow seragam.

**Financial** — pola mirip pajak dari sisi struktur data, tapi berbeda dari sisi urgensi emosional:
- Klien baru mengatur keuangan lebih suka coba 1 sesi dulu (mirip psikologi), dengan form data pemasukan/pengeluaran **sederhana** di awal (bukan spreadsheet rumit) agar sesi tidak buang waktu di dasar-dasar.
- Klien yang sudah investasi lebih mementingkan **kesesuaian keahlian konsultan dengan produk spesifik** yang mereka pegang, dan cenderung membuka data portofolio detail **secara bertahap** seiring kepercayaan terbentuk — bukan langsung di form intake awal.
- **Klien dalam krisis finansial** adalah sub-persona paling kritikal: butuh respons cepat ("bisa hari ini juga"), tapi tetap butuh didengar dulu sebelum diarahkan ke solusi teknis, privasi jadi kekhawatiran besar (takut ketahuan pasangan/keluarga), dan mereka sensitif terhadap biaya (mencari opsi gratis/murah dulu).

**Health/Nutrition** — rentang dari personal-mendalam sampai self-serve:
- Klien penurunan/kenaikan berat badan condong ke **paket program** dengan follow-up, dan cukup terpengaruh oleh histori keberhasilan klien lain.
- Klien dengan kondisi medis spesifik butuh **koordinasi dengan dokter yang menangani**, sangat berhati-hati soal data medis (di mana disimpan, siapa yang akses), dan punya kebutuhan yang **belum terjawab oleh model konsultasi online** — yaitu soal kapan kondisi butuh pemeriksaan fisik langsung. Ini gap yang perlu direspons eksplisit oleh produk (misalnya disclaimer atau alur rujuk ke pemeriksaan fisik).
- Klien gaya hidup preventif justru **paling terbuka ke konten mandiri** (meal plan template, kelas online) dibanding sesi 1-on-1 penuh, dan paling sensitif harga karena sifatnya "nice to have".

### 10.8 Temuan Meta — Insight Lintas Kategori yang Paling Penting

Catatan tambahan dari admin (di luar pertanyaan yang diajukan) mengungkap pola yang **lebih mendasar dari sekadar perbedaan antar kategori**:

> Makin darurat/emosional kondisi klien (krisis finansial, kondisi medis spesifik, kerentanan pribadi di hipnoterapi), makin mereka butuh **didengar dulu** sebelum masuk proses teknis. Sebaliknya, makin terencana/preventif (founder berpengalaman, sudah stabil investasi, gaya hidup sehat), makin mereka langsung **to-the-point transaksional**.

**Ini mengubah kerangka desain produk secara mendasar.** Asumsi awal PRD (bagian 6 & 10.1) membingkai perbedaan flow sebagai **perbedaan antar-kategori** (psikologi vs pajak). Temuan ini menunjukkan sumbu yang lebih akurat adalah **spektrum urgensi/emosi**, yang muncul **di dalam setiap kategori**, bukan hanya di antara kategori:

- Contoh: psikologi (kategori "sensitif") ternyata tidak seragam sensitif — dan financial (kategori "teknis") justru punya sub-persona (krisis finansial) yang butuh pendekatan sama seperti psikologi.
- Business coaching, yang tadinya diasumsikan "mirip pajak" (transaksional), justru terbukti punya rentang dari butuh didengar (klien bingung arah) sampai transaksional penuh (career switcher).

**Implikasi desain yang direkomendasikan:**
1. Desain flow discovery/intake sebaiknya tidak hardcode "kategori A = flow tenang, kategori B = flow transaksional", melainkan punya **penanda level urgensi/kebutuhan didengar** yang bisa dideteksi lintas kategori (misalnya lewat cara klien membuka percakapan/chat pertama).
2. Ini memperkuat kebutuhan akan **assessment/intake yang adaptif**, bukan bercabang kaku per kategori — sejalan dengan catatan di 10.2 soal risiko assessment yang terlalu kaku.
3. Untuk desain praktis Fase 1 (sebelum assessment adaptif siap), pendekatan sementara yang masuk akal: tetap kelompokkan default per kategori (psikologi/hipnoterapi → default flow "didengarkan dulu"; pajak → default flow transaksional), **tapi selalu sediakan opsi manual untuk klien pindah jalur** (misalnya klien financial yang sedang krisis bisa memilih "saya butuh ngobrol dulu" meski defaultnya transaksional).

### Yang masih perlu digali

- Perspektif ini murni dari sisi **admin/operasional**. Perlu ditriangulasi dengan wawancara langsung ke **klien** untuk konfirmasi, terutama untuk memvalidasi kerangka "spektrum urgensi" di atas — apakah klien sendiri merasakan kebutuhan itu, atau ini murni interpretasi admin.
- Perspektif konsultan (psikolog, coach, nutritionist, dll.) belum digali — termasuk apakah mereka juga merasakan kebutuhan yang sama soal "klien harus didengar dulu" dari sisi mereka menangani sesi.
- Bagaimana cara **mendeteksi level urgensi klien secara praktis** di awal interaksi (chat pertama, pilihan kata, dsb.) — ini kemungkinan butuh eksperimen/prototyping, bukan cuma wawancara.

---

## 11. Out of Scope (Fase Awal)

- Integrasi asuransi kesehatan/reimbursement
- Konsultasi grup/webinar
- Program korporat kustom (butuh sales-led process terpisah, bukan self-serve)
- Multi-bahasa (di luar Bahasa Indonesia & Inggris)

---

## 12. Rencana Fase (Usulan)

**Keputusan produk:** Semua **6 kategori layanan diluncurkan bersamaan** sejak awal (bukan bertahap per kategori). Implikasinya, pembagian fase bukan lagi "kategori mana dulu", melainkan "kedalaman fitur mana dulu" — semua kategori aktif dari Fase 1, tapi fitur pendukungnya (assessment, privasi lanjutan, dsb.) bertahap kedalamannya.

| Fase | Fokus |
|---|---|
| **Fase 1 (MVP)** | Semua 6 kategori aktif untuk segmen individu; booking & payment dasar; form intake sederhana per kategori (disesuaikan sifatnya — percakapan untuk psikologi/hipnoterapi, terstruktur untuk pajak/financial); video call redirect; fitur privasi dasar (nama tampilan generik di notifikasi, sembunyikan riwayat) — **wajib ada sejak MVP**, mengacu temuan 10.4; verifikasi konsultan manual oleh admin |
| **Fase 2** | Penyaluran data intake otomatis ke konsultan (lihat temuan 10.6); sistem review/rating konsultan; pembedaan nuansa visual per "area" layanan (tenang vs transaksional, lihat temuan 10.5) |
| **Fase 3** | Assessment/matching semi-otomatis untuk kategori sensitif (psikologi, hipnoterapi) dengan opsi eskalasi ke admin untuk kasus ambigu; dashboard analitik lanjutan; evaluasi kelayakan ekspansi ke segmen B2B |

> ⚠️ **Risiko yang perlu diwaspadai:** Meluncurkan 6 kategori sekaligus berarti kompleksitas operasional (terutama verifikasi konsultan & kurasi awal) juga langsung tinggi sejak hari pertama. Perlu dipastikan ketersediaan konsultan bersertifikat sudah cukup di semua 6 bidang sebelum go-live, agar tidak ada kategori yang launching tapi kosong pilihannya (merusak kepercayaan pengguna sejak awal).

---

## 13. Open Questions

### Sudah terjawab
- ~~Apakah semua 6 kategori diluncurkan bersamaan, atau bertahap?~~ → **Bersamaan** sejak Fase 1 (lihat bagian 12)
- ~~Bagaimana model bisnis platform terhadap konsultan?~~ → **Komisi per sesi** (lihat bagian 4.1)
- ~~Siapa yang bertanggung jawab memverifikasi kredensial/sertifikasi konsultan?~~ → **Admin/tim internal**, dilakukan secara manual di Fase 1 (lihat 7.3 & catatan di bawah)

### Masih perlu diputuskan
- Berapa besaran komisi per kategori, dan apakah ada tier berbeda antar konsultan (senior vs junior, populer vs baru)
- SOP detail proses verifikasi kredensial oleh admin — dokumen apa saja yang wajib dicek per kategori (misal STR/SIP untuk psikolog, sertifikasi Brevet untuk konsultan pajak), dan berapa lama SLA verifikasi
- Karena verifikasi manual oleh admin dan 6 kategori tayang bersamaan, apakah kapasitas tim admin saat ini cukup untuk menangani volume verifikasi + operasional booking secara bersamaan sejak hari pertama?
- Bagaimana proses re-verifikasi berkala (sertifikasi kadaluarsa, dsb.)?

> **Catatan konsistensi dengan bagian 7.3:** Karena verifikasi dilakukan admin secara manual, requirement "Verifikasi & approval konsultan baru" di bagian 7.3 perlu dilengkapi dengan **tools pendukung admin** — misalnya checklist verifikasi per kategori, status tracking (pending/approved/rejected), dan reminder untuk re-verifikasi berkala. Ini penting karena beban kerja admin sudah tinggi secara operasional (booking, CS) — kalau verifikasi konsultan tidak dibantu tooling yang baik, berisiko jadi bottleneck saat 6 kategori diluncurkan bersamaan dengan banyak konsultan baru.

---

*Dokumen ini adalah draft v2. Keputusan besar (target pengguna, cakupan kategori, model bisnis, tanggung jawab verifikasi) sudah disetujui dan tercermin di seluruh dokumen. Item terbuka yang tersisa ada di bagian 13 — sebagian besar bersifat operasional (SOP verifikasi, besaran komisi) atau butuh validasi tambahan (triangulasi ke klien langsung, eksperimen deteksi urgensi).*