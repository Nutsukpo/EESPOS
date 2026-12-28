<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#101827">
    <title>@yield('title', 'Store') | EES POS</title>
    @yield('meta')
    <style>
        :root {
            --ink: #172033; --muted: #697586; --line: #e8ebf0;
            --paper: #fff; --canvas: #f7f8fa; --accent: #2563eb;
            --green: #16834a; --red: #b42318;
        }
        * { box-sizing: border-box; }
        body { margin:0; background:var(--canvas); color:var(--ink); font-family:Inter,ui-sans-serif,system-ui,-apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif; -webkit-font-smoothing:antialiased; }
        a { color:inherit; text-decoration:none; }
        button,input,select { font:inherit; }
        .store-header { background:#101827; color:white; }
        .store-header-inner { width:min(1240px,100%); min-height:78px; margin:auto; padding:16px 25px; display:flex; align-items:center; justify-content:space-between; gap:20px; }
        .store-brand { font-size:21px; font-weight:800; letter-spacing:-.6px; }
        .store-tag { color:#aeb9ca; font-size:12px; margin-top:4px; }
        .header-right { display:flex; align-items:center; gap:9px; color:#cbd5e1; font-size:12px; }
        .header-mark { width:8px; height:8px; border-radius:50%; background:#55d69a; }
        .store-main { width:min(1240px,100%); margin:auto; padding:34px 25px 70px; min-height:65vh; }
        .store-footer { background:white; border-top:1px solid var(--line); }
        .store-footer-inner { width:min(1240px,100%); margin:auto; padding:24px 25px; display:flex; justify-content:space-between; gap:15px; flex-wrap:wrap; color:var(--muted); font-size:12px; }
        .shop-hero { position:relative; overflow:hidden; min-height:225px; border-radius:22px; padding:38px 44px; display:flex; align-items:center; background:linear-gradient(115deg,#111c30,#1c3554 72%,#294c72); color:white; margin-bottom:44px; }
        .shop-hero-copy { position:relative; z-index:1; max-width:690px; }
        .eyebrow { display:block; color:#7e9fc8; font-size:10px; font-weight:800; letter-spacing:2px; margin-bottom:12px; }
        .shop-hero .eyebrow { color:#a9c9ef; }
        .shop-hero h1 { margin:0 0 10px; font-size:clamp(30px,4vw,44px); line-height:1.12; letter-spacing:-1.5px; }
        .shop-hero p { margin:0; color:#d1dbea; font-size:14px; line-height:1.7; max-width:590px; }
        .hero-meta { display:flex; gap:22px; flex-wrap:wrap; margin-top:22px; color:#d4dfed; font-size:12px; }
        .store-dot { display:inline-block; width:7px; height:7px; margin-right:7px; border-radius:50%; background:#55d69a; }
        .hero-decoration { position:absolute; width:330px; height:330px; right:5%; top:-55px; border:1px solid #ffffff18; border-radius:50%; }
        .hero-decoration span { position:absolute; inset:25px; border:1px solid #ffffff18; border-radius:50%; }
        .hero-decoration span:nth-child(2) { inset:55px; }
        .hero-decoration span:nth-child(3) { inset:85px; background:#ffffff08; }
        .catalogue-section { }
        .section-heading { display:flex; justify-content:space-between; align-items:end; gap:20px; margin-bottom:20px; }
        .section-heading .eyebrow { margin-bottom:6px; color:#8190a4; }
        .section-heading h2 { margin:0; font-size:25px; letter-spacing:-.8px; }
        .result-count { color:var(--muted); font-size:12px; padding-bottom:4px; }
        .shop-filters { display:grid; grid-template-columns:minmax(200px,1fr) 230px auto auto; gap:10px; margin-bottom:26px; }
        .search-wrap { position:relative; }
        .search-wrap>span { position:absolute; left:14px; top:7px; font-size:25px; color:#8592a4; }
        .shop-input { width:100%; height:47px; border:1px solid #e0e5ec; border-radius:10px; padding:0 14px; background:white; color:var(--ink); outline:none; }
        .search-wrap .shop-input { padding-left:43px; }
        .shop-input:focus { border-color:#8bb3f5; box-shadow:0 0 0 3px #2563eb12; }
        .shop-search-button { min-height:47px; border:0; border-radius:10px; padding:0 23px; display:inline-flex; align-items:center; justify-content:center; background:var(--accent); color:white; font-weight:700; cursor:pointer; }
        .shop-search-button:hover { background:#1d4ed8; }
        .clear-filters { display:flex; align-items:center; padding:0 8px; color:var(--muted); font-size:13px; }
        .shop-grid { display:grid; grid-template-columns:repeat(4,minmax(0,1fr)); gap:22px; }
        .shop-card { min-width:0; overflow:hidden; border:1px solid var(--line); border-radius:15px; background:white; transition:transform .2s,box-shadow .2s,border-color .2s; }
        .shop-card:hover { transform:translateY(-4px); border-color:#d5deeb; box-shadow:0 14px 32px #17203312; }
        .shop-card-image-wrap { position:relative; overflow:hidden; aspect-ratio:1/1; background:#f0f2f5; }
        .shop-card-image { display:block; width:100%; height:100%; object-fit:cover; transition:transform .35s; }
        .shop-card:hover .shop-card-image { transform:scale(1.035); }
        .shop-image-placeholder { width:100%; height:100%; display:grid; place-items:center; color:#9aa5b4; font-size:12px; background:linear-gradient(135deg,#f1f3f6,#e8edf2); }
        .card-action { position:absolute; right:12px; bottom:12px; padding:8px 11px; border-radius:8px; background:#ffffffed; color:#172033; font-size:11px; font-weight:750; opacity:0; transform:translateY(5px); transition:.2s; }
        .shop-card:hover .card-action { opacity:1; transform:translateY(0); }
        .card-action span { margin-left:8px; }
        .shop-card-content { padding:15px; }
        .shop-card-category { display:block; color:#7b8797; font-size:10px; font-weight:750; letter-spacing:.7px; text-transform:uppercase; margin-bottom:7px; }
        .shop-card-content h3 { margin:0; font-size:15px; line-height:1.4; font-weight:750; }
        .shop-card-brand { margin:4px 0 0; color:var(--muted); font-size:12px; }
        .shop-card-bottom { display:flex; align-items:end; justify-content:space-between; gap:8px; margin-top:17px; padding-top:13px; border-top:1px solid #edf0f3; }
        .shop-card-bottom>div { display:grid; gap:3px; }
        .price-caption { color:#8a95a4; font-size:9px; font-weight:800; letter-spacing:1px; }
        .shop-card-bottom strong { font-size:16px; letter-spacing:-.3px; }
        .availability { display:inline-flex; align-items:center; gap:6px; color:var(--green); font-size:10px; font-weight:750; white-space:nowrap; }
        .availability i { width:6px; height:6px; border-radius:50%; background:currentColor; }
        .availability.unavailable { color:var(--red); }
        .variation-count { display:block; margin-top:10px; color:#8994a3; font-size:10px; }
        .shop-empty { padding:65px 20px; border:1px solid var(--line); border-radius:16px; background:white; text-align:center; }
        .empty-icon { font-size:38px; color:#9aa7b7; }
        .shop-empty h2 { margin:10px 0 7px; font-size:21px; }
        .shop-empty p { color:var(--muted); font-size:13px; margin:0 0 20px; }
        .empty-button { display:inline-flex; align-items:center; }
        .shop-pagination { display:flex; justify-content:space-between; align-items:center; gap:15px; flex-wrap:wrap; margin-top:32px; padding-top:22px; border-top:1px solid var(--line); }
        .pagination-summary { color:var(--muted); font-size:12px; }
        .pagination-controls { display:flex; align-items:center; gap:6px; }
        .page-control,.page-number { min-width:35px; height:35px; display:inline-flex; align-items:center; justify-content:center; border:1px solid var(--line); border-radius:8px; background:white; color:#475569; font-size:11px; font-weight:650; padding:0 10px; }
        .page-number.active { border-color:#2563eb; background:#2563eb; color:white; }
        .page-control.disabled { opacity:.4; }
        .detail-breadcrumb { display:flex; align-items:center; flex-wrap:wrap; gap:10px; margin:2px 0 25px; color:#8792a2; font-size:12px; }
        .detail-breadcrumb a { color:#34445b; font-weight:700; }
        .detail-breadcrumb a:hover { color:var(--accent); }
        .product-detail { display:grid; grid-template-columns:minmax(0,1.08fr) minmax(360px,.92fr); gap:55px; align-items:start; padding:25px; border:1px solid var(--line); border-radius:20px; background:white; }
        .detail-main-image { position:relative; overflow:hidden; display:grid; place-items:center; aspect-ratio:1/1; border-radius:14px; background:#f2f4f7; }
        .detail-main-image img { width:100%; height:100%; object-fit:contain; }
        .detail-no-image { color:#9aa5b4; font-size:13px; }
        .gallery-label { position:absolute; left:14px; bottom:14px; padding:7px 10px; border-radius:6px; background:#ffffffdf; color:#667386; font-size:9px; font-weight:800; letter-spacing:1px; }
        .detail-thumbnails { display:flex; flex-wrap:wrap; gap:10px; margin-top:12px; }
        .detail-thumb { width:68px; height:68px; padding:3px; border:1px solid var(--line); border-radius:9px; overflow:hidden; background:white; cursor:pointer; }
        .detail-thumb.selected { border:2px solid var(--accent); }
        .detail-thumb img { width:100%; height:100%; object-fit:cover; border-radius:5px; }
        .detail-information { padding:14px 8px 12px 0; }
        .detail-information .eyebrow { color:#8291a5; }
        .detail-category { color:#6c7b8e; font-size:11px; font-weight:750; text-transform:uppercase; letter-spacing:.8px; margin-bottom:8px; }
        .detail-information h1 { margin:0; font-size:clamp(28px,3vw,38px); line-height:1.15; letter-spacing:-1.2px; }
        .detail-brand { margin:8px 0 0; color:var(--muted); font-size:13px; }
        .detail-description { margin-top:20px; color:#536174; font-size:13px; line-height:1.8; white-space:pre-line; }
        .detail-description.muted { color:#929cab; }
        .detail-divider { height:1px; background:var(--line); margin:23px 0; }
        .option-heading { margin:0 0 12px; font-size:14px; }
        .variation-options { display:grid; gap:9px; }
        .variation-option { width:100%; min-height:66px; display:flex; align-items:center; gap:12px; padding:11px 13px; border:1px solid #e5e9ef; border-radius:10px; background:white; text-align:left; cursor:pointer; }
        .variation-option.selected { border-color:#5b8ff0; background:#f5f8ff; box-shadow:0 0 0 2px #2563eb0d; }
        .option-radio { width:15px; height:15px; flex:0 0 15px; border:1px solid #b7c1cf; border-radius:50%; }
        .variation-option.selected .option-radio { border:5px solid var(--accent); }
        .option-copy { display:grid; gap:4px; flex:1; }
        .option-copy strong { font-size:12px; }
        .option-copy small { color:var(--muted); font-size:10px; }
        .option-price { font-size:12px; white-space:nowrap; }
        .detail-price-panel { display:grid; grid-template-columns:1fr auto; gap:7px 12px; align-items:center; margin-top:20px; padding:17px; border-radius:11px; background:#f7f9fc; }
        .detail-price-panel>span:first-child { color:var(--muted); font-size:11px; }
        .detail-price-panel>strong { font-size:21px; letter-spacing:-.5px; }
        .detail-price-panel .availability { grid-column:1/-1; }
        .detail-note { color:#7b8797; font-size:11px; line-height:1.6; margin:17px 0; }
        .back-to-shop { display:flex; align-items:center; justify-content:space-between; padding:13px 15px; border:1px solid #dfe6ef; border-radius:9px; color:#263a56; font-size:12px; font-weight:750; }
        .back-to-shop:hover { border-color:#9db9e7; background:#f8faff; }
        @media(max-width:950px) { .shop-grid { grid-template-columns:repeat(3,minmax(0,1fr)); } .product-detail { gap:30px; } }
        @media(max-width:700px) {
            .store-header-inner { min-height:68px; padding:13px 16px; }
            .store-main { padding:20px 14px 45px; }
            .store-footer-inner { padding:20px 15px; }
            .shop-hero { min-height:205px; padding:28px 23px; margin-bottom:30px; border-radius:16px; }
            .hero-decoration { right:-180px; }
            .section-heading h2 { font-size:21px; }
            .shop-filters { grid-template-columns:1fr 1fr; }
            .search-wrap { grid-column:1/-1; }
            .shop-search-button { width:100%; }
            .shop-grid { grid-template-columns:repeat(2,minmax(0,1fr)); gap:12px; }
            .shop-card { border-radius:11px; }
            .shop-card-content { padding:11px; }
            .shop-card-content h3 { font-size:13px; }
            .shop-card-bottom { align-items:start; flex-direction:column; gap:8px; margin-top:12px; }
            .shop-card-bottom strong { font-size:14px; }
            .card-action { display:none; }
            .shop-pagination { align-items:flex-start; }
            .pagination-controls { flex-wrap:wrap; }
            .product-detail { grid-template-columns:1fr; gap:22px; padding:14px; }
            .detail-information { padding:4px 2px 8px; }
            .detail-information h1 { font-size:29px; }
            .detail-breadcrumb { font-size:10px; gap:7px; }
        }
        @media(max-width:380px) { .shop-grid { gap:9px; } .shop-card-content { padding:9px; } .availability { font-size:9px; } .pagination-summary { width:100%; } }
    </style>
    @stack('head')
</head>
<body>
    <header class="store-header">
        <div class="store-header-inner">
            <a href="{{ route('storefront.show', $business->slug) }}">
                <div class="store-brand">{{ $business->name }}</div>
                <div class="store-tag">Official online catalogue</div>
            </a>
            <div class="header-right"><span class="header-mark"></span> <span>Welcome to our store</span></div>
        </div>
    </header>

    <main class="store-main">
        @yield('content')
    </main>

    <footer class="store-footer">
        <div class="store-footer-inner">
            <span>{{ $business->name }}</span>
            <span>Securely powered by EES POS</span>
        </div>
    </footer>
    @stack('scripts')
</body>
</html>
