# Technical Requirements Document (TRD)

**Project:** Astha Grocery — A Responsive Online Grocery Shopping Web Application  
**Course:** CSE 3210 — E-commerce and Web Programming Project Lab  
**Source Baseline:** [Astha_Grocery_Project_Proposal.pdf](../Astha_Grocery_Project_Proposal.pdf)  
**Related Docs:** [PRD.md](./PRD.md) · [PROJECT_STRUCTURE.md](./PROJECT_STRUCTURE.md)  
**Document Version:** 1.0  
**Last Updated:** 22 December 2026

---

## 1. System Architecture

Astha Grocery follows the **three-tier web architecture** defined in Proposal Section 5:

```mermaid
flowchart LR
    subgraph Client["Presentation Tier (Browser)"]
        UI["HTML5 + CSS3 (Mobile-First)"]
        JS["Vanilla JS (Fetch API, UI, Validation)"]
    end

    subgraph Server["Application Tier (Apache + PHP)"]
        Pages["Storefront Pages (index, products, cart, checkout)"]
        Admin["Admin Panel (/admin/*)"]
        API["JSON Endpoints (/api/*)"]
        Core["Shared Core (config, auth, cart, helpers)"]
    end

    subgraph DB["Data Tier (MySQL / MariaDB)"]
        Tables[("users, categories, products,\ncart_items, orders, order_items")]
    end

    UI <--> Pages
    UI <--> Admin
    JS <--> API
    Pages --> Core
    Admin --> Core
    API --> Core
    Core <-->|"PDO Prepared Statements\n(utf8mb4)"| Tables
```

### Design Principles
- **Zero Build Step:** No Node/bundler required; edit and refresh directly on XAMPP Apache.
- **Root-Entry XAMPP Compatibility:** `index.php` sits at the project root so `http://localhost/ecommarce_project/` works without virtual-host changes. Sensitive folders (`config/`, `includes/`, `database/`) are blocked from direct HTTP access via `.htaccess`.
- **PHP 7.4–8.3 Portable:** Uses standard PHP syntax and PDO with `utf8mb4` so every team member's XAMPP installation runs identically.
- **Server-Side Source of Truth:** Prices, stock availability, totals, and permissions are always verified server-side in PHP/MySQL, never trusted from client inputs.

---

## 2. Technology Stack

| Layer | Technology | Rationale (Proposal Alignment) |
|---|---|---|
| Markup | HTML5 (Semantic) | Accessibility (WCAG 2.1), SEO, lightweight |
| Styling | CSS3 (Custom Properties, Flexbox, Grid) | Responsive mobile-first design with zero framework overhead |
| Client Script | Vanilla JavaScript (ES6+) | Fast load (<3s), progressive enhancement for cart/search/UI |
| Back-end | PHP 8.x (compatible with 7.4+) | Free, built into XAMPP, easy to learn and deploy |
| DB Driver | PDO (`pdo_mysql`) | Parameterized queries (SQL injection defense), transactions |
| Database | MySQL 8.0 / MariaDB 10.4+ | Reliable relational storage, bundled with XAMPP |
| Local Server | XAMPP (Apache + MySQL) | Zero-cost local dev stack |
| Tooling | VS Code, Git & GitHub, Figma | Collaboration, version control, UI reference |

---

## 3. Database Schema (ERD & Table Design)

The proposal specifies 5 core tables (`users`, `categories`, `products`, `orders`, `order_items`). We add **`cart_items`** to support persistent logged-in carts (matching the benchmark capability noted in Section 2 of the proposal).

