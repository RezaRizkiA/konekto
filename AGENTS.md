# AGENTS.md

Panduan ini memberikan instruksi kepada AI coding agent (OpenCode, Cursor, Copilot, dll.) saat bekerja di repository proyek Laravel Inertia Vue.js ini.

## 🧠 OpenCode Integration & Skill-Driven Execution

Proyek ini menggunakan model eksekusi berbasis skill. AI agent WAJIB mengikuti aturan berikut:

### Core Rules (Aturan Utama)
1. Baca `OPENCODE.md` terlebih dahulu untuk konteks proyek lebih detail ke `PRD.md`.
2. Baca `RULES.md` terlebih dahulu untuk aturan tech stack.
3. Jika sebuah tugas cocok dengan skill yang tersedia, Anda **HARUS** memanggilnya menggunakan tool `skill`.
2. Skill terletak di direktori `skills/<nama-skill>/SKILL.md`.
3. **JANGAN** langsung mengimplementasikan kode jika ada skill yang berlaku. Selalu lakukan planning atau spec terlebih dahulu.
4. Ikuti instruksi skill secara ketat dan berurutan (jangan diterapkan sebagian).

---

### Primary Lifecycle Mapping (Alur Utama)
Untuk setiap permintaan, ikuti siklus pengembangan implisit ini sebagai default:
1. **DEFINE** → `spec-driven-development` (Untuk fitur baru/perubahan besar)
2. **PLAN** → `planning-and-task-breakdown` (Memecah spec menjadi task kecil)
3. **BUILD** → `incremental-implementation` + `test-driven-development`
4. **VERIFY** → `debugging-and-error-recovery`
5. **REVIEW** → `code-review-and-quality`
6. **SHIP** → `shipping-and-launch` + `git-workflow-and-versioning`

---

### Specialized Skill Triggers (Pemicu Skill Khusus)
Selain alur utama di atas, WAJIB gunakan skill berikut ketika kondisi spesifik ini terdeteksi:

**Konteks & Pemahaman:**
- Permintaan ambigu / user bingung → `interview-me`
- Memulai sesi baru / switch task / output AI menurun → `context-engineering`
- Ragu dengan keputusan arsitektur yang berisiko tinggi → `doubt-driven-development`

**Backend (Laravel Focus):**
- Mendesain API, Module Boundary, atau Validasi → `api-and-interface-design`
- Menangani user input, auth, atau data sensitif → `security-and-hardening`

**Frontend (Inertia Vue.js Focus):**
- Membangun/modifikasi UI, komponen, state management → `frontend-ui-engineering`
- Debugging masalah di browser (DOM, network, console) → `browser-testing-with-devtools`

**Kualitas & Maintenance:**
- Kode sudah jalan tapi kompleks/berantakan → `code-simplification`
- Menambahkan logging, tracing, atau monitoring → `observability-and-instrumentation`
- Menghapus fitur lama / migrasi database → `deprecation-and-migration`
- Menulis dokumentasi arsitektur atau keputusan teknis → `documentation-and-adrs`

*(Catatan: Skill lain seperti `idea-refine`, `ci-cd-and-automation`, dan `performance-optimization` tersedia di folder `skills/` dan akan dipanggil secara otomatis oleh AI jika konteksnya sangat spesifik sesuai deskripsi di `SKILL.md` masing-masing).*

---

### Anti-Rationalization (Pikiran yang DILARANG)
Agent TIDAK BOLEH berpikir:
- ❌ "Ini tugas kecil, tidak perlu pakai skill."
- ❌ "Saya bisa langsung coding saja dengan cepat."
- ❌ "Saya kumpulkan konteks dulu, baru pakai skill."

**Perilaku yang BENAR:** Selalu cek `Primary Lifecycle` dan `Specialized Skill Triggers` di atas. Jika ada kecocokan, panggil tool `skill` terlebih dahulu.

---

## 🏗️ Konteks Proyek (Laravel Inertia Vue.js)
- **Backend:** Laravel (PHP) - Fokus pada API design, Eloquent, dan validasi yang ketat.
- **Frontend:** Vue.js 3 + Inertia.js - Fokus pada reusability komponen, Composition API, dan UX yang responsif.

---

## graphify

This project has a knowledge graph at graphify-out/ with god nodes, community structure, and cross-file relationships.

When the user types `/graphify`, use the installed graphify skill or instructions before doing anything else.

Rules:
- For codebase questions, first run `graphify query "<question>"` when graphify-out/graph.json exists. Use `graphify path "<A>" "<B>"` for relationships and `graphify explain "<concept>"` for focused concepts. These return a scoped subgraph, usually much smaller than GRAPH_REPORT.md or raw grep output.
- Dirty graphify-out/ files are expected after hooks or incremental updates; dirty graph files are not a reason to skip graphify. Only skip graphify if the task is about stale or incorrect graph output, or the user explicitly says not to use it.
- If graphify-out/wiki/index.md exists, use it for broad navigation instead of raw source browsing.
- Read graphify-out/GRAPH_REPORT.md only for broad architecture review or when query/path/explain do not surface enough context.
- After modifying code, run `graphify update .` to keep the graph current (AST-only, no API cost).
