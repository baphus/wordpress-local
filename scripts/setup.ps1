# One-time local setup: database, wp-config.php, WordPress install, theme/plugin activation, demo data.
# Safe to re-run; skips steps that are already done.
$ErrorActionPreference = 'Stop'
$root = Split-Path -Parent $PSScriptRoot
$site = Join-Path $root 'site'
$wpcli = Join-Path $root 'tools\wp-cli.phar'
$local = Join-Path $root '.local'
New-Item -ItemType Directory -Force -Path $local | Out-Null

if (-not (Test-Path $wpcli)) {
    Write-Host 'Downloading WP-CLI...'
    Invoke-WebRequest -UseBasicParsing -Uri 'https://raw.githubusercontent.com/wp-cli/builds/gh-pages/phar/wp-cli.phar' -OutFile $wpcli
}
if (-not (Test-Path (Join-Path $site 'wp-includes\version.php'))) {
    Write-Host 'Downloading WordPress core...'
    $zip = Join-Path $local 'wordpress.zip'
    curl.exe -sSL -o $zip https://wordpress.org/latest.zip
    Expand-Archive -Path $zip -DestinationPath (Join-Path $local 'wp-extract') -Force
    Move-Item (Join-Path $local 'wp-extract\wordpress') $site
    Remove-Item $zip
}

function Invoke-Wp {
    & php $wpcli --path=$site @args
    if ($LASTEXITCODE -ne 0) { throw "wp-cli failed: $args" }
}

if (-not (Test-Path (Join-Path $site 'wp-config.php'))) {
    Write-Host 'Creating database and wp-config.php...'
    & mysql --user=root --host=127.0.0.1 --port=3307 -e 'CREATE DATABASE IF NOT EXISTS workspace_rental CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;'
    if ($LASTEXITCODE -ne 0) { throw 'Cannot reach MariaDB/MySQL on 127.0.0.1:3307. Start Laragon or DBngin first.' }
    Invoke-Wp config create --dbname=workspace_rental --dbuser=root --dbpass= --dbhost=127.0.0.1:3307 --dbprefix=wp_ --skip-check
    Invoke-Wp config set WP_DEBUG true --raw
    Invoke-Wp config set WP_DEBUG_LOG true --raw
    Invoke-Wp config set WP_DEBUG_DISPLAY false --raw
    Invoke-Wp config set WP_ENVIRONMENT_TYPE local
    Invoke-Wp config set DISABLE_WP_CRON true --raw
}

if (-not (Test-Path (Join-Path $site 'wp-config.php')) -or -not (& php $wpcli --path=$site core is-installed 2>$null)) {
    Write-Host 'Installing WordPress...'
    Invoke-Wp core install --url=http://localhost:8080 --title='Workspace Rental' --admin_user=admin --admin_password=admin --admin_email=admin@example.com --skip-email
}

Write-Host 'Activating theme and plugin...'
Invoke-Wp theme activate workspace-rental
Invoke-Wp plugin activate workspace-rental
Invoke-Wp rewrite structure '/%postname%/'
Invoke-Wp option update blogdescription 'Private offices and dedicated desks for rent'
Invoke-Wp option update default_comment_status closed
Invoke-Wp option update default_ping_status closed

Write-Host 'Seeding pages and demo data...'
Invoke-Wp eval-file (Join-Path $PSScriptRoot 'seed.php')

Write-Host ''
Write-Host 'Done. Run scripts\start.ps1, then open http://localhost:8080'
Write-Host 'Admin: http://localhost:8080/wp-admin/  (admin / admin)'
