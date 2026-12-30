<?php

$envPath = $argv[1] ?? null;
if (! $envPath || ! is_file($envPath)) {
    exit(0);
}

$envLines = @file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];
$envMap = [];
foreach ($envLines as $line) {
    $trimmed = trim($line);
    if ($trimmed === '' || str_starts_with($trimmed, '#') || ! str_contains($trimmed, '=')) {
        continue;
    }
    [$k, $v] = explode('=', $trimmed, 2);
    $envMap[trim($k)] = trim($v, " \t\r\n\"'");
}

$host = $envMap['DB_HOST'] ?? '127.0.0.1';
$port = $envMap['DB_PORT'] ?? '5432';
$db = $envMap['DB_DATABASE'] ?? 'aureuserp';
$user = $envMap['DB_USERNAME'] ?? 'postgres';
$pass = $envMap['DB_PASSWORD'] ?? '';

$detectPass = static function (?string $hash): string {
    if (! $hash) {
        return '(sin clave)';
    }
    foreach (['admin123', 'admin', 'superadmin123', 'superadmin', 'demo123', 'password', '12345678', '123456', 'l6YW0BKuUlDu'] as $candidate) {
        if (password_verify($candidate, $hash)) {
            return $candidate;
        }
    }

    return '(personalizada)';
};

try {
    $pdo = new PDO("pgsql:host={$host};port={$port};dbname={$db}", $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    ]);

    $hasSuper = $pdo->query("SELECT to_regclass('public.super_admins')")->fetchColumn();
    if ($hasSuper) {
        foreach ($pdo->query('SELECT name, email, password FROM super_admins ORDER BY id') as $r) {
            $p = $detectPass($r['password'] ?? null);
            echo "  [SUPERADMIN] user: {$r['email']} | pass: {$p} -> /super-admin\n";
        }
    }

    $hasTenants = $pdo->query("SELECT to_regclass('public.tenants')")->fetchColumn();
    if ($hasTenants) {
        foreach ($pdo->query('SELECT slug, db_name, status FROM tenants ORDER BY id') as $t) {
            if (($t['status'] ?? '') !== 'active' || ($t['db_name'] ?? '') === $db) {
                continue;
            }
            try {
                $tpdo = new PDO("pgsql:host={$host};port={$port};dbname={$t['db_name']}", $user, $pass, [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                ]);
                foreach ($tpdo->query('SELECT name, email, password FROM users ORDER BY id') as $u) {
                    $p = $detectPass($u['password'] ?? null);
                    echo "  [{$t['slug']}] user: {$u['email']} | pass: {$p} -> /admin\n";
                }
            } catch (Throwable) {
            }
        }
    }
} catch (Throwable) {
}
