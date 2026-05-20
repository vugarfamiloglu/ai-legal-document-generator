# AI Legal Document Generator

A multi-tenant SaaS that **drafts legal documents with AI** — contracts, agreements
and policies — and then does the two things a plain template never can:

1. it explains **every clause in plain English**, and
2. it runs an **AI risk review** of the draft it just wrote, flagging clauses that
   are one-sided, ambiguous, unusually aggressive, or missing entirely.

You pick a document type, answer a short guided form, and Claude returns a clean,
clause-by-clause draft. Every draft ships with a prominent **"not legal advice"**
notice — the tool is built to be a fast, transparent starting point for a lawyer
to review, not a replacement for one.

> ⚠️ **This project generates drafts, not legal advice.** Documents produced by
> this app must be reviewed by a qualified legal professional before anyone signs
> or relies on them. The app says this to the user on every screen.

---

## Why this project is interesting

Most "document generators" are mail-merge: they paste your answers into a fixed
template. This one is different in three ways that are worth a portfolio review:

- **Structured AI output, not prose.** Claude is called with the `tool_use` API and
  *forced* to fill a strict schema (`submit_document`). The app therefore always
  receives an ordered list of clauses — each an object with legal text **and** a
  plain-English explanation — never an unpredictable wall of text.
- **The AI reviews its own work.** After drafting, the same call asks the model to
  re-read the draft as a cautious lawyer would and return a `risk_flags` list with
  severities. The result is a genuine second opinion, surfaced in the UI.
- **Responsible-AI guardrails are first-class.** The system prompt forbids the model
  from inventing statute numbers or claiming a document is enforceable, and requires
  it to mark every missing detail as a `[PLACEHOLDER]` and list it under
  `assumptions`. The UI reinforces this with a permanent disclaimer panel.

The document catalog is **data-driven**: adding a new document type is a pure-data
change in one file (`app/Support/DocumentCatalog.php`) — no new controller, route,
or view required.

---

## Features

- ✍️ **Six document types** out of the box — NDA, Service Agreement, Freelance
  Contract, Employment Offer Letter, Website Terms of Service, Privacy Policy.
- 🧩 **Guided intake forms** generated from the catalog, with the right fields per
  document type (text, long text, dropdowns, dates).
- 📜 **Clause-by-clause output** — each clause has a heading, the legal text, and a
  one- or two-sentence plain-English explanation.
- 🔍 **AI risk review** — a colour-coded panel of high / medium / low risk flags,
  each with a concrete recommendation.
- 📌 **Placeholders & assumptions** — every detail the AI had to assume or leave
  blank is listed explicitly so nothing slips through.
- 🖨️ **Print / PDF and copy-to-clipboard** — a print stylesheet renders a clean
  document (no app chrome, no annotations).
- 🏢 **Multi-tenant** — every workspace's documents are isolated by a global
  Eloquent scope; cross-tenant reads are structurally impossible.
- 🔐 **Self-contained auth** — register a workspace, sign in, sign out. No starter
  kit, no JavaScript build step.

---

## How the AI drafting works

```
Intake form  ─►  Document (status: draft)  ─►  GenerateDocument job
                                                      │
                                                      ▼
                                        LegalDocumentGenerator
                                          • builds a strict system prompt
                                          • POST /v1/messages  (Anthropic)
                                          • tool_choice forces submit_document
                                                      │
                                                      ▼
                              { document_title, summary,
                                clauses[ {heading, text, plain_english} ],
                                risk_flags[ {severity, title, detail, …} ],
                                assumptions[] }
                                                      │
                                                      ▼
                              Document (status: generated)  ─►  shown in the UI
```

`tool_choice` makes the response **deterministic in shape** — the app never has to
parse free-form text or guess where a clause begins and ends.

---

## Tech stack

| Layer        | Choice                                                              |
|--------------|---------------------------------------------------------------------|
| Framework    | Laravel 12 (slim skeleton)                                          |
| Language     | PHP 8.2+                                                            |
| Database     | SQLite by default — zero configuration; swap to MySQL/Postgres      |
| AI           | Anthropic Claude — Messages API with forced `tool_use`              |
| Async        | Laravel queue (`sync` for the demo, `database` for production)      |
| UI           | Blade + Tailwind CSS (Play CDN) — no npm, no build step             |
| Auth         | Hand-rolled session auth (no Breeze/Jetstream)                      |
| Multitenancy | `BelongsToCompany` trait — global scope + auto-stamping             |

