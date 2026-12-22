<#
.SYNOPSIS
    Restauracion completa de Aureus ERP Multi-Tenant desde un respaldo generado por backup-db.ps1
.EXAMPLE
    .\restore-db.ps1
    .\restore-db.ps1 -BackupPath .\backups\backup-20261207-180000.zip
#>

param(
    [string]$BackupPath = "",
    [switch]$RestoreEnv
)

[Console]::OutputEncoding = [System.Text.Encoding]::UTF8
$ErrorActionPreference = "Stop"

$rootDir    = $PSScriptRoot
$coreDir    = Join-Path $rootDir "core"
$backupsDir = Join-Path $rootDir "backups"

if (-not $BackupPath) {
    $latest = Get-ChildItem -Path $backupsDir -Filter "backup-*.zip" -ErrorAction SilentlyContinue | Sort-Object LastWriteTime -Descending | Select-Object -First 1
    if (-not $latest) {
        Write-Host "[ERROR] No se encontro ningun archivo backup-*.zip en $backupsDir" -ForegroundColor Red
        Exit 1
    }
    $BackupPath = $latest.FullName
}

if (-not (Test-Path $BackupPath)) {
    Write-Host "[ERROR] No existe: $BackupPath" -ForegroundColor Red
    Exit 1
}

# Extraer zip si es archivo
$tempExtract = $null
$sourceDir = $BackupPath
if ((Get-Item $BackupPath) -is [System.IO.FileInfo]) {
    $tempExtract = Join-Path $env:TEMP ("aureus-restore-" + [guid]::NewGuid().ToString("N").Substring(0, 8))
    Write-Host "[1/4] Extrayendo respaldo en $tempExtract..." -ForegroundColor Gray
    Expand-Archive -Path $BackupPath -DestinationPath $tempExtract -Force
    $sourceDir = $tempExtract
}

try {
    $envTarget = Join-Path $coreDir ".env"
    $envBackup = Join-Path $sourceDir "env\.env"
    if ((Test-Path $envBackup) -and ($RestoreEnv -or -not (Test-Path $envTarget))) {
        Copy-Item -Path $envBackup -Destination $envTarget -Force
        Write-Host "[OK] core/.env restaurado" -ForegroundColor Green
    }

    # Leer credenciales desde core/.env (o respaldo)
    $envToRead = if (Test-Path $envTarget) { $envTarget } else { $envBackup }
    $dbCfg = @{
        DB_HOST     = "127.0.0.1"
        DB_PORT     = "5432"
        DB_DATABASE = "aureuserp"
        DB_USERNAME = "postgres"
        DB_PASSWORD = ""
    }
    foreach ($line in Get-Content $envToRead -Encoding UTF8) {
        if ($line -match '^\s*#' -or $line -notmatch '=') { continue }
        $parts = $line -split '=', 2
        $key = $parts[0].Trim()
        $val = $parts[1].Trim().Trim('"').Trim("'")
        if ($dbCfg.ContainsKey($key)) { $dbCfg[$key] = $val }
    }

    $pgBin = @("17", "16", "15", "14") | ForEach-Object { "C:\Program Files\PostgreSQL\$_\bin" } | Where-Object { Test-Path (Join-Path $_ "pg_restore.exe") } | Select-Object -First 1
    if (-not $pgBin) {
        $cmd = Get-Command "pg_restore.exe" -ErrorAction SilentlyContinue
        if ($cmd) { $pgBin = Split-Path $cmd.Source -Parent }
    }
    if (-not $pgBin) {
        Write-Host "[ERROR] No se encontro pg_restore.exe" -ForegroundColor Red
        Exit 1
    }

    $psql      = Join-Path $pgBin "psql.exe"
    $createdb  = Join-Path $pgBin "createdb.exe"
    $pgRestore = Join-Path $pgBin "pg_restore.exe"
    $env:PGPASSWORD = $dbCfg.DB_PASSWORD

    # 2. Restaurar bases de datos
    $dumps = Get-ChildItem -Path (Join-Path $sourceDir "db") -Filter "*.dump"
    Write-Host "[2/4] Restaurando $($dumps.Count) base(s) de datos..." -ForegroundColor Gray
    foreach ($d in $dumps) {
        $dbName = $d.BaseName
        Write-Host "      -> $dbName" -ForegroundColor White
        $exists = & $psql -h $dbCfg.DB_HOST -p $dbCfg.DB_PORT -U $dbCfg.DB_USERNAME -d postgres -t -A -c "SELECT 1 FROM pg_database WHERE datname='$dbName';"
        if (-not ($exists -and $exists.Trim() -eq "1")) {
            & $createdb -h $dbCfg.DB_HOST -p $dbCfg.DB_PORT -U $dbCfg.DB_USERNAME $dbName
        }
        & $pgRestore -h $dbCfg.DB_HOST -p $dbCfg.DB_PORT -U $dbCfg.DB_USERNAME -d $dbName --clean --if-exists --no-owner $d.FullName
    }

    # 3. Restaurar storage
    Write-Host "[3/4] Restaurando archivos e imagenes..." -ForegroundColor Gray
    $srcAppPublic = Join-Path $sourceDir "storage\app_public"
    $dstAppPublic = Join-Path $coreDir "storage\app\public"
    if (Test-Path $srcAppPublic) {
        New-Item -ItemType Directory -Force -Path $dstAppPublic | Out-Null
        Copy-Item -Path "$srcAppPublic\*" -Destination $dstAppPublic -Recurse -Force
    }

    $srcTenants = Join-Path $sourceDir "storage\tenants"
    $dstTenants = Join-Path $coreDir "storage\tenants"
    if (Test-Path $srcTenants) {
        New-Item -ItemType Directory -Force -Path $dstTenants | Out-Null
        Copy-Item -Path "$srcTenants\*" -Destination $dstTenants -Recurse -Force
    }

    Write-Host "[4/4] Restauracion completada correctamente." -ForegroundColor Green
} finally {
    $env:PGPASSWORD = ""
    if ($tempExtract -and (Test-Path $tempExtract)) {
        Remove-Item -Path $tempExtract -Recurse -Force -ErrorAction SilentlyContinue
    }
}
