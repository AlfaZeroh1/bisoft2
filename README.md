# Bisoft Systems — Website + CMS

Vanilla PHP 8 + MySQL. No framework, no build step. Front-end libraries load from CDNs
(GSAP, Remix Icon, Google Fonts; Quill + Chart.js in the admin).

## Requirements
- PHP 8.0+ with `pdo_mysql`, `fileinfo`, `mbstring`
- MySQL 5.7+ or MariaDB 10.3+
- Apache (shared hosting / cPanel / XAMPP) or Nginx

## Install
1. Upload the folder to your web root (or a sub-folder).
2. Create an empty database, e.g. `bisoft_cms` (cPanel → MySQL Databases, or phpMyAdmin).
3. Edit **`config.php`** with the database name, user and password.
4. Make sure **`assets/uploads/`** is writable by PHP (`chmod 755`, or `775` on some hosts).
5. Open **`/install.php`** in the browser, enter your admin name, email and password.
   This creates every table and loads the starter content from the old site.
6. **Delete `install.php`** from the server.
7. Sign in at **`/admin/`**.

Prefer phpMyAdmin? Import `database/schema.sql`, then create the first admin with SQL —
generate the hash with `php -r "echo password_hash('YourPassword', PASSWORD_DEFAULT);"`:
```sql
INSERT INTO users (name, email, password_hash, role) VALUES ('Your Name', 'you@example.com', '<hash>', 'admin');
```

## What the CMS manages
| Area | Where it shows |
|---|---|
| Services (icon, features, rich text) | Home bento grid, /services, service detail |
| Projects (category filters, tech stack, cover) | Home "Selected work", /projects, case study pages |
| Blog posts (categories, scheduling, search) | Home "Insights", /blog, article pages |
| Team, Testimonials, Pricing, FAQs, Stats | About, Home, Pricing |
| Pages (privacy, terms…) | /page.php?slug=…, footer links |
| Inbox | Every contact-form submission (+ optional email alert, CSV export) |
| Subscribers | Footer newsletter sign-ups (CSV export) |
| Site settings | Hero text, about text, contact details, socials, map, SEO |
| Users | Admins (everything) and Editors (content + inbox only) |

## Security built in
Prepared statements everywhere, CSRF tokens on every form, `password_hash` logins with
lock-out after 5 failures, session timeout, image uploads checked by MIME + `getimagesize`
and renamed randomly, script execution blocked in `assets/uploads/`, `config.php`,
`includes/` and `database/` blocked from the web (Apache).

## Nginx
Add equivalents of the `.htaccess` rules:
```nginx
location ~ ^/(config\.php|includes/|database/|admin/includes/) { deny all; }
location ~ ^/assets/uploads/.*\.php$ { deny all; }
error_page 404 /404.php;
```

## Invoice generator (Admin → Finance → Invoices)

Admins can create invoices, proforma invoices and quotations: choose the currency, write a headline and
details, add the client and build a bill of quantities (items, units, quantities, rates and section
headings — you can paste rows straight from Excel). Discount, tax, payments and the balance are worked
out automatically, and each document can be printed or downloaded as a PDF.

* **Every change is kept.** Each save, status change or payment becomes a new version in
  `invoice_revisions` with a list of what changed, who changed it and a full copy of the document.
  Old versions can be opened from the History panel.
* **Saved copies.** Each version is also written as a standalone HTML file to `storage/invoices/`
  (blocked from the web, ignored by git). Make the folder writable by the web server:
  `sudo chown -R www-data:www-data storage`
* **Tables** are created automatically the first time Invoices is opened. If your MySQL user can't
  create tables, import `database/invoices.sql` instead.
* **Defaults** (company details, KRA PIN, bank/M-Pesa details, terms, tax, number prefix) live in
  Site settings → Invoices.

## Logo files (`assets/img/`)
| File | Use |
|---|---|
| `logo.svg` | Horizontal logo, gold — for dark backgrounds (site header/footer) |
| `logo-dark-text.svg` | Horizontal logo with dark lettering — for light backgrounds, letterheads |
| `logo-stacked.svg` / `logo-stacked-light.svg` | Stacked logo (mark above the name) for dark / light backgrounds |
| `logo-mark.svg`, `favicon.svg` | The iB monogram on its own |
| `logo-stacked-1600.png`, `logo-mark-512.png` | High-res PNGs for social profiles, WhatsApp, documents |
| `og-image.png` | 1200×630 preview image shown when the site is shared on social media |

All lettering is converted to outlines, so the SVGs look identical everywhere without fonts installed.

## Headline accents
In **Site settings**, wrap words in asterisks to set them in the gold italic accent,
e.g. `We engineer software that *thinks in data*.`
