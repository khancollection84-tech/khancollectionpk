# Khan Collection — Project Rules

## Overview & Stack
- Store: "Khan Collection" — luxury Pakistani Eastern wear e-commerce store, **Cash On Delivery (COD) only**.
- Stack: Laravel, MySQL, Blade templates, Tailwind CSS (Vite).
- Reference HTMLs live in `html-reference/` (`index.html`, `collection.html`, `product.html`, `contact.html`, `checkout.html`, `account.html`). They are strictly read-only — NEVER modify or delete them.
- `html-reference/collection.html` holds the latest client-requested header, navigation tabs, and category updates; always cross-check it carefully alongside `index.html` and the other HTMLs.

## Frontend Preservation & Design System (DO NOT Break the Design)
- Preserve the exact luxury visual identity, spacing, card proportions, hover states, transitions, animations, and responsive behavior of the reference HTMLs. Do NOT flatten, simplify, or replace the storefront with a generic template.
- Typography: `Cormorant Garamond` (serif headings/wordmark) + `Plus Jakarta Sans` (body/UI).
- Strict palette: `#141414` (Black/Sidebar), `#262626` (Charcoal), `#6E6A64` (Muted), `#F6F3EE` (Warm Beige Canvas), `#EAE4DA` (Sand), `#9E7E53` (Gold Accent), `#8B2635` (Crimson/Sale), `#FFFFFF` (Cards). NO loud rainbow/blue/green/orange gradients or generic AI dashboard styles.
- Fix only invalid Tailwind v3 prototype utility classes so they render accurately with the installed Tailwind CSS version.
- **Tailwind CSS v4 note:** This project uses Tailwind CSS v4 (`@tailwindcss/vite` plugin), configured via `@import "tailwindcss";` and an `@theme` block in `resources/css/app.css` — NOT a Tailwind v3 `tailwind.config.js` (do not create one). Palette colors, fonts, and custom animations are defined as `@theme` tokens. Check every prototype utility class against Tailwind v4 properly (renamed/removed v3 utilities, e.g. `shadow-sm`→`shadow-xs`, `rounded-sm`→`rounded-xs`, `outline-none`→`outline-hidden`, `flex-shrink-*`→`shrink-*`, `bg-opacity-*`→`bg-black/50` syntax) and verify with `npm run build`.
- Fully mobile-responsive; no broken layouts or cramped horizontal-scrolling tables on mobile (use clean stacked cards on small screens).

## Storefront Header, Menu, Collections & Empty States
- Use ONE master Blade layout (`resources/views/layouts/app.blade.php`) with shared partials: Announcement Bar, Sticky Header, Navigation Tab Bar, Left Slide-Out Menu Drawer, Search Overlay, Wishlist Drawer, Cart Drawer, Toast, and Footer (with the giant KHAN COLLECTION scroll reveal).
- Main Navigation Tabs: `All`, `Women`, `Men`, `Winter`, `Summer`.
- Left Slide-Out Menu Drawer & Footer Collections (grouped cleanly):
  - **Women:** `Khaddar 3-Piece` (`women-khaddar`), `Viscose` (`viscose`), `Karandi` (`karandi`), `Velvet` (`velvet`), `Lawn` (`lawn`)
  - **Men:** `Wash & Wear` (`wash-and-wear`), `Men Khaddar` (`men-khaddar`)
  - **Seasons & Styles:** `Winter`, `Summer`, `Spring`, `Formals`, `Stitched`, `Unstitched`
