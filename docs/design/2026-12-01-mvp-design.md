# FlowLine CRM — MVP Design

Date: 2026-12-01
Author: Rafał Bednarek (decisions), drafted with Claude
Status: draft, awaiting approval
Companion documents: `README.md` and `PROJECT_BRIEF.md` (the full product concept). This design narrows
the brief to what the first release must contain and records the decisions made since the brief was written.
Where this design and the brief disagree, this design wins.

## 1. Intent and why

FlowLine CRM is a public, open-source (MIT) Laravel portfolio project by Rafał Bednarek. It must show
that he can design a product and lead its implementation end to end. The first public release is an
MVP that installs cleanly, runs, has tests, and is documented well enough that a reviewer can clone it
and try every feature in a few minutes.

Two things must visibly work in the MVP:

1. A small CRM: customers, their contacts and their conversations, with a visual timeline of each
   customer's conversation (cards with reply arrows).
2. A process file workflow: upload a YAML or JSON process file, see it validated with errors pointing at
   line numbers, see it drawn as a diagram, edit it (as text and on the diagram) with autosave and
   undo/redo, and export the result. The uploaded original is never changed.

The process file format must be documented so an AI assistant can generate valid files from it.

## 2. Goals

- Fresh Laravel application, `laravel/framework` pinned to exactly `13.40.0` (not a `^13` range).
- Filament 5 admin panel under `/admin` with its built-in login.
- CRUD for customers, customer contacts and interactions (email, phone, SMS, meeting) with
  type-specific fields.
- Demo data seeder (Faker only) including reply chains, plus a demo admin user for local use.
- Customer conversation canvas at `/flows/{customer}`: read-only, vertical, draggable cards, reply arrows,
  light/dark card variants, "auto-layout" button.
- Process pages at `/processes`: list, upload, editor with text + diagram, autosave, undo/redo, reset to
  original, export to YAML or JSON.
- A PHP process-file parser + validator that reports human-readable errors with line numbers, covered by
  Pest tests and by example files (one valid, several deliberately broken).
- `docs/process-format.md` (format guide written for humans and AI assistants, including a ready-to-use
  prompt) and `docs/process.schema.json` (JSON Schema).
- README with install steps, how to create an admin user, and how to try every feature.
- `composer test` and `npm run build` pass.

## 3. Non-goals (later, not in the MVP)

- Process version history UI (list, preview, download, restore, diff of versions).
- `+` buttons between cards on the canvas (adding a step is done through a toolbar/menu instead, see 7.5).
- Export of a process as an AI prompt / Markdown.
- IMAP email import, SMS provider webhooks.
- Roles and permissions beyond "logged in or not".
- Multi-user concurrent editing of the same process.

## 4. Anti-goals (would make it a failure even if it "works")

- Code from other projects, real customer data, credentials or `.env` in the repository.
- The canvas rendered inside Filament, or Filament assets loaded on canvas pages.
- An uploaded original file being modified or lost.
- Edits lost on page refresh, or a full page reload needed to save or to see a validation error.
- Validation rules duplicated in PHP and JavaScript (they would drift apart).
- A README that does not get a fresh clone running.

## 5. Constraints

- New, separate directory and a new git repository, e.g. `C:\laragon\www\flowline-crm`. Nothing is copied
  from `C:\laragon\www\PRACA` except `README.md`, `PROJECT_BRIEF.md` and this design/plan (into `docs/`).
- Rafał's local environment: Windows 11, Laragon, PHP 8.5 CLI, Node 22, Composer 2.10. The app and README
  must not depend on Laragon.
- Code, comments, commits and documentation in English.
- Repository: the implementer (the AI executing the plan) creates it. First commit on `main` contains only
  `README.md`, `LICENSE` (MIT), `.gitignore` and `docs/` (brief, this design, the plan). All application
  work happens on `feature/mvp`. The implementer creates the public GitHub repository `flowline-crm` with
  `gh repo create` under the account `gh` is logged into, pushes `main` and the branch, and opens one pull
  request to `main`. No force pushes or history rewrites. Do not merge to `main` without Rafał's say-so.
