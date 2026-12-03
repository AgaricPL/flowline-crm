# Diamonds, customer Timeline and renames — design

Date: 2026-12-02. Branch: `feature/mvp`. Size: a small change set (three parts, one commit each).

## Intent

Rafał opens a process and the decision steps look wrong: they are drawn as triangles and their text is
cut off. A flowchart decision is a diamond and its text must be readable. On a customer's page he wants to
see at a glance who wrote to whom: "we sent a mail to the customer", "the customer answered", "the customer
wrote first". The names should match what the pages are: the customer page is a Timeline, the process
pages are Diagrams.

## Goals

1. `condition` and `switch` steps render as real diamonds with readable titles.
2. The customer Timeline shows direction through the customer: `mail → customer`, `mail → customer → mail`,
   `customer → mail`.
3. UI names: "Flow" becomes "Timeline", "Processes" becomes "Diagrams".

## Non-goals

- Renaming code, classes, tables or the `process` file format (`Process`, `App\Processes`, `processes`
  table stay).
- Linking diagrams to customers, importing processes from code, an API for AI. See "Later".

## Anti-goals

- A diamond whose text still overflows or overlaps other cards after auto-layout.
- A Timeline where the customer appears between two of our own messages (it would read as if the
  customer wrote).

## Approaches considered

Diamonds:
- **Real diamond, larger, wrapped title (picked).** Classic flowchart look Rafał asked for.
- Rectangular card with a small diamond icon (Zapier / n8n style). Always fits text, but loses the
  flowchart look.

Timeline (Rafał picked A):
- **A. Customer in the chain (picked):** a small customer marker sits between messages where the turn
  passes to the customer.
- B. Two columns "Us" | "Customer": reads like a chat, but there is no customer node and the notation
  `mail → customer` is lost.
- C. One customer card in the middle, every message linked to it: becomes a web past ~20 messages.

## Design

### 1. Diamonds (process diagram)

- `condition` and `switch` nodes are diamonds about 280×180 px, drawn with a shape that keeps a visible
  border and the same selected (teal) and error (red) states as other cards.
- The title sits in the middle and wraps to at most 4 lines; longer text ends with "…" and the full title
  is the node's tooltip (`title` attribute) and stays editable in the step panel.
- A small label "IF" or "SWITCH" replaces the "Type · …" line inside the diamond. A switch also shows
  "N cases".
- `condition`: the `yes` handle sits on the left corner, `no` on the right corner, each with a small label.
  `switch`: one handle on the bottom corner. The target handle stays on the top corner.
- elkjs gets each node's real size (diamonds 280×180, other cards their own size), so auto-layout no
  longer overlaps diamonds with other cards. Edges from side handles leave sideways.

### 2. Customer Timeline (variant A)

Interactions are listed by `occurred_at`, then `id`. They are grouped into turns: a run of our messages
(outbound) or a run of the customer's messages (inbound). The chain is built by these rules:

- A customer marker is placed after a run of our messages, when the customer's turn follows or when the
  timeline ends: `our mail → customer`.
- If the timeline starts with the customer's message, it starts with a marker: `customer → their mail`.
- From a run of the customer's messages straight to our message, no marker: `their mail → our mail`.
- Within a run, messages link one after another.

Examples: one sent mail: `mail → customer`. Sent mail answered: `mail → customer → mail`. Customer wrote
first: `customer → mail`. A full exchange: `customer → their mail → our mail → customer → their mail`.

- The marker is a small round node with the customer's initial and name, one per customer turn
  (ids `customer-{id}-turn-{n}`). It replaces today's big customer card at the top of the chain; the
  customer's name is already the page title.
- `reply_to_id` arrows stay, labelled "reply", only when the reply is not already the next step of the
  chain (for example an answer to an older message). A reply already joined by the chain, directly or
  through one marker, gets no second arrow.
- Calls, SMS and meetings follow the same rules by their `direction`.
- Card variants stay: inbound light, outbound dark.

### 3. Names

- Route `/flows/{customer}` becomes `/timeline/{customer}` (name `timeline.show`); the old URL redirects
  permanently to the new one.
- Filament action "Show flow" becomes "Show timeline". Page titles and nav: "Timeline".
- Everything the user sees that says "Process(es)" becomes "Diagram(s)": the nav, the `/processes` list
  and editor headings, buttons ("New diagram", "Upload diagram"), the Filament resource labels. URLs
  `/processes...` stay, to avoid churn in the editor API.

## Testing

- Pest: Timeline graph for each example above (sent, answered, customer first, full exchange,
  old-message reply), written to fail against today's builder first.
- Pest: `/timeline/{customer}` renders, `/flows/{customer}` redirects; labels in Filament and pages.
- Check on the live local site (`flowline-crm.test`) with a long condition title, a switch with 3+ cases,
  auto-layout, selection and error states, and a seeded customer's Timeline.
- Full `composer test` and `npm run build` before the commits.

## Left to the builder

Exact diamond drawing technique (SVG polygon vs CSS), colours and spacing, marker size, file structure of
the new timeline builder, redirect implementation.

## Later (not in this change)

- Import diagrams from code as a Laravel Composer package: the package reads code (for example a checkout
  that chooses parcel locker or home delivery by price, or which email is sent after a Stripe subscription
  is cancelled, and when none is) and produces the same YAML/JSON file. The format will need an optional
  pointer to the code (class / method) and version sources `code` and `ai`.
- An API or MCP server so an AI can write a diagram as a new version for Rafał to review.
- Linking diagrams to customers.
