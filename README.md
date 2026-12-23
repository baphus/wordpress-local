# Workspace Rental — WordPress Theme + Management Plugin

A **live, deployed WordPress project**: a public marketing site for renting private
offices and dedicated desks, plus a custom staff dashboard for managing workspaces,
customers and reservations.

**Live site:** https://worksphase.infinityfree.me
**Repository:** https://github.com/baphus/wordpress-local

No online payments — inquiries are confirmed by staff and paid offline.

---

## What this project demonstrates

This is a complete, self-built WordPress build: a custom **plugin** for the business
logic and a custom **theme** for the public site, deployed to real hosting through a
CI/CD pipeline. Nothing is a page-builder template.

### WordPress development

- **Custom plugin (`workspace-rental`)** — the whole data layer, dashboard and inquiry
  form, written as a small set of focused classes with no external dependencies.
- **Custom theme (`workspace-rental`)** — hand-written PHP templates, a design system
  built on CSS custom properties, and an enqueued-asset setup that loads only the
  stylesheets each page needs.
- **Custom post types & post meta** — `wr_workspace`, `wr_customer`, `wr_reservation`
  and `wr_messages` are registered as custom post types and store their fields in post
  meta. **No custom database tables**, so the data is portable and survives any normal
  WordPress export/import.
- **Custom admin dashboard** — a full staff UI inside wp-admin: its own sidebar, top
  bar, light/dark themes, a client-side command-palette search, and list tables with
  search, filters, sorting and pagination.
- **Custom capabilities & roles** — a `rental_staff` role with a dedicated
  `manage_workspace_rentals` capability; administrators inherit it. The Settings screen
  is locked to `manage_options`.
- **WordPress APIs used correctly** — nonces on every form, capability checks before
  every action, `sanitize_*`/`esc_*` on all input and output, `wp_safe_redirect`,
  `admin_post.php` handlers, `media_handle_upload` for workspace photos, the Customizer
  API for contact details, and `wp_enqueue_script`/`wp_enqueue_style` for assets.
- **Security-minded** — a honeypot field on the public inquiry form, an allowlist for
  accepted uploads (images only), and every query scoped to the user's capability.

### Full-stack practice

- **Business logic written and tested** — reservation conflict rules (inclusive date
  overlap, status-aware), rate × units pricing with day/month units, and email-based
  customer reuse, all covered by two smoke-test scripts.
- **Automated testing** — a WP-CLI business-logic suite and an HTTP flow suite that
  exercise dashboard CRUD, approve/reject, staff access and the public inquiry form.
- **Local development workflow** — one-command setup and start scripts that provision
  the database, install WordPress, activate the theme/plugin and seed demo data.
- **Design system** — the brand palette and type scale live as CSS custom properties, so
  the public site and the dashboard share one visual language.

### DevOps

- **Git + GitHub** with a `.gitignore` that keeps WordPress core, `wp-config.php`,
  uploads, database dumps and other plugins/themes out of the repository — only the
  custom theme and plugin are versioned.
- **GitHub Actions CI/CD** — every push to `main` runs a PHP syntax check and then
  deploys the custom theme and plugin to InfinityFree over FTP.
  - Safe by default: **no remote deletions** (`dangerous-clean-slate` disabled), a
    lint gate that aborts before upload on any syntax error, and credentials stored
    only in GitHub Secrets.
  - The workflow never touches WordPress core, `wp-config.php`, `uploads/` or the
    database.
  - Deploys are scoped to the two custom directories and only trigger when their
    files change.
- **Deployment documentation** — setup steps, secrets, first-deploy instructions and
  troubleshooting in [`docs/DEPLOYMENT.md`](docs/DEPLOYMENT.md).

---

## What is in this repo