- Database: when the implementer first needs a database, it stops and asks Rafał to create one and fill
  the `DB_*` values in `.env`. Once he confirms, the implementer continues on its own: it may run
  `php artisan migrate --seed` (and `migrate:fresh --seed` on that database) and start the app locally
  (`composer run dev` or `php artisan serve` + `npm run dev`) to check every feature in a real browser.
  This replaces the brief's "do not run migrate until Rafał asks" for this database only.
- README install instructions are generic (any OS, any supported database), not Laragon-specific.
- Problems: if anything blocks the plan (a package version that will not resolve, including
  `laravel/framework 13.40.0`; a failing step it cannot fix; a decision not covered here), the implementer
  stops and asks Rafał what to do. It does not silently change versions or scope.
- PHP minimum is **8.4** (builder note: current `symfony/yaml` 8.x and Pest 5 require PHP ≥ 8.4; the brief's
  "8.3+" must be updated in README and the brief). *Claude's call.*
- Versions checked on Packagist / npm on 2026-12-01: laravel/framework 13.40.0 exists (latest 13.44.1);
  laravel/laravel skeleton v13.11.0; filament 5.12.x (supports Laravel 13); symfony/yaml 8.2; Pest 5.3;
  @xyflow/react 13.0; elkjs 0.12; React 19; @uiw/react-codemirror 4.25 + @codemirror/lang-yaml 6.1.
  The builder should re-verify these at the start and pin what was installed.

## 6. Approaches considered (for the process editor)

| # | Approach | Trade-off | Decision |
|---|---|---|---|
| 1 | Every change is sent to the server (AJAX/fetch, no page reload). Laravel validates it with the single PHP validator, stores it as a new revision and returns the errors. Undo/redo moves a pointer across stored revisions. | One validator, one source of truth, all tested in Pest; undo survives refresh. Text edits are saved ~500 ms after typing stops. | **Chosen by Rafał.** |
| 2 | Undo history kept in the browser; server stores only the latest state. | Simpler, but undo is lost on refresh — contradicts "save after every change so we can undo". | Rejected. |
| 3 | Approach 1 plus a JavaScript copy of the validator for instant feedback. | Errors appear instantly, but rules are written twice and drift. Local latency makes the gain negligible. | Rejected. |

Rafał's explicit requirement on top of approach 1: all saves and validation go through background
requests (fetch/AJAX); errors appear without reloading the page.

## 7. Design

### 7.1 Application layout

- `/admin` — Filament 5 panel (login at `/admin/login`). Resources: Customers (with a contacts relation
  manager), Interactions, Processes (list + upload link + "Open editor" action; no Filament edit form for
  content). Customer table and view have a "Show flow" action linking to `/flows/{customer}`.
- `/flows/{customer}` — own Blade layout, React island, read-only timeline.
- `/processes` — own Blade layout: list of processes + upload form.
- `/processes/{process}` — own Blade layout: the editor island.
- All non-Filament routes require login (`auth` middleware). Guests are redirected to the Filament login
  page (`/admin/login`). Filament CSS/JS is never loaded on these pages.
- Frontend: Vite builds two entry points (`resources/js/flow.jsx`, `resources/js/process-editor.jsx`) with
  React, React Flow, elkjs and Tailwind. A shared `resources/js/canvas/` folder holds the card component,
  edge styles and elk layout helper used by both.

### 7.2 Login and admin user

- Filament's built-in login is the only login. No registration page.
- README documents `php artisan make:filament-user` (interactive) to create an admin.
- `DatabaseSeeder` also creates `admin@example.com` / `password`, **only when `APP_ENV=local`**, and README
  says so and tells the user to change it. *Claude's call, agreed in conversation.*
- `User` implements Filament's `FilamentUser` with `canAccessPanel()` returning true for any user
  (single-tenant demo app).

### 7.3 CRM data model

As in the brief (`customers`, `customer_contacts`, `interactions` with `reply_to_id` and `meta` JSON).
Enums as PHP backed enums: `CustomerType`, `ContactKind`, `InteractionType`, `Direction`.
Interaction Filament form shows type-specific `meta` fields depending on the selected type
(email: from/to/subject/message_id; phone: number/duration_seconds/summary; SMS: number/body/provider/sms_id;
meeting: location/participants/summary). `reply_to_id` is a select limited to the same customer's
interactions that occurred earlier.

