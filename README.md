# FlowLine CRM

FlowLine CRM is a small open-source Laravel CRM that shows every customer conversation as a visual flow. Emails, phone calls, SMS messages and meetings become cards on a vertical canvas, connected with arrows, so you can see who wrote first, what got a reply, and what is still waiting.

The data model stays ordinary: customers (business or individual) with several emails and phone numbers, plus a dated history of interactions. The main view is a fairly rigid, Resend-style canvas that you can still drag into place. Replies are linked to the message they answer and appear as arrows. Sales processes with yes/no conditions and multi-way choices can later be drawn, imported from a descriptive YAML or JSON file, and kept under version history.

The project is at version 0.1.0 and is in early development. It is built with Laravel 13. Admin CRUD lives in Filament under `/admin`. The canvas is a separate React Flow view, with elkjs for layout, and is not rendered inside Filament.

## Requirements

You need PHP 8.3+, Composer 2, Node.js 22+ with npm, and a database (MySQL 8, MariaDB 10.6+, PostgreSQL 15+, or SQLite).

## Installation

```bash
git clone https://github.com/<your-account>/flowline-crm.git
cd flowline-crm
composer install
npm install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan make:filament-user
composer run dev
```

Configure the `DB_*` values in `.env` before you run the migration. The seeder loads fake demo data only. `composer run dev` starts the PHP server and the Vite frontend together. You can also run `php artisan serve` and `npm run dev` in two separate terminals.

## Getting started

Open the admin panel at `http://localhost:8000/admin` and sign in with the Filament user you created during installation. From there you can add customers, contacts and interactions. The conversation flow for a given customer is at `http://localhost:8000/flows/{customer}`. When the process builder is available, imported and edited processes will live at `http://localhost:8000/processes`.

## License and author

This project is released under the MIT License. See the `LICENSE` file. The author is Rafał Bednarek.

The full product concept, data model, architecture and a suggested implementation plan for contributors and AI coding assistants are in `PROJECT_BRIEF.md`.
