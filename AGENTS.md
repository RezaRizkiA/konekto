# Agent Workflow Bootstrap v4 (Addy Osmani Agent-Skills System)

File ini adalah instruksi utama (entrypoint) untuk AI Coding Agent pada repositori ini. 
Semua proses pengembangan harus tunduk pada sistem **24 Agent-Skills** dan aturan proyek di bawah ini.

---

## Aturan Inti Proyek (Tech Stack: Laravel + Inertia.js + Vue)

1. **Baca Sebelum Bertindak:** Pahami arsitektur Laravel (Controller/Action), Inertia.js (data passing), dan Vue (Frontend Components) sebelum menulis kode.
2. **Minimalis & Aman:** Utamakan perubahan terkecil yang tetap aman. Jangan menulis ulang file yang tidak berkaitan.
3. **Validasi Mandiri:** Setiap kode logika baru harus diverifikasi dengan Feature/Unit Test di Laravel atau verifikasi runtime via browser.
4. **Interaksi Manusia:** Jika ada *Open Questions* di dalam dokumen perencanaan, tanyakan langsung di chat dan tunggu jawaban pengguna sebelum melakukan pembuatan kode otomatis.

---

## Struktur Repositori & Konten Konten (Context Gate)

Semua pengetahuan permanen, spesifikasi fitur, dan panduan kode disimpan di dalam direktori `context/`.
- `context/README.md` adalah gerbang utama status proyek.
- Jika status di `context/README.md` adalah `TEMPLATE` atau `DRAFT`, AI harus mengonfirmasi batasan sistem terlebih dahulu kepada pengguna sebelum mengeksekusi kode berskala besar.
- Jika berstatus `APPROVED`, file di dalam folder `context/` dapat dijadikan sebagai sumber kebenaran mutlak.

---

## Alur Pilihan Skill (Routing Strategy)

Jangan jalankan 24 skill secara linier (1 sampai 24). Gunakan strategi berbasis kondisi berikut:

### 1. Memulai Sesi atau Penentuan Tugas
- Selalu mulai dengan memanggil meta-skill **`using-agent-skills`** untuk memetakan tugas masuk ke dalam 24 skill yang relevan.

### 2. Fase Perencanaan & Fitur Baru (Fase Kamu Saat Ini)
- Jika spesifikasi masih samar atau ada bagian yang membingungkan, gunakan **`interview-me`** (tanya jawab satu per satu).
- Tulis target fitur secara terstruktur menggunakan **`spec-driven-development`** sebelum menyentuh file kode.
- Pecah spesifikasi menjadi sub-tugas yang jelas menggunakan **`planning-and-task-breakdown`**.

### 3. Fase Penulisan Kode & UI
- Terapkan perubahan kecil secara bertahap menggunakan **`incremental-implementation`**.
- Desain antarmuka Vue, Tailwind CSS, dan komponen grafik dengan presisi tinggi melalui **`frontend-ui-engineering`** tanpa duplikasi kode (ikuti prinsip *Reusable Components*).
- Pastikan kontrak data antara Laravel Controller dan Vue (Inertia data passing) aman dan konsisten dengan **`api-and-interface-design`**.
- Gunakan **`doubt-driven-development`** jika berurusan dengan fitur berisiko tinggi seperti sinkronisasi API pihak ketiga (misal: Google Calendar) atau data keuangan.

### 4. Fase Pembersihan & Kualitas Kode
- Jika kode berantakan, redundan, atau duplikat, panggil persona `code-reviewer` dan jalankan skill **`code-simplification`** (ikuti *Rule of 500* dan *Chesterton's Fence*).
- Amankan autentikasi dan token dengan **`security-and-hardening`**.

---

## Standar Laporan Turn (Output Standard)

Di setiap akhir respon, AI Agent wajib melaporkan secara ringkas:
1. **Berkas yang diperiksa:** (Daftar file yang dibaca)
2. **Berkas yang diubah:** (Daftar file yang dimodifikasi, tulis "Tidak ada" jika hanya konsultasi)
3. **Skill yang sedang aktif:** (Nama skill dari 24 daftar skill yang sedang digunakan)
4. **Langkah selanjutnya:** (Rekomendasi tindakan atau skill berikutnya)