### 7.4 Block contract and customer timeline

`Block` interface, `BlockEdge` value object and `BlockVariant` enum exactly as in the brief. `Customer` and
`Interaction` implement `Block`; `ProcessStep` (a plain value object built from a parsed process document,
not an Eloquent model) implements it too. A `BlockGraph` service turns a set of blocks into the JSON that
the React island consumes: `{ nodes: [{id, title, subtitle, icon, date, variant}], edges: [{id, source,
target, label}] }`.

Timeline: the customer card at the top, then interactions ordered by `occurred_at`. Edges: customer →
first interaction (unlabelled chronological spine between consecutive interactions) plus `reply`-labelled
edges from `reply_to_id`. Variant: inbound = light, outbound = dark; customer = dark. Data is embedded in
the page as JSON (no extra API call). Read-only: cards can be dragged; positions are not saved; an
"Auto-layout" button re-runs elk.

### 7.5 Process storage, revisions and undo

Tables:

- `processes`: `id`, `name`, `original_format` (`yaml`|`json`), `current_version_id` (nullable FK),
  `working_revision_id` (nullable FK), `layout` (JSON, nullable: saved card positions), timestamps.
- `process_versions` (as in the brief): the uploaded original is stored here once as version 1,
  `source = upload`, with `original_filename`, `content`, `checksum`. Rows are never updated or deleted.
  `processes.current_version_id` points at it.
- `process_revisions` (new): `id`, `process_id`, `seq` (int, increasing per process), `content`
  (longtext — the working copy text), `is_valid` (bool), `origin` (`upload`|`text`|`diagram`|`reset`),
  `created_at`. This is the working copy and its undo stack.

Behaviour:

- Upload → parse + validate. **Invalid file: nothing is stored**; the upload form shows the errors with
  line numbers (the form submits via fetch and renders errors in place, no reload). Valid file: create the
  process, version 1, and revision `seq=1` (`origin=upload`) with identical content; redirect to the editor.
  Process name comes from the file's `name`.
- Every edit (text or diagram) → `PUT /processes/{process}/working-copy` with either `{content}` (text
  edit) or `{document}` (structured document from a diagram edit). The server validates, stores a new
  revision (even if invalid, so no keystroke is lost), sets `working_revision_id`, and returns
  `{revision: {id, seq}, content, is_valid, errors, graph, can_undo, can_redo}`.
- Undo/redo → `POST /processes/{process}/undo` / `redo` moves `working_revision_id` to the previous/next
  revision by `seq` and returns the same payload. A new edit made after an undo deletes the revisions
  after the pointer (normal editor behaviour; these are working-copy steps, not versions).
- Reset to original → creates a new revision with the original version's content (`origin=reset`), so
  the reset itself can be undone.
- Export → `GET /processes/{process}/export?format=yaml|json` downloads the current working copy as a file
  (`<slug>.yaml` / `<slug>.json`). Disabled (and rejected server-side with 422) while the working copy is
  invalid. Export does not create a version (version history is later). *Claude's call.*
- Retention: keep the latest 500 revisions per process; older ones are pruned on save. *Claude's call.*
- Card positions dragged on the process diagram are saved to `processes.layout` (debounced) and are not
  part of undo. "Auto-layout" clears them. *Claude's call.*

### 7.6 Process editor screen

```
┌────────────────────────────────────────────────────────────────┐
│ Offer follow-up            ↶ Undo ↷ Redo ⟲ Original ⬇ Export ▾ │
│                                          ● Saved / Saving… / ⚠ │
├─────────────────────┬──────────────────────────────────────────┤
│ 1 version: 1        │        [Send the offer by email]         │
│ 2 name: "Offer …"   │                  ↓                       │
│ …                   │        [Wait for a reply · 5 days]       │
│ 12 replied:         │                  ↓                       │
│ 13   type: cond…    │        [Did the customer reply?]         │
│ ⚠ Line 14: step     │          yes ↙        ↘ no               │
│   'replied' points  │   [What did they ask?]  [Follow-up]      │
│   to unknown step   │   [+ Add step]  [Auto-layout]            │
└─────────────────────┴──────────────────────────────────────────┘
```

