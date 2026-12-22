# Product Requirements Document (PRD)

**Project:** Astha Grocery — A Responsive Online Grocery Shopping Web Application  
**Course:** CSE 3210 — E-commerce and Web Programming Project Lab (B.Sc. in CSE, 6th Semester, Section D)  
**Institution:** Varendra University, Department of Computer Science and Engineering  
**Supervisor:** Barisha Chowdhury, Lecturer, Dept. of CSE  
**Source Baseline:** [Astha_Grocery_Project_Proposal.pdf](../Astha_Grocery_Project_Proposal.pdf) (Submitted: 03 December 2026)  
**Document Version:** 1.0  
**Last Updated:** 22 December 2026

---

## 1. Executive Summary

**Astha Grocery** is a lightweight, low-cost, mobile-first online grocery shopping platform built for small local grocery businesses and customers in Bangladesh. While large platforms (Chaldal, Daraz, Shwapno) demonstrate strong user expectations around category browsing, promotions, search, and quick checkout, they are expensive and complex for neighborhood shops to replicate.

Astha Grocery bridges this gap using open-source technologies (**HTML5, CSS3, JavaScript, PHP, MySQL**) to deliver a responsive storefront, reliable Cash on Delivery (COD) ordering, and a straightforward admin panel for managing products and orders.

---

## 2. Problem Statement & Goals

### 2.1 Problem Statement
Local grocery sellers still rely heavily on phone calls, messaging apps, or physical visits to take orders. This causes:
- Slow order handling and manual errors
- Unclear or outdated pricing and missed daily offers
- Poor mobile shopping experiences on basic non-responsive websites

### 2.2 Product Goals
1. **Responsive Shopping Experience:** Provide a seamless interface across mobile, tablet, and desktop for home, category/catalog, product detail, cart, checkout, and account pages.
2. **Core E-commerce Workflow:** Enable product search, category filtering, daily deals/best sellers browsing, cart management, and COD order placement backed by PHP and MySQL.
3. **Simple Store Management:** Deliver an easy-to-use admin panel for managing categories, products, stock, and customer orders.
4. **Performance & Accessibility:** Target **page load under 3 seconds** on a normal internet connection, follow W3C accessibility guidelines, and minimize payload size (green computing).
5. **Zero-Cost Stack:** Use only free, open-source tools suitable for student projects and small local businesses.

### 2.3 Success Metrics (KPIs)
| Metric | Target | Measurement Method |
|---|---|---|
| Page Load Time | < 3.0 seconds on normal connection | Browser DevTools Network tab (Fast 3G / Regular 4G) |
| Responsive Coverage | Usable at 360px, 768px, 1024px, 1440px | Manual & DevTools viewport testing (no horizontal overflow) |
| Order Completion Flow | Browse → Cart → Checkout → Order Confirmed in ≤ 5 steps | Usability walkthrough test |
| Core Feature Pass Rate | 100% of P0 functional test cases passing | QA test checklist (Weeks 11–12) |
| Security Hygiene | 0 plain-text passwords, 0 raw SQL string interpolation | Code review & negative test cases |

---

## 3. Target Users & Personas

| Persona | Description | Key Needs |
|---|---|---|
| **Busy Shopper (Primary Customer)** | Working professionals, students, and families in Bangladesh ordering mostly on smartphones | Fast loading, clear BDT pricing, category browsing, daily deals, simple COD checkout |
| **Desktop Home Buyer** | Families comparing prices and ordering weekly household groceries from a laptop/PC | Search, category filter, persistent cart, clear order history |
| **Store Admin (Shop Owner)** | Local grocery seller managing inventory and fulfilling orders | Add/edit/remove products, flag deals/best sellers, update stock, track and update order statuses |

---

## 4. Scope

### 4.1 In Scope (MVP — Proposal Baseline)
- **Customer Storefront:**
  - Home page with Header, Hero banner, Categories grid, Daily Deals, Best Sellers, Featured Products, and Footer
  - Product Listing / Category page with category filtering, keyword search, and sorting (newest, price low/high, deal)
  - Product Detail page with price, discount price, unit (e.g., `1 kg`, `1 L`, `12 pcs`), stock status, description, and Add to Cart
  - Shopping Cart (guest session cart synced to database upon login; update quantity, remove item, live subtotal & delivery charge)
  - Checkout with delivery address, phone number, notes, and **Cash on Delivery (COD)** payment method
  - Order confirmation page & Customer Order History
  - User Registration, Login, and Logout
