# Workspace Rental

A small WordPress site for renting out private offices and dedicated desks: a public
marketing site plus a staff dashboard for workspaces, customers and reservations.
No online payments — inquiries are confirmed by staff and paid offline.

## What is in this repo

```
design.txt                      Design system for the staff dashboard (Genesis)
scripts/                        Local tooling (setup, start, seed, smoke tests)
site/wp-content/plugins/workspace-rental/   Business logic: data, dashboard, inquiry form
site/wp-content/themes/workspace-rental/    Public site: landing, workspaces, rates, about, contact
docs/MVP.md                     Requirements, decisions and architecture notes
```

Everything else under `site/` (WordPress core, `wp-config.php`, uploads, other themes
and plugins) is local-only and ignored by git.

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

## How it works

- **Plugin `workspace-rental`** — everything about rental data.
  - `WR_Workspaces`, `WR_Customers`, `WR_Reservations`: data layer on standard WordPress
    posts and post meta (`wr_workspace`, `wr_customer`, `wr_reservation`), no custom tables.
  - `WR_Inquiry`: the public booking inquiry form (`admin-post.php`, nonce + honeypot).
    Creates or reuses a customer by email and adds a **Pending** reservation.
  - `WR_Admin`: the staff dashboard in wp-admin (`Rentals` menu, own shell: sidebar + top
    bar, light and dark themes). All form posts and redirects run on `admin_init`, so
    notices and validation errors work.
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

## Moving to a real WordPress host

1. On the host, install WordPress (any standard host with PHP 8.1+ and MySQL).
2. Zip and upload `site/wp-content/plugins/workspace-rental/` and
   `site/wp-content/themes/workspace-rental/`, then activate both.
   - In the dashboard: Plugins → Activate **Workspace Rental**, Appearance → Themes →
     Activate **Workspace Rental**.
3. Create the pages: Home (front page), About (template **About**), Blog (empty page),
   Contact (template **Contact**); set Settings → Reading to a static front page with
   **Blog** as the posts page, and Settings → Permalinks to **Post name**. (The seed
   script does this automatically with the blog at `/rates/`.)
4. Optional: create staff accounts with the **Rental Staff** role.
5. Set contact details in Appearance → Customize → Contact details and the currency in
   Rentals → Settings.

The data model is plain WordPress posts and post meta, so a normal database export/import
(or a plugin such as All-in-One WP Migration) carries everything. No custom tables.

## Not included

- No emails are sent (inquiry notifications, confirmations) — skipped for the MVP.
- No online payments — payment is arranged offline.
- No customer logins, no pagination in the dashboard lists, one staff role. The top-bar
  search is a client-side command palette over the records already loaded on the page.
- The `design.txt` secondary green is reserved for the design-system highlight and is not
  used in the interface.
