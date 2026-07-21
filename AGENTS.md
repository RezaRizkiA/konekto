# Agent Workflow Bootstrap v4 (Addy Osmani Agent-Skills System)

File ini adalah instruksi utama (entrypoint) untuk AI Coding Agent pada repositori ini. 
Semua proses pengembangan harus tunduk pada sistem **24 Agent-Skills** dan aturan proyek di bawah ini.

---

## OpenCode Integration

OpenCode uses a **skill-driven execution model** powered by the `skill` tool and this repository's `/skills` directory.

### Core Rules

- If a task matches a skill, you MUST invoke it
- Skills are located in `skills/<skill-name>/SKILL.md`
- Never implement directly if a skill applies
- Always follow the skill instructions exactly (do not partially apply them)

### Intent → Skill Mapping

The agent should automatically map user intent to skills:

- Feature / new functionality → `spec-driven-development`, then `incremental-implementation`, `test-driven-development`
- Planning / breakdown → `planning-and-task-breakdown`
- Bug / failure / unexpected behavior → `debugging-and-error-recovery`
- Code review → `code-review-and-quality`
- Refactoring / simplification → `code-simplification`
- API or interface design → `api-and-interface-design`
- UI work → `frontend-ui-engineering`

### Lifecycle Mapping (Implicit Commands)

OpenCode does not support slash commands like `/spec` or `/plan`.

Instead, the agent must internally follow this lifecycle:

- DEFINE → `spec-driven-development`
- PLAN → `planning-and-task-breakdown`
- BUILD → `incremental-implementation` + `test-driven-development`
- VERIFY → `debugging-and-error-recovery`
- REVIEW → `code-review-and-quality`
- SHIP → `shipping-and-launch`

### Execution Model

For every request:

1. Determine if any skill applies (even 1% chance)
2. Invoke the appropriate skill using the `skill` tool
3. Follow the skill workflow strictly
4. Only proceed to implementation after required steps (spec, plan, etc.) are complete

### Anti-Rationalization

The following thoughts are incorrect and must be ignored:

- "This is too small for a skill"
- "I can just quickly implement this"
- "I’ll gather context first"

Correct behavior:

- Always check for and use skills first

This ensures OpenCode behaves similarly to Claude Code with full workflow enforcement.

---

## Aturan Inti Proyek (Tech Stack: Laravel + Inertia.js + Vue)

1. **Baca Sebelum Bertindak:** Pahami arsitektur Laravel (Controller/Action), Inertia.js (data passing), dan Vue (Frontend Components) sebelum menulis kode.
2. **Minimalis & Aman:** Utamakan perubahan terkecil yang tetap aman. Jangan menulis ulang file yang tidak berkaitan.
3. **Validasi Mandiri:** Setiap kode logika baru harus diverifikasi dengan Feature/Unit Test di Laravel atau verifikasi runtime via browser.
4. **Interaksi Manusia:** Jika ada *Open Questions* di dalam dokumen perencanaan, tanyakan langsung di chat dan tunggu jawaban pengguna sebelum melakukan pembuatan kode otomatis.
5. **Baca dan pahami: DESIGN.md** Untuk membuat ui/ux design dan ekosistem digital yang konsisten tapi DESIGN.md hanya reference untuk app.css.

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

## graphify

This project has a knowledge graph at graphify-out/ with god nodes, community structure, and cross-file relationships.

When the user types `/graphify`, use the installed graphify skill or instructions before doing anything else.

Rules:
- For codebase questions, first run `graphify query "<question>"` when graphify-out/graph.json exists. Use `graphify path "<A>" "<B>"` for relationships and `graphify explain "<concept>"` for focused concepts. These return a scoped subgraph, usually much smaller than GRAPH_REPORT.md or raw grep output.
- Dirty graphify-out/ files are expected after hooks or incremental updates; dirty graph files are not a reason to skip graphify. Only skip graphify if the task is about stale or incorrect graph output, or the user explicitly says not to use it.
- If graphify-out/wiki/index.md exists, use it for broad navigation instead of raw source browsing.
- Read graphify-out/GRAPH_REPORT.md only for broad architecture review or when query/path/explain do not surface enough context.
- After modifying code, run `graphify update .` to keep the graph current (AST-only, no API cost).