- **Admin Panel:**
  - Protected admin login/role guard (`role = 'admin'`)
  - Dashboard summary (total products, low-stock count, total orders, pending orders, revenue summary)
  - Category CRUD (list, add, edit, delete)
  - Product CRUD (list, search, add, edit, delete, toggle active / daily deal / best seller, image upload or URL)
  - Order Management (list, filter by status, view line items, update order status: `pending`, `confirmed`, `processing`, `out_for_delivery`, `delivered`, `cancelled`)
- **Non-Functional Essentials:**
  - Responsive layout (mobile, tablet, desktop)
  - Security basics: hashed passwords, input validation, prepared SQL statements, CSRF protection, XSS escaping
  - Accessibility & Green computing: semantic HTML, `alt` text, keyboard focus, compressed images, lean assets

### 4.2 Out of Scope (Explicit Constraints)
Per Section 12 of the proposal:
- **Online payment gateways** (bKash/Nagad/SSLCommerz/Stripe) — *COD only*
- **Live delivery tracking** (GPS/maps/rider app)
- **Multi-vendor marketplace** features
- **Native mobile apps** (iOS/Android)
- **Paid third-party SaaS / hosting services** (optional only for real deployment)

### 4.3 Future Enhancements (Post-Semester)
- Wishlist / Saved Items (inspired by Daraz benchmark)
- Coupon / promo codes & minimum free-delivery threshold banner
- Delivery time-slot selection (morning/afternoon/evening)
- Product reviews & ratings
- Digital payment integration (bKash / Nagad / SSLCommerz)
- Automated SMS/Email order status notifications

---

## 5. Functional Requirements & User Stories

Priority legend: **P0** = Must Have (Proposal Core), **P1** = Should Have (High Value), **P2** = Nice to Have.

### 5.1 Storefront & Catalog
| ID | Priority | User Story | Acceptance Criteria |
|---|---|---|---|
| FR-01 | P0 | As a shopper, I want to view the home page with categories, daily deals, and best sellers so I can quickly discover items. | Home page loads in <3s with Hero, Categories, Daily Deals, Best Sellers, and Product grid. |
| FR-02 | P0 | As a shopper, I want to browse products by category so I can find groceries easily. | Clicking a category filters `products.php?category=<slug>` showing only active products in that category. |
| FR-03 | P0 | As a shopper, I want to search products by name or keyword so I can jump directly to what I need. | Search bar returns matching products by name/description with empty-state guidance if no matches exist. |
| FR-04 | P1 | As a shopper, I want to sort/filter results (deals only, price asc/desc, newest). | Query parameters preserve both category/search and sort state cleanly. |
| FR-05 | P0 | As a shopper, I want to view full product details (unit, price, discount, stock, description). | Out-of-stock products show an "Out of Stock" badge and disable the Add to Cart button. |

### 5.2 Authentication & Account
| ID | Priority | User Story | Acceptance Criteria |
|---|---|---|---|
| FR-06 | P0 | As a new user, I want to register an account with name, email, phone, and password. | Duplicate email is rejected; password is stored hashed via `password_hash()`; validation errors preserve safe inputs. |
| FR-07 | P0 | As a registered user, I want to log in and log out securely. | Session ID regenerates on login; invalid credentials show a generic error; logout clears session safely. |
| FR-08 | P0 | As a customer, I want to view my past orders and their statuses. | `orders.php` lists only orders belonging to the authenticated user. |

### 5.3 Cart & Checkout (Cash on Delivery)
| ID | Priority | User Story | Acceptance Criteria |
|---|---|---|---|
| FR-09 | P0 | As a shopper, I want to add items to my cart and see the cart badge count update. | Adding an item increments existing quantity instead of creating duplicates; quantity cannot exceed stock. |
| FR-10 | P0 | As a shopper, I want to update item quantities or remove items from the cart. | Subtotals, delivery fee, and grand total recalculate accurately server-side on every change. |
| FR-11 | P1 | As a shopper, I want my guest cart preserved when I log in. | Session cart items merge into `cart_items` table upon authentication. |
| FR-12 | P0 | As a logged-in customer, I want to place a COD order with delivery name, phone, and address. | Order creation runs inside a DB transaction: inserts `orders` + `order_items`, decrements `products.stock_qty`, clears cart, redirects to confirmation page. |

