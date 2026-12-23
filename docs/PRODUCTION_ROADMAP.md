# Astha Grocery — Production-Ready Roadmap & Architecture Audit

**Role:** Senior Frontend Developer, UI/UX Designer & Full-Stack PHP/XAMPP Architect  
**Project:** Astha Grocery (CSE 3210, Varendra University — HTML5, CSS3, Vanilla JS, PHP 8.x, MySQL 8.0)  
**Date:** 23 December 2026  
**Related Docs:** [PRD.md](./PRD.md) · [TRD.md](./TRD.md) · [page.txt](../page.txt) · [menu_subpages_routing.txt](./menu_subpages_routing.txt)

---

## 1. Executive Project Understanding

Astha Grocery is a **three-tier, zero-build-step, root-entry PHP + MySQL** grocery e-commerce platform designed for Bangladeshi neighborhood stores running on **XAMPP** (Apache + MySQL) with **Cash on Delivery (COD)** ordering.

It currently has:
- **Frontend:** Responsive 11-section homepage (`index.php`), floating category sidebar + flush dark sub-nav + 5-slide hero slider, 2D duotone vector Trust KPIs & category cards, professional catalog (`products.php`), editorial Product Detail Page (`product.php`), dedicated sub-pages (`deals.php`, `best-sellers.php`, `about.php`, `contact.php`, `policy.php`, `privacy-policy.php`, `terms.php`, `return-policy.php`, `delivery-policy.php`, `category.php`, `wishlist.php`, `track-order.php`, `account.php`), and a complete offline static preview set under `examples/*.html`.
- **Backend:** PDO singleton (`config/database.php`), session auth (`includes/auth.php`), session+DB cart sync (`includes/cart.php`), transactional COD checkout (`checkout.php`), basic Admin Panel (`admin/*`), and GitHub Actions CI (`php -l` matrix PHP 8.1–8.3 + MySQL 8.0 smoke test).

---

## 2. Full Gap & Missing Matrix (Audit Findings)

| Area | Current Gap / Risk | Severity | Fix Status |
|---|---|---|---|
| **Auth / JWT** | No stateless JWT helper for API/SPA/mobile clients | **P1** | **Implementing (`includes/jwt.php`)** |
| **Session & Cookie** | No idle timeout (`LAST_ACTIVITY`), no absolute lifetime, no login brute-force throttle | **P0** | **Implementing (`includes/auth.php`, `config/config.php`)** |
| **JSON API** | Only `api/cart.php` and `api/search.php` existed; DB errors returned **HTML** even on JSON endpoints | **P0** | **Implementing (`json_response()`, API-aware `database.php`, `api/health.php`, `api/products.php`, `api/categories.php`, `api/auth.php`)** |
| **Routing / Apache** | `.htaccess` lacked security headers (`nosniff`, `X-Frame-Options`, `Referrer-Policy`), gzip, and static asset caching | **P1** | **Implementing (`.htaccess`)** |
| **Admin Panel** | Categories couldn't be **edited**; no **Users** list; no printable **Order Invoice**; no image preview in `admin.js`; no category filter on `admin/products.php` | **P1** | **Implementing (`admin/categories.php`, `admin/users.php`, `admin/order-print.php`, `admin/products.php`, `assets/js/admin.js`)** |
| **Product Assets** | Only 4 of 20 seed products had studio photos; remaining 16 fell back to generic `placeholder.svg` | **P1** | **Upgrading (generating `potato`, `onion`, `rice`, `oil` + clean category-colored 2D studio art fallbacks)** |
| **3D-Vibe UI Depth** | Cards, buttons, category frames, and PDP media looked relatively flat (minimal shadows, no tactile pressed states or studio halo) | **P1** | **Implementing (3D-vibe elevation tokens in `assets/css/style.css`)** |
| **Database Extensions** | `wishlist`, `coupons`, `product_reviews`, `refresh_tokens` are UI previews only (deliberately excluded from MVP proposal) | **P2** | **Documented optional SQL migration (`database/migrations/phase2_optional.sql`)** |
| **Online Payment / GPS** | Explicitly out of scope per Proposal Section 12 (COD only) | Out of Scope | Documented clearly in UI & policies |

---

## 3. Frontend → PHP / XAMPP Backend Plug-In Architecture

