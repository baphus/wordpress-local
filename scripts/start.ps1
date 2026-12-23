# Starts the local site at http://localhost:8080 (Ctrl+C to stop).
# Needs PHP on PATH and MariaDB/MySQL running on 127.0.0.1:3307 (Laragon / DBngin).
$root = Split-Path -Parent $PSScriptRoot
Write-Host 'Site:  http://localhost:8080'
Write-Host 'Admin: http://localhost:8080/wp-admin/  (admin / admin)'
php -S localhost:8080 -t (Join-Path $root 'site') (Join-Path $PSScriptRoot 'router.php')
