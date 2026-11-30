<#
.SYNOPSIS
    Bootstrap local Laragon WordPress environment for TAD Salad — Detox Delish Express.
.DESCRIPTION
    Starts Laragon MySQL & Apache if not already listening, creates the tad_salad database,
    links the theme directory via Windows Directory Junction, and optionally installs WordPress via WP-CLI.
#>

$ErrorActionPreference = 'Stop'

$RepoRoot     = Split-Path -Parent $PSScriptRoot
$ThemeSource  = Join-Path $RepoRoot 'wp-content\themes\tad-salad'
$PluginSource = Join-Path $RepoRoot 'wp-content\plugins\tad-product-manager'
$WpRoot       = 'C:\laragon\www\tad-salad'
$ThemeTarget  = Join-Path $WpRoot 'wp-content\themes\tad-salad'
$PluginTarget = Join-Path $WpRoot 'wp-content\plugins\tad-product-manager'

function Ensure-Junction {
    param(
        [Parameter(Mandatory = $true)][string]$Target,
        [Parameter(Mandatory = $true)][string]$Source
    )
    if (-not (Test-Path $Source)) {
        New-Item -ItemType Directory -Path $Source -Force | Out-Null
    }
    if (Test-Path $Target) {
        $item = Get-Item $Target -Force
        if (-not ($item.Attributes -band [IO.FileAttributes]::ReparsePoint)) {
            Remove-Item $Target -Recurse -Force
            cmd /c mklink /J "`"$Target`"" "`"$Source`""
        } else {
            Write-Host "Junction already exists: $Target"
        }
    } else {
        cmd /c mklink /J "`"$Target`"" "`"$Source`""
    }
}

$PhpExe      = 'C:\laragon\bin\php\php-8.3.30-Win32-vs16-x64\php.exe'
$MysqlExe    = 'C:\laragon\bin\mysql\mysql-8.4.3-winx64\bin\mysql.exe'
$MysqldExe   = 'C:\laragon\bin\mysql\mysql-8.4.3-winx64\bin\mysqld.exe'
$MysqlIni    = 'C:\laragon\bin\mysql\mysql-8.4.3-winx64\my.ini'
$ApacheExe   = 'C:\laragon\bin\apache\httpd-2.4.66-260223-Win64-VS18\bin\httpd.exe'
$ApacheRoot  = 'C:\laragon\bin\apache\httpd-2.4.66-260223-Win64-VS18'
$VhostConf   = 'C:\laragon\etc\apache2\sites-enabled\auto.tad-salad.test.conf'

Write-Host '=== 1. Ensuring Laragon MySQL (3306) and Apache (80) are running ==='
if (-not (Get-NetTCPConnection -LocalPort 3306 -State Listen -ErrorAction SilentlyContinue)) {
    Write-Host 'Starting MySQL...'
    Start-Process -FilePath $MysqldExe -ArgumentList "--defaults-file=$MysqlIni" -WindowStyle Hidden
    for ($i = 0; $i -lt 15; $i++) {
        Start-Sleep -Seconds 1
        if (Get-NetTCPConnection -LocalPort 3306 -State Listen -ErrorAction SilentlyContinue) { break }
    }
}
if (-not (Get-NetTCPConnection -LocalPort 80 -State Listen -ErrorAction SilentlyContinue)) {
    Write-Host 'Starting Apache...'
    Start-Process -FilePath $ApacheExe -WorkingDirectory $ApacheRoot -WindowStyle Hidden
    for ($i = 0; $i -lt 10; $i++) {
        Start-Sleep -Seconds 1
        if (Get-NetTCPConnection -LocalPort 80 -State Listen -ErrorAction SilentlyContinue) { break }
    }
}

Write-Host '=== 2. Ensuring MySQL database tad_salad exists ==='
& $MysqlExe -h 127.0.0.1 -u root -e "CREATE DATABASE IF NOT EXISTS tad_salad CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"