```mermaid
flowchart LR
    subgraph FE["Presentation Layer (SSR PHP + Static Preview / Future SPA)"]
        SSR["PHP Storefront Pages\n(index, products, product, cart, checkout)"]
        DEMO["Offline Preview Set\n(examples/*.html + localStorage)"]
        MOB["Future Mobile / SPA Client"]
    end

    subgraph API["Unified PHP Application Layer (Apache / XAMPP)"]
        CORE["Shared Core\nconfig.php · database.php · helpers.php · jwt.php"]
        AUTH["Auth & Session\nHttpOnly Cookie Session + Optional HS256 JWT"]
        REST["JSON API Endpoints (/api/*)\nhealth · auth · categories · products · search · cart"]
        ADMIN["Admin Panel (/admin/*)\nRBAC: role === 'admin'"]
    end

    subgraph DB["Data Layer (MySQL 8.0 / MariaDB)"]
        SQL[("users · categories · products\ncart_items · orders · order_items")]
    end

    SSR -->|"Session Cookie + CSRF"| CORE
    DEMO -.->|"Plug-in via fetch() + Bearer JWT / Cookie"| REST
    MOB -.->|"Bearer JWT"| REST
    REST --> AUTH
    ADMIN --> AUTH
    AUTH --> CORE
    CORE <-->|"PDO Prepared Statements"| SQL
```

### How to Plug Any Frontend into the XAMPP Backend
1. Copy `config/config.example.php` → `config/config.local.php` and set `db_host`, `db_user`, `db_pass`, and a random 32+ byte `jwt_secret`.
2. Start **Apache + MySQL** in XAMPP (or `php -S 127.0.0.1:8000` with `MySQL80`).
3. Import `database/schema.sql` and `database/seed.sql`.
4. Probe `GET /api/health.php` — must return `{"ok":true,"db":{"connected":true,...}}`.
5. All JSON endpoints accept either:
   - **Browser Session Cookie + `X-CSRF-Token` header** (default for storefront & XAMPP SSR pages), **OR**
   - **`Authorization: Bearer <jwt>`** (stateless HS256 JWT issued by `POST /api/auth.php` for headless SPA / mobile / Postman clients).

---

## 4. Auth, Session, Cookie & JWT Security Architecture

```mermaid
sequenceDiagram
    participant C as Client (Browser / App)
    participant A as POST /api/auth.php (or login.php)
    participant S as PHP Session / JWT Helper
    participant DB as MySQL users

    C->>A: Email + Password
    A->>A: Check login rate-limit (5 fails -> 5 min lockout)
    A->>DB: SELECT user WHERE email = ?
    DB-->>A: User row (bcrypt hash)
    A->>A: password_verify(pw, hash)
    A->>S: session_regenerate_id(true) + set LAST_ACTIVITY
    S-->>C: Set-Cookie: PHPSESSID (HttpOnly, SameSite=Lax, Secure on HTTPS)
    A->>S: jwt_issue(user_id, role, email, ttl=3600s)
    S-->>C: { ok: true, token: "<HS256 JWT>", user: {...} }
```

### Hardening Rules
- **Session Cookies:** `HttpOnly=true`, `SameSite=Lax`, `Secure=true` when HTTPS, `use_strict_mode=1`, `use_only_cookies=1`.
- **Session Timeouts:** `1800s` (30 min) idle timeout + `43200s` (12 hr) absolute lifetime; automatic clean logout when exceeded.
- **Brute-Force Throttle:** Tracks failed login timestamps in session; locks after 5 consecutive failures for 5 minutes (HTTP `429` on API / friendly error on form).
- **JWT Spec (`includes/jwt.php`):** Pure-PHP HS256 (`hash_hmac('sha256')` + `hash_equals()` constant-time verify), zero external Composer dependency required for XAMPP. Validates `typ`, `alg === 'HS256'`, `iat`, `nbf`, `exp`, and `iss`.
- **Secret Management:** `JWT_SECRET` read from `config/config.local.php` or `ASTHA_JWT_SECRET` env var (never hardcoded in repo; generates a local non-committed fallback secret per host when unset in dev mode).

---

## 5. REST JSON API Reference (`/api/*`)

| Endpoint | Method | Auth | Purpose |
|---|---|---|---|
| `/api/health.php` | GET | Public | Runtime readiness (PHP version, extensions, uploads writable, MySQL status + counts) |
| `/api/categories.php` | GET | Public | Active categories with live product counts |
| `/api/products.php` | GET | Public | Filtered/sorted/paginated catalog (`?category=`, `?q=`, `?deal=1`, `?best_seller=1`, `?min_price=`, `?max_price=`, `?in_stock=1`, `?sort=`, `?page=`) or single item (`?slug=` / `?id=`) |
| `/api/search.php` | GET | Public | Fast live search suggestions (`?q=`, min 2 chars) |
| `/api/cart.php` | POST | Session+CSRF / JWT | `add`, `update`, `remove` cart items; returns recalculated totals |
| `/api/auth.php` | POST/GET | Public / Bearer / Session | `action=login` (issues cookie + JWT), `action=register`, `action=logout`, `GET` returns `me` |

Every API endpoint sets `Content-Type: application/json; charset=utf-8` and returns clean JSON errors (never HTML dumps!) even when MySQL is unavailable.

---

## 6. 3D-Vibe Food E-Commerce UI/UX Design System

