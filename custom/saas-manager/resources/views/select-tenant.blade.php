<!DOCTYPE html>
<html lang="es" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Seleccionar Empresa - {{ config('app.name', 'Aureus ERP') }}</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: radial-gradient(circle at top, #131b2e 0%, #090d16 70%);
            font-family: system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            color: #f3f4f6;
            padding: 1rem;
        }
        .card {
            width: 100%;
            max-width: 440px;
            background: #111827;
            border: 1px solid #1f2937;
            border-radius: 14px;
            padding: 2rem;
        }
        h1 { font-size: 1.3rem; font-weight: 700; margin-bottom: 0.4rem; }
        p { font-size: 0.875rem; color: #9ca3af; margin-bottom: 1.25rem; }
        .tenant-btn {
            width: 100%;
            text-align: left;
            background: #1f2937;
            border: 1px solid #374151;
            border-radius: 10px;
            padding: 0.9rem 1rem;
            color: #f9fafb;
            cursor: pointer;
            margin-bottom: 0.75rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            transition: border-color 0.15s, background 0.15s;
        }
        .tenant-btn:hover { border-color: #3b82f6; background: #263244; }
        .slug { font-size: 0.8rem; color: #9ca3af; }
        .back { display: inline-block; margin-top: 0.5rem; font-size: 0.85rem; color: #60a5fa; text-decoration: none; }
    </style>
</head>
<body>
    <div class="card">
        <h1>Selecciona tu empresa</h1>
        <p>Tu cuenta tiene acceso a más de una empresa. Elige a cuál deseas ingresar:</p>

        @foreach ($tenants as $tenant)
            <form method="POST" action="/saas/select-tenant">
                @csrf
                <input type="hidden" name="tenant_id" value="{{ $tenant->id }}">
                <button type="submit" class="tenant-btn">
                    <span>
                        <strong>{{ $tenant->name }}</strong><br>
                        <span class="slug">{{ $tenant->slug }}</span>
                    </span>
                    <span>→</span>
                </button>
            </form>
        @endforeach

        <a href="/login" class="back">← Volver al inicio de sesión</a>
    </div>
</body>
</html>
