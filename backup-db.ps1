<#
.SYNOPSIS
    Respaldo completo portable de Aureus ERP Multi-Tenant (PostgreSQL + .env + Storage)
#>

[Console]::OutputEncoding = [System.Text.Encoding]::UTF8
$ErrorActionPreference = "Stop"

$rootDir = $PSScriptRoot
$coreDir = Join-Path $rootDir "core"
$envFile = Join-Path $coreDir ".env"

if (-not (Test-Path $envFile)) {
    Write-Host "[ERROR] No se encontro $envFile" -ForegroundColor Red
    Exit 1
}

# Leer variables DB_* desde core/.env
$dbCfg = @{
    DB_HOST     = "127.0.0.1"
    DB_PORT     = "5432"
    DB_DATABASE = "aureuserp"
    DB_USERNAME = "postgres"
    DB_PASSWORD = ""
}

foreach ($line in Get-Content $envFile -Encoding UTF8) {
    if ($line -match '^\s*#' -or $line -notmatch '=') { continue }
    $parts = $line -split '=', 2
    $key = $parts[0].Trim()
    $val = $parts[1].Trim().Trim('"').Trim("'")
    if ($dbCfg.ContainsKey($key)) {
        $dbCfg[$key] = $val
    }
}

# Ubicar binarios de PostgreSQL
$pgBin = @("17", "16", "15", "14") | ForEach-Object { "C:\Program Files\PostgreSQL\$_\bin" } | Where-Object { Test-Path (Join-Path $_ "pg_dump.exe") } | Select-Object -First 1
if (-not $pgBin) {
    $cmd = Get-Command "pg_dump.exe" -ErrorAction SilentlyContinue
    if ($cmd) { $pgBin = Split-Path $cmd.Source -Parent }
}
if (-not $pgBin) {
    Write-Host "[ERROR] No se encontro pg_dump.exe" -ForegroundColor Red
    Exit 1
}

$pgDump = Join-Path $pgBin "pg_dump.exe"
$psql   = Join-Path $pgBin "psql.exe"

$env:PGPASSWORD = $dbCfg.DB_PASSWORD

$stamp      = Get-Date -Format "yyyyMMdd-HHmmss"
$backupsDir = Join-Path $rootDir "backups"
$workDir    = Join-Path $backupsDir "backup-$stamp"
$dbDir      = Join-Path $workDir "db"
$storageDir = Join-Path $workDir "storage"
$envOutDir  = Join-Path $workDir "env"

New-Item -ItemType Directory -Force -Path $dbDir, $storageDir, $envOutDir | Out-Null

Write-Host "==========================================================" -ForegroundColor Cyan
Write-Host "    RESPALDO COMPLETO AUREUS ERP ($stamp)                 " -ForegroundColor Yellow
Write-Host "==========================================================" -ForegroundColor Cyan

# 1. Descubrir bases de datos (central + todos los tenants en tabla tenants)
$dbs = New-Object System.Collections.Generic.List[string]
$dbs.Add($dbCfg.DB_DATABASE)

$tenantDbs = & $psql -h $dbCfg.DB_HOST -p $dbCfg.DB_PORT -U $dbCfg.DB_USERNAME -d $dbCfg.DB_DATABASE -t -A -c "SELECT db_name FROM tenants WHERE db_name IS NOT NULL AND db_name <> '';"
foreach ($tdb in $tenantDbs) {
    $clean = $tdb.Trim()
    if ($clean -and -not $dbs.Contains($clean)) {
        $dbs.Add($clean)
    }
}

Write-Host "[1/4] Respaldando $($dbs.Count) base(s) de datos..." -ForegroundColor Gray
foreach ($db in $dbs) {
    $dumpFile = Join-Path $dbDir "$db.dump"
    Write-Host "      -> $db" -ForegroundColor White
    & $pgDump -h $dbCfg.DB_HOST -p $dbCfg.DB_PORT -U $dbCfg.DB_USERNAME -F c -f $dumpFile $db
    if ($LASTEXITCODE -ne 0) {
        Write-Host "[ERROR] Fallo pg_dump en $db" -ForegroundColor Red
        Exit 1
    }
}

# 2. Copiar core/.env
Write-Host "[2/4] Copiando configuracion core/.env..." -ForegroundColor Gray
Copy-Item -Path $envFile -Destination (Join-Path $envOutDir ".env") -Force

# 3. Copiar archivos de storage (app/public y tenants)
Write-Host "[3/4] Copiando imagenes y archivos (storage)..." -ForegroundColor Gray
$appPublic = Join-Path $coreDir "storage\app\public"
if (Test-Path $appPublic) {
    Copy-Item -Path $appPublic -Destination (Join-Path $storageDir "app_public") -Recurse -Force
}
$tenantsStorage = Join-Path $coreDir "storage\tenants"
if (Test-Path $tenantsStorage) {
    Copy-Item -Path $tenantsStorage -Destination (Join-Path $storageDir "tenants") -Recurse -Force
}

# 4. Empaquetar en .zip portable
$zipPath = Join-Path $backupsDir "backup-$stamp.zip"
Write-Host "[4/4] Comprimiendo en $zipPath..." -ForegroundColor Gray
Compress-Archive -Path "$workDir\*" -DestinationPath $zipPath -Force
Remove-Item -Path $workDir -Recurse -Force

$env:PGPASSWORD = ""
$sizeMb = [math]::Round((Get-Item $zipPath).Length / 1MB, 2)
Write-Host ""
Write-Host "[OK] Respaldo completo creado: $zipPath ($sizeMb MB)" -ForegroundColor Green