- Launch Catalog Seed: Seed active sample products ONLY for **Women's Khaddar 3-Piece** and **Men's Wash & Wear**.
- Keep ALL category routes/links active. Any category with 0 products MUST render a clean luxury `"No products to show"` state (never a 404 or broken blank page).
- **Category lifecycle:** *hidden* (`is_active = false`) = URL still renders the "No products to show" state but the category leaves the menu/tabs/footer; *deleted* = real `404`; *renamed slug* = `301` via `category_redirects` (old slug -> category id, always one hop). Navigation (header tabs, menu drawer, footer, pills) is built from active `categories` rows via `CatalogService::navigation()` — never hardcode category links in views/config. The slugs `women`, `men`, `winter`, `summer` are structural (filters/tabs) and are locked: not editable, not deletable.
- **Admin visual system:** the admin panel is strict monochrome (`#0A0A0A`/`#FFFFFF`/neutral greys, zero radius, zero shadows) and independent of the storefront palette. No gold/crimson/beige or coloured Tailwind utilities under `resources/css/admin`, `resources/views/admin`, `layouts/admin`, `partials/admin`.
- **Validation errors are intentionally red (admin + storefront):** text `#b91c1c`, border/left bar `#dc2626`, alert box `#fef2f2` with `#fecaca` border (`--color-error*` tokens in both CSS entry files). This is the one exception to the monochrome admin and the strict storefront palette: use red only for errors and invalid fields (`@invalid`, `<x-admin.field-error>`, `<x-storefront.field-error>`), never for success messages or decoration.
- Sync policy/product sizing copy across Contact/Product pages to match actual sizing (`XS`–`XL` Stitched, or `Unstitched`).

## Strict Clean Folder Structure & Architecture Rules
Follow this clean, modular Laravel 12 layout strictly across all phases: no dumped/messy files, no duplicated logic, no inline JS/CSS spaghetti, and keep Storefront and Admin cleanly separated.
- `app/Http/Controllers/Storefront/` — public storefront controllers
- `app/Http/Controllers/Admin/` — future admin panel controllers (auth + admin-role protected)
- `app/Http/Requests/Storefront/` & `app/Http/Requests/Admin/` — Form Request validation classes
- `app/Services/` — core business logic (cart, shipping/totals, order creation, stock locking) so controllers stay thin and readable
- `app/Models/` — clean Eloquent models with explicit `$fillable` and relationships
- `resources/views/layouts/` — `app.blade.php` (Storefront master layout) and later `admin.blade.php` (Admin layout)
- `resources/views/partials/storefront/` — shared layout partials (`announcement-bar`, `header`, `nav-tabs`, `menu-drawer`, `search-overlay`, `wishlist-drawer`, `cart-drawer`, `toast`, `footer`)
- `resources/views/components/storefront/` — reusable Blade UI components (e.g., `product-card`, `empty-state`)
- `resources/views/storefront/` — page views (`home`, `collection`, `product`, `contact`, `checkout`, `account`)
- `resources/views/admin/` — future admin module views (`dashboard`, `orders`, `products`, `categories`, `stock`, `customers`, `reports`, `settings`)
- `resources/views/errors/` — future luxury styled error pages (`403`, `404`, `419`, `500`)
- `resources/css/` — `app.css` (Tailwind v4 `@import "tailwindcss";` + `@theme` palette/fonts + clean modular styles; no huge inline `<style>` blocks in Blade)
- `resources/js/` — `app.js` + clean modules under `resources/js/storefront/` (header, drawers, search, scroll reveal, toast; no scattered giant inline `<script>` tags)
- `routes/web.php` — cleanly organized with named route groups (`store.*` for storefront, and later `admin.*` under auth/admin middleware)
- `public/images/` — static brand/UI assets only (future uploaded product images stored in `storage/app/public/` via `storage:link`)
- `html-reference/` — strictly read-only backup (never edit or serve directly)

## Core Store & COD Rules
- Single MySQL source of truth (no duplicated static JS product arrays).
- Unified cart & wishlist keyed by `product_id + stitch_type + size`.
- Payment method: **Cash On Delivery (COD) only**.
- Shipping: Free above `PKR 5,000` (configurable flat fee below via Settings).
- Server-generated unique `order_code` (e.g., `KC-XXXX`).
- Always recalculate prices, discounts, shipping fees, and order totals **server-side from the database** — never trust prices, totals, or payment flags submitted from the browser/JS.

