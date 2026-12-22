# Astha Grocery

![CI](https://github.com/Shakil3000/AsthaOrganicFood/actions/workflows/ci.yml/badge.svg)

**A Responsive Online Grocery Shopping Web Application**  
CSE 3210 — E-commerce and Web Programming Project Lab  
Department of Computer Science and Engineering, Varendra University

Built from [Astha_Grocery_Project_Proposal.pdf](./Astha_Grocery_Project_Proposal.pdf) using **HTML5, CSS3, JavaScript, PHP, and MySQL**.

---

## Documentation

| Document | Description |
|---|---|
| [docs/PRD.md](./docs/PRD.md) | Product Requirements Document (goals, scope, user stories, KPIs, roadmap) |
| [docs/TRD.md](./docs/TRD.md) | Technical Requirements Document (3-tier architecture, ERD, routes, security, testing) |
| [docs/PROJECT_STRUCTURE.md](./docs/PROJECT_STRUCTURE.md) | Complete folder/file map, team ownership, coding & Git conventions |

---

## Quick Start (XAMPP — Recommended)

1. **Install & start XAMPP** (Apache + MySQL).
2. **Place the project** inside XAMPP's `htdocs` folder (e.g., `C:\xampp\htdocs\ecommarce_project\`).
3. **Import the database** via **phpMyAdmin** (`http://localhost/phpmyadmin`):
   - Run [database/schema.sql](./database/schema.sql) (creates `astha_grocery` and all 6 tables).
   - Run [database/seed.sql](./database/seed.sql) (loads 8 categories, 20 sample Bangladeshi grocery items, and 2 demo accounts).
4. **Optional DB config override:**  
   If your MySQL user/password differs from XAMPP defaults (`root` / empty password), copy `config/config.example.php` to `config/config.local.php` and update credentials.
5. **Open the storefront:**  
   Visit `http://localhost/ecommarce_project/` in your browser.
6. **Admin panel:**  
   Visit `http://localhost/ecommarce_project/admin/` (requires an admin login).

### Alternative: PHP Built-in Server
```powershell
php -S localhost:8000
```
*(Ensure MySQL is running and `schema.sql` + `seed.sql` are imported.)*

---

## Demo Accounts (Local Development Only)

| Role | Email | Password |
|---|---|---|
| Admin | `admin@asthagrocery.local` | `secret` |
| Customer | `customer@asthagrocery.local` | `secret` |

> **Security Note:** Change these passwords immediately (using PHP `password_hash()`) before deploying outside your local machine.

---

## Key Features Included in This Boilerplate

- **Customer Storefront:** Responsive home page (Hero, Categories, Daily Deals, Best Sellers), catalog with search/category filter/sort/pagination, product detail view, and Cash on Delivery checkout.
- **Persistent Cart:** Works for guests (PHP session) and automatically merges into MySQL `cart_items` upon login; includes AJAX add-to-cart + live search API endpoints.
- **Authentication & Orders:** Secure registration (`password_hash`), login (`session_regenerate_id`), logout, and customer order history.
- **Admin Panel (`/admin/`):** KPI dashboard with low-stock alerts, product CRUD (with validated image upload), category CRUD, and order status management.
- **Security Baseline:** PDO prepared statements, CSRF tokens on all POST forms/API calls, XSS escaping (`e()`), `.htaccess` protection for internal folders.

*Explicitly out of scope (per proposal):* online payment gateways and live delivery tracking (Cash on Delivery is used).

---

## Team Members & Responsibilities

| Member | ID | Role | Primary Area |
|---|---|---|---|
| **Md. Shakil Ahmmed** | 241311192 | Front-end Developer / Coordinator | UI design, responsive CSS/JS, storefront pages, docs |
| **Rafiul Islam Rafi** | 241311142 | Back-end & Database Developer | MySQL schema, PDO/config, auth, cart, checkout/orders |
| **Md. Sanjid Alam** | 241311141 | Admin Panel Developer / Tester | Admin CRUD, search & filter, QA testing |

**Supervisor:** Barisha Chowdhury, Lecturer, Department of CSE
