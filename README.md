# ReceiptLens AI — AI Receipt & Expense Tracker Micro-SaaS

**ReceiptLens AI** is a production-grade, standalone Laravel 12 Micro-SaaS application that automates expense tracking using **Google Gemini Vision (`gemini-3.5-flash-lite`)**. Users upload receipt photos (or test built-in realistic sample receipts), review extracted merchants, taxes, categories, and line items in a split-screen editor, analyze spending across interactive dashboards, export audit-ready CSVs, and integrate mobile apps via a protected **Laravel Sanctum REST API V1**.

---

## Key Features

- **Gemini Vision OCR (`app/Services/ReceiptScannerService.php`):**
  - Base64-encodes uploaded receipts (`JPG`, `PNG`, `WEBP`) and sends structured JSON-schema prompts to the Gemini Vision API via Laravel's `Http` facade.
  - Extracts `merchant_name`, `transaction_date` (`YYYY-MM-DD`), `currency`, `subtotal`, `tax_amount`, `total_amount`, `suggested_category`, and itemized `items[]`.
  - Clean exception handling (`ReceiptScanException`), defensive JSON parsing, and automatic category resolution.
- **Drag-and-Drop Scanner + 3 Built-In Sample Receipts:**
  - Interactive Alpine.js drag-and-drop uploader with live image preview and scanning state overlay.
  - Three realistic thermal receipt images (`public/samples/`) so recruiters and clients can test the complete extraction workflow in one click—even before configuring a live `GEMINI_API_KEY`.
- **Split-Screen Review & Confirm Editor:**
  - Sticky, zoomable original receipt preview on the left; editable form + dynamic Alpine.js line-item table on the right.
  - Adding, editing, or removing items automatically recalculates item totals, subtotal, and grand total.
  - Multi-table writes (`expenses` + `expense_items`) are wrapped in `DB::transaction()`.
- **Analytics Dashboard & Native PHP CSV Export:**
  - **3 KPI Cards:** This Month Spend (with MoM % delta), Total Logged Spend, and Average Receipt Value with Top Category.
  - **Chart.js Doughnut Chart** & category progress breakdown dynamically filtered by search, category, and date range.
  - **Expense Detail Modal:** Click any ledger row to inspect the receipt photo, itemized breakdown, notes, and delete controls.
  - **Native PHP CSV Export:** Streamed UTF-8 BOM `fputcsv` export respecting active dashboard filters.
- **Mobile-Ready Sanctum REST API V1:**
  - Token issuance (`POST /api/v1/auth/token`), AI receipt scanning (`POST /api/v1/receipts/scan`), and paginated expense retrieval (`GET /api/v1/expenses`) built for future Flutter mobile clients.
  - Built-in web UI (`/api-access`) to mint and revoke Sanctum personal access tokens.

---

## Tech Stack

| Layer | Technology |
| :--- | :--- |
| **Backend** | Laravel 12 (PHP 8.2 / 8.3+), MySQL 8 |
| **AI Vision Engine** | Google Gemini API (`gemini-3.5-flash-lite`, configurable via `GEMINI_MODEL`) via Laravel `Http` facade |
| **Frontend** | Blade, Tailwind CSS v4, Alpine.js, Chart.js, Vite 6 |
| **Authentication & API** | Session Auth + One-Click Demo Login, Laravel Sanctum V1 REST API |
| **Testing** | PHPUnit 11 (SQLite in-memory feature tests with `Http::fake()`) |

---

## Architecture Flow

