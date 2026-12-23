# Deploying to InfinityFree

This project deploys the **custom theme** and **custom plugin** to InfinityFree
automatically through GitHub Actions whenever you push to `main`.

**Live site:** https://worksphase.infinityfree.me

WordPress core, `wp-config.php`, `uploads/` and the database are **never** touched by
the deployment.

## Hosting details

The FTP credentials are **not** stored in this repository. They live only in GitHub
Secrets. The values below are what the workflow expects, but the account-specific parts
are redacted here because this repository is public.

| Setting | Value |
| --- | --- |
| Live site | https://worksphase.infinityfree.me |
| FTP host | your InfinityFree FTP host (from the control panel) |
| FTP username | your InfinityFree FTP username (from the control panel) |
| FTP password | stored only in GitHub Secrets |
| Connection | plain FTP, port 21 (see the note below) |
| WordPress root | `/htdocs/` |
| Theme target | `/htdocs/wp-content/themes/workspace-rental/` |
| Plugin target | `/htdocs/wp-content/plugins/workspace-rental/` |

## Why the deploy uses plain FTP, not FTPS

FTPS was tried first and does not work from GitHub Actions against InfinityFree:

- `Server sent FIN packet unexpectedly` — the TLS handshake is cut off by the host.
- With `security: loose`, it then fails with `Error: read ECONNRESET (data socket)`
  after logging in and listing files.

The cause is that InfinityFree's FTPS server requires TLS session resumption on the
data connection, which the Node.js FTP client used by GitHub Actions refuses to do.
This is a host/client incompatibility, not a configuration mistake.

The workflow therefore deploys over **plain FTP**. The upload is still limited to the
custom theme and plugin, still never deletes remote files, and never touches
WordPress core, `wp-config.php`, `uploads/` or the database. The trade-off is that the
FTP username and password travel unencrypted during the transfer. If you later need
encryption, run the deploy from your own machine with a desktop FTP client instead of
from GitHub Actions.

## Required GitHub Secrets

Add these in your repository under **Settings → Secrets and variables → Actions → New
repository secret**. They are read by the workflow and never printed to the logs.

| Secret name | Value |
| --- | --- |
| `FTP_SERVER` | your InfinityFree FTP hostname (control panel → FTP details) |
| `FTP_USERNAME` | your InfinityFree FTP username (control panel → FTP details) |
| `FTP_PASSWORD` | your InfinityFree FTP password (from the control panel) |

The workflow fails fast with a clear message if any secret is missing.

## One-time setup

1. **Create the GitHub repository** (empty, no README) and copy its URL.

2. **Connect this local repository and push** (run in the project root):

   ```powershell
   git remote add origin https://github.com/<your-user>/<your-repo>.git
   git push -u origin main
   ```

3. **Add the three secrets** listed above.

4. **Check the remote folders exist** (optional but recommended). In the InfinityFree
   control panel **File Manager**, confirm these two folders already exist:

   - `/htdocs/wp-content/themes/workspace-rental/`
   - `/htdocs/wp-content/plugins/workspace-rental/`

   If they do not exist, create them (or install WordPress and the theme/plugin once via
   the normal route). The deployment uploads files into these folders; it does not create
   the folder structure itself.

5. **Optional approval gate.** Create an environment named `production` in
   **Settings → Environments**. The workflow references it, so you can require a manual
   approval before each deploy. If you do not create it, GitHub uses an implicit one and
   the deploy runs immediately.

## First deployment

1. Make sure the secrets are added and the remote folders exist.
2. Push to `main` (or open the **Actions** tab and run **Deploy to InfinityFree** →
   **Run workflow** for a manual deploy).
3. Watch the run:
   - **PHP syntax check** runs first. If any PHP file has a syntax error, the deploy is
     aborted and your live site is untouched.
   - **Deploy theme** and **Deploy plugin** upload only changed files over FTP.
4. When the run is green, the **Deployment summary** at the bottom of the run confirms
   what was uploaded and that no remote deletions happened.

## Seeding the live site's content

