# Beauty Salon Management System (BSMS)

Professional salon management built with **Laravel 12**, inspired by the BSMS Owner Guide (SRS v1.0) and patterns from clinic & CRM projects.

## Features

- **Clients** — profiles, loyalty points, visit history
- **Services & categories** — pricing, duration
- **Appointments** — booking with **multiple services** per visit, status workflow, employee conflict detection (total duration = sum of selected services)
- **Payments** — invoices, partial payments, due tracking
- **Inventory** — products, low-stock awareness
- **Expenses** — rent, salaries, utilities (separate from revenue)
- **Reports** — revenue, expenses, profit, PDF export
- **Employees & roles** — Owner, Admin, Receptionist, Employee (Spatie Permission)
- **REST API** — Sanctum tokens for Flutter mobile (view-only appointments)

## Requirements

- PHP 8.2+
- Composer
- Node.js (for Vite assets)
- MySQL or SQLite

## Setup

```bash
cd d:\beauty_salon_system
composer install
cp .env.example .env   # configure DB if using MySQL
php artisan key:generate
php artisan migrate --seed
npm install && npm run build
php artisan serve
```

Open http://127.0.0.1:8000

### Demo accounts

| Role | Email | Password |
|------|-------|----------|
| Owner | owner@salon.test | password |
| Reception | reception@salon.test | password |
| Stylist | rana@salon.test | password |

## API (Flutter mobile)

```
POST /api/login          { "email", "password" }
GET  /api/dashboard      Authorization: Bearer {token}
GET  /api/appointments   Authorization: Bearer {token}
```

Each appointment JSON includes a **`services`** array (replacing the old single `service` object).

## Stack

- Laravel 12 + Blade + Tailwind CSS v4
- Spatie Laravel Permission
- Laravel Sanctum
- DomPDF for reports