```text
┌────────────────────────────┐      ┌──────────────────────────────────────┐
│  Web UI / Flutter Mobile   │─────▶│  ReceiptScanController / API V1      │
│  (JPG / PNG / WEBP Upload) │      │  Validates & Stores Receipt Image    │
└────────────────────────────┘      └──────────────────┬───────────────────┘
                                                       │
                                                       ▼
                                    ┌──────────────────────────────────────┐
                                    │  App\Services\ReceiptScannerService  │
                                    │  • Base64 encodes image              │
                                    │  • Calls Gemini Vision API           │
                                    │  • Parses & normalizes strict JSON   │
                                    └──────────────────┬───────────────────┘
                                                       │
                                                       ▼
                                    ┌──────────────────────────────────────┐
                                    │  Split-Screen Review & Confirm UI    │
                                    │  • Zoomable receipt + Alpine.js rows │
                                    │  • User verifies & submits expense   │
                                    └──────────────────┬───────────────────┘
                                                       │
                                                       ▼
                                    ┌──────────────────────────────────────┐
                                    │  DB::transaction() Atomic Persistence│
                                    │  • Inserts into `expenses`           │
                                    │  • Inserts rows into `expense_items` │
                                    └──────────────────┬───────────────────┘
                                                       │
                                                       ▼
                                    ┌──────────────────────────────────────┐
                                    │  Dashboard Analytics & CSV Export    │
                                    │  • KPIs + Chart.js + Filtered Ledger │
                                    └──────────────────────────────────────┘
```

---

## Local Installation Steps

### Prerequisites
- PHP 8.2+ (PHP 8.3+ recommended) with `pdo_mysql`, `gd`, `fileinfo`, `mbstring`, `openssl`, `curl`
- Composer 2.x
- Node.js 20+ & npm
- MySQL 8.0+ (e.g., Laragon, Herd, or Docker)

### Setup Instructions

1. **Clone the repository and enter the directory:**
   ```bash
   cd ai-receipt-tracker
   ```

2. **Install PHP & JavaScript dependencies:**
   ```bash
   composer install
   npm install
   ```

3. **Configure environment variables:**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
   Update `.env` with your local MySQL credentials and Gemini API key:
   ```dotenv
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=db_ai_receipt_tracker
   DB_USERNAME=root
   DB_PASSWORD=

   GEMINI_API_KEY=your_google_gemini_api_key_here
   GEMINI_MODEL=gemini-3.5-flash-lite
   ```

4. **Create the MySQL database (`db_ai_receipt_tracker`), run migrations, seed demo data, and link storage:**
   ```bash
   php artisan migrate --seed
   php artisan storage:link
   php artisan receipts:generate-samples
   ```

5. **Build frontend assets and start the server:**
   ```bash
   npm run build
   php artisan serve
   ```
   Open [http://127.0.0.1:8000](http://127.0.0.1:8000) in your browser.

---

## One-Click Demo Login Info

On the `/login` page, click the **"One-Click Demo Login"** button to sign in immediately as a pre-seeded user with **15 realistic USD expenses**, itemized line items, and full analytics charts.

- **Email:** `demo@receiptlens.ai`
- **Password:** `password`

> **Tip:** If you haven't added a `GEMINI_API_KEY` yet, you can still click any of the **3 "Try Sample Receipt"** buttons on `/receipts/scan` to experience the complete AI Review & Confirm workflow in transparent Demo Preview mode. Once `GEMINI_API_KEY` is set in `.env`, both custom uploads and sample receipts call the live **Gemini Vision API** (`gemini-3.5-flash-lite`).

---

## Sanctum REST API V1 Endpoints

| Method | Endpoint | Auth | Description |
| :--- | :--- | :--- | :--- |
| `POST` | `/api/v1/auth/token` | Public | Exchange `email` + `password` for a Sanctum Bearer token |
| `POST` | `/api/v1/receipts/scan` | `auth:sanctum` | Upload multipart `receipt_image` (+ optional `auto_save=1`) for Gemini Vision extraction |
| `GET` | `/api/v1/expenses` | `auth:sanctum` | List paginated user expenses (filterable by `search`, `category_id`, `date_from`, `date_to`) |
| `POST` | `/api/v1/expenses` | `auth:sanctum` | Store a confirmed expense with nested `items[]` |
| `GET` | `/api/v1/expenses/{id}` | `auth:sanctum` | Retrieve a single expense with category and line items |
| `DELETE` | `/api/v1/auth/token` | `auth:sanctum` | Revoke the current Sanctum Bearer token |

---

## Running Automated Tests

```bash
php artisan test
```