- Left: CodeMirror 6 with line numbers and YAML/JSON highlighting (format follows the original file).
  Errors with a line are shown as gutter markers / line highlights; all errors are also listed under the
  editor; clicking one jumps to the line.
- Text edits are sent 500 ms after typing stops. A status indicator shows Saved / Saving… / Error.
  Requests are sequenced: the client ignores responses older than the latest request it sent.
- Right: React Flow diagram of the working copy. The diagram is drawn from the **parsed** document, not
  only from a valid one, so the user can delete a step on the diagram and then fix the dangling arrows
  there. *Claude's call, after the builder check.*
  - Drawing is blocked only when the text does not parse, or the root is not a map, or `steps` is
    missing or not a map. Then the last drawable diagram stays visible, dimmed, with a banner "Fix the
    errors in the text to edit the diagram", and diagram editing is disabled.
  - Everything else is drawn: a step with an unknown or missing `type` is a generic card with a warning
    badge; a link to a missing step is a dashed red arrow to a small ghost card "missing: <key>"; a missing
    or wrong `start` puts a warning on the process-settings panel. Cards with errors get a red outline and
    show their messages in the side panel.
  - Therefore `ProcessGraphBuilder` (array → graph) and the diagram-edit serialiser accept a parsed but
    invalid array. `ProcessDocument`/`ProcessStep` value objects stay strict (valid documents only) and are
    used for export and for the `Block` contract.
- Diagram editing (all four agreed operations), each one is one revision:
  1. Click a card → side panel form: title, type, channel, duration (for `wait`).
  2. Change where arrows go: in the same panel, selects for `next`, `yes`/`no`, and the switch `cases`
     (`when` text + target), with add/remove case.
  3. Add a step (toolbar "+ Add step": choose type and key; it starts unconnected) and delete a step
     (panel button; arrows pointing to it are cleared, which will surface validation errors the user then
     fixes). Changing `start` is in a small process-settings panel (name, description, start).
  4. Drag cards (positions saved to `layout`, see 7.5).
- After a diagram edit the client sends `{document}`; the server serialises it in the original format
  (YAML via `symfony/yaml` dump with stable key order and 2-space indent, or pretty-printed JSON) and returns
  the new text, which replaces the editor content. Comments in the YAML are lost in the working copy
  after a diagram edit; the original keeps them. The editor UI says so in a one-line hint. *Agreed.*
- Keyboard: Ctrl+Z / Ctrl+Y (Ctrl+Shift+Z) trigger server undo/redo when focus is not inside the text
  editor; inside the text editor CodeMirror's own undo applies to unsaved typing, and the toolbar buttons
  always use server undo. *Claude's call.*
- Branch layout: elk layered algorithm, top-to-bottom; `condition` children side by side; `switch` cases
  side by side, and with more than three cases the switch card shows its cases as a compact,
  horizontally scrollable list (from the brief).

### 7.7 Parser and validator

PHP, in `app/Processes/`:

- `ProcessParser` — turns text + format into a PHP array, or syntax errors. YAML via `symfony/yaml`
  (`ParseException` gives the line). JSON via `json_decode`; on failure use `seld/jsonlint` (already a
  Composer dependency) to get the line of the syntax error.
- `LineLocator` — maps a path such as `steps.replied.yes` to a 1-based line number in the original text
  (key scanning based on indentation for YAML, and on `"key":` occurrences inside the right object for JSON).
  Best effort: if a line cannot be found, the error has `line: null` and still a clear message.
