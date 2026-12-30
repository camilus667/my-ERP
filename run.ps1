<#
.SYNOPSIS
    Script de lanzamiento unificado de Aureus ERP (Caddy + 4 PHP FastCGI Workers + Cloudflare Tunnel)
.DESCRIPTION
    Levanta el servidor web local de alto rendimiento con concurrencia real y expone la aplicacion
    a traves del tunel Cloudflare en https://erp.versa.pp.ua. Mantiene el core 100% puro.
#>

[Console]::OutputEncoding = [System.Text.Encoding]::UTF8

$rootDir = $PSScriptRoot
$coreDir = Join-Path $rootDir "core"
$caddyFile = Join-Path $rootDir "Caddyfile"
$cfExe = "C:\Program Files (x86)\cloudflared\cloudflared.exe"
$cfToken = "eyJhIjoiZTYxNmExNDc2NzJlOTYyODlhNGJiZWM3YWNlMmE3ZTkiLCJ0IjoiMWRiOTUzODItMDFiMi00MDNlLWE5YTQtYjFjZTcxNjVhOGQwIiwicyI6Ik9UWTJZMk16WlRBdFl6WTFOeTAwTkRZMkxUbGxObUV0TkRRMlpETXhORGxpTmpNeSJ9"

if (-not (Test-Path $coreDir)) {
    Write-Host "[ERROR] No se encontro la carpeta 'core' del ERP en $rootDir" -ForegroundColor Red
    Exit 1
}

Write-Host "==========================================================" -ForegroundColor Cyan
Write-Host "    AUREUS ERP - SERVIDOR MULTI-WORKER + CLOUDFLARE       " -ForegroundColor Yellow
Write-Host "==========================================================" -ForegroundColor Cyan

# 1. Configurar rutas de PHP y herramientas
$phpDir = "C:\Users\Mayaki\AppData\Local\Microsoft\WinGet\Packages\PHP.PHP.8.3_Microsoft.Winget.Source_8wekyb3d8bbwe"
$phpCgi = Join-Path $phpDir "php-cgi.exe"

if (Test-Path $phpDir) {
    if ($env:Path -notlike "*$phpDir*") {
        $env:Path = "$phpDir;" + $env:Path
    }
}

if (-not (Test-Path $phpCgi)) {
    $cmdCgi = Get-Command "php-cgi.exe" -ErrorAction SilentlyContinue
    if ($cmdCgi) {
        $phpCgi = $cmdCgi.Source
        $phpDir = Split-Path $phpCgi -Parent
    } else {
        Write-Host "[ERROR] No se encontro php-cgi.exe en $phpDir ni en PATH." -ForegroundColor Red
        Exit 1
    }
}

# 2. Verificar servicio PostgreSQL
Write-Host "[1/5] Verificando base de datos PostgreSQL..." -ForegroundColor Gray
$pgService = Get-Service -Name "postgresql-x64-16" -ErrorAction SilentlyContinue
if ($pgService) {
	if ($pgService.Status -ne 'Running') {
		Write-Host "      Iniciando servicio PostgreSQL..." -ForegroundColor Yellow
		Start-Service -Name "postgresql-x64-16" -ErrorAction SilentlyContinue
	}
	Write-Host "[OK]  Base de datos PostgreSQL activa" -ForegroundColor Green
} else {
	Write-Host "[AVISO] Servicio postgresql-x64-16 no encontrado" -ForegroundColor DarkYellow
}

# 3. Asegurar Caddyfile
Write-Host "[2/5] Generando configuracion Caddyfile..." -ForegroundColor Gray
$caddyConfig = @"
{
	auto_https off
	log {
		level ERROR
		format console {
			time_format 15:04:05
			time_local
		}
	}
	servers {
		protocols h1
		trusted_proxies static 127.0.0.1/8 ::1
		timeouts {
			read_body 60s
			read_header 15s
			write 120s
			idle 120s
		}
	}
}

