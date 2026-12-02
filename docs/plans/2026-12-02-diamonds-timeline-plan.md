# Diamonds, customer Timeline and renames — Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Draw decision steps as readable diamonds, show who wrote to whom on the customer Timeline by putting the customer in the chain, and rename "Flow" → "Timeline" and "Processes" → "Diagrams" in the UI.

**Architecture:** Diamonds are a front-end change in `BlockCard.jsx` + `canvas.css`, with a shared `nodeSize()` in `canvas/layout.js` so elkjs lays out real sizes. The Timeline chain is built server-side in `App\Flow\CustomerTimeline::graph()` (pure PHP, Pest-tested) and emits small "customer turn" marker nodes that `BlockCard` draws as a round pill. Renames touch routes, Blade, Filament labels and tests; code names (`Process`, `processes` table, `/processes` URLs) stay.

**Tech Stack:** Laravel 13, Pest, Filament 4, React Flow (`@xyflow/react`), elkjs, Vite.

**Spec:** `docs/design/2026-12-02-diamonds-timeline-design.md`

## Global Constraints

- Code, comments, commits in English. Do not rename classes, tables, the process file format or `/processes` URLs.
- No new npm or Composer dependencies.
- Diamonds about 280×180 px; title wraps to at most 4 lines, then "…"; full title in the `title` attribute.
- Inside the diamond the label is `IF` (condition) or `SWITCH` (switch); a switch also shows `N cases`.
- `yes` handle on the left corner, `no` on the right corner; switch has one source handle on the bottom corner; target handle on the top corner.
- Timeline marker node id: `customer-{customerId}-turn-{n}`, `n` counting from 1 in chain order.
- Timeline route: `/timeline/{customer}`, name `timeline.show`; `/flows/{customer}` redirects with 301.
- UI copy: "Timeline", "Show timeline", "Diagrams", "New diagram", "No diagrams yet. Start one, or import a YAML or JSON file."
- Do not run `migrate` (no schema change is needed).
- Each task ends with its own commit; run only the touched test file while iterating, full `composer test` + `npm run build` in the last task.

## Review Focus

1. A customer with no interactions: the Timeline graph is empty (no nodes, no edges) and the page still renders. → Task 2 test `it draws nothing for a customer without interactions`.
2. An answer to an older message (not the previous step of the chain) keeps a dashed "reply" arrow; an answer that is already joined by the chain gets none. → Task 2 tests `old-message reply` and `no double arrow`.
3. Two interactions with the same `occurred_at`: chain order falls back to `id`. → Task 2 test `orders equal times by id`.
4. A condition title that is one very long word (no spaces) or 200 characters: it wraps and clamps inside the diamond, nothing spills out. → Task 1 live check step.
5. An old bookmark to `/flows/{customer}` lands on the new Timeline. → Task 4 test `redirects the old flow URL`.

---

### Task 0: Commit the work already on the branch

The working tree holds ~1,500 lines of uncommitted earlier work (customer contacts repeater, editor and canvas changes) in files this plan edits (`canvas.css`, `BlockCard.jsx`, `Diagram.jsx`). Commit it first so each task's diff stays reviewable.

- [ ] **Step 1:** Run `php artisan test` and `npm run build`. Expected: all pass, build succeeds. If something fails, stop and report; do not commit broken work.
- [ ] **Step 2:** Commit the existing changes (not the two new docs):

```bash
git add app resources routes tests
git commit -m "feat: polish process editor, canvas shell and customer contacts form"
```

### Task 1: Diamond decision steps

**Files:**
- Modify: `resources/js/canvas/BlockCard.jsx`
- Modify: `resources/js/canvas/layout.js`
- Modify: `resources/css/canvas.css:385-425` (replace the triangle `block-card--gate` rules)

