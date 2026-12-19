<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow, noarchive">
    <title>{{ $title }}</title>
    <style>
        body {
            margin: 0;
            min-height: 100vh;
            display: grid;
            place-items: center;
            padding: 24px;
            box-sizing: border-box;
            background: #f1f5f9;
            color: #0f172a;
            font: 16px/1.5 system-ui, -apple-system, "Segoe UI", sans-serif;
        }
        main {
            max-width: 32rem;
            padding: 28px;
            border: 1px solid #e2e8f0;
            border-radius: 16px;
            background: #fff;
        }
        h1 { margin: 0 0 8px; font-size: 20px; }
        p { margin: 0; color: #475569; }
    </style>
</head>
<body>
    <main>
        <h1>{{ $title }}</h1>
        <p>{{ $message }}</p>
    </main>
</body>
</html>