## Simplified Admin Panel (`/admin`)
- Luxury palette matching storefront: `#141414` sidebar, `#F6F3EE` canvas, white hairline cards, `#9E7E53` active state, live PKT clock, New Order notification bell, clean mobile cards.
- Sidebar menu ONLY: `Dashboard`, `Orders`, `Products`, `Categories`, `Stock`, `Customers`, `Reports`, `Settings`.
- NO hardware/ERP bloat: NO Purchases, Suppliers, Brands, Units (`pc`), POS Billing, Accounting, Office Expenses, Tax Collected, Customer Ledger, Stock Transfer/Count/Adjustment, or Help & Support.
- Products form supports multiple drag-and-drop image uploads with a subtle `Recommended portrait 3:4` tip.

## Deferred Features
- Meta CAPI and TikTok Server API (Events API) are strictly DEFERRED to the final stage. Only include empty optional fields in Settings/DB later — do NOT wire tracking APIs yet.

## Strict Security & Authentication Rules
- **Admin Authentication & Role Isolation:** Protect ALL `/admin/*` routes with `auth` middleware plus a strict admin role/flag check (`is_admin` / Policy). A regular customer account must NEVER be able to access `/admin`. Do NOT expose public admin registration; seed admin credentials safely via `.env` or a dedicated Artisan command (never hardcode weak passwords in committed code).
- **Customer Auth & Anti-IDOR:** Customers can only view/edit their own profile and orders (enforce strict ownership checks / Policies). Public order tracking must require matching verification (e.g., `order_code` + phone/email), never sequential IDs alone.
- **Rate Limiting & Session Hardening:** Apply `throttle` middleware on login, registration, password reset, checkout/order submission, contact form, and order tracking. Use standard Laravel hashed passwords (`bcrypt`/`argon2id`), regenerate session ID on login (`$request->session()->regenerate()`), invalidate session & regenerate CSRF token on logout, and configure secure cookies (`http_only`, `same_site=lax`, `secure` in HTTPS production).
- **CSRF, XSS & SQL Injection:** Keep `@csrf` on every state-changing form and AJAX/fetch request. Never bypass CSRF verification. Use Eloquent/parameterized queries only (no raw interpolated SQL). Escape all Blade output with `{{ }}` (never `{!! !!}` on untrusted input).
- **Validation, Mass Assignment & Race-Condition Safety:** Use Form Request validation on every input endpoint. Explicitly define `$fillable` on every model (never pass `$request->all()` blindly, and keep `is_admin`, `role`, `order_status`, `total` protected). Wrap order creation and stock decrements in `DB::transaction()` with row locking (`lockForUpdate()`) so stock cannot go negative or double-oversell.
- **Secure File Uploads:** Validate images strictly by MIME type + extension (`jpg,jpeg,png,webp`) and max file size; reject SVG/PHP/script files. Store files with random generated names on the `public` disk — never use raw user filenames.
- **Secrets & Safe Errors:** Never commit `.env`, API tokens, or credentials to Git. Later, include styled luxury error pages (`403`, `404`, `419`, `500`) so stack traces never leak in production (`APP_DEBUG=false`).

## Workflow & Zero-Error Verification
- Work strictly in phases (1. Master Layout -> 2. DB & Catalog/Empty States -> 3. COD Checkout/Account/Contact -> 4. Admin Panel & Security Hardening -> 5. CAPI later).
- Always show a brief plan and wait for confirmation before major edits or migrations.
- After each phase, verify with checks such as `php artisan route:list`, `npm run build`, checking `storage/logs/laravel.log`, and verifying there are no broken links, missing assets, 404/500 errors, or JS console errors.
- Never add Co-Authored-By: Claude or any AI attribution line to commit messages.
