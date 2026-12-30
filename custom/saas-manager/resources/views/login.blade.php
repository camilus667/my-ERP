<!DOCTYPE html>
<html lang="es" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Iniciar sesión - {{ config('app.name', 'Aureus ERP') }}</title>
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
            max-width: 410px;
            background: #111827;
            border: 1px solid #1f2937;
            border-radius: 14px;
            padding: 2rem;
            box-shadow: 0 20px 50px rgba(0, 0, 0, 0.5);
        }
        .header { text-align: center; margin-bottom: 1.75rem; }
        .header img { height: 42px; margin-bottom: 0.75rem; }
        .header h1 { font-size: 1.4rem; font-weight: 700; color: #fff; }
        .header p { font-size: 0.85rem; color: #9ca3af; margin-top: 0.35rem; }
        .field { margin-bottom: 1.15rem; }
        label {
            display: block;
            font-size: 0.875rem;
            font-weight: 500;
            color: #e5e7eb;
            margin-bottom: 0.45rem;
        }
        .req { color: #f87171; }
        .input-wrap {
            position: relative;
            display: flex;
            align-items: center;
        }
        input[type="email"],
        input[type="password"],
        input[type="text"] {
            width: 100%;
            background: #1f2937;
            border: 1px solid #374151;
            border-radius: 8px;
            padding: 0.65rem 0.85rem;
            color: #f9fafb;
            font-size: 0.95rem;
            outline: none;
            transition: border-color 0.15s;
        }
        input:focus { border-color: #3b82f6; }
        .pwd-input { padding-right: 2.75rem !important; }
        .toggle-btn {
            position: absolute;
            right: 0.5rem;
            background: transparent;
            border: none;
            color: #9ca3af;
            cursor: pointer;
            padding: 0.35rem;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .toggle-btn:hover { color: #f3f4f6; }
        .remember {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 0.875rem;
            color: #d1d5db;
            margin-bottom: 1.25rem;
            cursor: pointer;
            user-select: none;
        }
        .remember input[type="checkbox"] {
            width: 1rem;
            height: 1rem;
            accent-color: #2563eb;
            cursor: pointer;
        }
        .btn {
            width: 100%;
            background: #2563eb;
            color: #fff;
            border: none;
            border-radius: 8px;
            padding: 0.72rem;
            font-size: 0.95rem;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.15s;
        }
        .btn:hover { background: #1d4ed8; }
        .error {
            background: rgba(239, 68, 68, 0.12);
            border: 1px solid rgba(239, 68, 68, 0.35);
            color: #fca5a5;
            font-size: 0.85rem;
            padding: 0.65rem 0.85rem;
            border-radius: 8px;
            margin-bottom: 1rem;
        }
    </style>
</head>
<body>
    <div class="card">
        <div class="header">
            <img src="/images/logo.svg" alt="Logo" onerror="this.style.display='none'">
            <h1>Iniciar sesión</h1>
            <p>Acceso único para Super Admin y Empresas</p>
        </div>

        @if ($errors->any())
            <div class="error">{{ $errors->first() }}</div>
        @endif

        <form method="POST" action="/login">
            @csrf
            <div class="field">
                <label for="email">Correo electrónico <span class="req">*</span></label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="email">
            </div>

            <div class="field">
                <label for="password">Contraseña <span class="req">*</span></label>
                <div class="input-wrap">
                    <input id="password" class="pwd-input" type="password" name="password" required autocomplete="current-password">
                    <button type="button" class="toggle-btn" onclick="togglePwd()" aria-label="Mostrar contraseña">
                        <svg id="eye-icon" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12s3.75-7.5 9.75-7.5 9.75 7.5 9.75 7.5-3.75 7.5-9.75 7.5S2.25 12 2.25 12z"/>
                            <circle cx="12" cy="12" r="3"/>
                        </svg>
                    </button>
                </div>
            </div>

            <label class="remember">
                <input id="remember" type="checkbox" name="remember" value="1" {{ old('remember') ? 'checked' : '' }}>
                Recordarme
            </label>

            <button type="submit" class="btn">Entrar</button>
        </form>
    </div>

    <script>
        function togglePwd() {
            const input = document.getElementById('password');
            input.type = input.type === 'password' ? 'text' : 'password';
        }

        (function () {
            const emailInput = document.getElementById('email');
            const rememberBox = document.getElementById('remember');
            const form = document.querySelector('form');
            const KEY_EMAIL = 'aureus_remember_email';

            try {
                const savedEmail = localStorage.getItem(KEY_EMAIL);
                if (savedEmail) {
                    if (emailInput && !emailInput.value) {
                        emailInput.value = savedEmail;
                    }
                    if (rememberBox) {
                        rememberBox.checked = true;
                    }
                }
            } catch (e) {}

            if (form) {
                form.addEventListener('submit', function () {
                    try {
                        if (rememberBox && rememberBox.checked && emailInput && emailInput.value.trim()) {
                            localStorage.setItem(KEY_EMAIL, emailInput.value.trim());
                        } else {
                            localStorage.removeItem(KEY_EMAIL);
                        }
                    } catch (e) {}
                });
            }
        })();
    </script>
</body>
</html>