:8000 {
	root * "$($coreDir.Replace('\', '/'))/public"
	encode zstd gzip

	php_fastcgi 127.0.0.1:9001 127.0.0.1:9002 127.0.0.1:9003 127.0.0.1:9004 {
		index index.php
		lb_policy round_robin
		lb_retries 2
		lb_try_duration 3s
		dial_timeout 10s
		read_timeout 120s
		write_timeout 120s
	}

	file_server
}
"@
Set-Content -Path $caddyFile -Value $caddyConfig -Encoding utf8

# 4. Matar procesos huérfanos anteriores
Write-Host "[3/5] Limpiando procesos anteriores..." -ForegroundColor Gray
Get-Process -Name "php-cgi", "cloudflared", "caddy" -ErrorAction SilentlyContinue | Stop-Process -Force -ErrorAction SilentlyContinue

# 5. Levantar 4 Workers FastCGI independientes para concurrencia real
Write-Host "[4/5] Iniciando 4 Workers PHP 8.3 FastCGI (Puertos 9001..9004)..." -ForegroundColor Gray
$env:PHP_FCGI_MAX_REQUESTS = "0"
$ports = 9001..9004
$cgiProcesses = @()
foreach ($port in $ports) {
	$cgiArgs = @(
		"-b", "127.0.0.1:$port",
		"-d", "opcache.enable=1",
		"-d", "opcache.memory_consumption=256",
		"-d", "opcache.interned_strings_buffer=16",
		"-d", "opcache.max_accelerated_files=30000",
		"-d", "opcache.validate_timestamps=1",
		"-d", "opcache.revalidate_freq=2"
	)
	$proc = Start-Process -FilePath $phpCgi -ArgumentList $cgiArgs -WorkingDirectory $coreDir -WindowStyle Hidden -PassThru
	$cgiProcesses += $proc
}

# Esperar a que los 4 workers esten escuchando antes de iniciar Caddy
$workersReady = $false
for ($i = 0; $i -lt 50; $i++) {
	$allUp = $true
	foreach ($idx in 0..($ports.Count - 1)) {
		$proc = $cgiProcesses[$idx]
		$port = $ports[$idx]
		if ($proc.HasExited) {
			Write-Host "[ERROR] Worker PHP en puerto $port termino inesperadamente (ExitCode: $($proc.ExitCode))." -ForegroundColor Red
			Exit 1
		}
		try {
			$tcp = New-Object System.Net.Sockets.TcpClient
			$iar = $tcp.BeginConnect("127.0.0.1", $port, $null, $null)
			if ($iar.AsyncWaitHandle.WaitOne(100, $false) -and $tcp.Connected) {
				$tcp.EndConnect($iar)
				$tcp.Close()
			} else {
				$tcp.Close()
				$allUp = $false
			}
		} catch {
			$allUp = $false
		}
	}
	if ($allUp) {
		$workersReady = $true
		break
	}
	Start-Sleep -Milliseconds 200
}

if (-not $workersReady) {
	Write-Host "[ERROR] Los workers PHP FastCGI no respondieron en los puertos 9001..9004." -ForegroundColor Red
	Exit 1
}
Write-Host "[OK]  4 Workers PHP 8.3 FastCGI listos" -ForegroundColor Green

# 6. Levantar Tunel Cloudflare
$cfProc = $null
if (Test-Path $cfExe) {
	Write-Host "[5/5] Iniciando Tunel Cloudflare..." -ForegroundColor Gray
	$cfProc = Start-Process -FilePath $cfExe -ArgumentList "tunnel run --token $cfToken" -WindowStyle Hidden -PassThru
	Write-Host "[OK]  Tunel Cloudflare iniciado -> https://erp.versa.pp.ua" -ForegroundColor Green
} else {
	Write-Host "[AVISO] No se encontro cloudflared.exe; solo modo local." -ForegroundColor DarkYellow
}

