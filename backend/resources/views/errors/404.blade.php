@php($frontend = rtrim((string) config('app.frontend_url'), '/'))
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>Página no encontrada — Corex</title>
    <link rel="icon" type="image/png" href="{{ $frontend }}/media/logo.png">
    <script>
        // Same resolution as getEffectiveTheme() in frontend/src/shared/services/theme.ts.
        try {
            const stored = localStorage.getItem('corex.theme');
            document.documentElement.dataset.theme = stored === 'light' || stored === 'dark'
                ? stored
                : (matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
        } catch {}
    </script>
    <style>
        /* Colors mirror the SPA tokens in frontend/src/assets/styles/main.css. */
        :root {
            color-scheme: light;
            --canvas: #f4f6fb;
            --ink: #0b1c30;
            --ink-variant: #424655;
            --hairline: #e2e8f0;
            --signal: #0066fe;
            --primary: #0066fe;
            --primary-hover: #0052cc;
        }

        :root[data-theme='dark'] {
            color-scheme: dark;
            --canvas: #090a0c;
            --ink: #e3e2e5;
            --ink-variant: #c2c6d7;
            --hairline: rgba(255, 255, 255, 0.08);
            --signal: #689cff;
            --primary-hover: #0057db;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            min-height: 100dvh;
            background: var(--canvas);
            color: var(--ink);
            font-family: system-ui, -apple-system, 'Segoe UI', sans-serif;
            -webkit-font-smoothing: antialiased;
        }

        header,
        main {
            margin: 0 auto;
            max-width: 680px;
            padding: 0 20px;
        }

        header {
            padding-top: 20px;
        }

        a {
            color: inherit;
        }

        a:focus-visible {
            outline: 2px solid var(--signal);
            outline-offset: 2px;
        }

        .brand {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            min-height: 44px;
            border-radius: 6px;
            font-size: 15px;
            font-weight: 600;
            text-decoration: none;
        }

        .brand img {
            border-radius: 8px;
        }

        main {
            padding-top: 64px;
            padding-bottom: 64px;
        }

        .eyebrow {
            margin: 0;
            color: var(--signal);
            font-family: ui-monospace, 'SFMono-Regular', monospace;
            font-size: 11px;
            letter-spacing: 0.08em;
            text-transform: uppercase;
        }

        h1 {
            margin: 16px 0 0;
            font-size: clamp(32px, 7vw, 44px);
            font-weight: 600;
            letter-spacing: -0.04em;
            line-height: 1.05;
        }

        .lead {
            margin: 16px 0 0;
            max-width: 52ch;
            color: var(--ink-variant);
            font-size: 16px;
            line-height: 1.6;
        }

        .action {
            display: inline-flex;
            align-items: center;
            min-height: 44px;
            margin-top: 32px;
            padding: 0 16px;
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 8px;
            background: var(--primary);
            color: #ffffff;
            font-size: 14px;
            font-weight: 600;
            text-decoration: none;
        }

        .action:hover {
            background: var(--primary-hover);
        }

        @media (min-width: 640px) {
            header {
                padding-top: 32px;
            }

            main {
                padding-top: 96px;
            }
        }
    </style>
</head>
<body>
    <header>
        <a href="{{ $frontend }}/" class="brand" aria-label="Corex, volver a la página principal">
            <img src="{{ $frontend }}/media/logo.png" alt="" width="32" height="32">
            Corex
        </a>
    </header>
    <main>
        <p class="eyebrow">Error 404</p>
        <h1>Página no encontrada</h1>
        <p class="lead">La dirección que abriste no existe o cambió de lugar. Revisa el enlace o vuelve al inicio.</p>
        <a href="{{ $frontend }}/" class="action">Ir al inicio</a>
    </main>
</body>
</html>
