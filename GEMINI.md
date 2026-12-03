# Hisabboi (হিসাববই) — Project Context for Gemini

**Project:** Multi-Tenant SaaS POS & Business ERP (Laravel + Vite + Tailwind CSS v4 + Alpine.js)  
**Purpose:** Token-efficient reference loaded automatically at session start. Keep responses concise and follow the conventions below.

---

## 1. Live API & Authentication
- **Live API Base URL:** `https://hisabboi.isslsolutions.com/api/v1`
- **Auth Mechanism:** Laravel Sanctum (`auth:sanctum`) Bearer Token
- **Required Headers:**
  - `Accept: application/json`
  - `Content-Type: application/json`
  - `Authorization: Bearer <token>` (for all protected routes)
- **Access & Plan Middleware:**
  - `auth:sanctum`: Authenticated user routes (accessible even if subscription expired: profile, logout, notices, subscription).
  - `subscription`: Active subscription required (POS, products, categories, brands, sales, customers, expenses).
  - `pro.plan`: Pro / Unlimited plan required (Halakhata, suppliers, purchases, reports).
  - `role:owner`, `role:owner,manager`, `role:superadmin`: Role-restricted endpoints.
- **Multi-Tenancy:** Business data is isolated via `BelongsToBusiness` global scope. Never query across tenants unless inside `superadmin` context.

---

## 2. Folder Structure & Tech Stack
- `app/Http/Controllers/Api/` — RESTful API v1 controllers (`AuthController`, `PosController`, `ProductController`, `SaleController`, `CustomerController`, `HalakhataController`, etc.)
- `routes/api.php` — Canonical source of all `/api/v1` routes
- `resources/views/` — Blade templates
- `resources/css/app.css` — Tailwind CSS v4 (`@import 'tailwindcss';`, `@theme` with `--font-sans: 'Instrument Sans', ...`)
- `resources/js/` — Vite + Alpine.js (`^3.17.5`) + Axios
- `lang/` — Localization files (Bangla & English)

### Design & UI Preferences
- **CSS Framework:** Tailwind CSS v4 (`@tailwindcss/vite`) — use utility classes; avoid custom CSS unless necessary.
- **Interactivity:** Alpine.js for lightweight reactive UI components.
- **Typography & Language:** Bilingual (Bangla + English). Ensure clean rendering for both Bangla and English text (`Instrument Sans` + system Bangla/Unicode-friendly sans-serif fallback).
- **UI Style:** Clean, fast, mobile-responsive POS/ERP layouts suited for Bangladeshi SMEs.

---

## 3. Brief API v1 Reference
Full route definitions: `routes/api.php` (if `api-docs.md` is added later, refer to it for request/response payloads).

| Group | Access | Key Endpoints (`/api/v1/...`) |
| :--- | :--- | :--- |
| **Auth & Public** | Guest | `POST /login`, `POST /login/google`, `POST /register`, `POST /forgot-password`, `POST /reset-password`, `GET /plans`, `GET /helpline`, `GET /languages/{locale?}`, `GET /manual` |
| **Account & Billing** | `auth:sanctum` | `GET /profile`, `POST /logout`, `GET /notices`, `GET /subscription`, `GET /subscription/status`, `POST /subscription/purchase` |
| **Dashboard & POS** | `subscription` | `GET /dashboard/summary`, `GET /pos`, `GET /pos/search`, `POST /pos/checkout` |
| **Inventory & Sales** | `subscription` | `apiResource /products`, `GET /products/{product}/barcode`, `apiResource /categories`, `apiResource /brands`, `GET/DELETE /sales`, `GET /sales/{sale}/receipt` |
| **Customers & Expenses** | `subscription` | `apiResource /customers`, `POST /customers/{customer}/pay-due`, `GET/POST/DELETE /expenses`, `GET/POST /expenses/categories` |
| **Halakhata** | `pro.plan` | `/halakhata/dashboard`, `/halakhata/events`, `/halakhata/ledger` (`collect`, `receipt/{payment}`, `import-csv`), `/halakhata/communication`, `/halakhata/templates`, `/halakhata/reports` |
| **Suppliers & Purchases** | `pro.plan` | `apiResource /suppliers`, `GET/POST /purchases` (`index`, `store`, `show`) |
| **Reports** | `pro.plan` + `owner,manager` | `GET /reports`, `GET /reports/export`, `GET /reports/print` |
| **Staff & Settings** | `owner` | `GET /staff/activity`, `/staff` CRUD + roles/permissions/toggle, `GET/POST /settings`, `PUT /settings/password` |
| **SuperAdmin** | `superadmin` | `/superadmin/dashboard`, `/businesses/{business}`, `/plans`, `/roles`, `/helpline`, `/notices`, `/languages` |

---

## 4. Working Guidelines
- Check `routes/api.php` or the specific controller before assuming payload fields or validation rules.
- Keep diffs minimal and follow existing Laravel conventions in `app/` and `routes/`.
- Use `php artisan test` (or targeted test files) to verify backend changes, and `npm run build` / `npm run dev` for Vite/Tailwind assets.