```
design.md                        Design system for the staff dashboard
scripts/                         Local tooling (setup, start, seed, smoke tests)
site/wp-content/plugins/workspace-rental/   Business logic: data, dashboard, inquiry form
site/wp-content/themes/workspace-rental/    Public site: landing, workspaces, blog, about, contact
docs/MVP.md                      Requirements, decisions and architecture notes
docs/DEPLOYMENT.md               Hosting setup, CI/CD and deployment guide
.github/workflows/deploy.yml     GitHub Actions deployment workflow
```

Everything else under `site/` (WordPress core, `wp-config.php`, uploads, other themes
and plugins) is local-only and ignored by git.

---

## Run it locally

Needs PHP 8.1+, MySQL/MariaDB and (optionally) WP-CLI. The scripts expect:

- MariaDB/MySQL on `127.0.0.1:3307`, user `root`, no password (Laragon or DBngin default)
- `php`, `mysql`, `curl` on PATH

```powershell
# one time: database, WordPress, theme + plugin, demo data (safe to re-run)
./scripts/setup.ps1

# start the built-in server
./scripts/start.ps1
```

- Site: http://localhost:8080
- Admin: http://localhost:8080/wp-admin/ — user `admin`, password `admin`
- Rentals dashboard: http://localhost:8080/wp-admin/admin.php?page=wr-dashboard

To start over with fresh demo data: drop the `workspace_rental` database, delete
`site/wp-config.php` and `site/wp-content/uploads`, then run `./scripts/setup.ps1` again.

## Tests

```powershell
# business logic: validation, units, conflicts, roles, inquiry rendering
php tools/wp-cli.phar --path=site eval-file scripts/smoke-test.php

# HTTP flows against the running site: dashboard CRUD, approve/reject, staff access, public inquiry
./scripts/smoke-admin.ps1
```

Both scripts clean up after themselves. `scripts/smoke-admin.ps1` needs the site running.

---

## How it works

- **Plugin `workspace-rental`** — everything about rental data.
  - `WR_Workspaces`, `WR_Customers`, `WR_Reservations`: data layer on standard WordPress
    posts and post meta (`wr_workspace`, `wr_customer`, `wr_reservation`), no custom tables.
  - `WR_Inquiry`: the public booking inquiry form (`admin-post.php`, nonce + honeypot).
    Creates or reuses a customer by email and adds a **Pending** reservation.
  - `WR_Admin`: the staff dashboard in wp-admin (`Rentals` menu, own shell: sidebar + top
    bar, light and dark themes). All form posts and redirects run on `admin_init`, so
    notices and validation errors work.
  - `WR_Table`: reusable list-table component (search, filters, sorting, pagination)
    shared by the dashboard list screens.
  - `WR_Stats`: dashboard metrics derived from live data — the 12-month booked-value
    series, revenue trends, occupancy, upcoming bookings and the latest reservations.
  - Role `rental_staff` with capability `manage_workspace_rentals`; administrators also get
    it. The Settings page (currency symbol) is administrator-only (`manage_options`).
- **Theme `workspace-rental`** — public templates. `front-page.php` is the landing page
  (`assets/landing.css`, loaded only there); `archive-wr_workspace.php` and
  `page-about.php` are the Workspaces and About pages (`assets/pages.css`); `style.css`
  styles the rest. Contact details come from Appearance → Customize → Contact details.
  Rates, statuses and workspace cards read live data from the plugin.
- **Blog** — standard WordPress posts. The old Rates page is now the blog index (the
  page set as Settings → Reading → Posts page, still at `/rates/`): `home.php` lists
  posts as cards, `single.php` shows one article. Admins write posts, categories and
  featured images natively in wp-admin (Posts, Categories, Media). No custom post types
  or dashboard screens are involved.
- **Reservation rules** — Pending, Approved and Occupied reservations block overlapping
  dates for the same workspace (inclusive dates). Rejected, Cancelled and Completed do not.
  The inquiry form rejects conflicts immediately; approving re-checks them.
  Amount = rate × units (days inclusive, months whole with a minimum of 1), editable.

---

## Deployment

The site is deployed to **InfinityFree** automatically by GitHub Actions.

