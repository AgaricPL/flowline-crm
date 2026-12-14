# FlowLine CRM — Project Brief

This document is the full product concept and working brief for FlowLine CRM. Paste it into an AI coding assistant (for example Cursor) so it can understand the project, propose a plan, and later start implementation. A short human-facing overview lives in `README.md`.

The project is at version 0.1.0 and is in early development. The license is MIT. The author is Rafał Bednarek.

## Goal and context

FlowLine CRM is a public, open-source portfolio project. It is a small Laravel CRM where customer conversations are shown as a visual flow rather than a flat activity list.

Emails, calls, SMS messages and meetings become cards on a vertical canvas, connected with arrows, so you can see who wrote first, what got a reply, and what is still waiting. The data model stays boring (plain tables). The view is visual, in the style of a modern automation-builder canvas (think Resend or Zapier editors), but for real customer conversations.

This repository must stay public and clean. Do not include proprietary code, credentials, real customer data, or material from other private projects. Start from a fresh git history. Code, comments, commits, pull requests and documentation are in English.

## Why

Most CRMs show customer history as a flat list. People think in flows: "I emailed them → they replied → I called → we booked a meeting → no answer for 5 days → follow up." FlowLine CRM makes that path visible.

## Feature scope

### MVP

- Customers (business or individual) with multiple emails and phone numbers
- Four interaction types: email, phone call, SMS, meeting
- Replies linked to the message they answer, drawn as arrows (`reply_to_id`)
- Vertical, card-based flow canvas with light / dark card variants
- Admin CRUD for customers, contacts and interactions (Filament, only under `/admin`)
- Demo data seeder (fake data only, Faker)

### Later

- Process builder: draw sales processes with conditions (if / else) and multi-way choices (switch)
- Import / export of human-readable process files (YAML / JSON)
- Version history for every imported or edited process (preview, download, restore, diff)
- Export a process as a prompt / Markdown for AI assistants
- Optional later ideas, only if agreed: email import (IMAP), SMS provider webhooks

## Tech stack