- `ProcessValidator` — validates the array against the format rules and returns a list of
  `ValidationError { line?, path, message }`. Rules:
  - `version` required and equal to `1`; `name` required non-empty string; `start` required and must be an
    existing step key; `steps` required non-empty map.
  - Step keys: `^[a-z0-9_]+$`.
  - Each step: `type` in `action|condition|switch|wait|end`; `title` required non-empty string;
    `channel` optional, one of `email|phone|sms|meeting`.
  - `action`, `wait`: `next` required and must exist. `wait`: `duration` required, human-readable,
    matching `^\d+\s+(minute|hour|day|week)s?$`.
  - `condition`: exactly `yes` and `no`, both existing steps.
  - `switch`: `cases` list with at least two `{when, next}` items, `when` non-empty, `next` existing.
  - `end`: no outgoing links.
  - Unknown fields on a step → error ("step 'x' has unknown field 'foo'").
  - Steps not reachable from `start` → warning (shown, does not make the file invalid).
  - Maximum 200 steps; maximum upload size 512 KB.
  - Messages are human-readable, e.g. `Line 14: step 'replied' points to unknown step 'call_back'.`
- `ProcessDocument` / `ProcessStep` value objects built from a valid array, used for the graph and for
  serialisation.
- `docs/process.schema.json` describes the same structure (structural rules only; cross-references like
  "points to an existing step" are documented, not enforced by the schema). The PHP validator is the
  authority; the schema is for editors and AI assistants. A Pest test validates every valid example file
  against the schema using `opis/json-schema` as a dev-only dependency, so the schema cannot drift from
  the examples. *Claude's call.*

### 7.8 Example files

`docs/examples/`:
- `offer-follow-up.yaml` (the brief's example, valid) and `offer-follow-up.json` (same, valid).
- Invalid ones, each targeting one rule, with the expected error line documented in the test:
  `invalid-syntax.yaml`, `invalid-syntax.json`, `missing-start.yaml`, `unknown-next.yaml`,
  `condition-missing-no.yaml`, `switch-one-case.yaml`, `unknown-type.yaml`, `bad-duration.yaml`.

### 7.9 Documentation for AI

`docs/process-format.md`: purpose of the format, full field reference, the step types table, rules,
the full valid example, a list of common errors with the message the validator gives, and a copy-paste
prompt: "You are writing a FlowLine CRM process file. Follow these rules… Output only YAML." README links to it.

### 7.10 Tests (Pest)

- Parser: valid YAML/JSON; YAML and JSON syntax errors report the correct line.
- Validator: one test per rule using the example files and inline snippets, asserting message and line.
- LineLocator: nested paths, keys that appear twice in different steps.
- Revisions: upload stores version + revision 1; edit creates revision; invalid edit stored with
  `is_valid=false`; undo/redo move the pointer; edit after undo drops the redo tail; reset creates a
  revision; original version content never changes; export of invalid copy returns 422; export of
  YAML-origin process as JSON works.
- Serialisation round trip: document → YAML → parse → same document; same for JSON.
- HTTP: guests are redirected to `/admin/login` from `/flows/*` and `/processes*`; invalid upload returns
  422 JSON with errors and stores nothing; logged-in user sees the flow page for a seeded customer.
- Models: `Customer` and `Interaction` blocks and the reply edges from `reply_to_id`; seeder creates
  reply chains.
- Frontend: no JS unit test framework is required for the MVP; `npm run build` must pass. *Claude's call.*

## 8. Left to the builder

- Exact file/class names beyond those named above, controller structure, Form Requests.
- Tailwind styling details of the cards (follow the brief's "Resend-like" look; light/dark variants).
- Exact elk options, as long as the layout is top-to-bottom and branches sit side by side.
- Which CodeMirror wrapper to use (`@uiw/react-codemirror` suggested).
- Tests run on SQLite in memory; the development database is whatever Rafał configures in `.env`.

## 9. Claude's calls to check

- PHP minimum raised to 8.4.
- Local-only demo admin `admin@example.com` / `password`.
- Export only downloads; it does not create a new version.
- Invalid edits are still stored as revisions; export is blocked while invalid.
- 500-revision retention; card positions saved outside undo.
- Ctrl+Z inside the text editor is CodeMirror's own undo; toolbar buttons are server undo.
- No JS test framework in the MVP.
- The diagram is drawn and editable even when the file has errors (only a syntax error blocks it).
