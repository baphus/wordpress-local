# Workspace Rental — MVP notes

The single reference for what the MVP does, the decisions behind it and how it is built.
`design.txt` is the design system for the staff dashboard; the public site shares the
brand tokens but has its own marketing layout (the landing page follows the supplied
reference design).

## Scope

Public site (marketing):

- **Home** (`front-page.php`) — hero, amenities strip from live data, values, "Explore
  Spaces" cards for available workspaces, statement banner, pricing plan from the lowest
  published rates, contact block and links.
- **Workspaces** archive `/workspaces/` — photo hero with the inset "Work in Workspace"
  title, then a two-column card grid (photo, name tab, blurb, capacity, from-rates,
  Book Now). One card per published workspace.
- **Workspace detail** — description, amenities, capacity, rates; booking inquiry form
  when the workspace is Available.
- **Blog** — the WordPress posts page (still at `/rates/`): `home.php` lists published
  posts as cards (photo, date, category chips, title, excerpt, "Read article") with
  pagination; `single.php` shows one article. Posts, categories and featured images are
  managed natively in wp-admin. The old Rates table page is gone — rates are on every
  workspace page and in the landing pricing plan.
- **About** — photo hero with inset title, intro copy from the editor, values (one
  highlighted card), "Our Work Facilities", "A Glimpse Inside" mosaic.