**Interfaces:**
- Produces: `export function nodeSize(data: object): { width: number, height: number }` in `resources/js/canvas/layout.js`. Returns `{280, 180}` for process steps with `type` `condition` or `switch`, `{120, 44}` for `data.kind === 'customer-turn'` (used by Task 3), `{220, 110}` otherwise. `layoutGraph` uses `nodeSize(node.data)` for each ELK child instead of the fixed 220×110.

- [ ] **Step 1: Implement `nodeSize` and use it in `layoutGraph`.**
- [ ] **Step 2: Rewrite the gate branch of `BlockCard`.** For a process step whose type is `condition` or `switch`, render an article with class `block-card block-card--diamond` sized from `nodeSize`, containing:
  - an inline `<svg class="block-card__shape" viewBox="0 0 280 180" preserveAspectRatio="none">` with one `<polygon points="140,2 278,90 140,178 2,90">` (fill and stroke come from CSS, so selected = teal stroke `#0f766e`, error = red stroke `#dc2626`, ghost = dashed);
  - a text box centred in the inscribed rectangle (about 150×90): small label `IF` / `SWITCH`, the title clamped with `-webkit-line-clamp: 4`, `overflow-wrap: anywhere`, and for a switch the subtitle (`N cases`);
  - `title={data.title}` on the article;
  - the Start badge and error count kept, positioned outside the polygon (top-left of the box);
  - handles: target `Position.Top`; condition `yes` at `Position.Left` and `no` at `Position.Right`, each with a small `yes` / `no` label next to the corner; switch `case` at `Position.Bottom`.
  Keep handle ids `yes`, `no`, `case`, `next` unchanged; `Diagram.jsx` relies on them.
- [ ] **Step 3: Replace the triangle CSS** (`.block-card--gate*`) with `.block-card--diamond` rules: transparent box, no outline, polygon fill `#292524`, stroke `#57534e` 2px (`vector-effect: non-scaling-stroke`), selected/error stroke colours above, text white.
- [ ] **Step 4: Build.** Run `npm run build`. Expected: build succeeds with no errors.
- [ ] **Step 5: Live check** on `http://flowline-crm.test/processes` (Laragon running, logged in): open the "Offer follow-up" diagram (import `docs/examples/offer-follow-up.yaml` if absent). Expected: `replied` and `what_they_want` are diamonds, titles fully readable; yes/no arrows leave the left/right corners; Auto-layout gives no overlaps. Then edit `replied`'s title to a 200-character sentence and to one 60-character word: both stay inside the diamond with "…", tooltip shows the whole title. Click a diamond: teal outline; break a link: red outline. Drag from the `yes` corner to empty space: a new step is created as before.
- [ ] **Step 6: Commit.**

```bash
git add resources/js/canvas resources/css/canvas.css
git commit -m "feat: draw condition and switch steps as diamonds"
```

### Task 2: Timeline chain with customer turns (server)

**Files:**
- Modify: `app/Flow/CustomerTimeline.php`
- Test: `tests/Feature/CustomerTimelineTest.php` (replace the first two tests; keep the card-variant test)

**Interfaces:**
- Consumes: `BlockGraph::fromBlocks()`, `BlockEdge`, `Interaction::direction` cast to `App\Enums\Direction` (`Direction::Inbound` / `Direction::Outbound`).
- Produces: `CustomerTimeline::graph(Customer $customer): array{nodes, edges}`. Interaction nodes unchanged (`interaction-{id}`). Marker nodes:
  `['id' => "customer-{$c->id}-turn-{$n}", 'kind' => 'customer-turn', 'title' => $c->name, 'subtitle' => null, 'icon' => 'customer', 'date' => null, 'variant' => 'light']`.
  Edges are `['id', 'source', 'target', 'label']` with `BlockEdge::id()`; chain edges have label `null`, extra reply edges label `'reply'`. No `customer-{id}` big card node any more.