$caddyProc = $null
try {
	# 7. Iniciar Caddy y esperar a que el puerto 8000 este escuchando
	Write-Host "[...] Iniciando servidor web Caddy en puerto 8000..." -ForegroundColor Gray
	$caddyProc = Start-Process -FilePath "caddy" -ArgumentList "run --config `"$caddyFile`"" -NoNewWindow -PassThru

	$ready = $false
	for ($i = 0; $i -lt 50; $i++) {
		if ($caddyProc.HasExited) {
			break
		}
		try {
			$tcp = New-Object System.Net.Sockets.TcpClient
			$iar = $tcp.BeginConnect("127.0.0.1", 8000, $null, $null)
			if ($iar.AsyncWaitHandle.WaitOne(200, $false) -and $tcp.Connected) {
				$tcp.EndConnect($iar)
				$tcp.Close()
				$ready = $true
				break
			}
			$tcp.Close()
		} catch {}
		Start-Sleep -Milliseconds 200
	}

	if (-not $ready) {
		Write-Host "[ERROR] Caddy no respondio en el puerto 8000." -ForegroundColor Red
		Exit 1
	}

	Write-Host "[...] Calentando workers PHP (primera carga ~20s)..." -ForegroundColor Gray
	for ($w = 1; $w -le 4; $w++) {
		try {
			Invoke-WebRequest -Uri "http://127.0.0.1:8000/login" -UseBasicParsing -TimeoutSec 120 | Out-Null
		} catch {}
	}

	Write-Host "[OK]  Servidor web Caddy activo y precalentado en http://127.0.0.1:8000" -ForegroundColor Green

	# 8. Informacion de acceso (solo cuando todo cargo)
	$coreVersion = (git -C $coreDir describe --tags --always 2>$null)
	if (-not $coreVersion) { $coreVersion = "desconocida" }
	Write-Host "`n----------------------------------------------------------" -ForegroundColor DarkGray
	Write-Host "  Core Version:     $coreVersion" -ForegroundColor Green
	Write-Host "  URL Unica Login:  https://erp.versa.pp.ua/login" -ForegroundColor Magenta
	Write-Host "  URL Local Login:  http://127.0.0.1:8000/login" -ForegroundColor Cyan
	Write-Host "  Super Admin:      http://127.0.0.1:8000/super-admin" -ForegroundColor Yellow
	Write-Host "  URL del TPV/POS:  https://erp.versa.pp.ua/pos" -ForegroundColor Cyan
	Write-Host "----------------------------------------------------------" -ForegroundColor DarkGray

	# 9. Listar usuarios registrados (consulta rapida PDO)
	$phpExe = Join-Path $phpDir "php.exe"
	$listUsersScript = Join-Path $rootDir "custom\saas-manager\bin\list-users.php"
	if ((Test-Path $phpExe) -and (Test-Path $listUsersScript)) {
		$envPath = Join-Path $coreDir ".env"
		$userList = & $phpExe $listUsersScript $envPath
		if ($userList) {
			Write-Host "  Usuarios registrados:" -ForegroundColor White
			$userList | ForEach-Object { Write-Host $_ -ForegroundColor Gray }
			Write-Host "----------------------------------------------------------`n" -ForegroundColor DarkGray
		}
	}

	Write-Host "Servidor activo (Presiona Ctrl + C para detener todo)`n" -ForegroundColor Gray

	while (-not $caddyProc.HasExited) {
		Start-Sleep -Milliseconds 300
	}
} finally {
	Write-Host "`n[INFO] Deteniendo servidor, workers y tunel..." -ForegroundColor Yellow
	if ($caddyProc -and (-not $caddyProc.HasExited)) {
		Stop-Process -Id $caddyProc.Id -Force -ErrorAction SilentlyContinue
	}
	foreach ($proc in $cgiProcesses) {
		if (-not $proc.HasExited) {
			Stop-Process -Id $proc.Id -Force -ErrorAction SilentlyContinue
		}
	}
	if ($cfProc -and (-not $cfProc.HasExited)) {
		Stop-Process -Id $cfProc.Id -Force -ErrorAction SilentlyContinue
	}
	Write-Host "[OK] Todos los servicios detenidos limpiamente." -ForegroundColor Green
}