```mermaid
erDiagram
    USERS ||--o{ ORDERS : places
    USERS ||--o{ CART_ITEMS : owns
    CATEGORIES ||--o{ PRODUCTS : contains
    ORDERS ||--|{ ORDER_ITEMS : includes
    PRODUCTS ||--o{ ORDER_ITEMS : referenced_by
    PRODUCTS ||--o{ CART_ITEMS : stored_in

    USERS {
        int id PK
        varchar name
        varchar email UK
        varchar phone
        varchar password_hash
        text address
        enum role "customer | admin"
        timestamp created_at
    }
    CATEGORIES {
        int id PK
        varchar name
        varchar slug UK
        text description
        varchar image_url
        tinyint is_active
        timestamp created_at
    }
    PRODUCTS {
        int id PK
        int category_id FK
        varchar name
        varchar slug UK
        text description
        varchar unit
        decimal price
        decimal discount_price
        int stock_qty
        varchar image_url
        tinyint is_daily_deal
        tinyint is_best_seller
        tinyint is_active
        timestamp created_at
        timestamp updated_at
    }
    CART_ITEMS {
        int id PK
        int user_id FK
        int product_id FK
        int quantity
        timestamp created_at
    }
    ORDERS {
        int id PK
        int user_id FK
        varchar order_number UK
        varchar customer_name
        varchar customer_phone
        text delivery_address
        text notes
        enum payment_method "cod"
        decimal subtotal
        decimal delivery_fee
        decimal total_amount
        enum status "pending | confirmed | processing | out_for_delivery | delivered | cancelled"
        timestamp created_at
        timestamp updated_at
    }
    ORDER_ITEMS {
        int id PK
        int order_id FK
        int product_id FK
        varchar product_name
        decimal unit_price
        int quantity
        decimal line_total
    }
```

### Key Integrity & Indexing Rules
- **Character Set / Engine:** `InnoDB` + `utf8mb4_unicode_ci` (supports Bengali text if added later).
- **Money Precision:** `DECIMAL(10, 2)` for all prices, fees, and totals (never `FLOAT`).
- **Historical Snapshot:** `order_items` stores `product_name` and `unit_price` at order time so later product edits/price changes never corrupt past invoices.
- **Unique Constraints:** `users.email`, `categories.slug`, `products.slug`, `orders.order_number`, and composite `(user_id, product_id)` on `cart_items`.
- **Indexes:** `products(category_id, is_active)`, `products(is_daily_deal)`, `products(is_best_seller)`, `products(name)` (search), `orders(user_id, status)`.
- **Atomic Checkout:** `orders` insert, `order_items` inserts, `products.stock_qty` decrement (checking `stock_qty >= qty`), and cart clearing execute inside a single `PDO::beginTransaction()` / `commit()` / `rollBack()` block.

Exact DDL lives in [database/schema.sql](../database/schema.sql) and starter data in [database/seed.sql](../database/seed.sql).

---

## 4. Page Routes & JSON API Endpoints

### 4.1 Customer Storefront Routes
| Route | Method | Auth | Purpose |
|---|---|---|---|
| `/index.php` | GET | Public | Home page (Hero, Categories, Daily Deals, Best Sellers, Featured) |
| `/products.php` | GET | Public | Catalog with `?category=`, `?q=`, `?deal=1`, `?best_seller=1`, `?sort=`, `?page=` |
| `/product.php` | GET | Public | Product detail view (`?slug=` or `?id=`) |
| `/cart.php` | GET/POST | Public | View cart; add/update/remove items (CSRF protected) |
| `/checkout.php` | GET/POST | Login | Delivery form + COD order submission |
| `/order-success.php` | GET | Login | Confirmation screen for placed order (`?order=<number>`) |
| `/orders.php` | GET | Login | Customer order history & expandable line items |
| `/login.php` | GET/POST | Guest | Sign in; merges session cart into DB cart |
| `/register.php` | GET/POST | Guest | Account creation (`role` forced to `'customer'`) |
| `/logout.php` | POST/GET | Login | Destroy session and redirect home |
| `/404.php` | GET | Public | Friendly not-found page |

### 4.2 Admin Panel Routes (`/admin/*` — `require_admin()`)
| Route | Method | Purpose |
|---|---|---|
| `/admin/index.php` | GET | KPI dashboard (orders, pending, products, low stock, revenue) |
| `/admin/products.php` | GET/POST | List, search, toggle status, and delete products |
| `/admin/product-form.php` | GET/POST | Add (`no id`) or edit (`?id=`) product with validation |
| `/admin/categories.php` | GET/POST | List, add, edit, and delete categories |
| `/admin/orders.php` | GET/POST | List/filter orders, view items, update order status |

### 4.3 Lightweight JSON API (`/api/*`)
| Endpoint | Method | Body / Query | Response |
|---|---|---|---|
| `/api/cart.php` | POST | `action` (`add`/`update`/`remove`), `product_id`, `quantity`, `csrf_token` | `{ ok, count, subtotal, message }` |
| `/api/search.php` | GET | `?q=<term>` (min 2 chars) | `{ ok, items: [{ id, name, slug, price, effective_price, unit, image_url }] }` |

---

## 5. Configuration & Environment

