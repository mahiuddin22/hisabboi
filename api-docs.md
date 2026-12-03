# HisabBoi (হিসাববই) — API v1 Reference

> **Purpose:** Compact, token-efficient API specification for building the HisabBoi frontend in Google AI Studio / Firebase Studio.

---

## 1. Base Configuration & Auth

- **Base URL:** `https://hisabboi.isslsolutions.com/api/v1`
- **Auth:** Laravel Sanctum (`Authorization: Bearer <token>`)
- **Default Headers:**
  - `Accept: application/json`
  - `Content-Type: application/json` (use `multipart/form-data` only for file uploads like logo/CSV)
- **Standard Response Envelope:**
  - Success: `{ "success": true, "message"?: "...", "data"?: ... }`
  - Error (`401`/`403`/`404`/`422`): `{ "success": false, "message": "...", "errors"?: { field: [...] } }`
  - `401 Unauthorized`: Clear stored token and redirect to `/login`.
  - `403` on login may return `"is_business_inactive": true` or `"is_subscription_expired": true`.

---

## 2. Public & Auth Endpoints

| Method | Endpoint | Body / Query | Key Response Fields |
| :--- | :--- | :--- | :--- |
| `POST` | `/login` | `{ login \| email \| phone, password, device_name? }` | `token`, `has_pro_plan`, `active_subscription`, `user` (`id, name, email, phone, avatar, role, role_display_name, is_superadmin, permissions`), `business` (`id, name, phone, email, currency, address, logo, invoice_footer, has_pro_plan`) |
| `POST` | `/login/google` | `{ id_token \| access_token, device_name?, shop_name? }` | Same as `/login` |
| `POST` | `/register` | `{ shop_name, name, phone, email, password, password_confirmation, address?, device_name? }` | `201`: `token`, `has_pro_plan`, `user`, `business` |
| `POST` | `/forgot-password` | `{ email }` | `success`, `message` |
| `POST` | `/reset-password` | `{ token, email, password, password_confirmation }` | `success`, `message` |
| `GET` | `/plans` | — | `data`: active non-trial plans |
| `GET` | `/helpline` | — | `data`: helpline info |
| `GET` | `/languages/{locale?}` | `locale`: `bn` or `en` (optional) | `data`: translations JSON |
| `GET` | `/manual` | — | `data`: `{ bn_pdf_url, en_pdf_url, default_pdf_url }` |

---

## 3. Authenticated Account & Subscription (`auth:sanctum`)

Accessible even if subscription is expired.

| Method | Endpoint | Body / Query | Key Response Fields |
| :--- | :--- | :--- | :--- |
| `GET` | `/profile` | — | `user`, `permissions`, `business`, `active_subscription`, `has_pro_plan`, `days_left` |
| `POST` | `/logout` | — | `success`, `message` |
| `GET` | `/notices` | — | `data`: `{ notices: [...], subscription_notice: { status, days_left?, title, message } \| null }` |
| `GET` | `/subscription` | — | `data`: `{ business, active_subscription, has_active_subscription, has_pro_plan, subscriptions, plans }` |
| `GET` | `/subscription/status` | — | `data`: `{ is_active, has_pro_plan, days_left, active_subscription, plans }` |
| `POST` | `/subscription/purchase` | `{ plan_id, billing_cycle: "monthly"\|"yearly", payment_method, transaction_id }` | `201`: `data` (subscription + `plan`) |

---

## 4. Dashboard & POS (`subscription` middleware)

| Method | Endpoint | Body / Query | Key Response Fields |
| :--- | :--- | :--- | :--- |
| `GET` | `/dashboard/summary` | — | `data`: `{ today_sales, today_cash_collected, today_sales_count, today_due_collected, today_expense, today_net_cash, month_sales, month_expense, month_gross_profit, month_net_profit, total_customer_due, total_supplier_payable, low_stock_count, low_stock_products, recent_sales, chart_dates, chart_sales, payment_ratios, active_subscription, has_pro_plan, days_left }` |
| `GET` | `/pos` | — | `data`: `{ categories, customers, products }` (top 30 active in-stock products) |
| `GET` | `/pos/search` | Query: `search` / `q` / `category_id` | `data`: matching products |
| `POST` | `/pos/checkout` | `{ items: [{ id, quantity }], paid_amount, discount?, payment_type, customer_id?, note? }` | `sale` (with `items.product`, `customer`) |

