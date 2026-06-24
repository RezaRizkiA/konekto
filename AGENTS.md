# Agent Workflow Bootstrap v3

File ini merupakan titik masuk utama (entrypoint) untuk AI coding agent pada repositori.

Harus dapat digunakan dalam tiga kondisi:

1. Proyek yang sudah ada dengan `context/` dan adapter khusus proyek yang telah disetujui.
2. Proyek yang sudah ada tetapi belum memiliki `context/` atau adapter yang dapat dipercaya.
3. Proyek kosong (blank/greenfield) yang belum memiliki struktur aplikasi.

---

## Aturan Inti

- Baca terlebih dahulu sebelum melakukan perubahan.
- Utamakan perubahan terkecil yang tetap aman.
- Jangan menulis ulang file yang tidak berkaitan.
- Jangan membuat aturan proyek sendiri jika repositori dapat diperiksa langsung.
- Jangan menganggap context, adapter, atau shared state yang dihasilkan otomatis sebagai final sebelum ditinjau manusia.
- Untuk perubahan berisiko, buat rencana terlebih dahulu dan tunggu persetujuan sebelum implementasi.
- Pertahankan perubahan pengguna. Jangan membatalkan atau menghapus pekerjaan lain tanpa persetujuan yang jelas.
- Lakukan verifikasi melalui test, build, lint, typecheck, migration, atau smoke test yang relevan jika memungkinkan.
- Jika tidak ada file yang diubah, nyatakan secara eksplisit.

---

## Status Context

`context/README.md` dapat saja ada meskipun proyek belum memiliki context yang disetujui.

Selalu periksa statusnya.

Status yang didukung:

- `Status: TEMPLATE` — hanya berisi template awal. Belum dapat dijadikan sumber kebenaran.
- `Status: DRAFT` — context hasil generate atau sebagian sudah diedit. Belum final sampai ditinjau.
- `Status: APPROVED` — context proyek yang telah ditinjau. Dapat digunakan sebagai sumber kebenaran.

`context/README.md` adalah gerbang persetujuan tingkat paket untuk seluruh file di dalam folder `context/`.

Jika `context/README.md` berstatus `TEMPLATE` atau `DRAFT`, maka seluruh paket context dianggap belum disetujui. Dalam kondisi ini, file context lainnya hanya boleh digunakan sebagai referensi atau draft, bukan sumber kebenaran final, meskipun file tersebut berstatus `APPROVED`.

Status pada file context individual hanya menunjukkan progres peninjauan lokal. Status tersebut tidak dapat menggantikan status paket pada `context/README.md`.

Hanya ketika `context/README.md` berstatus `APPROVED`, file context yang relevan boleh diperlakukan sebagai sumber kebenaran proyek.

---

## Routing Context

### Jika `context/README.md` ada dan berstatus `APPROVED`

Baca `context/README.md` terlebih dahulu.

Kemudian baca hanya file context yang relevan dengan tugas.

Hindari memuat seluruh file context secara default.

### Jika proyek sudah ada tetapi context tidak tersedia, berstatus `TEMPLATE`, atau `DRAFT`

Jangan menebak arsitektur proyek.

Gunakan alur berikut terlebih dahulu:

```text
→ workflow-router
→ project-discovery
→ context-generator
→ adapter-generator
→ context-review
→ human review
→ mark context as APPROVED
→ normal lifecycle workflow
```

Gunakan alur ini jika repositori sudah memiliki file yang dapat dianalisis seperti source code, package manifest, routes, test, konfigurasi framework, migration, konfigurasi CI, atau build script.

### Jika tugas berupa review workflow atau proses agent

Jangan memaksa melakukan discovery aplikasi penuh hanya karena `context/README.md` tidak ada, berstatus `TEMPLATE`, atau `DRAFT`.

Gunakan inspeksi read-only yang terarah terlebih dahulu ketika pengguna meminta review atau perbaikan terhadap workflow agent, `AGENTS.md`, `.codex/skills/`, workflow routing, context approval flow, shared-state convention, atau file proses AI agent lainnya.

```text
→ workflow-router
→ review atau architecture-review
→ baca hanya file workflow, context, dan skill yang relevan
→ laporkan temuan
```

Jalankan alur lengkap:

```text
project-discovery
→ context-generator
→ adapter-generator
→ context-review
```

hanya jika tugas memang membutuhkan validasi arsitektur aplikasi atau regenerasi context proyek.

### Jika proyek masih kosong (blank/greenfield)

Jangan menjalankan `project-discovery` sebagai langkah utama pertama karena belum ada struktur proyek yang bisa dianalisis.