| Area | Choice | Why |
|---|---|---|
| Framework | Laravel 13 | Familiar, batteries included |
| Language | PHP 8.4+ | Required by Laravel 13 |
| Admin / CRUD | [Filament](https://filamentphp.com/) | Fast CRUD; lives only under `/admin` |
| Flow canvas | [React Flow (xyflow)](https://reactflow.dev/) | De facto standard for node editors, custom node cards, edges, drag and drop |
| Auto-layout | [elkjs](https://github.com/kieler/elkjs) | Clean vertical layout for if / switch branches |
| Styling | Tailwind CSS | Card look similar to modern automation editors |
| Build | Vite | Ships the canvas as a standalone JS island |
| Process files | YAML (+ JSON) via `symfony/yaml` | Human-readable, diff-friendly |
| Tests | Pest | Simple, readable tests |
| Frontend toolchain | Node.js 22+ and npm | Vite and the canvas assets |
| Database | MySQL 8 / MariaDB 10.6+ / PostgreSQL 15+ / SQLite | Standard Laravel options |

## Architecture

Filament is used only for CRUD and only under `/admin`. Do not mount the canvas inside a Filament page, Livewire Filament view, or the Filament layout.

The customer conversation canvas lives on its own route and its own layout, for example `/flows/{customer}`. Filament styles and scripts must never load there, so they cannot conflict with React Flow or the canvas CSS. The Filament panel only links to the canvas (a "Show flow" action is enough).

The process builder (later) lives outside Filament as well, on a route such as `/processes`.

The canvas is a Vite-built JavaScript island (React Flow + elkjs + Tailwind) embedded in a simple Laravel view/layout, not in the admin panel shell.

## Core concepts

### Block

Everything shown as a card on the canvas implements one small contract. Models do not inherit from a base card class. `Customer`, `Interaction` and `ProcessStep` implement `Block`. One renderer turns any `Block` into a card.

```php
interface Block
{
    public function blockId(): string;
    public function blockTitle(): string;
    public function blockSubtitle(): ?string;   // e.g. a shortened email subject
    public function blockIcon(): string;        // email, phone, sms, meeting, customer, condition…
    public function blockDate(): ?CarbonInterface;
    public function blockVariant(): BlockVariant; // Light | Dark
    /** @return array<int, BlockEdge> */
    public function blockEdges(): array;         // arrows to other blocks
}
```

A block has a title and a light or dark appearance variant.

### Edge (arrow)

A `BlockEdge` has a source, a target, a direction and an optional label (`"reply"`, `"yes"`, `"no"`, `"demo"`…). On the customer timeline, arrows are derived from `interactions.reply_to_id`. On a process, arrows come from step links (`next`, `yes` / `no`, or switch `cases`).

## Data model

```mermaid
erDiagram
    Customer ||--o{ CustomerContact : has
    Customer ||--o{ Interaction : "customer_id"
    Interaction |o--o{ Interaction : "reply_to_id"
    Process ||--o{ ProcessVersion : has
```

### `customers`

| Column | Type | Notes |
|---|---|---|
| `id` | bigint | Primary key |
| `type` | string | `business` or `individual` |
| `name` | string | |
| `tax_id` | string, nullable | |
| `notes` | text, nullable | |

### `customer_contacts`

A customer may have many emails and many phone numbers.

| Column | Type | Notes |
|---|---|---|
| `id` | bigint | Primary key |
| `customer_id` | bigint | Foreign key to `customers` |
| `kind` | string | `email` or `phone` |
| `value` | string | The address or number |
| `label` | string | e.g. work, private |

### `interactions`

| Column | Type | Notes |
|---|---|---|
| `id` | bigint | Primary key |
| `customer_id` | bigint | Foreign key to `customers` |
| `type` | string | `email`, `phone`, `sms`, or `meeting` |
| `direction` | string | `outbound` or `inbound` |
| `occurred_at` | datetime | When it happened |
| `channel` | string | Mailbox / SMS provider / place, as fits the type |
| `external_id` | string, nullable | e.g. SMS id or email Message-ID |
| `reply_to_id` | bigint, nullable | Self-reference; this is what draws reply arrows |
| `meta` | json | Type-specific fields (see below) |

Type-specific fields stored in `interactions.meta`:

| Type | Fields |
|---|---|
| Email | `from`, `to`, `subject`, `message_id` (sender and recipient mailbox) |
| Phone | `number`, `duration_seconds`, `summary` |
| SMS | `number`, `body`, `provider` (entered manually for now), `sms_id` |
| Meeting | `location`, `participants`, `summary` |

An email card should be able to show the date and a shortened subject. A meeting has a location. An SMS has a body, a provider system, and an external id.

### `processes`

| Column | Type | Notes |
|---|---|---|
| `id` | bigint | Primary key |
| `name` | string | |
| `current_version_id` | bigint | Points at the active `process_versions` row |

### `process_versions`

| Column | Type | Notes |
|---|---|---|
| `id` | bigint | Primary key |
| `process_id` | bigint | Foreign key to `processes` |
| `version` | int | Incrementing version number |
| `source` | string | `upload` or `editor` |
| `original_filename` | string, nullable | From an uploaded file |
| `content` | longtext | The YAML or JSON document |
| `checksum` | string | |
| `change_note` | text, nullable | |
| `created_at` | datetime | |

## Flow canvas behaviour

- Vertical layout, cards connected top to bottom, similar to modern automation editors (Resend-like).
- The layout is fairly rigid, but cards can be dragged. Auto-layout can snap the graph back with one click (elkjs).
- `+` buttons between cards insert a step (used in the process editor; the customer timeline is read-only in the MVP).
- Light / dark card variant per block.
- Read-only mode for customer timelines, edit mode for processes.
- Customer timeline arrows come from `reply_to_id`.

### Branching (process canvas)

- `condition` (if / else) has exactly two outgoing arrows: `yes` and `no`.
- `switch` has many outgoing arrows, one per case, laid out side by side.
- More than three switch cases collapse into a compact list with a horizontal scroll.

## Process step types

| Type | Role | Links |
|---|---|---|
| `action` | A thing to do (send an email, make a call, …) | `next` |
| `condition` | A yes / no question in plain language | exactly `yes` and `no` |
| `switch` | A multi-way choice | two or more `cases` (`when` + `next`) |
| `wait` | Wait for a duration | `next`, plus `duration` |
| `end` | Terminal step | none |

Titles and conditions are descriptive, not technical. Write "Did the customer reply?" rather than a coded expression.

## Process files (import / export)

A process can be uploaded from a file, previewed on the canvas, edited and saved again.

- Upload dialog: drag and drop a `.yaml`, `.yml` or `.json` file
- Validation with clear, human-readable errors (e.g. "step 'send_quote' points to unknown step 'call_back'")
- Preview before saving
- Export the current version back to YAML or JSON

The same structure is accepted as JSON. A JSON Schema lives in `docs/process.schema.json`.

## Process file format

Process files are descriptive, not technical, so a person or an AI assistant can read them.

```yaml
version: 1
name: "Offer follow-up"
description: "What we do after sending an offer to a new lead."
start: offer_sent

steps:
  offer_sent:
    type: action          # action | condition | switch | wait | end
    title: "Send the offer by email"
    channel: email
    next: wait_reply

  wait_reply:
    type: wait
    title: "Wait for a reply"
    duration: "5 days"
    next: replied

  replied:
    type: condition
    title: "Did the customer reply?"
    yes: what_they_want
    no: follow_up

  what_they_want:
    type: switch
    title: "What did the customer ask for?"
    cases:
      - when: "A demo"
        next: book_meeting
      - when: "A price"
        next: send_quote
      - when: "Something else"
        next: call_customer

  follow_up:
    type: action
    title: "Send a short follow-up"
    channel: email
    next: end

  book_meeting:
    type: action
    title: "Book a meeting"
    channel: meeting
    next: end

  send_quote:
    type: action
    title: "Send a quote"
    channel: email
    next: end

  call_customer:
    type: action
    title: "Call the customer"
    channel: phone
    next: end

  end:
    type: end
    title: "Done"
```

### Format rules

| Field | Required | Notes |
|---|---|---|
| `version` | yes | Format version, currently `1` |
| `name` | yes | Process name |
| `start` | yes | Key of the first step |
| `steps.<key>.type` | yes | `action`, `condition`, `switch`, `wait`, `end` |
| `steps.<key>.title` | yes | Plain-language description |
| `next` | for `action`, `wait` | Key of the next step |
| `yes` / `no` | for `condition` | Exactly two branches |
| `cases[]` | for `switch` | Two or more `{ when, next }` items |
| `channel` | optional | `email`, `phone`, `sms`, `meeting` |
| `duration` | for `wait` | Human-readable, e.g. `"2 days"` |

## Versioning and history

- Every upload or save creates a new version. Old versions are never overwritten.
- History shows: version number, date, source (upload / editor), original file name, change note.
- Any version can be previewed, downloaded or restored. Restoring creates a new version; it does not rewrite the past.
- A simple diff between two versions shows added, removed and changed steps.

## Seeding

For now the app uses imagined data only. A database seeder (Faker) should create a few business and individual customers, several contacts each, and a realistic chain of emails, calls, SMS messages and meetings, including some replies (`reply_to_id`) so the canvas has arrows to show. Never seed or commit real customer data.

## Testing

Use Pest. Parser, validator, versioning and important model behaviour should have tests. A basic check before a pull request is `composer test` and `npm run build`.

## How to work on this project

This section is for an AI coding assistant (or any contributor) starting work.

1. First read this brief in full. Then propose a phased implementation plan and wait for Rafał to approve it before writing code.
2. Use one branch per task, created from a fresh `main` (for example `feature/short-description`).
3. Schema changes go through Laravel migrations. Do not run `migrate` or `migrate --seed` until Rafał asks.
4. Do not run destructive git commands (force push, history rewrite, `reset --hard`, and similar).
5. Code, comments, commits, pull requests and documentation are in English.
6. Do not add scope beyond this brief without asking.
7. Prefer simple, proven patterns over clever or novel ones.

Never commit real customer data, credentials, or `.env` files. Do not merge to `main` unless Rafał explicitly says so.

Local install, once Rafał wants the app running, follows `README.md`: `composer install`, `npm install`, copy `.env.example`, `php artisan key:generate`, configure the database, `php artisan migrate --seed`, `php artisan make:filament-user`, then `composer run dev` (or `php artisan serve` and `npm run dev`).

## Suggested implementation plan (proposal)

The MVP design in `docs/design/` overrides this section. The steps below are the original proposal, kept so the brief still shows how the work was first framed.

### Phase 1 — Skeleton, Filament CRUD and seeders

Create the Laravel 13 application skeleton, Filament panel only under `/admin`, and the `customers`, `customer_contacts` and `interactions` tables via migrations. Add Filament resources for those models, including type-specific interaction fields. Add a Faker seeder with fake customers and a conversation chain that includes replies.

### Phase 2 — Customer timeline canvas

Add the `Block` interface and `BlockEdge`, implemented by `Customer` and `Interaction`. Build the Vite island with React Flow, elkjs and Tailwind. Expose `/flows/{customer}` on its own layout, outside Filament, and link it from the admin panel. Render a vertical, mostly rigid but draggable, read-only timeline with light / dark variants and arrows from `reply_to_id`.

### Phase 3 — Process builder

Add `processes` and `process_versions`. Build the `/processes` editor canvas with step types `action`, `condition`, `switch`, `wait` and `end`. Honour the branching rules: a condition has exactly two branches; a switch has many cases, and more than three cases collapse to a compact list. Support `+` buttons between cards and `ProcessStep` as a `Block`.

### Phase 4 — Import, export and versioning

Add the YAML / JSON parser (`symfony/yaml`), validator, and `docs/process.schema.json`. Add an upload dialog, preview before save, and export back to YAML or JSON. Every upload or edit stores a new version. History supports preview, download, restore (as a new version) and a simple diff.

### Phase 5 — Polish and docs

Add Pest tests for the parser, validator, versioning and core models. Keep `README.md` short and this brief accurate. Items such as exporting a process as a prompt, IMAP email import, or SMS webhooks stay out of scope until Rafał asks for them.
