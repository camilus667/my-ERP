<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Cuenta Suspendida</title>
    <style>
        body { font-family: system-ui, sans-serif; background: #0f172a; color: #f8fafc; display: flex; align-items: center; justify-content: center; height: 100vh; margin: 0; }
        .box { text-align: center; max-width: 420px; padding: 2rem; background: #1e293b; border-radius: 12px; }
    </style>
</head>
<body>
    <div class="box">
        <h1>Empresa suspendida</h1>
        <p>El acceso para <strong>{{ $tenant->name ?? 'esta empresa' }}</strong> se encuentra temporalmente suspendido.</p>
    </div>
</body>
</html>
