<div align="center">

<img src="https://res.cloudinary.com/aeweoxuv/image/upload/v1794684602/image_1.svg" alt="TataKula logo" height="90">

<h1>TataKula</h1>

<p><em>Integrated operational management, POS, catering production, and raw material supply chain system for Warung Nasi &amp; Katering Elan Putra (WNEP).</em></p>

<p>
  <img src="https://img.shields.io/badge/Laravel-13-FF2D20?style=for-the-badge&logo=laravel&logoColor=white" alt="Laravel 13">
  <img src="https://img.shields.io/badge/Livewire-4-FB70A9?style=for-the-badge&logo=livewire&logoColor=white" alt="Livewire">
  <img src="https://img.shields.io/badge/Tailwind_CSS-4-06B6D4?style=for-the-badge&logo=tailwindcss&logoColor=white" alt="Tailwind CSS">
  <img src="https://img.shields.io/badge/PostgreSQL-4169E1?style=for-the-badge&logo=postgresql&logoColor=white" alt="PostgreSQL">
  <img src="https://img.shields.io/badge/Pest_PHP-390_Tests-F28D1A?style=for-the-badge&logo=pestphp&logoColor=white" alt="Pest PHP (390 Tests)">
</p>

</div>

## Overview

TataKula modernizes the daily food and beverage and catering operations of Warung Nasi & Katering Elan Putra. It connects the front-line POS cashier, the catering production schedule, and the kitchen's raw material purchasing in a single reactive Laravel monolith. Every sale automatically deducts ingredient stock based on each menu's recipe, so inventory always matches what was actually sold.

Raw materials are bought in market units (`kg`, `karung`, and so on) and consumed in recipe grams. TataKula converts between them automatically, recalculates the dynamic Cost of Goods Sold (HPP) of every affected menu whenever a purchase price changes, and raises margin alerts when profitability drops. Customer credit (`kasbon`) is tracked in a strict append-only receivable ledger with enforced credit limits, all backed by a normalized 14-table PostgreSQL schema.

## Interface Preview

### Owner Executive Dashboard

