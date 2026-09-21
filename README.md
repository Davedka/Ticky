
# 🏫 Ticky

### Real-Time Classroom Availability System

[![Live](https://img.shields.io/badge/Live-ticky--6r32.onrender.com-00c896?style=for-the-badge&logo=render&logoColor=white)](https://ticky-6r32.onrender.com)
[![CI](https://img.shields.io/github/actions/workflow/status/Davedka/Ticky/ci.yml?branch=main&style=for-the-badge&label=CI&logo=githubactions&logoColor=white)](https://github.com/Davedka/Ticky/actions/workflows/ci.yml)
[![PHP](https://img.shields.io/badge/PHP-8.x-777BB4?style=for-the-badge&logo=php&logoColor=white)](https://php.net)
[![Supabase](https://img.shields.io/badge/Supabase-PostgreSQL-3ECF8E?style=for-the-badge&logo=supabase&logoColor=white)](https://supabase.com)

QR-code-based classroom identification and live timetable system.
Deployed and running at school — tracking **50+ rooms**, **60+ teachers**, and a full weekly schedule in real time.

[Live demo](https://ticky-6r32.onrender.com) · [Report a bug](https://github.com/Davedka/Ticky/issues) · [Request a feature](https://github.com/Davedka/Ticky/issues)

</div>
---

## 📋 Table of contents

- [What it does](#-what-it-does)
- [Screenshots & pages](#-screenshots--pages)
- [Architecture](#-architecture)
- [Tech stack](#-tech-stack)
- [API reference](#-api-reference)
- [Database schema](#-database-schema)
- [Project structure](#-project-structure)
- [Local development](#-local-development)
- [Testing & CI](#-testing--ci)
- [Deployment](#-deployment-rendercom)
- [How I built this](#-how-i-built-this)
- [AI-assisted development](#-ai-assisted-development)
- [Roadmap](#-roadmap)
---

## ✨ What it does

In a normal school day you walk a corridor and the only way to know what's happening in a room is to peek through the door. Ticky replaces that with a small piece of paper next to the door: a **QR code**. You scan it, and within a second you see:

- which class is in there right now
- which teacher is teaching
- what subject
- when the lesson ends
- what comes next

The same data also powers a **hallway display** (a TV in the corridor), a **teacher finder** (where is teacher X right now?), a **class finder** (where is class 10.b right now, including grouped/split classes?), a **printable QR sheet** for the caretaker to put up new rooms, and a **support form** so students and teachers can report a wrong room or a data mistake without emailing anyone directly.

The whole thing runs on a free Render dyno + Supabase free tier, costs €0/month, and serves the entire school.

---

## 📸 Screenshots & pages

### 🏠 Home — the landing page

A minimal entry point. Shows the day, current time, system status, and cards that go to the main views.

![Home page](screenshots/home.png)

### 🗂️ Rooms — live grid

All rooms at once, color-coded by status: green = free, red = occupied. Each card shows the current teacher (short code), the class in there, and a thin progress bar for the remaining lesson time. Filters at the top (`Összes` / `Szabad` / `Foglalt`) and a search box.

![All rooms grid](screenshots/termek.png)

### 👩‍🏫 Teacher finder

Pick any teacher from a searchable dropdown and the page shows where they are right now (or that they currently have a free hour).

![Teacher finder](screenshots/tanar.png)

### 🎓 Class finder

Same idea, but for classes. Grouped by grade, and handles split/grouped classes (e.g. a class divided into two language groups in different rooms at the same time).

![Class finder](screenshots/osztaly.png)

### 📱 QR generator

Prints a QR code per room linking to `https://ticky-6r32.onrender.com/terem/{room_number}`. Multi-select + "print all" for batch printing.

![QR code generator](screenshots/qr.png)

---

## 🏗️ Architecture

```mermaid
flowchart LR
  user((Student / Teacher)) -- "scans QR" --> phone[📱 Phone browser]
  display[📺 Corridor display] -- "auto-refresh 30s" --> render
  phone --> render

  render["🌐 PHP 8 API<br/>Render.com"]
  cache[("📦 File-based<br/>response cache")]
  admin(("🔒 Admin panel<br/>authenticated"))

  roster["🗂️ tanárok.js<br/>(roster source of truth)"]
  nodeimp["📥 Node importer<br/>(local, wipe + re-import)"]
  excel["📊 School's Excel export"]

  render -- "read: raw rows only,<br/>never computed answers" --> cache
  cache -- "on miss" --> supabase["🐘 Supabase<br/>PostgreSQL"]
  render -- "writes / admin queries" --> supabase

  roster --> nodeimp -- "batch insert" --> supabase
  excel -- "upload, validate,<br/>draft → publish" --> admin --> supabase
```

Two independent write paths, on purpose:

- **`tanárok.js` → Node importer** (`node importer.js`, run locally): wipes and re-inserts the full teacher/room/timetable roster from a hand-maintained source-of-truth file. Used when the underlying data model changes.
- **Excel → admin panel → versioned publish**: the school's own timetable export goes through structural + business validation, becomes a **draft** version, and only an explicit publish step swaps it in — the live timetable is never overwritten mid-upload. See [`docs/orarend-import.md`](docs/orarend-import.md) for the full validation rules.

**Read path** (every classroom visitor): browser → PHP API on Render → file-based cache (raw rows only — "which lesson is running now" is always computed fresh, never cached, so the cache can't show a stale period) → Supabase REST → PostgreSQL. OPcache + multiple `php -S` workers keep this fast on Render's free 0.1 CPU tier.

---

## 🛠️ Tech stack

| Layer | Tech | Why |
|---|---|---|
| Backend API | **PHP 8.1+, zero framework** | Runs on Render with `php -S`, no build step, no `vendor/` — a deliberate no-dependency policy, so a hand-rolled XLSX reader/writer replaces any Excel library |
| Database | **Supabase (PostgreSQL)** | Free tier, REST out of the box, Row Level Security for public read access, auth-ready for the admin panel |
| Frontend | **Tailwind CSS (CDN) + Vanilla JS** | No build step, fast iteration |
| Caching | **File-based response cache** | Cuts Supabase egress on hot paths (`termek`, `osztalyok`, `tanarok`); time-sensitive data is always computed fresh, never cached |
| Performance | **OPcache + `PHP_CLI_SERVER_WORKERS`** | `php -S` is single-process by default; measured 20 concurrent requests at 3.6 s vs 0.56 s with 4 workers |
| Testing | Custom PHP test runner (150+ assertions) + Node `.mjs` tests | No PHPUnit — kept dependency-free like the app itself |
| CI | **GitHub Actions** | Runs the full test suite on every push/PR |
| Hosting | **Render.com** | Free tier, auto-deploys from GitHub; a `Dockerfile` is also included for portability to other hosts |

---

## 📡 API reference

Public endpoints return JSON, CORS-enabled, no authentication required.

| Method | Endpoint | Description |
|--------|----------|-------------|
| `GET` | `/api/ping` | Health check |
| `GET` | `/api/termek` | All rooms, with live status |
| `GET` | `/api/terem/{szam}` | Current & next class for a room |
| `GET` | `/api/napirend/{szam}` | Today's schedule for a room |
| `GET` | `/api/tanarok` | All teacher codes & names |
| `GET` | `/api/tanar/{kod}/orarend` | Today's schedule for a teacher |
| `GET` | `/api/osztalyok` | All class codes |
| `GET` | `/api/osztaly/{kod}/orarend` | Today's schedule for a class |
| `GET` | `/api/osztaly/{kod}/het` | Full weekly schedule for a class |
| `POST` | `/api/support/uzenet` | Submit a support/bug message (rate-limited, honeypot-protected) |
| `POST` | `/api/auth/login` / `/api/auth/logout` | User session login |

There's also an authenticated admin API (timetable import/publish, teacher & room management, user management) behind session auth, CSRF protection, and rate limiting — intentionally not detailed here.

### Example response

```http
GET /api/terem/208
```
```json
{
  "terem": "208",
  "emelet": 2,
  "allapot": "foglalt",
  "aktualis": {
    "ora_sorszam": 3,
    "tanar": "ÁSZJ",
    "tanar_nev": "Ácsné Szűcs Judit",
    "osztaly": "9.b",
    "tantargy": "magyar nyelv és irodalom",
    "kezdes": "09:15",
    "vegzes": "10:00",
    "perc_maradt": 23
  },
  "kovetkezo": {
    "ora_sorszam": 4,
    "tanar": "ÁSZJ",
    "osztaly": "10.c",
    "tantargy": "magyar nyelv és irodalom",
    "kezdes": "10:15",
    "vegzes": "11:00"
  }
}
```

---

## 🗃️ Database schema

| Table | Purpose |
|-------|---------|
| `termek` | Rooms (`terem_szam`, `emelet`) |
| `tanarok` | Teachers (`rovid_nev`, `nev`) |
| `orarendek` | Lesson rows (`terem_id`, `tanar_id`, `osztaly`, `tantargy`, `het_napja`, `kezdes`, `vegzes`, `csoport`, `aktiv`) |
| `orarend_verziok` | Versioned timetable imports — `draft` / `active` / `archived`, at most one active at a time |
| `importok` | Import audit log (file, validation errors/warnings, who uploaded it) |
| `szunetek` | School breaks (`nev`, `kezdet`, `vege`) — during a break, every room shows as free |
| `support_uzenetek` | Messages from the public support form |
| `felhasznalok` | Admin/tester accounts |

`het_napja`: `1` = Monday … `5` = Friday. Full migration SQL: [`ticky-backend/sql/`](ticky-backend/sql/).

### Bell schedule

| Period | Start | End |
|---|---|---|
| 1st | 07:30 | 08:10 |
| 2nd | 08:20 | 09:05 |
| 3rd | 09:15 | 10:00 |
| 4th | 10:15 | 11:00 |
| 5th | 11:10 | 11:55 |
| 6th | 12:05 | 12:50 |
| 7th | 12:55 | 13:35 |
| 8th | 13:40 | 14:20 |

---

## 🗂️ Project structure

```text
Ticky/
├── ticky-backend/
│   ├── index.php              ← front controller / router, every route decided here
│   ├── config/
│   │   └── supabase.php       ← Supabase connection, all secrets via getenv()
│   ├── utils/                 ← shared logic: caching, timetable parsing/validation,
│   │                             timetable import repo, mobile CSS layer, auth helpers
│   ├── api/                   ← JSON endpoints (public + admin)
│   ├── pages/                 ← server-rendered HTML pages
│   ├── sql/                   ← numbered migrations, run manually in Supabase SQL Editor
│   ├── Dockerfile             ← alternative deploy target (OPcache pre-configured)
│   └── render.yaml            ← Render blueprint (env vars, start command, workers)
├── scripts/                    ← Node helpers for the roster-based importer
├── importer.js                ← wipes & re-imports from tanárok.js (see Architecture)
├── tests/                      ← Node tests (.mjs)
│   └── php/                    ← PHP tests (150+ assertions), run via tests/php-suite.test.mjs
├── docs/
│   ├── orarend-import.md      ← timetable import format & validation rules
│   └── uj-iskola-telepitese.md ← runbook for deploying Ticky to another school
└── .github/workflows/ci.yml   ← GitHub Actions: runs the full suite on every push/PR
```

---

## 💻 Local development

### Prerequisites
- PHP **8.1+** (`php -v` to check)
- Node.js **18+** (only needed for the importer/tests)
- A Supabase project ([create one free](https://supabase.com))

### Setup

```bash
# 1. Clone
git clone https://github.com/Davedka/Ticky.git
cd Ticky

# 2. Create the schema — run every file in ticky-backend/sql/, in order,
#    in the Supabase SQL Editor

# 3. Start the PHP server with the required environment variables
#    (there's no .env loading on the PHP side — Render sets these as real
#    environment variables, so locally you export them the same way)
cd ticky-backend
SUPABASE_URL=https://xxxx.supabase.co \
SUPABASE_SERVICE_KEY=eyJhbGc... \
SUPABASE_ANON_KEY=eyJhbGc... \
ADMIN_PASSWORD=choose-a-strong-one \
ADMIN_PATH=/some-random-path \
php -S localhost:8000 index.php
```

Then open <http://localhost:8000>.

### Importing a timetable

Two ways, matching the two write paths in [Architecture](#-architecture):

- **From the roster file** (`tanárok.js`, repo root): `node importer.js` — wipes and re-inserts everything, idempotent.
- **From the school's Excel export**: upload it through the admin panel — validated, becomes a draft, publish it when you're happy with the preview.

### Environment variables

| Variable | Purpose |
|---|---|
| `SUPABASE_URL`, `SUPABASE_ANON_KEY`, `SUPABASE_SERVICE_KEY` | Supabase connection — service key is server-side only, never in client code |
| `ADMIN_PASSWORD` | Admin login |
| `ADMIN_PATH` | Admin panel path segment |
| `TIMEZONE` | Defaults to `Europe/Budapest` |
| `SUPPORT_MAIL_API_KEY`, `SUPPORT_MAIL_FROM`, `SUPPORT_MAIL_TO` | Optional — forwards support-form submissions by email (Resend API); without it, messages are still stored and visible in the admin panel |

---

## ✅ Testing & CI

```bash
npm test          # full suite: Node tests + PHP tests
npm run test:php  # PHP tests only
```

150+ PHP assertions test the pure logic (time-window math, timetable parsing, caching, validation) without hitting the network. GitHub Actions ([`ci.yml`](.github/workflows/ci.yml)) runs the whole suite on every push and pull request, with PHP explicitly installed in the runner — a missing PHP install fails the build loudly instead of silently skipping those tests.

---

## 🚀 Deployment (Render.com)

1. Push to GitHub.
2. Render → **New → Blueprint** → point it at this repo — it picks up [`ticky-backend/render.yaml`](ticky-backend/render.yaml) automatically (start command, worker count, which env vars to ask for).
3. Fill in the environment variables listed above.
4. Deploy.

Render's free dyno spins down after 15 minutes of inactivity; the corridor display keeps a periodic ping running so the screen doesn't show a cold start. `/api/admin/diagnosztika` reports whether OPcache and the worker pool are actually active on the running instance.

---

## 🧠 How I built this

A few decisions worth explaining, because they came up in the thesis defense:

**Why Supabase and not just PostgreSQL on Render?**
Render's free Postgres expires after 90 days. Supabase free is genuinely free indefinitely, and the Row Level Security + REST API I get for public reads without writing a query layer is a real win.

**Why PHP and not Node/Python?**
Render runs this with `php -S` as a one-line start command — no build step, no framework. For an API this small, anything else would have been over-engineering. A `Dockerfile` exists too (for portability to hosts other than Render), but the live deployment uses Render's native PHP runtime with explicit OPcache flags on the start command, not the Docker image.

**Why "wipe and re-import" for the roster, but a versioned draft/publish flow for the school's own Excel?**
Two different trust levels. The roster file (`tanárok.js`) is something I control and can regenerate cleanly, so wipe-and-reimport is fine. The school's own Excel export is lossy and occasionally inconsistent — importing it straight into the live table would risk showing a broken timetable to the whole school mid-upload. The draft/publish flow means a bad import just doesn't get published; the live version stays untouched until someone explicitly approves the preview.

**How is the admin panel secured?**
It started as a hidden URL path, on the theory that the real threat model was "a curious student in the URL bar," not a serious attacker. Once other schools became a realistic possibility, that stopped being enough — it's now a proper login (server-side sessions, CSRF tokens on every state-changing request, rate-limited login attempts), with the hidden path kept as an extra layer on top, not the only one.

**What I'd do differently next time:**
- Add WebSocket / SSE updates instead of 30-second polling
- Write the backend in TypeScript with proper typed responses
- Design the multi-school question (one Supabase project per school vs. a real multi-tenant schema) before the first external school, not after
- Set up an actual Supabase backup strategy before real people depend on the data — the free tier has no point-in-time recovery

---

## 🤖 AI-assisted development

I used AI tools (mainly Claude, Anthropic) throughout the project. Being honest about how is more useful than pretending I didn't.

**Where it helped:**
- Drafting the initial Supabase SQL schema (then reviewed and tightened by hand)
- Generating Tailwind boilerplate for the room cards
- Suggesting the structure for the time-window "what lesson is on now?" function
- Diagnosing a real production bug in the timetable importer: a grid cell like `2. 301 VG` (a language-group split) was being read as room `"2"`, silently swallowing 3 of 4 group lessons and producing ~200 false teacher-conflict warnings across the real school timetable. Fixing the parser and re-running it against the actual data turned that into the correct lesson count with far fewer, genuine conflicts.
- Writing this README, the test suite, and the CI setup

**Where I had to override or double-check it:**
- The first version of the "current lesson" function it suggested didn't handle the gap between lessons correctly (it returned the *previous* lesson during break time). I caught it by manually testing during an actual break — a test case for exactly that exists now.
- It kept suggesting a JS frontend framework (React/Vue) when the project clearly didn't need one. I stuck with vanilla JS + Tailwind on purpose.
- More than once it stated something as verified when it wasn't (e.g. claiming a file's structure matched expectations without actually opening it). I now expect a "here's what I ran, here's the output" answer, not just a confident claim.

**My takeaway:** AI is a fast pair-programmer that doesn't get tired of boilerplate, but it confidently produces wrong answers at the edges (time math, off-by-one errors, "I checked this" claims that turn out to be assumptions). Trust nothing without seeing it actually run.

---

## 🗺️ Roadmap

**Shipped:**
- [x] GitHub Actions CI — runs on every push
- [x] Automated test suite (150+ PHP assertions + Node tests) for the time-window and timetable-parsing logic
- [x] Versioned timetable import with a validation report and a draft/publish flow
- [x] Mobile-responsive layout pass across every page

**Planned:**
- [ ] Server-Sent Events for live updates instead of polling
- [ ] Scheduled Supabase backup, since the free tier has no point-in-time recovery
- [ ] A repeatable deployment path for a second school (see [`docs/uj-iskola-telepitese.md`](docs/uj-iskola-telepitese.md)) — and eventually a real multi-tenant schema if enough schools join to justify it
- [ ] A test-status view inside the admin panel, so a broken deploy is visible without opening GitHub Actions
- [ ] Lyukasóra notifier (notify when a class has a free hour mid-day)
- [ ] Dark/light theme toggle
- [ ] i18n — English version of the UI for international visitors

---

<div align="center">
Built with ☕ by Dávid Kiss(https://github.com/Davedka) · Mátészalka, HU
Backend developer — looking for a junior role

📧 dkiss0478@gmail.com · 🌐 [davedka.github.io/weboldal](https://davedka.github.io/weboldal)

</div>
