<#
.SYNOPSIS
    Jalankan migrasi Laravel ke TiDB Serverless tanpa mengubah .env lokal.

.DESCRIPTION
    Script ini hanya meng-override environment variable di proses PowerShell saat ini
    (Dotenv Laravel bersifat immutable: env yang sudah ada menang atas isi .env),
    sehingga .env lokal yang memakai SQLite tetap utuh.

    Password dibaca otomatis dari .env (baris DB_PASSWORD, termasuk yang dikomentari)
    dan tidak pernah dicetak ke layar.

.EXAMPLE
    .\scripts\migrate-tidb.ps1 -Username 'AbCdEfGhIjKlMnOp.root'

.EXAMPLE
    .\scripts\migrate-tidb.ps1 -Username 'AbCdEfGhIjKlMnOp.root' -Database 'rois_os' -DryRun
#>
[CmdletBinding()]
param(
    [Parameter(Mandatory = $true)]
    [string] $Username,

    [string] $Database = 'rois_os',

    [string] $DbHost = 'gateway01.ap-southeast-1.prod.aws.tidbcloud.com',

    [int] $Port = 4000,

    [string] $Password,

    [string] $SslCa = 'C:/laragon/etc/ssl/cacert.pem',

    [switch] $DryRun
)

$ErrorActionPreference = 'Stop'

$repoRoot = Split-Path -Parent $PSScriptRoot
$envFile = Join-Path $repoRoot '.env'

function Get-DotEnvValue {
    param([string] $Name)

    if (-not (Test-Path -LiteralPath $envFile)) {
        return $null
    }

    $pattern = '^\s*#?\s*' + [regex]::Escape($Name) + '=(.*)$'
    $value = $null

    foreach ($line in Get-Content -LiteralPath $envFile) {
        if ($line -match $pattern) {
            $value = $Matches[1].Trim().Trim('"').Trim("'")
        }
    }

    return $value
}

if ([string]::IsNullOrWhiteSpace($Password)) {
    $Password = Get-DotEnvValue 'DB_PASSWORD'
}

if ([string]::IsNullOrWhiteSpace($Password)) {
    throw 'DB_PASSWORD tidak ditemukan. Isi DB_PASSWORD di .env atau kirim lewat -Password.'
}

if ($SslCa -and (Test-Path -LiteralPath $SslCa)) {
    $env:MYSQL_ATTR_SSL_CA = $SslCa
} else {
    Write-Warning "CA bundle '$SslCa' tidak ada - TiDB Cloud butuh TLS. Jalankan ulang dengan -SslCa 'path/cacert.pem'."
}

Write-Host "Target    : $Username@${DbHost}:$Port/$Database"
Write-Host "CA bundle : $env:MYSQL_ATTR_SSL_CA"

$env:DB_CONNECTION = 'mysql'
$env:DB_HOST = $DbHost
$env:DB_PORT = "$Port"
$env:DB_DATABASE = $Database
$env:DB_USERNAME = $Username
$env:DB_PASSWORD = $Password

if ($DryRun) {
    Write-Host 'DryRun: env sudah diset di sesi ini, tidak ada query yang dijalankan.'
    return
}

Push-Location $repoRoot

try {
    & php artisan migrate --force
    $exitCode = $LASTEXITCODE

    if ($exitCode -ne 0) {
        Write-Host ''
        Write-Host 'Migrasi gagal. Penyebab paling umum:' -ForegroundColor Yellow
        Write-Host '  - "Unknown database"  : buat database dulu di TiDB Cloud console (nama sesuai -Database).'
        Write-Host '  - "Access denied"     : cek -Username (format prefix.root) dan password di .env.'
        Write-Host '  - "timed out"         : TiDB sedang scale to zero atau IP belum diizinkan; ulangi.'

        exit $exitCode
    }

    Write-Host ''
    Write-Host 'Migrasi selesai. Verifikasi:' -ForegroundColor Green
    Write-Host '  GET https://domain-vercel-anda/api/health'
    Write-Host '  harus: database.connection = mysql, persistent = true, migrations.pending = 0'
}
finally {
    Pop-Location
}