```powershell
git add .
git commit -m "Update reservation management"
git push origin main
```

A push to `main` runs the workflow: PHP syntax check → upload the changed theme and
plugin files to the live host. The live site picks up the new code.

Full setup and troubleshooting: [`docs/DEPLOYMENT.md`](docs/DEPLOYMENT.md).

---

## Placeholder photos

The landing page uses stock photos from Unsplash (free to use under the Unsplash
License) stored in `site/wp-content/themes/workspace-rental/assets/img/`:

| File | Photo |
| --- | --- |
| `hero.jpg` | https://images.unsplash.com/photo-1522071820081-009f0129c71c |
| `statement.jpg` | https://images.unsplash.com/photo-1521737604893-d14cc237f11d |
| `contact.jpg` | https://images.unsplash.com/photo-1524758631624-e2822e304c36 |
| `space-office-a.jpg` | https://images.unsplash.com/photo-1497215842964-222b430dc094 |
| `space-office-b.jpg` | https://images.unsplash.com/photo-1497366811353-6870744d04b2 |
| `space-office-c.jpg` | https://images.unsplash.com/photo-1462826303086-329426d1aef5 |
| `space-desk-d1.jpg` | https://images.unsplash.com/photo-1504384308090-c894fdcc538d |
| `space-desk-d2.jpg` | https://images.unsplash.com/photo-1531973576160-7125cd663d86 |
| `space-desk-d3.jpg` | https://images.unsplash.com/photo-1519389950473-47ba0277781c |
| `space-team-room.jpg` | https://images.unsplash.com/photo-1431540015161-0bf868a2d407 |
| `ws-hero.jpg` | https://images.unsplash.com/photo-1522071820081-009f0129c71c |
| `about-hero.jpg` | https://images.unsplash.com/photo-1497032628192-86f99bcd76bc |
| `facility-meeting.jpg` | https://images.unsplash.com/photo-1517502884422-41eaead166d4 |
| `facility-lounge.jpg` | https://images.unsplash.com/photo-1521017432531-fbd92d768814 |
| `facility-cafe.jpg` | https://images.unsplash.com/photo-1495474472287-4d71bcdd2085 |
| `glimpse-1.jpg` | https://images.unsplash.com/photo-1551836022-d5d88e9218df |
| `glimpse-2.jpg` | https://images.unsplash.com/photo-1543269865-cbf427effbad |
| `glimpse-3.jpg` | https://images.unsplash.com/photo-1505409859467-3a796fd5798e |
| `glimpse-4.jpg` | https://images.unsplash.com/photo-1462826303086-329426d1aef5 |
| `glimpse-5.jpg` | https://images.unsplash.com/photo-1497215728101-856f4ea42174 |
| `logo-full.png` / `logo-symbol.png` | WorksPhase brand kit (trimmed transparent PNGs) |

The seeder also copies `space-*.jpg` into the media library as each demo workspace's
photo. Replace them with real photos any time: upload a photo on a workspace in the
dashboard (it becomes the workspace photo) or overwrite the files above.

---

## Not included

- No emails are sent (inquiry notifications, confirmations) — skipped for the MVP.
- No online payments — payment is arranged offline.
- No customer logins, one staff role. The top-bar search is a client-side command
  palette over the records already loaded on the page.
- The `design.md` secondary green is reserved for the design-system highlight and is not
  used in the interface.

## Hosting notes

Deployed on InfinityFree free hosting. Two platform constraints worth knowing:

- **FTPS is not usable from GitHub Actions** on this host (its FTPS server rejects the
  TLS session resumption the Node-based client needs), so the workflow deploys over
  plain FTP. See [`docs/DEPLOYMENT.md`](docs/DEPLOYMENT.md) for the details and the
  options if encryption is needed.
- **InfinityFree injects a JavaScript cookie challenge** on free subdomains. Real
  browsers pass it automatically; automated HTTP clients (and some bots) will not.
