<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login &middot; Monitoring Finger Akses Unit 2</title>
    <style>
        :root {
            --bg: #f5f7fa;
            --card: #ffffff;
            --border: #e2e8f0;
            --text: #1f2937;
            --muted: #6b7280;
            --red: #b91c1c;
            --red-bg: #fee2e2;
            --accent: #1d4ed8;
        }

        * { box-sizing: border-box; }

        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px 16px;
            background: var(--bg);
            color: var(--text);
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Arial, sans-serif;
            font-size: 15px;
            line-height: 1.45;
        }

        .card {
            width: 100%;
            max-width: 380px;
            background: var(--card);
            border: 1px solid var(--border);
            border-radius: 8px;
            padding: 24px;
        }

        h1 { margin: 0 0 4px; font-size: 20px; letter-spacing: -0.01em; }
        .subtitle { margin: 0 0 20px; color: var(--muted); font-size: 14px; }

        .error {
            margin: 0 0 16px;
            padding: 8px 12px;
            border-radius: 8px;
            background: var(--red-bg);
            color: var(--red);
            font-size: 14px;
        }

        label { display: block; margin: 0 0 4px; font-size: 13px; color: var(--muted); }

        input {
            width: 100%;
            margin: 0 0 14px;
            padding: 8px 12px;
            border: 1px solid var(--border);
            border-radius: 8px;
            font: inherit;
            color: var(--text);
        }

        input:focus { outline: 2px solid var(--accent); outline-offset: -1px; }

        button {
            width: 100%;
            padding: 9px 12px;
            border: 0;
            border-radius: 8px;
            background: var(--accent);
            color: #fff;
            font: inherit;
            font-weight: 600;
            cursor: pointer;
        }
    </style>
</head>
<body>
<main class="card">
    <h1>Monitoring Finger Akses Unit 2</h1>
    <p class="subtitle">PT Sanbe Farma Unit 2</p>

    @if ($errors->any())
        <p class="error" role="alert">{{ $errors->first() }}</p>
    @endif

    <form method="POST" action="{{ route('login.store') }}">
        @csrf
        <label for="email">Email</label>
        <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username">

        <label for="password">Password</label>
        <input id="password" type="password" name="password" required autocomplete="current-password">

        <button type="submit">Masuk</button>
    </form>
</main>
</body>
</html>