The deployment uploads **code only** — the theme and plugin files. It does not create
pages, set the front page, or add demo data, because those are database settings and
the workflow deliberately never touches the database.

`scripts/seed.php` does all of that locally, but it needs WP-CLI, which InfinityFree
blocks (no SSH). So there is a browser-based equivalent: **`scripts/seed-live.php`**.

### How to run it

1. Upload `scripts/seed-live.php` to your WordPress root on the host — the folder that
   contains `wp-config.php` (i.e. `/htdocs/`). Use the InfinityFree **File Manager** or
   any FTP client.
2. In your browser, log in to wp-admin **first** (`/wp-admin/`). The seeder requires an
   administrator session.
3. Open `https://worksphase.infinityfree.me/seed-live.php` and click **Run seeder**.
4. Check the site, then **delete `seed-live.php`** from the host.

### What it creates

- the four pages (Home, About, Blog, Contact) with the correct slugs and templates
- Settings → Reading: Home as the static front page, Blog as the posts page
- theme contact details (only if you have not already customised them)
- six workspaces, five customers and eight reservations
- three blog posts in a new **News** category
- featured images for the workspaces and posts, imported from the theme's `assets/img/`

### Safety

- It refuses to run unless you are logged in as an administrator **and** submit the
  form with a valid nonce.
- It is safe to re-run: pages are matched by slug, and demo data is only added once
  (guarded by the `wr_demo_seeded` option).
- It never deletes your content. The only deletion is the default "Hello world!" post,
  and only on the very first run.
- It is **not** deployed by the workflow — only the theme and plugin directories are
  deployed, so `scripts/` never reaches the host on its own.

### After seeding

1. **Settings → Permalinks** → choose **Post name** → Save. (The seeder flushes rewrite
   rules, but the permalink structure itself is a separate setting.)
2. **Appearance → Customize → Contact details** — replace the placeholder email, phone
   and address with your real ones.
3. **Rentals → Settings** — confirm the currency symbol.
4. Activate the **Workspace Rental** theme and plugin if you have not already.

## Future updates (the everyday workflow)

1. Work locally, make your changes, test at `http://localhost:8080`.
2. Commit and push:

   ```powershell
   git add .
   git commit -m "Update reservation management"
   git push origin main
   ```

3. GitHub Actions lints, then uploads only the changed theme/plugin files to
   InfinityFree. Your live site picks up the new code.

## Safety guarantees of this workflow

- **No remote deletions.** `dangerous-clean-slate: false` on both deploy steps. Files on
  the server that are not in the repo are left alone.
- **Only the two custom folders are deployed.** WordPress core, `wp-config.php`,
  `wp-content/uploads/`, and other plugins/themes are outside the deploy paths.
- **No database access.** The workflow only uses FTP; it cannot read or modify the
  database.
- **Lint gate.** A PHP syntax error stops the run before any upload.
- **Secrets stay secret.** Credentials come from GitHub Secrets and are never echoed.
- **Excluded from upload:** `.git`, `.DS_Store`, `Thumbs.db`, `node_modules`, `*.log`,
  `*.map`, `.env*`, `*.sql`, `wp-config.php`.

## Troubleshooting

- **"GitHub secret FTP_SERVER is not set"** — add the three secrets (see above).
- **FTPS connection fails** — see "Why the deploy uses plain FTP, not FTPS" above. The
  workflow already uses plain FTP for this reason. If you want to try FTPS again, change
  `protocol: ftp` back to `protocol: ftps` in both deploy steps and expect the same
  `FIN packet` / `ECONNRESET` failure.
- **"550 Permission denied" / cannot change directory** — the target folder does not
  exist on the server. Create it in the control panel File Manager (see One-time setup
  step 4).
- **Files uploaded but site unchanged** — WordPress may be serving a cached page, or the
  theme/plugin is not activated. Check Appearance → Themes and Plugins → Installed
  Plugins in wp-admin.
- **Deploy is skipped on a push** — the workflow only triggers when files under
  `site/wp-content/themes/workspace-rental/` or
  `site/wp-content/plugins/workspace-rental/` change. Changes elsewhere (docs, scripts)
  do not deploy, which is intentional.