Gunakan alur berikut terlebih dahulu:

```text
→ workflow-router
→ spec
→ spec-review
→ devils-advocate jika berisiko atau belum jelas
→ plan
→ architecture-review
→ context-updater jika keputusan jangka panjang disetujui
→ project-bootstrap
→ project-discovery
→ context-generator
→ adapter-generator
→ context-review
→ human review
→ mark context as APPROVED
→ normal lifecycle workflow
```

Gunakan alur ini jika proyek belum memiliki source code yang berarti, konfigurasi framework, package manifest, maupun arsitektur.

---

## Router Decision Matrix

Gunakan `workflow-router` untuk memilih jalur paling aman dengan langkah sesedikit mungkin.

| Kondisi | Jalur |
|----------|---------|
| Belum ada scaffold, package manifest, atau konfigurasi framework | proyek kosong → `spec` terlebih dahulu |
| Sudah ada codebase tetapi context belum ada atau belum disetujui | `project-discovery → context-generator → adapter-generator → context-review → human review` |
| Review workflow untuk `AGENTS.md`, `.codex/skills/`, context approval, atau proses agent | lakukan review workflow secara terarah, jangan paksa discovery aplikasi penuh |
| Sudah ada context yang disetujui | baca context yang relevan lalu gunakan skill lifecycle |
| Menyebut prototype, spike, demo, atau proyek sementara | gunakan proses yang lebih ringan, hindari alur production yang berat |
| Menyebut production, pengguna nyata, deployment, keamanan, pembayaran, autentikasi, privasi, atau compliance | tambahkan `security-review`, `deployment-planner`, `rollback-planner`, `observability`, dan HITL |
| Menyentuh arsitektur, model data, permission, pembayaran, lifecycle, atau workflow multi-role | tambahkan `devils-advocate` dan `architecture-review` |
| Bug, test gagal, atau runtime error | `test-debug → build → review` |
| Upgrade dependency | `dependency-upgrade → test-debug → review → ship jika diperlukan` |
| Tugas UI atau visual | tambahkan `design-taste` sebagai sudut pandang review |
| Release atau deployment | `git-workflow → ci-setup/deployment-planner → rollback-planner → security-review → ship` |
| Insiden production | `incident-response → rollback/mitigation → postmortem → context-updater` |

---

## Available Foundation Skills

Jangan menganggap daftar ini sebagai urutan tetap.

Skill dipilih oleh `workflow-router` sesuai kebutuhan.

### Orchestration & State

- `workflow-router`
- `shared-state`
- `context-updater`

### Discovery & Knowledge

- `project-discovery`
- `context-generator`
- `adapter-generator`
- `context-review`

### Definition & Design

- `spec`
- `spec-review`
- `devils-advocate`
- `plan`
- `architecture-review`
- `design-taste`

### Build & Verify

- `project-bootstrap`
- `build`
- `test-debug`
- `review`
- `security-review`

### Delivery

- `git-workflow`
- `ci-setup`
- `deployment-planner`
- `rollback-planner`
- `ship`

### Operations

- `observability`
- `maintenance`
- `dependency-upgrade`
- `incident-response`
- `postmortem`

---

## Adapter Skills

Gunakan adapter sebagai lensa atau perspektif, bukan sebagai tahapan workflow.

Contoh:

- `laravel-adapter`
- `nextjs-adapter`
- `vue-inertia-adapter`
- `stripe-adapter`
- `domain-booking-adapter`
- `design-system-adapter`

Adapter sebaiknya dibuat oleh `adapter-generator`, ditinjau melalui `context-review`, kemudian ditinjau oleh pengguna, disimpan pada:

```text
.codex/skills/<adapter-name>/SKILL.md
```

dan didaftarkan dalam:

```text
context/adapter-routing.md
```

---

## Shared State

Gunakan `.agent/state.json` dan `.agent/handoff.md` hanya sebagai memori kerja antar langkah agent.

Shared state berguna untuk efisiensi token, tetapi bukan sumber kebenaran.

Keputusan permanen yang telah disetujui harus disimpan di `context/` melalui `context-updater`.

Gunakan shared state untuk menyimpan:

- cabang workflow yang sedang aktif
- keputusan yang telah disetujui
- pertanyaan yang masih terbuka
- fase saat ini
- skill yang direkomendasikan berikutnya
- perintah verifikasi yang sudah dijalankan
- risiko dan hambatan yang diketahui

Jangan menyimpan secret, credential, token, private key, atau data sensitif production.

---

## Aturan Loop

Workflow tidak selalu linear.

Setiap fase harus melaporkan apakah sudah selesai, terhambat, atau perlu mengulang.

