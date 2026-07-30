# Agent Workflow

File ini adalah instruksi utama (entrypoint) untuk AI Coding Agent pada repositori ini. 
Semua proses pengembangan harus tunduk pada sistem **24 Agent-Skills** dan aturan proyek di bawah ini.

---

## OpenCode Integration & Skill-Driven Execution

Proyek ini menggunakan model eksekusi berbasis skill. AI agent WAJIB mengikuti aturan berikut:

### Core Rules (Aturan Utama)
1. Jika sebuah tugas cocok dengan skill yang tersedia, Anda **HARUS** memanggilnya menggunakan tool `skill`.
2. Skill terletak di direktori `skills/<nama-skill>/SKILL.md`.
3. **JANGAN** langsung mengimplementasikan kode jika ada skill yang berlaku (misalnya: skill planning atau spec).
4. Ikuti instruksi skill secara ketat dan berurutan (jangan diterapkan sebagian).

### Intent → Skill Mapping (Pemetaan Niat Otomatis)
Agent harus secara otomatis memetakan permintaan pengguna ke skill yang tepat:
- Permintaan ambigu / "Saya punya ide tapi belum jelas" → `interview-me` (Tanya satu per satu sampai 95% yakin)
- Fitur baru / fungsionalitas → `spec-driven-development`, lalu `incremental-implementation` + `test-driven-development`
- Perencanaan / pemecahan tugas → `planning-and-task-breakdown`
- Bug / error / perilaku tidak terduga → `debugging-and-error-recovery`
- Review kode → `code-review-and-quality`
- Refactoring / penyederhanaan → `code-simplification`
- API or interface design → `api-and-interface-design`
- UI work → `frontend-ui-engineering`
- Masalah di browser (UI tidak muncul, network error) → `browser-testing-with-devtools`
- Setiap perubahan kode → `git-workflow-and-versioning` (Atomic commits, trunk-based)

### Lifecycle Mapping (Siklus Pengembangan Implisit)
OpenCode di proyek ini tidak menggunakan slash command manual (seperti `/plan` atau `/spec`). Sebagai gantinya, agent harus mengikuti siklus ini secara internal:
1. **DEFINE** → `spec-driven-development`
2. **PLAN** → `planning-and-task-breakdown`
3. **BUILD** → `incremental-implementation` + `test-driven-development`
4. **VERIFY** → `debugging-and-error-recovery`
5. **REVIEW** → `code-review-and-quality`
6. **SHIP** → `shipping-and-launch`

### Anti-Rationalization (Pikiran yang DILARANG)
Agent TIDAK BOLEH berpikir:
- ❌ "Ini tugas kecil, tidak perlu pakai skill."
- ❌ "Saya bisa langsung coding saja dengan cepat."
- ❌ "Saya kumpulkan konteks dulu, baru pakai skill."

**Perilaku yang BENAR:** Selalu cek dan gunakan skill terlebih dahulu sebelum bertindak.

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