- Default development settings live in `config/config.php` (`DB_HOST=127.0.0.1`, `DB_NAME=astha_grocery`, `DB_USER=root`, `DB_PASS=''`, `DELIVERY_FEE=60.00`, `FREE_DELIVERY_THRESHOLD=1000.00`, `CURRENCY_SYMBOL=৳`).
- Machine-specific overrides go in `config/config.local.php` (copied from `config/config.example.php` and ignored by Git) so team members never overwrite each other's credentials.
- `BASE_URL` is auto-detected from `$_SERVER['SCRIPT_NAME']` so links and assets work whether hosted at `http://localhost/ecommarce_project/`, `http://localhost/astha-grocery/`, or `http://localhost:8000/`.

---

## 6. Security Architecture

| Threat | Mitigation Implemented in Boilerplate |
|---|---|
| SQL Injection | 100% PDO prepared statements with `PDO::ATTR_EMULATE_PREPARES => false` |
| XSS (Cross-Site Scripting) | Escape all dynamic HTML output via `e($value)` (`htmlspecialchars(..., ENT_QUOTES, 'UTF-8')`) |
| CSRF (Cross-Site Request Forgery) | Per-session random token verified via `hash_equals()` on all state-changing POST forms & API actions |
| Weak / Leaked Passwords | `password_hash($pw, PASSWORD_DEFAULT)` and `password_verify()` |
| Session Fixation / Hijacking | `session_regenerate_id(true)` on login; `httponly`, `samesite=Lax`, `use_strict_mode=1` |
| Privilege Escalation | Registration always assigns `role='customer'`; `/admin/*` enforces `require_admin()` on every request |
| Direct Access to Internals | `.htaccess` denies web access to `config/`, `includes/`, `database/`, `docs/` |
| Unsafe File Uploads (Admin) | Validate MIME via `finfo`, enforce extension allow-list (`jpg`, `jpeg`, `png`, `webp`), max 2 MB, randomized filename |
| Price/Stock Tampering | Checkout ignores client prices and re-reads live DB price and stock inside a SQL transaction |

> **Demo Seed Warning:** `database/seed.sql` includes sample demo credentials documented in `README.md` for local CSE 3210 testing only. Change/remove them before any public deployment.

---

## 7. Performance, Accessibility & Green Computing

- **Budget:** HTML + CSS + JS < 150 KB uncompressed per page; product images resized & compressed (target ≤ 100 KB each, WebP/JPEG).
- **Asset Delivery:** Single modular stylesheet (`assets/css/style.css`), `defer` on `<script>` tags, `loading="lazy"` on below-the-fold product images.
- **Database Efficiency:** Select only needed columns; enforce `LIMIT`/pagination on catalog & admin tables; index foreign keys and search/deal flags.
- **Accessibility:** Skip-to-content link, landmark tags (`<header>`, `<nav>`, `<main>`, `<footer>`), explicit `<label>` associations, `aria-live` flash/toast updates, `aria-label` on icon buttons, ≥ 4.5:1 contrast ratio.

---

## 8. Testing Strategy (Weeks 11–12)

| Test Area | Key Scenarios |
|---|---|
| **Functional** | Register/login/logout, search, category filter, sort, add/update/remove cart, guest→logged-in cart merge, COD checkout, stock decrement, order history, admin CRUD, order status update |
| **Negative / Edge** | Empty/invalid forms, duplicate email, quantity > stock, out-of-stock add attempt, unauthenticated `/checkout.php`, non-admin `/admin/index.php`, missing/invalid CSRF token, SQL/XSS payloads |
| **Responsive** | Chrome/Edge DevTools + real mobile at `360×800`, `768×1024`, `1024×768`, `1440×900` |
| **Performance** | DevTools Network check confirming page load < 3.0s on normal connection |
| **Compatibility** | Chrome, Edge, Firefox (desktop & mobile) |
| **Syntax Check** | `php -l` on all PHP files + MySQL import test of `schema.sql` & `seed.sql` |

---

## 9. Deployment Options

1. **Local Demo (Zero Cost — Default):** XAMPP Apache + MySQL (`htdocs/ecommarce_project/`).
2. **Free/Low-Cost Shared Hosting (Optional):** InfinityFree / cPanel PHP+MySQL host:
   - Upload files, create MySQL DB & user, import `schema.sql` (and optionally sanitized `seed.sql`).
   - Create `config/config.local.php` with production DB creds and `APP_DEBUG = false`.
   - Enforce HTTPS and rotate admin password immediately.