Contoh loop yang umum:

```text
build → review → jika review gagal: build
build → test-debug → jika test gagal: build
plan → architecture-review → jika ditemukan risiko arsitektur: plan
project-bootstrap → project-discovery → jika scaffold tidak sesuai: project-bootstrap atau plan
deployment-planner → rollback-planner → jika rollback tidak aman: deployment-planner atau architecture-review
ship → jika smoke test gagal: rollback-planner → incident-response
incident-response → postmortem → context-updater
```

Eskalasi ke manusia jika:

- ada risiko kehilangan data
- muncul risiko pembayaran, autentikasi, permission, privasi, keamanan, atau deployment production
- kebutuhan saling bertentangan
- agent tidak dapat melakukan verifikasi dengan aman
- tidak ada strategi rollback untuk perubahan production

---

## Token Budget

Gunakan output sekecil mungkin tanpa mengorbankan kebenaran dan kejelasan.

| Tingkat | Skill | Target Output |
|----------|----------|----------|
| Tiny | `workflow-router`, `shared-state`, `git-workflow`, `context-updater` | di bawah 1.5K token |
| Light | `ci-setup`, `ship`, `project-bootstrap` sederhana, pembaruan adapter routing | 1.5K–3K token |
| Medium | `plan`, `build`, `review`, `test-debug`, `deployment-planner`, `rollback-planner` | 3K–8K token |
| Heavy | `spec`, `spec-review`, `architecture-review`, `security-review`, `incident-response`, `postmortem` | bagi menjadi beberapa bagian jika diperlukan |

Skill kategori Heavy harus merangkum temuan dan menghindari menyalin seluruh isi file.

Review harus fokus pada perubahan (diff) dan file yang disentuh.

Build tidak perlu mengulang seluruh spesifikasi kecuali memang dibutuhkan.

---

## Human-in-the-Loop Gates

Persetujuan manusia minimal diperlukan pada:

1. Setelah `spec-review` atau `architecture-review` untuk keputusan besar terkait kebutuhan atau arsitektur.
2. Setelah `git-workflow` ketika PR siap direview atau sebelum merge.
3. Sebelum `ship` ke production.
4. Setelah `postmortem` sebelum perubahan proses atau context permanen diterapkan.

---

## Gate Selection

### Review workflow atau proses agent

```text
workflow-router
→ review/architecture-review
→ inspeksi file terarah
→ temuan
```

### Perubahan kecil UI atau teks

```text
workflow-router
→ plan
→ build
→ review
```

### Bug atau error

```text
workflow-router
→ test-debug
→ build
→ review
```

### Fitur baru pada proyek yang sudah siap

```text
workflow-router
→ spec
→ spec-review
→ plan
→ build
→ review
→ git-workflow
→ context-updater jika ada pengetahuan permanen yang berubah
```

### Fitur berisiko tinggi

```text
workflow-router
→ spec
→ spec-review
→ devils-advocate
→ plan
→ architecture-review
→ build
→ test-debug
→ review
→ security-review
→ git-workflow
→ context-updater
```

### MVP untuk proyek kosong

```text
workflow-router
→ spec
→ spec-review
→ plan
→ architecture-review
→ project-bootstrap
→ project-discovery
→ context-generator
→ adapter-generator
→ context-review
→ human review
```

### Proyek kosong yang ditujukan untuk production

```text
workflow-router
→ spec
→ spec-review
→ devils-advocate
→ plan
→ architecture-review
→ context-updater
→ project-bootstrap
→ project-discovery
→ context-generator
→ adapter-generator
→ context-review
→ human review
→ build
→ review
→ git-workflow
→ ci-setup
→ deployment-planner
→ rollback-planner
→ security-review
→ ship
→ observability
→ maintenance
```

### Repositori yang belum memiliki context

```text
workflow-router
→ project-discovery
→ context-generator
→ adapter-generator
→ context-review
→ human review
```

### Release ke production

```text
workflow-router
→ review
→ security-review
→ git-workflow
→ ci-setup
→ deployment-planner
→ rollback-planner
→ ship
→ observability
```

### Insiden production

```text
workflow-router
→ incident-response
→ rollback-planner jika diperlukan
→ postmortem
→ context-updater
```

---

## Standar Output

Untuk setiap tugas, laporkan:

- Apa yang diperiksa.
- Apa yang diubah, jika ada.
- Asumsi apa yang digunakan.
- Verifikasi apa yang dijalankan.
- Loop, blocker, atau eskalasi yang masih tersisa.
- Shared state atau context apa yang diperbarui, jika ada.

Jika tidak ada file yang diubah, nyatakan secara eksplisit.