Write-Host '=== 3. Downloading WordPress & WP-CLI if missing ==='
if (-not (Test-Path $WpRoot)) {
    New-Item -ItemType Directory -Path $WpRoot -Force | Out-Null
}
if (-not (Test-Path (Join-Path $WpRoot 'wp-load.php'))) {
    $wpZip = Join-Path $env:TEMP 'wordpress-latest.zip'
    $wpExtract = Join-Path $env:TEMP 'wp-extract'
    if (Test-Path $wpExtract) { Remove-Item $wpExtract -Recurse -Force }
    Invoke-WebRequest -Uri 'https://wordpress.org/latest.zip' -OutFile $wpZip -UseBasicParsing
    Expand-Archive -Path $wpZip -DestinationPath $wpExtract -Force
    Copy-Item -Path (Join-Path $wpExtract 'wordpress\*') -Destination $WpRoot -Recurse -Force
    Remove-Item $wpExtract -Recurse -Force
    Remove-Item $wpZip -Force
}
$WpCli = Join-Path $WpRoot 'wp-cli.phar'
if (-not (Test-Path $WpCli)) {
    Invoke-WebRequest -Uri 'https://raw.githubusercontent.com/wp-cli/builds/gh-pages/phar/wp-cli.phar' -OutFile $WpCli -UseBasicParsing
}

Write-Host '=== 4. Creating Directory Junctions for tad-salad theme & tad-product-manager plugin ==='
Ensure-Junction -Target $ThemeTarget -Source $ThemeSource
if (Test-Path $PluginSource) {
    Ensure-Junction -Target $PluginTarget -Source $PluginSource
}

Write-Host '=== 5. Configuring WordPress via WP-CLI ==='
Push-Location $WpRoot
try {
    if (-not (Test-Path (Join-Path $WpRoot 'wp-config.php'))) {
        & $PhpExe $WpCli config create --dbname=tad_salad --dbuser=root --dbpass= --dbhost=127.0.0.1
    }
    $installed = $false
    try {
        & $PhpExe $WpCli core is-installed 2>$null
        if ($LASTEXITCODE -eq 0) { $installed = $true }
    } catch { $installed = $false }

    if (-not $installed) {
        & $PhpExe $WpCli core install `
            --url=http://localhost/tad-salad `
            --title="TAD Salad — Detox Delish Express" `
            --admin_user=admin `
            --admin_password=tadsalad2026 `
            --admin_email=saladgiamcandinhduong@gmail.com `
            --locale=vi
    }
    & $PhpExe $WpCli rewrite structure '/%postname%/' --hard
    & $PhpExe $WpCli rewrite flush --hard
    if (Test-Path $PluginTarget) {
        & $PhpExe $WpCli plugin activate tad-product-manager
    }
    $htaccessPath = Join-Path $WpRoot '.htaccess'
    if (-not (Test-Path $htaccessPath)) {
        $htaccessContent = @"
# BEGIN WordPress
<IfModule mod_rewrite.c>
RewriteEngine On
RewriteRule .* - [E=HTTP_AUTHORIZATION:%{HTTP:Authorization}]
RewriteBase /tad-salad/
RewriteRule ^index\.php$ - [L]
RewriteCond %{REQUEST_FILENAME} !-f
RewriteCond %{REQUEST_FILENAME} !-d
RewriteRule . /tad-salad/index.php [L]
</IfModule>
# END WordPress
"@
        Set-Content -Path $htaccessPath -Value $htaccessContent -Encoding ASCII
    }
} finally {
    Pop-Location
}

Write-Host '=== 6. Writing Apache vhost config (tad-salad.test) ==='
if (-not (Test-Path $VhostConf)) {
    $vhostContent = @"
<VirtualHost *:80>
    DocumentRoot "C:/laragon/www/tad-salad"
    ServerName tad-salad.test
    ServerAlias *.tad-salad.test
    <Directory "C:/laragon/www/tad-salad">
        AllowOverride All
        Require all granted
    </Directory>
</VirtualHost>
"@
    Set-Content -Path $VhostConf -Value $vhostContent -Encoding UTF8
}

Write-Host 'Setup complete! Local URL: http://localhost/tad-salad/'
