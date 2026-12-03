# Roadmap: code → diagram → code

Date: 2026-12-03. Status: proposal, not yet implemented.

## Goal

Read the business logic of an existing Laravel application as a diagram, change the diagram, and have an
AI assistant change the code to match.

![Code to diagram to code loop](images/code-diagram-loop.svg)

The AI works at development time only. The application never reads these files at run time.

## Principles

- The AI writes the diagram file from the code. Nobody declares fields or vocabularies by hand first.
- One business process per file. A whole application in one file cannot be read.
- Every step says where in the code it comes from. What the AI is not sure about is marked.
- A person approves every change before code is touched.
- "Done" means tests pass and a fresh scan matches the diagram, not that the AI says so.
- Diagram files of a scanned application belong to that application's repository. Never commit them, or
  anything else from a private project, to this repository.

## What exists today

| Loop step | Available now | Missing |
|---|---|---|
| 1. Scan | Prompt for AI assistants in `process-format.md` (writes a process, does not scan code) | A scanning prompt |
| 2. Diagram | YAML / JSON format, validator with line numbers, diagram view | A pointer from a step to the code |
| 3. Edit | Editor with text and diagram, autosave, undo / redo, export | Precise rules next to plain titles |
| 4. Diff | The uploaded original and the working copy are both stored | Comparing them |
| 5. Change code | Nothing needed inside the app | A change request prompt |
| 6. Verify | Nothing | Comparing a new scan with v2 |

## Phases

```mermaid
flowchart TD
    P0["Phase 0: try the loop by hand"] --> D{"Does the new scan match?"}
    D -- no --> F["Fix the prompts or note what the format lacks"]
    F --> P0
    D -- yes --> P1["Phase 1: format version 2"]
    P1 --> P2["Phase 2: diff and change request"]
    P2 --> P3["Phase 3: verification"]
    P3 --> P4["Phase 4: MCP server"]
    P4 --> P5["Phase 5: Composer package"]
```

### Phase 0: try the loop by hand (no code changes here)

Take one small process with several conditions, for example what happens after a failed payment.

1. Ask the AI to scan it into format version 1. Put the code location and the exact rule in the step's
   `description`, which the format already allows.
2. Upload the file, read the diagram, check it against the code.
3. Change one threshold and add one condition. Export.
4. Give the AI both files and their diff (`git diff --no-index v1.yaml v2.yaml`).
5. Run the tests. Scan again in a new session that has not seen v2, and compare.

Done when: one real change went all the way round, and there is a written list of what the scan missed and
what the format could not express.

### Phase 1: format version 2

Candidates, to be confirmed by the phase 0 list:

| Addition | Why |
|---|---|
| `source` (file, class, method) on a step | Go from a card to the code; match steps between scans |
| `rule` on conditions and cases | `title` stays plain, `rule` holds the exact comparison |
| `uncertain` flag with a note | Logic hidden in vendor code, events, observers, middleware, configuration |
| `scanned_commit` on the file | Refuse to apply a diagram to code that has moved on |
| `trigger` on the file | A process starts from a webhook, request, job or schedule |
| Free `channel`, or none | `email`, `phone`, `sms`, `meeting` are CRM words |
| Link to another process | Keep files small when one service calls another |

Version 1 files stay valid. Validator, JSON Schema, serializer, cards and the format guide change together.

Done when: the phase 0 process is rewritten in version 2 and every step has a `source`.

### Phase 2: diff and change request

- Compare the original with the working copy: steps added, removed, changed; links redirected.
- Show it on the diagram.
- Export a change request in Markdown: the diff, the code locations, and the instruction to write tests.

Done when: the AI can make the change from the exported request alone, with the repository open.

### Phase 3: verification

- Upload a new scan next to the approved v2 and list the differences.
- Match steps by `source` and type, not only by step key, which an AI may name differently each time.
- Record the result: matches, differs, or could not check.

Done when: a change deliberately left half done is reported as a difference.

### Phase 4: MCP server

The AI client (Claude Code, Cursor) reads the code. The server does not analyse PHP; it keeps the format,
the versions and the comparison. [`laravel/mcp`](https://laravel.com/docs/mcp) supports local servers.

| Tool | Does |
|---|---|
| `get_format` | Returns the format and the scanning rules |
| `validate` | Checks a document |
| `save_diagram` | Stores a scan as a new version, never overwriting |
| `get_diagram` | Returns a version |
| `diff` | Compares two versions |
| `report_result` | Stores the outcome of applying and verifying a change |

Done when: the whole loop runs from the AI client, with the human editing in the browser.

### Phase 5: Composer package

For now this stays a standalone repository. Later: `composer require --dev ...` inside the scanned
application, with diagram files in its own `docs/flows/`. Keep the process code (`App\Processes`) free of
CRM dependencies from now on, so it can be moved.

## Not planned

- Running processes (a workflow engine).
- AI deciding anything while the application runs.
- Scanning a whole application in one go.

## Open questions

- Does the customer timeline (the CRM part) stay as a demo, or is it removed?
- Does the name "FlowLine CRM" still fit?
- Where do versions live once this is a package: files in git only, or also a database?

`PROJECT_BRIEF.md` still describes the original CRM concept and should be updated once these are decided.