---

## Project structure

```
app/
├─ Http/
│  ├─ Controllers/
│  │  ├─ Auth/AuthController.php      Register a workspace, sign in/out
│  │  ├─ DashboardController.php      Stats + recent documents
│  │  └─ DocumentController.php       Catalog → intake → draft → review
│  └─ Middleware/EnsureCompany.php    Auth + workspace guard
├─ Jobs/GenerateDocument.php          Queued AI drafting job
├─ Models/
│  ├─ Company.php  User.php  Document.php
├─ Services/LegalDocumentGenerator.php  The Claude integration
└─ Support/
   ├─ BelongsToCompany.php            Multi-tenant global scope
   └─ DocumentCatalog.php             Document types + intake field schemas
database/
├─ migrations/                        companies, users, cache, jobs, documents
└─ seeders/DemoSeeder.php             Demo workspace + 3 ready-to-draft documents
resources/views/
├─ layouts/   auth/   dashboard.blade.php
└─ documents/ index · create · intake · show     (show = the document + review)
routes/web.php
```

---

## Getting started

### Requirements

- PHP **8.2+** with the `pdo_sqlite` extension
- [Composer](https://getcomposer.org/)
- An [Anthropic API key](https://console.anthropic.com/) (for the drafting step)

### Installation

```bash
# 1. Clone and enter the project
git clone https://github.com/vugarfamiloglu/ai-legal-document-generator.git
cd ai-legal-document-generator

# 2. Install PHP dependencies
composer install

# 3. Environment file
cp .env.example .env
php artisan key:generate

# 4. Create the SQLite database file
#    macOS / Linux:
touch database/database.sqlite
#    Windows (CMD):
#    type nul > database\database.sqlite

# 5. Run migrations and seed the demo workspace
php artisan migrate --seed

# 6. Start the server
php artisan serve
```

Open **http://localhost:8000**.

### Add your API key

Open `.env` and set your key:

```env
ANTHROPIC_API_KEY=sk-ant-xxxxxxxxxxxxxxxxxxxxx
ANTHROPIC_MODEL=claude-sonnet-4-6
```

The app boots and is fully browsable without a key — only the **"Draft with AI"**
step needs it.

---

## Demo walkthrough

The seeder creates a workspace you can explore immediately:

| | |
|---|---|
| **Workspace** | Northwind Studio |
| **Login**     | `demo@northwind.test` |
| **Password**  | `password` |

It comes with **three documents already filled in but not yet drafted** — a Mutual
NDA, a Freelance Contract, and a GDPR Privacy Policy.

1. Sign in and open **Documents**.
2. Open any document — for example the **Non-Disclosure Agreement**.
3. Click **Draft with AI**. After ~30–60 seconds the page shows the finished draft:
   numbered clauses, a plain-English note under each one, and the **AI risk review**
   in the sidebar.
4. Try **Print / PDF** for a clean copy, or **Copy text** for the plain-text version.
5. Click **New document** to draft any of the six types from scratch.

> With `QUEUE_CONNECTION=sync` (the default) drafting runs inside the request, so
> the result is ready as soon as the page reloads — no worker process required.

---

## Production notes

- **Queue.** Set `QUEUE_CONNECTION=database` and run `php artisan queue:work` so a
  slow model call never blocks the browser. The job and tables are already in place.
- **Database.** Point `DB_CONNECTION` at MySQL or PostgreSQL — the migrations are
  portable.
- **Cost guard.** `max_tokens` is capped in `LegalDocumentGenerator`; tune it and
  the model to your budget.
- **Extending the catalog.** Add an entry to `DocumentCatalog::all()` with its
  intake fields — the form, validation, AI prompt, and review all pick it up
  automatically.

---

## Security

- `.env`, the SQLite database, `vendor/` and caches are git-ignored — **no secrets
  are committed**.
- Tenant isolation is enforced by a global Eloquent scope, not by hand-written
  `where` clauses in each query.
- All forms are CSRF-protected; the queued job bypasses the tenant scope only
  because it runs with no authenticated user, and re-checks ownership by id.

---

## Disclaimer

This software is provided for demonstration and educational purposes. Documents it
generates are **AI-produced drafts and do not constitute legal advice**. No
solicitor–client or attorney–client relationship is created by using it. Always
have a qualified legal professional review any document before it is used.

## License

Released under the [MIT License](https://opensource.org/licenses/MIT).
