# Process file format

A process file describes a sales process in plain language. A person can read it, and an AI assistant can write one. The same document is valid as YAML or as JSON.

The app checks the file when you upload it and again while you edit. Errors name the field and, when the file can be read, the line to fix. The original upload is kept even when later edits are invalid.

This schema checks the shape of a file. It cannot check that every link names a step that exists, or that every step can be reached from `start`. The app checks both of those.

## Fields

| Field | Required | Notes |
|---|---|---|
| `version` | yes | Must be `1`. |
| `name` | yes | Process name. |
| `description` | no | One short paragraph. |
| `start` | yes | Key of the first step. |
| `steps` | yes | A map of at least one step. At most 200 steps. |

Step keys use only lowercase letters, digits and underscores, and are not only digits.

| Step field | Required | Notes |
|---|---|---|
| `type` | yes | `action`, `condition`, `switch`, `wait` or `end`. |
| `title` | yes | Plain-language description of the step. |
| `description` | no | Extra detail. |
| `channel` | no, action only | `email`, `phone`, `sms` or `meeting`. |
| `next` | action and wait | Key of the next step. |
| `yes` / `no` | condition | Both branches are required. |
| `cases` | switch | At least two `{ when, next }` items. |
| `duration` | wait | A number and a unit, such as `5 days` or `2 hours`. |

Loops are allowed. An `end` step has no link. A step may only use the fields of its type: `next`, `yes` / `no`, `cases`, `duration` or `channel` on any other type is an error.

## Step types

| Type | What it means | Required links |
|---|---|---|
| `action` | Something a person does, often on a channel. | `next` |
| `condition` | A yes/no question. | `yes` and `no` |
| `switch` | A choice with two or more cases. | each case has `when` and `next` |
| `wait` | Pause for a duration. | `duration` and `next` |
| `end` | The process stops. | none |

## Rules

- The file is one map with `version`, `name`, `start` and `steps`.
- `version` is `1`.
- `name` and every `title` are non-empty.
- `start` names a step that exists.
- There is at least one step and at most 200.
- Unknown root fields and unknown step fields are rejected.
- A link that does not name a step is an error. The diagram still draws, with a dashed arrow to a ghost card.
- A step that cannot be reached from `start` is a warning. The file can still be saved.
- An empty file, broken YAML or broken JSON is a syntax error and is not stored on upload.

## Example

`docs/examples/offer-follow-up.yaml`:

```yaml
version: 1
name: "Offer follow-up"
description: "What we do after sending an offer to a new lead."
start: offer_sent

steps:
  offer_sent:
    type: action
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

The same document as JSON is `docs/examples/offer-follow-up.json`.

## Common errors

| Message | What to fix |
|---|---|
| The file is empty. | The upload has no content. |
| YAML syntax error: … | Indentation or other YAML syntax. The line is the one the parser reports. |
| JSON syntax error: … | JSON syntax, including a trailing comma or a duplicate key. |
| The file must describe one process (a map with version, name, start and steps). | The root is a list or a single value. |
| The field 'version' is required. | Add `version: 1`. |
| Unsupported version '2'. Use version: 1. | Change `version` to `1`. |
| The field 'name' is required. | Add a non-empty name. |
| The field 'start' is required. | Add `start`. |
| 'start' points to unknown step '…'. | `start` must be a step key. |
| The process needs at least one step under 'steps'. | Add a `steps` map. |
| A process can have at most 200 steps; this one has N. | Split the process. |
| Step key '…' may only contain lowercase letters, digits and underscores. | Rename the step. |
| Step '…' must be a map of fields. | Write the step as fields, not a list. |
| Step '…' has no 'type'. | Set `type`. |
| Step '…' has unknown type '…'. Use one of: action, condition, switch, wait, end. | Use one of those five types. |
| Step '…' has no 'title'. | Add a title. |
| Step '…' has unknown channel '…'. Use one of: email, phone, sms, meeting. | Fix `channel`. |
| Step '…' needs a 'next' field. | Action and wait steps need `next`. |
| Step '…' points to unknown step '…'. | The link must name an existing step. |
| Condition step '…' needs both 'yes' and 'no' branches; '…' is missing. | Add the missing branch. |
| Switch step '…' needs at least two cases; it has N. | Add another case. |
| Case N of step '…' has no 'when' text. | Describe the case. |
| Case N of step '…' needs a 'next' step. | Point the case at a step. |
| Case N of step '…' points to unknown step '…'. | Fix that case link. |
| Step '…' needs a 'duration' like '5 days'. | Add `duration`. |
| Step '…' has duration '…'; write it like '5 days' or '2 hours'. | Use a number and a unit. |
| End step '…' cannot have '…'. | Remove the link from an end step. |
| Condition step '…' cannot have '…'. | A condition links only with `yes` and `no`. Remove `next`, `cases`, `duration` or `channel`. The same message names an action, wait or switch step that has a field its type does not use. |
| Step '…' has unknown field '…'. | Remove the field. |
| The field '…' is not part of the format. | Remove the unknown root field. |
| Step '…' is never reached from 'start'. | This is a warning. Link the step from the path that starts at `start`, or remove it. |

In the editor, an error line is marked in the gutter and listed as `Line N: message`. A warning is yellow. Click a row to move the cursor to that line.

## Prompt for AI assistants

```text
Write one FlowLine CRM process file in YAML only. Use version 1. Include name, start and steps. Step keys may contain only lowercase letters, digits and underscores, and must not be only digits. Each step has a type and a title. Types are action, condition, switch, wait and end. An action or a wait has next. A condition has both yes and no. A switch has at least two cases, and each case has when and next. A wait has a duration like "5 days" or "2 hours". An end has no link. An action may have an optional channel: email, phone, sms or meeting. Use at most 200 steps. Do not add fields that are not in this list: version, name, description, start, steps, type, title, description, channel, next, yes, no, cases, duration. Check that every next, yes, no and case next names an existing step, and that every step can be reached from start.
```