To elevate the storefront from clean flat 2D to a **tactile, appetizing, modern food-commerce feel** while staying lightweight (`< 3s` load):
- **Layered Elevation Tokens:** `--shadow-3d-card`, `--shadow-3d-hover`, `--shadow-3d-btn`, `--shadow-3d-btn-press`, `--rim-highlight: inset 0 1px 0 rgba(255,255,255,0.9)`.
- **Product Cards:** Soft white elevated pedestal, subtle inner rim highlight, smooth vertical hover lift (`translateY(-5px)`), image scale-up (`1.06`) with soft drop shadow under food photography, tactile raised `Add to Cart` button that physically depresses on click (`:active`), floating glass-pill badges & wishlist heart.
- **Product Detail Stage (`product.php` & `examples/product.html`):** Radial soft studio spotlight backdrop behind the product photo, soft elliptical contact shadow underneath, raised tactile `BUY NOW` & joined `ADD TO CART` buttons.
- **Category Tiles:** Elevated pastel 3D-feeling cards with floating white squircle art frames and gentle hover pop.
- **Header-to-Footer Polish:** Consistent glass-crisp sticky header, flush dark forest-green sub-nav band, overlapping floating sidebar card, balanced 5-column dark green footer.

---

## 7. Prioritized Fix & Upgrade Todo List

### P0 — Production Blockers & Security (Completed)
- [x] Fix API DB error handling so `/api/*` returns valid JSON (`503`) instead of HTML when MySQL is down (`config/database.php`, `includes/helpers.php`).
- [x] Add session idle timeout, absolute lifetime, and login brute-force throttle (`config/config.php`, `includes/auth.php`, `login.php`).
- [x] Add zero-dependency HS256 JWT helper (`includes/jwt.php`) + `JWT_SECRET` override support in `config/config.example.php`.
- [x] Add unified REST API endpoints: `api/health.php`, `api/categories.php`, `api/products.php`, `api/auth.php` + updated `api/cart.php` (Bearer JWT **or** CSRF session) & `api/search.php`.
- [x] Harden root `.htaccess` with `Authorization` header passthrough, security headers, gzip compression, and static cache headers.

### P1 — Admin Panel, 3D-Vibe UI & Assets (Completed)
- [x] Upgrade `admin/categories.php` to support **editing** existing categories + inline slug/description/active update.
- [x] Add `admin/users.php` (customer/admin directory with order count & lifetime non-cancelled COD spend).
- [x] Add `admin/order-print.php` (clean printable COD invoice / packing slip, linked from `admin/orders.php`).
- [x] Upgrade `admin/products.php` with category filter dropdown & quick inline stock update + `assets/js/admin.js` live image upload & URL preview.
- [x] Upgrade `assets/css/style.css` with **3D-vibe tactile elevation system** (product cards, buttons, category tiles, PDP studio pedestal halo, glass badges, trust strip).
- [x] Generated & GD-optimized `assets/images/theme/product-potato.jpg` (540x405, 16 KB) and created 13 studio-shaded 3D-vibe SVG illustrations (`art-onion.svg`, `art-rice.svg`, `art-oil.svg`, `art-chicken.svg`, `art-tea.svg`, plus 8 category-specific studio fallbacks) wired into `includes/components.php`, `examples/preview-core.js`, and `examples/demo.html`. (Note: image model hit quota 429 after potato; optional photo swaps can replace any `art-*.svg` later.)
- [x] Add optional Phase-2 SQL migration (`database/migrations/phase2_optional.sql`) without modifying core MVP `database/schema.sql`.

### P2 — Post-Semester Production Enhancements (Optional Roadmap)
- [ ] Run optional `database/migrations/phase2_optional.sql` (persistent `wishlists`, `coupons`, `product_reviews`, `jwt_refresh_tokens`).
- [ ] Integrate SSLCommerz / bKash / Nagad sandbox gateway (requires merchant credentials & proposal scope change).
- [ ] Add SMTP email/SMS order confirmation (`PHPMailer`).
- [ ] Add automated PHPUnit / Playwright E2E regression tests in GitHub Actions.
- [ ] Configure real domain + SSL certificate (HTTPS) + automated daily `mysqldump` backups.

---

## 8. XAMPP Production Launch Checklist
1. Install XAMPP (PHP 8.1+ / 8.2+ / 8.3+), verify `extension=pdo_mysql`, `gd`, `mbstring`, `fileinfo`, `openssl`.
2. Copy project to `C:\xampp\htdocs\astha-grocery\` (or `ecommarce_project\`).
3. Create DB via phpMyAdmin: run `database/schema.sql` then `database/seed.sql`.
4. Copy `config/config.example.php` → `config/config.local.php`; set `app_debug => false`, real DB credentials, and strong random `jwt_secret`.
5. Rotate seeded demo passwords (`admin@asthagrocery.local`) immediately via `password_hash()`.
6. Verify `GET /api/health.php` returns `{"ok":true,...}` and all smoke routes pass.
7. Enable HTTPS + set `secure` cookies automatically via reverse proxy/host SSL.