- [ ] **Step 1: Write the failing tests.** Helper in the test file: `chain(array $graph): array` returns edges as `"source>target"` strings, plus `$t = fn ($n) => "customer-{$customer->id}-turn-{$n}"` and `$i = fn ($m) => "interaction-{$m->id}"`.
  - `it draws a sent message to the customer`: one outbound email A → edges exactly `[A>turn-1]`.
  - `it draws an answered message through the customer`: outbound A, inbound B replying to A → edges exactly `[A>turn-1, turn-1>B]` (no `reply` edge).
  - `it starts with the customer when they wrote first`: inbound A → `[turn-1>A]`.
  - `it draws a full exchange`: inbound A, outbound B (reply to A), inbound C (reply to B) → `[turn-1>A, A>B, B>turn-2, turn-2>C]`; node ids in order `[turn-1, A, B, turn-2, C]`.
  - `it keeps consecutive messages of one side in a row`: outbound A, outbound B, inbound C → `[A>B, B>turn-1, turn-1>C]`.
  - `it keeps a reply arrow to an older message`: outbound A, outbound B, inbound C replying to A → chain as above plus `A>C` with label `reply`.
  - `it treats calls, sms and meetings by direction`: outbound phone A, inbound sms B → `[A>turn-1, turn-1>B]`.
  - `it orders equal times by id`: two outbound emails with the same `occurred_at` → the lower id comes first.
  - `it draws nothing for a customer without interactions`: `['nodes' => [], 'edges' => []]`.
  - `it labels the turn marker with the customer name`: marker node has `kind` `customer-turn` and `title` = customer name.
