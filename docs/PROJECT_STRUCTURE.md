# Project Structure & Team Conventions

**Project:** Astha Grocery — A Responsive Online Grocery Shopping Web Application  
**Related Docs:** [PRD.md](./PRD.md) · [TRD.md](./TRD.md) · [README.md](../README.md)

---

## 1. Directory & File Map

```text
ecommarce_project/
├── Astha_Grocery_Project_Proposal.pdf   # Original CSE 3210 project proposal
├── .gitignore                           # Ignores local secrets, uploads, OS/IDE files
├── .htaccess                            # Apache security defaults & 404 handler
├── README.md                            # Quickstart, XAMPP setup, demo accounts, team info
│
├── docs/                                # Engineering & academic documentation
│   ├── PRD.md                           # Product Requirements Document
│   ├── TRD.md                           # Technical Requirements Document
│   └── PROJECT_STRUCTURE.md             # This file: layout, ownership, conventions
│
├── database/                            # MySQL schema & seed data (HTTP blocked via .htaccess)
│   ├── .htaccess
│   ├── schema.sql                       # Tables, constraints, foreign keys, indexes
│   └── seed.sql                         # Sample categories, BDT products, demo users
│
├── config/                              # App config & PDO connection (HTTP blocked via .htaccess)
│   ├── .htaccess
│   ├── config.example.php               # Copy to config.local.php for local overrides
│   ├── config.php                       # Core settings, session hardening, auto BASE_URL
│   └── database.php                     # Singleton PDO connection helper (`db()`)
│
├── includes/                            # Shared PHP logic & layout partials (HTTP blocked)
│   ├── .htaccess
│   ├── helpers.php                      # e(), format_bdt(), csrf_*, flash_*, redirect(), url()
│   ├── auth.php                         # current_user(), login/logout, require_login/admin()
│   ├── cart.php                         # Guest session & DB cart sync, totals, count
│   ├── header.php                       # Shared responsive navbar, search, cart badge, flash
│   └── footer.php                       # Shared footer & JS bundle reference
│
├── api/                                 # Lightweight JSON endpoints for progressive JS
│   ├── cart.php                         # POST add/update/remove cart items
│   └── search.php                       # GET live product search suggestions
│
├── admin/                               # Protected Admin Panel (require_admin())
│   ├── _header.php                      # Admin sidebar/topbar layout
│   ├── _footer.php                      # Admin layout closing tags
│   ├── index.php                        # Dashboard KPIs & low-stock alerts
│   ├── products.php                     # Product listing, search, delete/toggle
│   ├── product-form.php                 # Create / edit product form
│   ├── categories.php                   # Category CRUD
│   └── orders.php                       # Order list, item breakdown, status updates
│
├── assets/                              # Static frontend assets
│   ├── css/
│   │   ├── style.css                    # Storefront mobile-first design system & responsive UI
│   │   └── admin.css                    # Admin panel layout & tables
│   ├── js/
│   │   ├── main.js                      # Mobile nav toggle, AJAX add-to-cart, live search, UX
│   │   └── admin.js                     # Delete confirmation, image preview, UI helpers
│   └── images/
│       ├── products/                    # Product photos (compress to <=100KB; gitignored uploads)
│       │   └── .gitkeep
│       ├── banners/                     # Hero & promotional banners
│       │   └── .gitkeep
│       └── placeholder.svg              # Lightweight default grocery placeholder graphic
│
├── index.php                            # Home page (Hero, Categories, Daily Deals, Best Sellers)
├── products.php                         # Catalog with search, category filter, sort, pagination
├── product.php                          # Single product detail page
├── cart.php                             # Shopping cart page
├── checkout.php                         # COD checkout & transactional order creation
├── order-success.php                    # Order confirmation view
├── orders.php                           # Customer order history
├── login.php                            # User login
├── register.php                         # Customer registration
├── logout.php                           # Logout endpoint
└── 404.php                              # Custom not-found page
```

---

## 2. Responsibility Mapping (By Team Member)

| Team Member | Primary Directories / Files |
|---|---|
| **Md. Shakil Ahmmed (241311192)** — *Front-end / Coordinator* | `assets/css/*`, `assets/js/main.js`, `assets/images/*`, `includes/header.php`, `includes/footer.php`, `index.php`, `product.php`, `cart.php`, `docs/*`, `README.md` |
| **Rafiul Islam Rafi (241311142)** — *Back-end / Database* | `database/*`, `config/*`, `includes/helpers.php`, `includes/auth.php`, `includes/cart.php`, `api/*`, `login.php`, `register.php`, `logout.php`, `checkout.php`, `order-success.php`, `orders.php` |
| **Md. Sanjid Alam (241311141)** — *Admin / Tester* | `admin/*`, `assets/css/admin.css`, `assets/js/admin.js`, `products.php` (search & filter), QA test execution & bug reports |

---

## 3. Coding Conventions

### PHP
- Start every entry page by loading `require_once __DIR__ . '/includes/header.php';` (or `config.php` + `database.php` + `helpers.php` + `auth.php` + `cart.php` before any HTML output if redirecting).
- **Always** escape output in templates with `e($val)`.
- **Always** use PDO prepared statements (`db()->prepare(...)` with bound parameters).
- **Always** verify CSRF tokens with `verify_csrf()` on every `POST` handler.
- Use `snake_case` for functions, variables, and SQL columns; `UPPER_SNAKE_CASE` for constants.
- Never hardcode URLs like `/ecommarce_project/...`; always use `url('products.php')` or `asset('css/style.css')`.

### HTML & CSS
- Mobile-first media queries: base styles for phones (`360px+`), enhance at `min-width: 768px` (tablet) and `min-width: 1024px` (desktop).
- Use CSS custom properties defined in `:root` of `assets/css/style.css` (colors, spacing, radius, shadows).
- Keep images optimized and always provide meaningful `alt` text and `loading="lazy"` on product grids.

### JavaScript
- No external JS framework dependencies.
- Keep forms working even if JavaScript fails (progressive enhancement).
- Read base URL / CSRF token from `<meta>` tags rendered by `includes/header.php`.

### Database
- Schema changes go in `database/schema.sql` (and document migration SQL in PR/commit message).
- Use `DECIMAL(10,2)` for money, `utf8mb4` everywhere, and `InnoDB` for transactions and foreign keys.

---

## 4. Git Workflow (Recommended)

- **Main branch:** `main` — always runnable on XAMPP.
- **Feature branches:** `feat/<member>-<short-name>` (e.g., `feat/shakil-home-ui`, `feat/rafi-checkout`, `feat/sanjid-admin-products`).
- **Commit style:** `feat:`, `fix:`, `docs:`, `style:`, `refactor:`, `test:`.
- **Never commit:** `config/config.local.php`, `.env`, debug dumps, or large uncompressed images.