![Owner Executive Dashboard](https://github.com/user-attachments/assets/cb518c41-0215-4bec-a678-bfe2bd12bdc3)

## Feature Gallery

<table>
  <tr>
    <td align="center" width="50%">
      <b>Role-Based Login Screen</b><br>
      <img src="https://github.com/user-attachments/assets/c4a383d2-4b6a-4da1-8596-47a78bb121a6" alt="Role-Based Login Screen"><br>
      <i>Branded sign-in that routes each role to its own home screen.</i>
    </td>
    <td align="center" width="50%">
      <b>POS Cashier Terminal</b><br>
      <img src="https://github.com/user-attachments/assets/e71dfcf3-df63-482d-af5f-e000a60f668b" alt="POS Cashier Terminal"><br>
      <i>Split-screen catalog and cart with instant cash change and keyboard shortcuts.</i>
    </td>
  </tr>
  <tr>
    <td align="center" width="50%">
      <b>Catering &amp; Production Schedule</b><br>
      <img src="https://github.com/user-attachments/assets/cce60d1c-ccea-4f7a-893d-60405f19d4d8" alt="Catering and Production Schedule"><br>
      <i>Catering orders and their kitchen production status in one schedule.</i>
    </td>
    <td align="center" width="50%">
      <b>Append-Only Receivable &amp; Kasbon Ledger</b><br>
      <img src="https://github.com/user-attachments/assets/4994d291-7f91-43a5-9b10-5d26bc6dfb49" alt="Append-Only Receivable and Kasbon Ledger"><br>
      <i>Customer credit history that can never be edited, only appended.</i>
    </td>
  </tr>
  <tr>
    <td align="center" width="50%">
      <b>Raw Materials &amp; Unit Conversion</b><br>
      <img src="https://github.com/user-attachments/assets/40747c0f-c379-4fd5-845b-1ed763842ee8" alt="Raw Materials and Unit Conversion"><br>
      <i>Market units converted to recipe grams, with low-stock badges.</i>
    </td>
    <td align="center" width="50%">
      <b>Menu Catalog &amp; Dynamic HPP Margin</b><br>
      <img src="https://github.com/user-attachments/assets/0c662a77-9114-41ee-893f-f35654342aab" alt="Menu Catalog and Dynamic HPP Margin"><br>
      <i>Cost of goods and margin health recalculated from live ingredient prices.</i>
    </td>
  </tr>
</table>

## Key Features

- **Real-Time Owner Dashboard & Excel Export (`.xlsx`):** Revenue, gross profit, cash flow, top menus, and inventory valuation at a glance, with sales, stock, and receivable reports exportable to `.xlsx`.
- **High-Speed POS Cashier Terminal:** Reactive menu catalog and cart, automatic recipe-based stock deduction, and PDF receipt and note generation.
- **Catering Order & Kitchen Production Tracker:** Catering orders move through `Menunggu` → `Diproses` → `Terkirim`, visible to cashier and kitchen alike.
- **Append-Only Receivable & Kasbon Ledger:** Enforced per-customer credit limits, installment payments, and an immutable audit trail of every debit and credit.
- **Raw Material Inventory & Automated Unit Conversion:** Market units like `kg` and `karung` are converted to recipe `gram`, with price history and low-stock badges.
- **Dynamic Recipe HPP & Margin Health Alerts:** Each menu shows a `Sehat`, `Waspada`, or `Bahaya` indicator that updates when ingredient prices change.
- **Role-Based Access Control (RBAC):** Tailored navigation and route guards for Owner, Cashier, and Kitchen staff.
- **Automated Quality Assurance:** 390 Pest PHP feature and unit tests with 1,423 assertions.

## Role-Based Access Control (RBAC) & Operational KPIs

### Role Matrix

| Module | Owner (Pemilik) | Cashier (Kasir) | Kitchen Staff (Dapur) |
| :--- | :---: | :---: | :---: |
| Executive Dashboard & Financials | Full Access | — | — |
| POS Cashier Terminal | Full Access | Full Access | View Only |
| Catering Orders & Production | Full Access | Full Access | View & Update Status |
| Receivable & Kasbon Ledger | Full Access | Full Access | — |
| Raw Materials Inventory | Full Access | — | Full Access |
| Kitchen Procurement | Full Access | — | Full Access |
| Menu Recipes & HPP | Full Access | — | Full Access |
| Staff Management & Excel Export | Full Access | — | — |

### Operational KPI Targets

| KPI | Target |
| --- | --- |
| POS transaction speed | `≤ 30s` |
| Inventory & receivable ledger accuracy | `100%` / `0%` variance |
| System availability | `≥ 99.5%` |
| Automated test coverage | `390 Tests / 100% Pass` |

## Tech Stack & Project Structure

### Technology Stack

- [Laravel 13](https://laravel.com): application framework, with [Fortify](https://laravel.com/docs/fortify) for authentication
- [Livewire 4](https://livewire.laravel.com) and [Flux UI](https://fluxui.dev): reactive components
- [Tailwind CSS 4](https://tailwindcss.com): styling, plus [Alpine.js](https://alpinejs.dev) for instant client-side interactions
- [PostgreSQL](https://www.postgresql.org): primary database
- [Pest PHP](https://pestphp.com): testing
- [Laravel Pint](https://laravel.com/docs/pint): code style
- [Chart.js](https://www.chartjs.org), [DomPDF](https://github.com/barryvdh/laravel-dompdf), [Spatie Simple Excel](https://github.com/spatie/simple-excel), and [Cloudinary](https://cloudinary.com): charts, PDF, Excel, and image storage

### Project Directory Layout

```text
tata-kula/
├── app/
│   ├── Actions/          # Single-responsibility business logic (Pos, Hpp, Ledger, ...)
│   ├── Enums/            # Roles, statuses, categories
│   ├── Http/             # Controllers and middleware
│   ├── Livewire/         # Thin Livewire components per module
│   ├── Models/           # Eloquent models
│   ├── Providers/        # Gates and service providers
│   └── Services/         # Excel, PDF, and Cloudinary media services
├── config/
├── database/
│   ├── factories/
│   ├── migrations/
│   └── seeders/
├── public/
├── resources/
│   ├── css/
│   ├── js/
│   └── views/            # Blade and Livewire views, PDF templates
├── routes/
├── tests/
│   ├── Feature/
│   └── Unit/
├── composer.json
├── package.json
└── README.md
```

## Local Setup & Demo Access

### Prerequisites

- PHP 8.3+
- Composer
- Node.js & npm
- PostgreSQL 15+

### 1. Clone the Repository

```bash
git clone [https://github.com/pnjikrniaakbr/tata-kula.git](https://github.com/pnjikrniaakbr/tata-kula.git)
cd tata-kula
```

### 2. Install Dependencies

```bash
composer install
npm install
```

### 3. Environment & Database Configuration

```bash
cp .env.example .env
php artisan key:generate
```

Update the database section of `.env` for PostgreSQL:

```env
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=tatakula
DB_USERNAME=postgres
DB_PASSWORD=your_password
```

Optionally set `CLOUDINARY_URL` to enable image uploads. Then migrate and seed:

```bash
php artisan migrate --seed
```

### 4. Run the Development Server

```bash
composer run dev
```

Or run `php artisan serve` and `npm run dev` in two terminals. Open `http://localhost:8000`.

### 5. Demo Credentials

| Role | Email | Password |
| --- | --- | --- |
| Owner (Pemilik) | `owner@elanputra.com` | `password` |
| Cashier (Kasir) | `kasir@elanputra.com` | `password` |
| Kitchen Staff (Dapur) | `kitchen@elanputra.com` | `password` |

## License

Developed for academic research and operational management at Warung Nasi & Katering Elan Putra (WNEP). All rights reserved © 2026 TataKula.