- [ ] **Step 2: Run** `php artisan test tests/Feature/CustomerTimelineTest.php`. Expected: the new tests FAIL (today's builder emits a `customer-{id}` card and a plain spine).
- [ ] **Step 3: Rewrite `CustomerTimeline::graph()`.** Interactions sorted by `occurred_at`, then `id`. Build the chain as a list of node ids:

```
chain = []; n = 0
for each interaction I in order:
    if I is inbound and (chain is empty or last(chain) is an interaction that was outbound):
        n++; push marker n
    push I
    if I is outbound and (I is the last one or the next one is inbound):
        n++; push marker n
edges = consecutive pairs of chain
for each I with reply_to_id = P (P belongs to this customer):
    pred = predecessor of I in chain; pred2 = predecessor of pred
    skip if pred == P, or pred is a marker and pred2 == P
    else add edge P -> I with label 'reply'
```

  Interaction nodes come from `BlockGraph::fromBlocks($interactions)` (ignore its own reply edges; this builder decides edges). Insert marker nodes into `nodes` in chain order.
- [ ] **Step 4: Run** `php artisan test tests/Feature/CustomerTimelineTest.php tests/Feature/FlowPageTest.php`. Expected: Timeline tests PASS; `FlowPageTest` "shows a customer flow" now fails on `customer-{id}`. Change that assertion to `"customer-{$customer->id}-turn-1"` (any non-empty timeline has at least one marker under these rules); rerun → PASS.
- [ ] **Step 5: Commit.**

```bash
git add app/Flow/CustomerTimeline.php tests/Feature/CustomerTimelineTest.php tests/Feature/FlowPageTest.php
git commit -m "feat: show the customer in the timeline chain"
```

### Task 3: Customer turn marker on the canvas

**Files:**
- Modify: `resources/js/canvas/BlockCard.jsx`
- Modify: `resources/css/canvas.css`

**Interfaces:**
- Consumes: marker nodes from Task 2 (`data.kind === 'customer-turn'`, `data.title`), `nodeSize()` from Task 1 (returns 120×44 for markers).

- [ ] **Step 1: Render the marker.** When `data.kind === 'customer-turn'`, render `<article class="block-card block-card--turn" title={data.title}>` with a round avatar holding the first letter of the title and the name truncated with an ellipsis on one line; a target handle on top and a source handle at the bottom (not connectable; the Timeline is read-only).
- [ ] **Step 2: Style** `.block-card--turn`: pill 120×44, white background, 1px `#d6d3d1` border, teal avatar `#0f766e` with white letter.
- [ ] **Step 3: Build and live check.** `npm run build`, then open a seeded customer's Timeline from Filament (Customers → row action). Expected: chain reads top to bottom, a pill with the customer's name sits after each run of our messages and before each run of theirs, reply arrows only to older messages, no overlaps after Auto-layout. Check a customer with a long name: one line with "…".
- [ ] **Step 4: Commit.**

```bash
git add resources/js/canvas/BlockCard.jsx resources/css/canvas.css
git commit -m "feat: draw customer turn markers on the timeline"
```

### Task 4: Rename Flow → Timeline and Processes → Diagrams in the UI

**Files:**
- Modify: `routes/web.php` (route + redirect), rename `app/Http/Controllers/FlowController.php` → `TimelineController.php`, move `resources/views/flows/show.blade.php` → `resources/views/timeline/show.blade.php`
- Modify: `resources/views/layouts/canvas.blade.php` (nav label `Diagrams`, active pattern `timeline`, `timeline/*`)
- Modify: `resources/views/processes/index.blade.php` (title, h1, button, empty text)
- Modify: `app/Filament/Resources/Customers/Tables/CustomersTable.php:48-49` ("Show timeline", `route('timeline.show', …)`)
- Modify: `app/Filament/Resources/Processes/ProcessResource.php` (`$modelLabel = 'diagram'`, `$pluralModelLabel = 'diagrams'`, `$navigationLabel = 'Diagrams'`)
- Modify: `app/Filament/Resources/Processes/Pages/ListProcesses.php:18` ("New diagram")
- Modify: `app/Processes/ProcessImporter.php:27` (blank template `name: New diagram`)
- Rename test: `tests/Feature/FlowPageTest.php` → `tests/Feature/TimelinePageTest.php`; modify `tests/Feature/FilamentResourcesTest.php:86-93`

- [ ] **Step 1: Write the failing tests** in `TimelinePageTest.php`: existing two tests switched to `route('timeline.show', …)`, plus `it redirects the old flow URL`: `get("/flows/{$customer->id}")` → `assertRedirect(route('timeline.show', $customer))` and status 301. In `tests/Feature/Processes/ProcessHttpTest.php` add `it calls the list Diagrams`: `get(route('processes.index'))` → `assertSee('Diagrams')`, `assertSee('New diagram')`, `assertDontSee('Processes')`. In `FilamentResourcesTest.php` the blank-start test expects name `New diagram`.
- [ ] **Step 2: Run** these three files. Expected: FAIL (route `timeline.show` not defined, old labels).
- [ ] **Step 3: Make the renames** listed under Files. Redirect: `Route::permanentRedirect('/flows/{customer}', …)` cannot fill the parameter, so use `Route::get('/flows/{customer}', fn (Customer $customer) => redirect()->route('timeline.show', $customer, 301))` inside the same auth group. Leave the `#flow-root` id and `flow.jsx` file name as they are (internal).
- [ ] **Step 4: Run** the three files again. Expected: PASS. Then `grep -rni "show flow\|>Processes<\|'Processes'\|New process" app resources routes` returns nothing user-visible.
- [ ] **Step 5: Full verification.** `php artisan test` → all pass; `npm run build` → succeeds. Live: sidebar shows "Diagrams", Filament shows "Diagrams" in its nav and "Show timeline" on customers, `/flows/1` lands on `/timeline/1`.
- [ ] **Step 6: Commit** (include the spec and this plan).

```bash
git add -A app resources routes tests docs/design/2026-12-02-diamonds-timeline-design.md docs/plans/2026-12-02-diamonds-timeline-plan.md
git commit -m "feat: rename flow to timeline and processes to diagrams in the UI"
```

### Task 5: Branch review

- [ ] **Step 1:** Run a fresh whole-branch review (requesting-code-review skill, new subagent) against `main`. Fix confirmed findings, rerun the affected tests, commit fixes. Report findings and fixes to Rafał. Do not push without his word.