### 5.4 Admin Panel
| ID | Priority | User Story | Acceptance Criteria |
|---|---|---|---|
| FR-13 | P0 | As an admin, I want exclusive access to `/admin`. | Non-admins and guests are redirected/denied with HTTP 403 or login redirect. |
| FR-14 | P0 | As an admin, I want to create, edit, and delete products (including price, sale price, unit, stock, flags, image). | Changes reflect immediately on the storefront; server validates all numeric/file fields. |
| FR-15 | P1 | As an admin, I want to manage categories (add, edit, delete). | Deleting a category handles linked products safely (restricted or warned). |
| FR-16 | P0 | As an admin, I want to view customer orders, inspect line items, and update order statuses. | Status transitions persist in DB and appear immediately in the customer's order history. |
| FR-17 | P1 | As an admin, I want a summary dashboard showing key store counts and low-stock alerts. | Displays total orders, pending orders, active products, customers, and products with `stock_qty <= 5`. |

---

## 6. Non-Functional Requirements (NFRs)

| Category | Requirement |
|---|---|
| **Performance** | Initial page load < 3s on normal connection; compressed images (WebP/JPEG); indexed DB queries; paginated lists. |
| **Responsiveness** | Mobile-first CSS Grid/Flexbox supporting 360px (phone), 768px (tablet), 1024px+ (desktop). |
| **Accessibility** | W3C WCAG 2.1 AA fundamentals: semantic landmarks, labels for all form inputs, image `alt` text, ≥4.5:1 text contrast, visible keyboard focus. |
| **Security** | `password_hash()` / `password_verify()`, PDO prepared statements, CSRF tokens on POST forms, `htmlspecialchars()` escaping, `HttpOnly` + `SameSite=Lax` session cookies, safe file upload validation. |
| **Green Computing** | Minimal JS/CSS footprint (no heavy frameworks), lazy-loaded images (`loading="lazy"`), efficient SQL selecting only needed columns. |
| **Maintainability** | Modular PHP includes, separated config/DB/helpers/views, consistent naming, Git version control. |

---

## 7. Team Ownership & 14-Week Delivery Roadmap

### 7.1 Team Work Division (from Proposal Section 9)
| Member | ID | Role | Primary Ownership |
|---|---|---|---|
| **Md. Shakil Ahmmed** | 241311192 | Front-end Developer / Coordinator | UI design, responsive CSS/layout, home/product/cart interface, documentation & coordination |
| **Rafiul Islam Rafi** | 241311142 | Back-end & Database Developer | PHP architecture, MySQL schema & seed, auth/login, checkout & order handling |
| **Md. Sanjid Alam** | 241311141 | Admin Panel Developer / Tester | Admin panel CRUD & order management, search & filter, QA testing |

### 7.2 14-Week Schedule (from Proposal Section 10)
| Weeks | Phase | Key Deliverables |
|---|---|---|
| 1–2 | Planning & Design | PRD, TRD, UI wireframes/Figma, MySQL schema finalized |
| 3–5 | Front-end Development | Responsive header, hero, categories, product cards, deals, cart UI |
| 6–8 | Back-end & Auth | XAMPP/DB setup, PDO layer, registration, login, session security |
| 9–10 | Core E-commerce & Admin | Full cart, COD checkout transaction, order history, admin CRUD |
| 11–12 | Integration & Testing | End-to-end tests, mobile/browser tests, performance (<3s), bug fixes |
| 13–14 | Finalization | Final report, slides, demo data, live presentation |

---

## 8. Proposal Quality Note
In `Astha_Grocery_Project_Proposal.pdf`, Section 2 cites references `[4]` (responsive web design) and `[5]` (W3C accessibility guidelines), but Section 8 currently lists only `[1]`–`[3]`. Before final report submission (Weeks 13–14), add `[4]` (e.g., MDN Responsive Design / Ethan Marcotte) and `[5]` (W3C WCAG 2.1 Guidelines) to the References section.
