# threestack — Luxury Real Estate Platform

A complete, database-driven luxury real estate website and management system built on **PHP 8.1 + MariaDB/MySQL** for the XAMPP stack. No framework dependencies — clean, dependency-free PHP with PDO, custom CSS/JS, and Chart.js for analytics.

---

## Modules

### Public Website (customer-facing)
| Page | Features |
|---|---|
| `index.php` | Luxury hero, property search bar, featured listings, signature collections, categories, why-choose-us, consultants, testimonials, CTA, footer |
| `properties.php` | Keyword search + filters (type, city, price range, beds, baths, floor area, status, amenities, featured) + sorting + pagination + active-filter chips + empty state |
| `property.php` | Image gallery + fullscreen lightbox, spec strip, features, amenities, video tour embed, Google map, agent card, **Request Viewing** + **Inquire** modals, mini mortgage widget, similar properties |
| `agents.php` / `agent.php` | Consultant directory + profile pages (bio, specialization, contact, socials, assigned listings, inquiry & viewing forms) |
| `mortgage.php` | Full mortgage calculator — synced DP %/amount, interest, term; monthly payment, total interest, total payable, principal-vs-interest bar, presets, disclaimer |
| `guide.php` | Admin-managed buying guide (10 chapters) + FAQ accordion + scrollspy nav |
| `contact.php` / `about.php` | Full inquiry form (subject, consultant, related property) + company page |

### Admin Portal (`/admin`) — `admin` role
- **Dashboard**: portfolio value, property/sold/reserved counts, consultants, viewing stats, inquiries, views + Chart.js trends (appointments/inquiries 6-month, status doughnut) + upcoming viewings, latest inquiries, top listings, activity feed
- **Properties**: full CRUD, multi-image upload (primary selection), amenities, consultant assignment, featured/publish toggles, inline status
- **Salespersons**: CRUD, photo upload, portal account creation, activate/deactivate, featured
- **Appointments**: filter/search, confirm (with **double-booking conflict detection**), reschedule, cancel, complete, reassign consultant, internal notes, full history timeline
- **Inquiries**: search/filter, status pipeline (New→Contacted→In Progress→Resolved→Closed), consultant assignment, follow-up notes, mailto reply
- **Site Content**: testimonials, buying-guide chapters, FAQs — add/edit/toggle/delete
- **Settings**: branding, hero image, contact info, socials, currency, admin password

### Consultant Portal (`/portal`) — `salesperson` role
- Personal dashboard (my listings, pending requests, upcoming viewings, new inquiries, listing views, 14-day chart)
- My Appointments — same confirm/reschedule/cancel/notes workflow scoped to own records
- My Inquiries — status updates + follow-up notes scoped to own records
- My Properties — assigned listings with pending counts
- My Profile — edit public profile, photo, socials + change password

---

## Database — `aurea_estates` (16 tables)

`roles`, `users`, `salespersons`, `properties`, `property_images`, `amenities`, `property_amenities`, `appointments`, `inquiries`, `inquiry_notes`, `testimonials`, `buying_guides`, `faqs`, `notifications`, `activity_logs`, `system_settings`, `form_attempts`

- InnoDB, foreign keys with `ON DELETE CASCADE/SET NULL`, indexes on filter columns, FULLTEXT index on property search fields
- Transactions used on multi-write operations (property save)

---

## Installation (XAMPP)

1. Start **Apache** and **MySQL** in the XAMPP Control Panel.
2. The project lives at `C:\xampp\htdocs\Real Estate System\`.
3. Run the installer **once** — either:
   - Browser: `http://localhost/Real%20Estate%20System/install.php`
   - CLI: `C:\xampp\php\php.exe install.php`
4. The installer creates the database, all tables, and seed data (14 properties, 6 consultants, testimonials, guides, FAQs). A lock file (`database/installed.lock`) prevents accidental re-runs — delete it or pass `--force`/`?force=1` to reinstall (**this wipes all data**).
5. Visit `http://localhost/Real%20Estate%20System/`.

### Default credentials
| Role | Email | Password |
|---|---|---|
| Administrator | `admin@threestack.com` | `admin123` |
| Salesperson (×6) | `maria.santos@threestack.com` (etc.) | `agent123` |

> Change these immediately in Settings → Admin Security / Salesperson form before deploying.

---

## Configuration

DB credentials live in `includes/config.php` (default: `root` / no password, standard XAMPP). `BASE_URL` auto-detects the project folder — the app works even inside a folder with spaces, or at web root.

## Security measures implemented

- PDO prepared statements everywhere (no string-built SQL with user input)
- `password_hash()`/`password_verify()` + `session_regenerate_id()` on login
- Role-based guards (`require_admin`, `require_salesperson`, `require_staff`)
- CSRF tokens on every form (session-scoped, `hash_equals` checked)
- Output escaping via `e()` (htmlspecialchars) throughout
- IP-based rate limiting on login/viewing/inquiry (`form_attempts` table)
- Honeypot + duplicate-submission guards on public forms
- Upload validation: finfo MIME check, extension whitelist, 6MB cap, random filenames, `.htaccess` blocks script execution in `/uploads`, optional GD re-encode
- HttpOnly + SameSite=Lax session cookies

## Notes & known limitations

- Customer email notifications use PHP `mail()` — this works when a mail server is configured (e.g., XAMPP's Mercury or an SMTP relay). If unavailable, the action still succeeds and the history log notes that email could not be sent. Staff always receive in-app notifications in the bell menu.
- Google Maps embed on property/contact pages and Google Fonts load from the network; everything else (including Chart.js) is bundled locally.
- To change DB credentials or the app folder name, edit `includes/config.php` only.

## File map (key files)

```
index.php properties.php property.php agents.php agent.php mortgage.php
guide.php contact.php about.php login.php logout.php install.php
includes/   config.php db.php functions.php auth.php icons.php
            public_header.php public_footer.php staff_header.php staff_footer.php property_card.php
api/        viewing.php inquiry.php notifications.php
admin/      index.php properties.php property-form.php salespersons.php
            salesperson-form.php appointments.php inquiries.php content.php settings.php
portal/     index.php appointments.php inquiries.php properties.php profile.php
assets/     css/style.css css/admin.css js/main.js js/admin.js js/vendor/chart.umd.min.js
uploads/    properties/ agents/ .htaccess
database/   schema.sql installed.lock
```
