<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#111827">
    <title>@yield('title', 'Store') | EES POS</title>
    @yield('meta')
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            background: #f8fafc;
            color: #172033;
            font-family: Inter, ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
        }
        a { color: inherit; text-decoration: none; }
        button, input, select { font: inherit; }
        .store-header {
            background: #111827;
            color: white;
            padding: 25px 20px;
        }
        .store-header-inner, .store-main, .store-footer-inner {
            width: min(1160px, 100%);
            margin: auto;
        }
        .store-header-inner { display: flex; align-items: center; justify-content: space-between; gap: 20px; }
        .store-brand { font-size: 22px; font-weight: 800; letter-spacing: -.5px; }
        .store-tag { color: #cbd5e1; font-size: 13px; margin-top: 5px; }
        .store-main { padding: 35px 20px 60px; }
        .store-intro { margin-bottom: 28px; }
        .store-intro h1 { font-size: clamp(27px, 4vw, 38px); margin: 0 0 9px; letter-spacing: -1px; }
        .store-intro p { color: #64748b; margin: 0; line-height: 1.6; }
        .store-toolbar {
            display: grid;
            grid-template-columns: minmax(180px, 1fr) minmax(170px, 240px) auto;
            gap: 12px;
            margin-bottom: 26px;
        }
        .store-control {
            width: 100%;
            min-height: 46px;
            border: 1px solid #dbe2ea;
            border-radius: 10px;
            padding: 10px 13px;
            background: white;
            color: #172033;
        }
        .store-button {
            min-height: 46px;
            border: 0;
            border-radius: 10px;
            padding: 0 20px;
            background: #2563eb;
            color: white;
            font-weight: 700;
            cursor: pointer;
        }
        .store-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 20px;
        }
        .store-card {
            overflow: hidden;
            border: 1px solid #e5eaf0;
            border-radius: 15px;
            background: white;
            box-shadow: 0 3px 12px rgba(15, 23, 42, .035);
        }
        .store-image {
            width: 100%;
            aspect-ratio: 1 / 1;
            object-fit: cover;
            display: block;
            background: #eef2f7;
        }
        .store-image-placeholder {
            aspect-ratio: 1 / 1;
            display: grid;
            place-items: center;
            background: #eef2f7;
            color: #94a3b8;
            font-size: 14px;
        }
        .store-card-body { padding: 15px; }
        .store-category { color: #64748b; font-size: 12px; margin-bottom: 6px; }
        .store-product-name { font-size: 16px; font-weight: 750; margin: 0 0 5px; }
        .store-brand-name { color: #64748b; font-size: 13px; margin-bottom: 12px; }
        .store-variation {
            border-top: 1px solid #edf0f4;
            padding-top: 12px;
            margin-top: 12px;
        }
        .store-variation-name { font-size: 13px; color: #475569; margin-bottom: 5px; }
        .store-price { font-size: 17px; font-weight: 800; color: #111827; }
        .store-stock { display: inline-block; margin-top: 8px; font-size: 12px; font-weight: 650; }
        .store-stock.in { color: #15803d; }
        .store-stock.out { color: #b91c1c; }
        .store-empty {
            background: white;
            border: 1px solid #e5eaf0;
            border-radius: 14px;
            padding: 45px 20px;
            text-align: center;
            color: #64748b;
        }
        .store-pagination { margin-top: 30px; }
        .store-footer {
            border-top: 1px solid #e5eaf0;
            background: white;
            padding: 22px 20px;
            color: #64748b;
            font-size: 13px;
        }
        .store-footer-inner { display: flex; justify-content: space-between; gap: 15px; flex-wrap: wrap; }
        @media (max-width: 900px) {
            .store-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); }
        }
        @media (max-width: 650px) {
            .store-toolbar { grid-template-columns: 1fr; }
            .store-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px; }
            .store-main { padding: 25px 13px 45px; }
            .store-header { padding: 20px 15px; }
            .store-card-body { padding: 12px; }
            .store-product-name { font-size: 14px; }
            .store-price { font-size: 15px; }
        }
        @media (max-width: 360px) {
            .store-grid { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
    <header class="store-header">
        <div class="store-header-inner">
            <div>
                <div class="store-brand">{{ $business->name }}</div>
                <div class="store-tag">Official online catalogue</div>
            </div>
            <div class="store-tag">Powered by EES POS</div>
        </div>
    </header>

    <main class="store-main">
        @yield('content')
    </main>

    <footer class="store-footer">
        <div class="store-footer-inner">
            <span>{{ $business->name }}</span>
            <span>Powered by EES POS</span>
        </div>
    </footer>
</body>
</html>