---

## 5. Inventory & Sales (`subscription` middleware)

### Products (`/products`)
- `GET /products`: Query `search, barcode, category_id, brand_id, stock_status (low_stock|out_of_stock|in_stock), low_stock, min_price, max_price, include_inactive, sort (latest|price_asc|price_desc|stock_asc|stock_desc|name_asc), per_page`
  - Response: `{ success, data: Paginator<Product>, total_products, product_limit }`
- `POST /products`: `{ name, cost_price, selling_price, stock_quantity, alert_quantity?, unit, barcode?, code?, category_id?, brand_id?, description?, is_active? }`
- `GET /products/{id}`: single product with `category, brand`
- `PUT /products/{id}`: same fields as `POST /products` (stock diff auto-adjusts FIFO)
- `DELETE /products/{id}`
- `GET /products/{id}/barcode`: `{ id, name, code, barcode, selling_price, unit, business_name, currency }`

### Categories & Brands (`/categories`, `/brands`)
- `GET /categories`, `POST /categories` (`{ name, description? }`), `GET /categories/{id}`, `PUT /categories/{id}`, `DELETE /categories/{id}`
- `GET /brands`, `POST /brands` (`{ name }`), `GET /brands/{id}`, `PUT /brands/{id}`, `DELETE /brands/{id}`

### Sales (`/sales`)
- `GET /sales`: Query `search, date, from_date, to_date, payment_status (paid|due), payment_type, user_id, min_amount, max_amount, per_page`
  - Response: `{ success, data: Paginator<Sale>, total_sales_amount }`
- `GET /sales/{id}`: Sale with `customer, user, items.product`
- `GET /sales/{id}/receipt`: Sale with `customer, user, items.product, business`
- `DELETE /sales/{id}`: Cancels sale & restores FIFO stock

---

## 6. Customers & Expenses (`subscription` middleware)

### Customers (`/customers`)
- `GET /customers`: Query `search, due_status (with_due|no_due), due_only, min_due, max_due, sort (due_desc|due_asc|name_asc|latest), per_page`
  - Response: `{ success, data: Paginator<Customer>, total_due, total_customers }`
- `POST /customers`: `{ name, phone?, email?, address?, opening_due? }`
- `GET /customers/{id}`: Customer with recent `sales` & `payments`
- `PUT /customers/{id}`: `{ name, phone?, email?, address? }`
- `DELETE /customers/{id}`: Fails (`422`) if customer has sales
- `POST /customers/{id}/pay-due`: `{ amount, payment_method, payment_date?, transaction_id?, note? }` -> `{ new_due_balance, payment }`

### Expenses (`/expenses`)
- `GET /expenses`: Query `search, date, from_date, to_date, category_id, payment_method, min_amount, max_amount, per_page`
  - Response: `{ success, data: Paginator<Expense>, today_expense, month_expense, filtered_total }`
- `POST /expenses`: `{ title, amount, expense_category_id?, date?, payment_method?, note? }`
- `GET /expenses/{id}`, `DELETE /expenses/{id}`
- `GET /expenses/categories`
- `POST /expenses/categories` (alias: `/expenses/category`): `{ name }`

---

## 7. Pro Plan Features (`pro.plan` middleware)

