# FlowLine CRM

FlowLine CRM is a small open-source Laravel CRM that shows every customer conversation as a visual flow. Emails, phone calls, SMS messages and meetings become cards on a vertical canvas, connected with arrows, so you can see who wrote first, what got a reply, and what is still waiting.

The data model stays ordinary: customers are companies (name, tax ID, website, address) or private people (first and last name), each with a short note on who they are, several emails and phone numbers with the person you talk to, plus a dated history of interactions. The main view is a fairly rigid, Resend-style canvas that you can still drag into place. Replies are linked to the message they answer and appear as arrows. Sales processes with yes/no conditions and multi-way choices can be drawn, imported from a descriptive YAML or JSON file, and edited without losing the uploaded original.

The project is at version 0.1.0 and is in early development. It is built with Laravel 13. Admin CRUD lives in Filament under `/admin`. The canvases are separate React views, with elkjs for layout, and are not rendered inside Filament.

## Where this is going

The goal is the full history of contact with a customer. The AI sends the messages, from its own side or from the customer's mailbox. FlowLine does not send email. It records what was sent, when, and which message a reply answers, so a person and the AI see the whole conversation in one place.

Sales processes can be edited here and handed back to the AI as YAML or JSON.

An older plan, reading application code as a diagram and changing the code to match, is described in [`docs/ROADMAP.md`](docs/ROADMAP.md). That is not this goal.

![Code to diagram to code loop](docs/images/code-diagram-loop.svg)

## Requirements

- PHP 8.4+ with the `intl`, `pdo_*`, `mbstring` extensions
- Composer 2
- Node.js 22+ with npm
- One database: MySQL 8, MariaDB 10.6+, PostgreSQL 15+, or SQLite

## Installation

```bash
git clone https://github.com/AgaricPL/flowline-crm.git
cd flowline-crm
composer install
npm install
cp .env.example .env
php artisan key:generate
```

Set the `DB_*` values in `.env`, then:

```bash
php artisan migrate --seed
composer run dev
```

`composer run dev` starts the PHP server and the Vite frontend together. You can also run `php artisan serve` and `npm run dev` in two terminals.

Upgrading an existing database: `php artisan migrate` adds the customer profile fields and fills in the first and last name of existing private customers by splitting their name at the first space ("Ada King Lovelace" becomes "Ada" and "King Lovelace"). Check one-word names afterwards: they get a first name only.

## Logging in

In local development the seeder creates `admin@example.com` with the password `password`. Change that password. Anywhere else, create an admin with `php artisan make:filament-user`. It asks for a name, an email and a password.

## Try it

- Admin panel: `http://localhost:8000/admin`
- A customer's timeline: open **Timeline** in the menu and pick a customer, or on a customer choose **Show timeline**. Direct link: `http://localhost:8000/timeline/{customer}`
- Diagrams (sales processes): `http://localhost:8000/processes`
- Example files: `docs/examples/`
- Format guide: `docs/process-format.md`

## Testing

```bash
composer test
npm run build
```

## How this project was built

Rafał designed the product and the plan (`docs/design/`, `docs/plans/`). The implementation was written with AI coding assistants following that plan, and reviewed.

## License and author

This project is released under the MIT License. See `LICENSE`. The author is Rafał Bednarek.

The product concept is in `docs/PROJECT_BRIEF.md`.
