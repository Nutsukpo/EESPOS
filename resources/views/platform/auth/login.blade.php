<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Admin Sign In | EES Tech GH</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100vh;
            display: grid;
            place-items: center;
            padding: 24px;
            background: #f3f5f4;
            color: #17271e;
            font-family: 'DM Sans', sans-serif;
        }
        .panel {
            width: 100%;
            max-width: 440px;
            padding: 42px;
            background: #fff;
            border: 1px solid #e5eae6;
            border-radius: 18px;
            box-shadow: 0 18px 55px rgba(20, 48, 35, .08);
        }
        .brand {
            display: flex;
            align-items: center;
            gap: 13px;
            margin-bottom: 34px;
        }
        .brand-mark {
            width: 46px;
            height: 46px;
            display: grid;
            place-items: center;
            border-radius: 12px;
            background: #173b2d;
            color: #f0b34f;
            font-size: 24px;
            font-weight: 800;
        }
        .brand-name { font-size: 17px; font-weight: 800; color: #173b2d; }
        .brand-sub {
            margin-top: 2px;
            color: #829087;
            font-size: 11px;
            letter-spacing: 1.2px;
            text-transform: uppercase;
        }
        h1 { margin: 0 0 8px; font-size: 25px; letter-spacing: -.6px; }
        .intro { margin: 0 0 28px; color: #78857d; font-size: 14px; line-height: 1.6; }
        label { display: block; margin: 18px 0 8px; font-size: 13px; font-weight: 700; }
        input {
            width: 100%;
            height: 48px;
            padding: 0 14px;
            border: 1px solid #dce4de;
            border-radius: 9px;
            outline: none;
            font: inherit;
            font-size: 14px;
        }
        input:focus {
            border-color: #245641;
            box-shadow: 0 0 0 3px rgba(36, 86, 65, .1);
        }
        button {
            width: 100%;
            height: 49px;
            margin-top: 25px;
            border: 0;
            border-radius: 9px;
            background: #173b2d;
            color: white;
            font: inherit;
            font-size: 14px;
            font-weight: 700;
            cursor: pointer;
        }
        button:hover { background: #245641; }
        .error {
            margin-top: 7px;
            color: #b42318;
            font-size: 12px;
        }
        .footer {
            margin-top: 28px;
            padding-top: 20px;
            border-top: 1px solid #edf0ed;
            color: #98a39c;
            font-size: 11px;
            text-align: center;
        }
        @media (max-width: 480px) { .panel { padding: 30px 24px; } }
    </style>
</head>
<body>
    <main class="panel">
        <div class="brand">
            <div class="brand-mark">E</div>
            <div>
                <div class="brand-name">EES Tech GH</div>
                <div class="brand-sub">Internal Administration</div>
            </div>
        </div>

        <h1>Admin sign in</h1>
        <p class="intro">Sign in with your EES Tech GH administrator credentials.</p>

        <form method="POST" action="{{ route('platform.login.store') }}">
            @csrf

            <label for="email">Email address</label>
            <input
                id="email"
                type="email"
                name="email"
                value="{{ old('email') }}"
                autocomplete="username"
                required
                autofocus
            >
            @error('email')
                <div class="error">{{ $message }}</div>
            @enderror

            <label for="password">Password</label>
            <input
                id="password"
                type="password"
                name="password"
                autocomplete="current-password"
                required
            >
            @error('password')
                <div class="error">{{ $message }}</div>
            @enderror

            <button type="submit">Sign in to Admin</button>
        </form>

        <div class="footer">
            &copy; {{ date('Y') }} EES Tech GH. Internal use only.
        </div>
    </main>
</body>
</html>
