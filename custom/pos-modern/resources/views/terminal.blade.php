<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', $locale ?? app()->getLocale()) }}" dir="{{ $direction ?? 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ $csrfToken }}">
    <title>POS — {{ config('app.name', 'Aureus ERP') }}</title>
    @if(!empty($favicon))
    <link rel="icon" href="{{ $favicon }}">
    @endif
    <link rel="stylesheet" href="/fonts/filament/filament/inter/index.css">
    <link rel="stylesheet" href="/pos-modern/assets/app.css?v={{ $assetVersion }}">
    @if(!empty($cssVariables))
    <style>
        :root {
            --pos-font-family: 'Inter Variable';
            {!! $cssVariables !!}
        }
    </style>
    @endif
    <script>
        if (localStorage.getItem('theme') !== 'light') {
            document.documentElement.classList.add('dark');
        }
    </script>
</head>
<body class="bg-slate-50 text-slate-900 antialiased dark:bg-slate-950 dark:text-slate-100">
    <div
        id="pos-modern-app"
        data-locale="{{ $locale ?? app()->getLocale() }}"
        data-user-name="{{ $userName }}"
        data-user-email="{{ $userEmail }}"
        data-user-avatar="{{ $userAvatar }}"
        data-brand-logo="{{ $brandLogo }}"
        data-dark-brand-logo="{{ $darkBrandLogo }}"
        data-back-office="{{ $backOffice }}"
        data-logout-url="{{ $logoutUrl }}"
        data-default-config-id="{{ $defaultConfigId ?? '' }}"
    ></div>
    <script type="module" src="/pos-modern/assets/app.js?v={{ $assetVersion }}"></script>
</body>
</html>