### Halakhata (`/halakhata/...`)
- `GET /halakhata/dashboard`: `{ totalDue, totalCollected, allTimeCollected, collectionRate, activeEventsCount, dueCustomersCount, events, topDueCustomers, recentPayments, chartLabels, chartValues, commStats }`
- `GET /halakhata/events`: Query `status (upcoming|active|completed|cancelled), per_page`
- `POST /halakhata/events`: `{ name, event_date, target_amount?, status, description?, attach_all_due? }`
- `GET /halakhata/events/{id}`, `PUT /halakhata/events/{id}`, `DELETE /halakhata/events/{id}`
- `POST /halakhata/events/{id}/attach-customers`: `{ customer_ids: [...] }`
- `GET /halakhata/ledger`: Query `search, status (all|due|paid|partial), event_id, per_page` -> `{ data: Paginator<Customer>, summary }`
- `POST /halakhata/ledger/collect`: `{ customer_id, halakhata_event_id?, amount, payment_date, payment_method (cash|bkash|nagad|rocket|bank|card), transaction_id?, note? }` -> `{ data, new_due_balance }`
- `GET /halakhata/ledger/receipt/{payment}`
- `POST /halakhata/ledger/import-csv`: `multipart/form-data` `{ csv_file, halakhata_event_id? }`
- `GET /halakhata/communication`: `{ logs, templates }`
- `POST /halakhata/communication/send`: `{ channel (sms|email), customer_ids: [...], halakhata_event_id?, template_id?, subject?, message }`
- `POST /halakhata/communication/call`: `{ customer_id, halakhata_event_id?, note?, status (completed|failed|queued) }`
- `GET /halakhata/templates`, `POST /halakhata/templates`, `PUT /halakhata/templates/{id}`, `DELETE /halakhata/templates/{id}`
- `GET /halakhata/reports`, `GET /halakhata/reports/export`

### Suppliers & Purchases (`/suppliers`, `/purchases`)
- `GET /suppliers`: Query `search, per_page` -> `{ data: Paginator<Supplier>, total_payable }`
- `POST /suppliers`: `{ name, company_name?, phone?, email?, address?, opening_balance? }`
- `GET /suppliers/{id}`, `PUT /suppliers/{id}` (`{ name, company_name?, phone?, email?, address? }`), `DELETE /suppliers/{id}`
- `GET /purchases`: Query `supplier_id, from_date, to_date, payment_status (paid|due), search, per_page` -> `{ data: Paginator<Purchase>, total_purchase_amount }`
- `POST /purchases`: `{ supplier_id, date, items: [{ product_id, quantity, unit_cost }], paid_amount, payment_method?, notes? }`
- `GET /purchases/{id}`

### Reports (`pro.plan` + `role:owner,manager`)
- `GET /reports`: Query `start_date, end_date, per_page` -> `{ start_date, end_date, summary: { total_sales, total_discount, total_due, sales_count, cost_of_goods, gross_profit, total_expenses, net_profit }, top_products, product_sales, payment_breakdown, sales, expenses }`
- `GET /reports/export`: Query `start_date, end_date` (file download)
- `GET /reports/print`: Query `start_date, end_date, type`

---

## 8. Staff & Settings (`role:owner`)

- `GET /staff/activity`: Query `user_id, date, per_page` -> `{ staff_members, online_count, offline_count, total_staff, today_logins, activities }`
- `GET /staff`: Query `search, role, status (active|inactive)` -> `{ users, user_limit, available_roles, available_permissions, permissions_grouped }`
- `GET /staff/roles`: `{ available_roles, available_permissions, permissions_grouped }`
- `POST /staff`: `{ name, email, phone?, role, password, custom_permissions_enabled?, permissions?: [...] }`
- `PUT /staff/{id}`: `{ name, email, phone?, role, password?, custom_permissions_enabled?, permissions?: [...] }`
- `PUT /staff/{id}/permissions`: `{ use_role_default?: boolean, permissions?: [...] }`
- `POST /staff/{id}/toggle`: toggles active status
- `DELETE /staff/{id}`
- `PUT /staff/roles/{customRole}`: updates role permissions
- `GET /settings`: returns `business` object
- `POST /settings`: `multipart/form-data` `{ name, phone?, email?, address?, currency, invoice_footer?, logo? }`
- `PUT /settings/password`: `{ current_password, password, password_confirmation }`