- **Contact** — editor-managed copy, contact details from the Customizer, and the contact
  form (stored as messages, see the dashboard's Messages screen).

Staff dashboard (`Rentals` menu in wp-admin, own shell: sidebar + top bar, Genesis design,
light and dark themes):

- **Dashboard** — greeting and momentum card, four key metrics (booked value, workspaces,
  this month, pending requests), a 12-month booked-value chart (Monthly / Quarterly),
  a next-best-action panel, live availability, and the latest five bookings.
- **Workspaces** — list (Active / Archived tabs, thumbnail, capacity, rates, status),
  add, edit, photo upload, archive, restore, delete (blocked when reservations exist).
- **Customers** — list (Active / Archived), add, edit, detail with booking history,
  archive, restore, delete (blocked when reservations exist).
- **Reservations** — list with status filter tabs and quick Approve/Reject, detail view
  with Approve/Reject, add/edit form with auto-suggested amount, status changes.
- **Messages** — contact-form messages, newest first; delete.
- **Settings** (administrators only) — currency symbol, with a live amount preview.

## Decisions

| Topic | Decision |
| --- | --- |
| What is rented | Private offices and dedicated desks, by day or by month |
| Flow | Public inquiry → Pending → staff Approve/Reject → Occupied → Completed; Cancelled any time |
| Payment | Offline only; no payment is taken on the site |
| Rates | Each workspace has an optional daily rate and an optional monthly rate (blank = not offered); at least one is required |
| Currency | One site-wide symbol (`wr_currency`, default `₱`) shown before every amount |
| Workspace record | One post = one specific rentable unit: name, type (Private Office / Dedicated Desk / Other), capacity, description, amenities checklist, photo, day rate, month rate, status (Available / Occupied / Maintenance) |
| Workspace status | Set manually by staff; Available workspaces accept inquiries |
| Overlap rule | Pending, Approved and Occupied reservations block overlapping dates for the same workspace; Rejected, Cancelled and Completed do not |
| Inquiry conflicts | The public form rejects overlapping dates immediately; approval re-checks |
| Amount | Suggested from rate × units, editable; days inclusive; months = calendar-month difference minus 1 if the end day is before the start day, minimum 1 |
| Customers | Auto-created from inquiries, matched by email (case-insensitive); staff can add/edit; no logins; archive-only when reservations exist |
| Staff access | Role `rental_staff` with `manage_workspace_rentals`; administrators also get it; Settings needs `manage_options` |
| Data model | Custom post types `wr_workspace` (public, archive `/workspaces/`), `wr_customer`, `wr_reservation`; post meta `_wr_*`; no custom tables |
| Archive | Post status draft; archive/draft means archived |
| Public inquiry | `admin-post.php` (`admin_post_nopriv_wr_inquiry` / `admin_post_wr_inquiry`), nonce + honeypot |
| Contact details | Theme Customizer: email, phone, address, hours |
| Dashboard shell | wp-admin pages under one top-level `Rentals` menu; own shell (sidebar + top bar); WP admin chrome hidden on those pages via CSS; every page checks the capability; every form is nonce-protected |
| Dashboard theme | Light (warm ivory, WorksPhase brand) by default, with a dark theme (near-black, indigo highlights) toggled in the top bar; stored in `localStorage`, follows the OS preference on first visit, applied before first paint |
| Dashboard search | `⌘K` / `Ctrl+K` command palette over pages, customers, workspaces and reservations (client-side, no extra queries) |
| Form handling | All dashboard POST actions and redirects run on `admin_init` (before output); validation errors are kept in memory and the form is re-rendered with the entered values |

## Not included (skipped for the MVP)

- Emails of any kind (inquiry notifications, confirmations, reminders).
- Online payments.
- Customer accounts or logins.
- Search and pagination in dashboard lists (status filter tabs only on reservations).
  The top-bar search is a client-side command palette over the records already on the
  page, not a server search.
- Multiple staff roles or per-user permissions beyond `rental_staff` / administrator.
- Translations; the UI is English only.
- The `design.txt` secondary green (`#20970B`) is reserved for the design-system
  highlight and is not used in the interface.

## Architecture

### Plugin `workspace-rental`

```
workspace-rental.php          bootstrap, activation (role, capability, currency default)
includes/helpers.php          wr_currency, wr_money, wr_money_short, wr_valid_date,
                              wr_today, wr_date, wr_date_short, wr_chip, wr_initials,
                              wr_icon / wr_the_icon (inline SVG set)
includes/class-wr-workspaces.php    WR_Workspaces: register, get, sanitize, validate, save,
                                    archive, restore, delete, has_reservations, query,
                                    published, available, count_by_status
includes/class-wr-customers.php     WR_Customers: register, get, sanitize, validate, save,
                                    find_by_email, archive, restore, delete, query
includes/class-wr-reservations.php  WR_Reservations: register, units, rate_for,
                                    suggest_amount, has_conflict, get, sanitize, validate,
                                    save, set_status, query, for_customer, recent, counts
includes/class-wr-stats.php         WR_Stats: monthly_series, revenue_trend, month_trend,
                                    overview, upcoming, workspace_schedule, type_split,
                                    latest_reservations, highlight
includes/class-wr-inquiry.php       WR_Inquiry: render_form, handle, notice
includes/class-wr-admin.php         WR_Admin: menu, assets, handle_admin_request,
                                    page callbacks, render_header/footer (shell),
                                    nav_items, search_index, dashboard_data
admin/views/*.php             one view per screen
assets/admin.css, admin.js    dashboard styles (Genesis tokens, light + dark themes)
                              and behaviour (theme toggle, chart, search palette, menus)
```

Post meta keys: `_wr_type`, `_wr_capacity`, `_wr_amenities`, `_wr_day_rate`,
`_wr_month_rate`, `_wr_status` (workspaces and reservations), `_wr_email`, `_wr_phone`,
`_wr_company`, `_wr_notes` (customers), `_wr_customer_id`, `_wr_workspace_id`,
`_wr_rental_type`, `_wr_start`, `_wr_end`, `_wr_amount`, `_wr_notes` (reservations).
The workspace photo is the post's featured image.

### Theme `workspace-rental`

```
functions.php                 theme supports, assets, Customizer contact fields,
                              wr_theme_* helpers (workspaces/blog/page URLs, money text, icons)
header.php, footer.php        public header (WorksPhase logo, pill nav, Book Now) and footer
front-page.php                landing page
archive-wr_workspace.php      /workspaces/ ("Work in Workspace" layout)
single-wr_workspace.php       workspace detail + inquiry form
home.php, single.php          blog index (posts page) and single article
page-about.php                About template
page-contact.php              Contact template + contact form
page.php, index.php, 404.php  fallbacks
template-parts/workspace-card.php, post-card.php
style.css                     shared public styles (WorksPhase tokens, header, footer, cards)
assets/landing.css            landing + contact-form styles
assets/pages.css              workspaces, about, blog styles
assets/site.js                keeps the inquiry end date on or after the start date
assets/img/*.jpg, logo-*.png  placeholder stock photos and the WorksPhase logo (see README)
```

### Design

- Dashboard: `design.txt` (Genesis), skinned to the WorksPhase brand. Tokens: primary
  `#6366F1`, hover `#4F46E5`, neutral `#9C9C9C`, success `#10B981`, warning `#F59E0B`,
  error `#EF4444`; light theme canvas Warm Ivory `#F7F4EB` with Soft Beige `#E8E2D8`
  borders, dark theme canvas `#0B0E17` with `#1F2740` borders (indigo highlights in
  both). Fonts: General Sans (headings), DM Sans (body), JetBrains Mono. 4px spacing
  grid; radii 6px buttons and inputs, 8px panels, 12px cards, 9999px pills; shadows only
  on hover/focus; indigo only for interactive elements; one filled primary button per
  view section. Shell: fixed sidebar (brand, nav with badges, occupancy panel, user),
  sticky top bar (search palette, notifications, theme toggle, account menu). Tables
  stack into labelled cards below 640px.
- Public site: the WorksPhase brand kit. Warm Ivory `#F7F4EB` background, Deep Charcoal
  `#292521` text, Muted Taupe `#A99B89` accents, Soft Beige `#E8E2D8` borders, white
  surfaces; Poppins for headings, Inter for body and UI. One header on every page (full
  logo, pill nav with a single active pill, Book Now pill); the landing, Workspaces,
  About, Blog and article pages follow the supplied reference layouts
  (`assets/landing.css`, `assets/pages.css`).

## Testing

- `scripts/smoke-test.php` (WP-CLI) — validation, CRUD, unit math, overlap rules,
  approval re-checks, delete guards, role/capability and menu checks, inquiry form
  rendering and notices.
- `scripts/smoke-admin.ps1` (HTTP) — dashboard flows as administrator and as a temporary
  `rental_staff` user, settings access, conflict messages, bad nonces, and the public
  inquiry flow (success, conflict, honeypot, invalid nonce, notice rendering).

Both scripts clean up the records they create.

## Migration checklist

1. Install WordPress on the host.
2. Upload and activate the plugin and theme (see README).
3. Create the pages: Home (front page), About (template About), Blog (posts page),
   Contact (template Contact); set the static front page and the `/%postname%/`
   permalink structure.
4. Create staff users with the Rental Staff role if needed.
5. Set contact details (Customizer) and currency (Rentals → Settings).
6. Import the database (standard WordPress tables only) if moving existing data.
