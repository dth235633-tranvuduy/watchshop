<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Watch Shop - Đồng Hồ Chính Hãng')</title>
    <meta name="description" content="@yield('meta_description', 'WatchShop — đồng hồ chính hãng 100%, bảo hành 5 năm, đền 20 lần nếu bán hàng giả, miễn phí vận chuyển đơn từ 1.000.000 đ, đổi trả trong 7 ngày.')">
    <meta property="og:title" content="@yield('title', 'Watch Shop - Đồng Hồ Chính Hãng')">
    <meta property="og:description" content="@yield('meta_description', 'WatchShop — đồng hồ chính hãng 100%, bảo hành 5 năm, miễn phí vận chuyển đơn từ 1.000.000 đ.')">
    <meta property="og:type" content="website">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Playfair+Display:wght@600;700;800&display=swap" rel="stylesheet">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <link rel="apple-touch-icon" href="{{ asset('favicon.svg') }}">
    <meta name="theme-color" content="#0d0d0d">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    @stack('styles')
    <style>
        :root {
            --ws-gold: #c9a227;
            --ws-gold-light: #e3c766;
            --ws-black: #0d0d0d;
            --ws-charcoal: #1a1a1a;
            --ws-ink: #222;
            --ws-muted: #7a7a7a;
            --ws-line: #e6e2d8;
            --ws-cream: #faf8f3;
        }
        body { font-family: 'Inter', system-ui, sans-serif; background: var(--ws-cream); color: var(--ws-ink); font-size: 16px; line-height: 1.65; }
        h1, h2, h3, h4, h5, h6, .font-display { font-family: 'Inter', system-ui, sans-serif; }
        h1 { font-size: 2.25rem; font-weight: 800; line-height: 1.25; }
        h2 { font-size: 1.8rem; font-weight: 800; line-height: 1.3; }
        h3 { font-size: 1.45rem; font-weight: 750; line-height: 1.35; }
        p, td, th, label, input, select, textarea, button, a { line-height: 1.55; }
        .form-control, .form-select { font-size: 1rem; }
        .btn { font-size: .95rem; font-weight: 700; }
        .text-muted { color: #686868 !important; }

        /* Top bar */
        .ws-topbar { background: var(--ws-black); color: #cfcfcf; font-size: .8rem; padding: 7px 0; }
        .ws-topbar a { color: #cfcfcf; text-decoration: none; transition: color .2s; }
        .ws-topbar a:hover { color: var(--ws-gold-light); }
        .ws-topbar .divider { color: #4a4a4a; margin: 0 10px; }

        /* Header */
        .ws-header { background: #fff; border-bottom: 1px solid var(--ws-line); position: relative; z-index: 1040; }
        .ws-brand { display: inline-flex; align-items: center; gap: .65rem; text-decoration: none; }
        .ws-logo-mark { width: 46px; height: 46px; flex: none; }
        .ws-logo-text { display: flex; flex-direction: column; line-height: 1.05; }
        .ws-logo-name { font-family: 'Playfair Display', Georgia, serif; font-weight: 800; font-size: 1.42rem; letter-spacing: .13em; color: var(--ws-black); white-space: nowrap; }
        .ws-logo-name span { color: var(--ws-gold); }
        .ws-logo-tag { font-size: .56rem; font-weight: 600; letter-spacing: .32em; text-transform: uppercase; color: #9a8a5a; margin-top: 3px; white-space: nowrap; }
        @media (max-width: 575.98px) { .ws-logo-mark { width: 38px; height: 38px; } .ws-logo-name { font-size: 1.12rem; } .ws-logo-tag { display: none; } }
        .ws-search .form-control { border: 1px solid var(--ws-line); border-right: 0; border-radius: 40px 0 0 40px; background: var(--ws-cream); font-size: .9rem; }
        .ws-search .form-control:focus { box-shadow: none; border-color: var(--ws-gold); }
        .ws-search .btn { border-radius: 0 40px 40px 0; background: var(--ws-gold); color: #fff; border: 1px solid var(--ws-gold); padding: 0 20px; }
        .ws-search .btn:hover { background: var(--ws-gold-light); border-color: var(--ws-gold-light); }
        .ws-icon-btn { position: relative; background: none; border: none; color: var(--ws-black); font-size: 1.15rem; padding: 6px 10px; transition: color .2s; text-decoration: none; }
        .ws-icon-btn:hover { color: var(--ws-gold); }
        .cart-badge { position: absolute; top: -2px; right: 0; background: var(--ws-gold); color: #fff; border-radius: 50%; min-width: 18px; height: 18px; font-size: 10px; display: flex; align-items: center; justify-content: center; font-weight: 700; padding: 0 4px; }

        /* Thanh quản trị + khu vực tài khoản */
        .admin-strip { background: linear-gradient(90deg, #141414, #3a2f10); color: #f3e3ae; font-size: .8rem; height: 36px; z-index: 1041; }
        .admin-strip a { color: #f3e3ae; text-decoration: none; font-weight: 600; padding: 2px 8px; border-radius: 20px; transition: background .2s, color .2s; }
        .admin-strip a:hover { background: var(--ws-gold); color: #141414; }
        .avatar-initial { width: 38px; height: 38px; border-radius: 50%; background: linear-gradient(140deg, #eecf7a, #b8860b); color: #fff; font-weight: 800; display: inline-flex; align-items: center; justify-content: center; font-size: 1rem; flex-shrink: 0; box-shadow: 0 3px 8px rgba(184,134,11,.35); }
        .avatar-initial.lg { width: 46px; height: 46px; font-size: 1.2rem; }
        .account-toggle { display: inline-flex; align-items: center; gap: 9px; text-decoration: none; color: var(--ws-black); padding: 4px 6px; border-radius: 40px; transition: background .2s; }
        .account-toggle:hover { background: var(--ws-cream); color: var(--ws-black); }
        .account-toggle::after { margin-left: 2px; color: var(--ws-muted); }
        .user-menu { min-width: 272px; padding: 0 0 8px; overflow: hidden; background: #fff; z-index: 1080; box-shadow: 0 18px 40px rgba(0,0,0,.18); }
        .user-menu-head { background: var(--ws-black); color: #fff; padding: 14px 16px; margin-bottom: 8px; }
        .user-menu .dropdown-item { padding: 8px 16px; font-size: .92rem; }
        .user-menu .dropdown-item i { width: 18px; color: var(--ws-gold); }
        .user-menu .menu-label { padding: 6px 16px 2px; font-size: .7rem; text-transform: uppercase; letter-spacing: 1.4px; color: var(--ws-muted); font-weight: 700; }
        .role-badge { font-size: .68rem; font-weight: 700; letter-spacing: .6px; text-transform: uppercase; padding: 3px 8px; border-radius: 20px; }
        .role-badge.admin { background: var(--ws-gold); color: #141414; }
        .role-badge.member { background: rgba(255,255,255,.16); color: #eee; border: 1px solid rgba(255,255,255,.35); }
        .header-action { display: inline-flex; flex-direction: column; align-items: center; gap: 0; }
        .header-action .ha-label { font-size: .66rem; font-weight: 600; color: var(--ws-muted); line-height: 1; margin-top: 1px; }
        .hotline-block { display: flex; align-items: center; gap: 10px; }
        .hotline-block .hb-icon { width: 40px; height: 40px; border-radius: 50%; border: 1px solid var(--ws-gold); color: var(--ws-gold); display: flex; align-items: center; justify-content: center; font-size: 1.05rem; }
        .hotline-block .hb-label { font-size: .7rem; color: var(--ws-muted); text-transform: uppercase; letter-spacing: .8px; line-height: 1.2; }
        .hotline-block .hb-num { font-weight: 800; color: var(--ws-black); line-height: 1.2; }

        /* Nav */
        .ws-nav { background: var(--ws-black); }
        .ws-nav .nav-link {
            color: #e8e8e8;
            font-weight: 600;
            font-size: .92rem;
            text-transform: uppercase;
            letter-spacing: .8px;
            padding: 13px 4px;
            margin: 0 14px;
            position: relative;
            transition: color .2s ease;
        }
        .ws-nav .nav-link::after {
            content: '';
            position: absolute;
            left: 50%;
            bottom: 6px;
            transform: translateX(-50%) scaleX(0);
            width: 100%;
            height: 2px;
            background: var(--ws-gold);
            transition: transform .25s ease;
            transform-origin: center;
        }
        .ws-nav .nav-link:hover { color: var(--ws-gold-light); }
        .ws-nav .nav-link:hover::after { transform: translateX(-50%) scaleX(1); }
        .ws-nav .nav-link.active { color: var(--ws-gold-light); }
        .ws-nav .nav-link.active::after { transform: translateX(-50%) scaleX(1); }
        .ws-nav .nav-link.dropdown-toggle::after {
            display: inline-block;
            margin-left: 6px;
            vertical-align: middle;
            border-top-color: currentColor;
        }
        .ws-nav .dropdown-menu {
            border-radius: 14px;
            border: 1px solid var(--ws-line);
            box-shadow: 0 16px 40px rgba(0,0,0,.18);
            margin-top: 8px;
            padding: 8px;
            animation: wsDropFade .2s ease;
        }
        @keyframes wsDropFade {
            from { opacity: 0; transform: translateY(-6px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .ws-nav .dropdown-item {
            font-size: .9rem;
            padding: 9px 14px;
            border-radius: 9px;
            transition: background .15s, color .15s, padding-left .15s;
        }
        .ws-nav .dropdown-item:hover {
            background: var(--ws-cream);
            color: var(--ws-gold);
            padding-left: 18px;
        }
        .ws-nav .mega-dropdown {
            width: min(980px, calc(100vw - 32px));
            max-height: 520px;
            overflow-y: auto;
            left: 0;
            right: auto;
            padding: 12px;
            border-radius: 12px;
            background: rgba(24,24,24,.98);
            border: 1px solid rgba(255,255,255,.12);
            color: #fff;
        }
        .ws-nav .mega-dropdown .mega-grid {
            display: grid;
            grid-template-columns: repeat(5, minmax(0, 1fr));
            gap: 8px;
        }
        .ws-nav .mega-column {
            min-width: 0;
            border-right: 1px solid rgba(255,255,255,.18);
            padding-right: 8px;
        }
        .ws-nav .mega-column:last-child {
            border-right: 0;
            padding-right: 0;
        }
        .ws-nav .mega-title {
            color: #d7c9a6;
            text-transform: uppercase;
            letter-spacing: .08em;
            font-size: .68rem;
            font-weight: 800;
            border-bottom: 1px solid rgba(255,255,255,.22);
            margin: 0 3px 5px;
            padding: 3px 0 7px;
        }
        .ws-nav .mega-dropdown .dropdown-item {
            color: #f4f4f4;
            font-size: .76rem;
            line-height: 1.25;
            padding: 4px 5px;
            white-space: normal;
        }
        .ws-nav .mega-dropdown .dropdown-item:hover {
            background: rgba(201,162,39,.12);
            color: var(--ws-gold-light);
            padding-left: 8px;
        }

        /* Product cards */
        .product-card { border: 1px solid transparent; border-radius: 0; background: #fff; box-shadow: 0 1px 3px rgba(0,0,0,.06); transition: transform .25s, box-shadow .25s, border-color .25s; }
        .product-card:hover { transform: translateY(-6px); box-shadow: 0 16px 34px rgba(0,0,0,.12); border-color: var(--ws-gold-light); }
        .product-image { width: 100%; height: 240px; object-fit: cover; background: var(--ws-cream); display: block; }
        .product-card .card-body { padding: 16px; }
        .product-card h6 { font-size: 1rem; font-weight: 700; line-height: 1.45; }
        .price { font-weight: 700; color: var(--ws-black); font-size: 1.05rem; }
        .original-price { text-decoration: line-through; color: var(--ws-muted); font-size: .85rem; margin-left: 6px; }
        .badge-discount { background: var(--ws-gold); color: #fff; font-weight: 600; }
        .rating-stars { color: var(--ws-gold); letter-spacing: 1px; }
        .product-card .product-image { transition: transform .45s ease; }
        .product-card:hover .product-image { transform: scale(1.06); }
        .product-brand { text-transform: uppercase; letter-spacing: .12em; font-weight: 700; color: var(--ws-gold); font-size: .72rem; }
        .product-name { display: -webkit-box; -webkit-line-clamp: 2; line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; min-height: 2.9em; }
        .product-name a:hover { color: var(--ws-gold) !important; }
        .product-spec-mini { font-size: .78rem; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .product-spec-mini i { color: var(--ws-gold); }
        .product-save { font-size: .78rem; font-weight: 600; color: #2e7d32; }
        .btn-add-cart { background: var(--ws-black); border: 1px solid var(--ws-black); color: #fff; font-size: .85rem; }
        .btn-add-cart:hover { background: var(--ws-gold); border-color: var(--ws-gold); color: #fff; }
        .btn-gold { background: var(--ws-gold); border: 1px solid var(--ws-gold); color: #fff; font-weight: 600; }
        .btn-gold:hover { background: var(--ws-gold-light); border-color: var(--ws-gold-light); color: #fff; }
        .btn-outline-gold { border: 1px solid var(--ws-gold); color: var(--ws-gold); font-weight: 600; }
        .btn-outline-gold:hover { background: var(--ws-gold); color: #fff; }
        .section-title { font-size: 1.75rem; font-weight: 700; margin-bottom: 26px; position: relative; display: inline-block; }
        .section-title::after { content: ''; position: absolute; bottom: -10px; left: 0; width: 54px; height: 3px; background: var(--ws-gold); }
        .brand-card { height: 100px; display: flex; align-items: center; justify-content: center; flex-direction: column; border: 1px solid var(--ws-line); background: #fff; transition: .3s; text-decoration: none; color: var(--ws-ink); }
        .brand-card:hover { border-color: var(--ws-gold); transform: translateY(-3px); box-shadow: 0 10px 22px rgba(0,0,0,.08); }
        .brand-card i { font-size: 1.9rem; color: var(--ws-gold); margin-bottom: 6px; }
        .brand-card img { max-height: 44px; max-width: 80%; object-fit: contain; }

        /* Footer */
        footer { background: var(--ws-black); color: #cfcfcf; padding: 60px 0 20px; margin-top: 60px; }
        footer h5 { color: #fff; margin-bottom: 20px; font-family: 'Inter', system-ui, sans-serif; font-size: 1.15rem; }
        footer a { color: #9d9d9d; text-decoration: none; transition: .2s; }
        footer a:hover { color: var(--ws-gold-light); }
        footer ul.list-unstyled li { margin-bottom: 9px; font-size: .9rem; }
        .pay-methods { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 12px; }
        .pay-method { min-width: 52px; height: 34px; border: 1px solid #3a3a3a; border-radius: 4px; display: flex; align-items: center; justify-content: center; font-size: .72rem; font-weight: 600; background: #171717; color: #d8d8d8; padding: 0 8px; }

        /* Thông báo (flash) theo tông đen – vàng của web, thay cho màu mặc định của Bootstrap */
        .ws-alert { background: var(--ws-black); color: #f3ecd9; border: 1px solid #2c2c2c; border-left: 4px solid var(--ws-gold); border-radius: 10px; box-shadow: 0 6px 18px rgba(13,13,13,.12); }
        .ws-alert i { color: var(--ws-gold); }
        .ws-alert-warning { border-left-color: var(--ws-gold-light, #e3c766); }
        .ws-alert-warning i { color: var(--ws-gold-light, #e3c766); }
        .ws-alert-error { border-left-color: #c44536; }
        .ws-alert-error i { color: #e88a7d; }
        .footer-trust { border-bottom: 1px solid #262626; padding-bottom: 30px; margin-bottom: 38px; }
        .footer-trust .trust-item i { color: var(--ws-gold); font-size: 1.45rem; margin-bottom: 9px; }
        .footer-trust .trust-item h6 { color: #fff; font-size: .92rem; margin-bottom: 2px; }
        .footer-trust .trust-item p { font-size: .8rem; color: #9d9d9d; margin: 0; }
        .footer-brand { font-size: 1.55rem; font-weight: 800; letter-spacing: .16em; color: #fff; line-height: 1.1; }
        .footer-brand span { color: var(--ws-gold); }
        .footer-tagline { color: var(--ws-gold-light); font-size: .78rem; letter-spacing: .28em; text-transform: uppercase; margin-top: 6px; }
        footer h5 { position: relative; padding-bottom: 11px; }
        footer h5::after { content: ''; position: absolute; left: 0; bottom: 0; width: 34px; height: 2px; background: var(--ws-gold); }
        .footer-social { display: flex; gap: 10px; margin-top: 20px; }
        .footer-social a { width: 38px; height: 38px; border: 1px solid #3a3a3a; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; color: #d8d8d8; font-size: .95rem; }
        .footer-social a:hover { border-color: var(--ws-gold); background: var(--ws-gold); color: #0d0d0d; transform: translateY(-2px); }
        .footer-social .zalo-txt { font-weight: 800; font-size: .72rem; }
        .footer-contact { list-style: none; padding: 0; margin: 0; }
        .footer-contact li { display: flex; gap: 10px; margin-bottom: 12px; font-size: .9rem; color: #cfcfcf; }
        .footer-contact i { color: var(--ws-gold); margin-top: 3px; }
        .footer-contact a { color: #cfcfcf; }
        .offcanvas-header { background: var(--ws-black); color: #fff; }

        @media (max-width: 991px) {
            .ws-nav .mega-dropdown {
                width: 100%;
                max-height: 55vh;
                overflow-y: auto;
                padding: 8px;
            }
            .ws-nav .mega-dropdown .mega-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }
    </style>
</head>
<body>
    @php
        $loaisanpham = App\Models\LoaiSanPham::all();
        $hangsanxuatMenu = App\Models\HangSanXuat::all();
        $chatlieudayMenu = App\Models\ChatLieuDay::orderBy('tenchatlieu')->get();
        $phongcachMenu = App\Models\PhongCach::orderBy('tenphongcach')->get();
        $cart = session('cart', []);
        $cartTotal = collect($cart)->sum(fn (array $item): float => $item['price'] * $item['qty']);
        $cartQuantity = collect($cart)->sum(fn (array $item): int => (int) $item['qty']);
    @endphp

    @php
        $isAdminUser = auth()->check() && auth()->user()->role === 'admin';
        $isStaffUser = auth()->check() && auth()->user()->role === 'staff';
        $coQuyenQuanTri = $isAdminUser || $isStaffUser;
    @endphp

    <!-- Thanh quản trị: chỉ hiện khi đăng nhập bằng tài khoản admin / nhân viên -->
    @if($coQuyenQuanTri)
    <div class="admin-strip d-none d-lg-flex align-items-center">
        <div class="container d-flex justify-content-between align-items-center">
            <span><i class="fas fa-user-shield me-2"></i>Bạn đang đăng nhập với quyền <strong>{{ $isAdminUser ? 'Quản trị viên' : 'Nhân viên' }}</strong></span>
            <nav class="d-flex align-items-center gap-1">
                <a href="{{ route('admin.home') }}"><i class="fas fa-gauge me-1"></i>Tổng quan</a>
                <a href="{{ route('admin.donhang.danhsach') }}"><i class="fas fa-shopping-cart me-1"></i>Đơn hàng</a>
                <a href="{{ route('admin.doitra.danhsach') }}"><i class="fas fa-rotate-left me-1"></i>Đổi trả</a>
                <a href="{{ route('admin.sanpham.danhsach') }}"><i class="fas fa-tag me-1"></i>Sản phẩm</a>
                <a href="{{ route('admin.kho.danhsach') }}"><i class="fas fa-boxes-stacked me-1"></i>Kho hàng</a>
            </nav>
        </div>
    </div>
    @endif

    <!-- Top bar -->
    <div class="ws-topbar d-none d-lg-block" style="height: 34px;">
        <div class="container d-flex justify-content-between align-items-center">
            <div>
                <i class="fas fa-headset me-1"></i> Hotline: <a href="tel:0909123456"><strong>0909 123 456</strong></a>
                <span class="divider">|</span>
                <i class="fas fa-truck-fast me-1"></i> Miễn phí vận chuyển đơn từ 1.000.000 đ
            </div>
            <div class="d-flex align-items-center">
                <a href="{{ route('frontend.lienhe') }}">Liên hệ</a>
                <span class="divider">|</span>
                <a href="{{ route('frontend.tuyendung') }}">Tuyển dụng</a>
                <span class="divider">|</span>
                <span><i class="fas fa-globe me-1"></i>VN / <strong>VND ₫</strong></span>
            </div>
        </div>
    </div>

    <!-- Header -->
    <header class="ws-header shadow-sm">
        <div class="container py-3">
            <div class="row align-items-center g-2">
                <div class="col-lg-3 col-7">
                    <a class="ws-brand" href="{{ route('frontend.home') }}" aria-label="WatchShop — về trang chủ">
                        <svg class="ws-logo-mark" viewBox="0 0 64 64" role="img" aria-label="Logo WatchShop" xmlns="http://www.w3.org/2000/svg">
                            <defs>
                                <linearGradient id="wsGoldH" x1="0" y1="0" x2="1" y2="1">
                                    <stop offset="0" stop-color="#f0d97a"/>
                                    <stop offset=".5" stop-color="#c9a227"/>
                                    <stop offset="1" stop-color="#8f6f14"/>
                                </linearGradient>
                            </defs>
                            <circle cx="32" cy="32" r="24.5" fill="#111111"/>
                            <circle cx="32" cy="32" r="28.5" fill="none" stroke="url(#wsGoldH)" stroke-width="3.5"/>
                            <g stroke="#e3c766" stroke-linecap="round">
                                <line x1="32" y1="8" x2="32" y2="12.5" stroke-width="2.6"/>
                                <line x1="44" y1="11.2" x2="42.3" y2="14.3" stroke-width="1.8"/>
                                <line x1="52.8" y1="20" x2="49.8" y2="21.8" stroke-width="1.8"/>
                                <line x1="56" y1="32" x2="51.5" y2="32" stroke-width="2.6"/>
                                <line x1="52.8" y1="44" x2="49.8" y2="42.3" stroke-width="1.8"/>
                                <line x1="44" y1="52.8" x2="42.3" y2="49.8" stroke-width="1.8"/>
                                <line x1="32" y1="56" x2="32" y2="51.5" stroke-width="2.6"/>
                                <line x1="20" y1="52.8" x2="21.8" y2="49.8" stroke-width="1.8"/>
                                <line x1="11.2" y1="44" x2="14.3" y2="42.3" stroke-width="1.8"/>
                                <line x1="8" y1="32" x2="12.5" y2="32" stroke-width="2.6"/>
                                <line x1="11.2" y1="20" x2="14.3" y2="21.8" stroke-width="1.8"/>
                                <line x1="20" y1="11.2" x2="21.8" y2="14.3" stroke-width="1.8"/>
                            </g>
                            <g stroke="#e3c766" stroke-linecap="round">
                                <line x1="32" y1="32" x2="20.7" y2="25.5" stroke-width="3.4"/>
                                <line x1="32" y1="32" x2="47.6" y2="23" stroke-width="2.6"/>
                            </g>
                            <circle cx="32" cy="32" r="2.6" fill="#e3c766"/>
                        </svg>
                        <span class="ws-logo-text">
                            <span class="ws-logo-name">WATCH<span>SHOP</span></span>
                            <span class="ws-logo-tag">Đồng hồ chính hãng</span>
                        </span>
                    </a>
                </div>
                <div class="col-lg-4 d-none d-lg-block">
                    <form class="ws-search" method="GET" action="{{ route('frontend.sanpham') }}">
                        <div class="input-group">
                            <input type="text" name="search" class="form-control py-2" placeholder="Tìm kiếm đồng hồ, thương hiệu...">
                            <button class="btn" type="submit"><i class="fas fa-search"></i></button>
                        </div>
                    </form>
                </div>
                <div class="col-lg-5 col-5 d-flex justify-content-end align-items-center">
                    <div class="hotline-block d-none d-xl-flex me-4">
                        <span class="hb-icon"><i class="fas fa-headset"></i></span>
                        <span>
                            <span class="hb-label d-block">Hotline mua hàng</span>
                            <a href="tel:0909123456" class="hb-num text-decoration-none">0909 123 456</a>
                        </span>
                    </div>
                    <button class="ws-icon-btn d-lg-none" data-bs-toggle="offcanvas" data-bs-target="#offcanvasSearch" aria-label="Tìm kiếm"><i class="fas fa-search"></i></button>
                    <span class="header-action ms-2">
                        <button type="button" class="ws-icon-btn" data-bs-toggle="offcanvas" data-bs-target="#offcanvasCart" aria-label="Giỏ hàng">
                            <i class="fas fa-shopping-bag"></i><span class="cart-badge" id="cartBadge">{{ $cartQuantity }}</span>
                        </button>
                        <span class="ha-label d-none d-md-block">Giỏ hàng</span>
                    </span>
                    @guest
                        <a href="{{ route('login') }}" class="ws-icon-btn ms-2 d-md-none" aria-label="Đăng nhập"><i class="fas fa-user"></i></a>
                        <a href="{{ route('login') }}" class="btn btn-outline-dark btn-sm ms-3 d-none d-md-inline">Đăng nhập</a>
                        <a href="{{ route('register') }}" class="btn btn-gold btn-sm ms-2 d-none d-md-inline">Đăng ký</a>
                    @else
                        <div class="dropdown ms-3">
                            <a class="account-toggle dropdown-toggle" href="#" data-bs-toggle="dropdown" aria-expanded="false">
                                <span class="avatar-initial">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr(Auth::user()->name, 0, 1)) }}</span>
                                <span class="d-none d-md-flex flex-column align-items-start lh-sm">
                                    <small class="text-muted" style="font-size:.68rem;">Xin chào,</small>
                                    <span class="fw-bold" style="font-size:.92rem;">{{ Auth::user()->name }}</span>
                                </span>
                            </a>
                            <ul class="dropdown-menu dropdown-menu-end shadow user-menu">
                                <li class="user-menu-head">
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="avatar-initial lg">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr(Auth::user()->name, 0, 1)) }}</span>
                                        <div class="lh-sm">
                                            <div class="fw-bold">{{ Auth::user()->name }}</div>
                                            <div class="small text-white-50">{{ Auth::user()->email }}</div>
                                            <span class="role-badge {{ $coQuyenQuanTri ? 'admin' : 'member' }} mt-1 d-inline-block">{{ $isAdminUser ? 'Quản trị viên' : ($isStaffUser ? 'Nhân viên' : 'Thành viên') }}</span>
                                        </div>
                                    </div>
                                </li>
                                <li><div class="menu-label">Tài khoản của tôi</div></li>
                                <li><a class="dropdown-item" href="{{ route('user.home') }}"><i class="fas fa-tachometer-alt me-2"></i>Trang cá nhân</a></li>
                                <li><a class="dropdown-item" href="{{ route('user.donhang') }}"><i class="fas fa-shopping-bag me-2"></i>Đơn hàng của tôi</a></li>
                                @if($coQuyenQuanTri)
                                    <li><hr class="dropdown-divider"></li>
                                    <li><div class="menu-label">{{ $isAdminUser ? 'Quản trị cửa hàng' : 'Khu vực làm việc' }}</div></li>
                                    <li><a class="dropdown-item fw-bold" style="color:var(--ws-gold);" href="{{ route('admin.home') }}"><i class="fas fa-gauge me-2"></i>{{ $isAdminUser ? 'Vào trang quản trị' : 'Vào khu vực làm việc' }}</a></li>
                                    <li><a class="dropdown-item" href="{{ route('admin.donhang.danhsach') }}"><i class="fas fa-shopping-cart me-2"></i>Quản lý đơn hàng</a></li>
                                    <li><a class="dropdown-item" href="{{ route('admin.doitra.danhsach') }}"><i class="fas fa-rotate-left me-2"></i>Quản lý đổi trả</a></li>
                                    <li><a class="dropdown-item" href="{{ route('admin.kho.danhsach') }}"><i class="fas fa-boxes-stacked me-2"></i>Quản lý kho hàng</a></li>
                                @endif
                                <li><hr class="dropdown-divider"></li>
                                <li><form method="POST" action="{{ route('logout') }}">@csrf<button type="submit" class="dropdown-item text-danger"><i class="fas fa-sign-out-alt me-2" style="color:inherit;"></i>Đăng xuất</button></form></li>
                            </ul>
                        </div>
                    @endguest
                </div>
            </div>
        </div>
        <!-- Nav row -->
        <nav class="ws-nav">
            <div class="container d-flex justify-content-between align-items-center">
                <ul class="nav align-items-center">
                    <li class="nav-item"><a class="nav-link {{ request()->routeIs('frontend.home') ? 'active' : '' }}" href="{{ route('frontend.home') }}">Trang chủ</a></li>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle {{ request()->routeIs('frontend.sanpham*') ? 'active' : '' }}" href="#" data-bs-toggle="dropdown">Danh mục</a>
                        <ul class="dropdown-menu mega-dropdown">
                            <li class="mega-grid">
                                <div class="mega-column">
                                    <div class="mega-title">Thương hiệu</div>
                                    <a class="dropdown-item" href="{{ route('frontend.sanpham') }}">Tất cả thương hiệu</a>
                                    @foreach($hangsanxuatMenu as $hsx)
                                        <a class="dropdown-item" href="{{ route('frontend.sanpham', ['hangsanxuat_id' => $hsx->id]) }}">{{ $hsx->tenhang }}</a>
                                    @endforeach
                                </div>
                                <div class="mega-column">
                                    <div class="mega-title">Mức giá</div>
                                    <a class="dropdown-item" href="{{ route('frontend.sanpham', ['price_max' => 2000000]) }}">Dưới 2 triệu</a>
                                    <a class="dropdown-item" href="{{ route('frontend.sanpham', ['price_min' => 2000000, 'price_max' => 5000000]) }}">Từ 2 triệu đến 5 triệu</a>
                                    <a class="dropdown-item" href="{{ route('frontend.sanpham', ['price_min' => 5000000, 'price_max' => 10000000]) }}">Từ 5 triệu đến 10 triệu</a>
                                    <a class="dropdown-item" href="{{ route('frontend.sanpham', ['price_min' => 10000000, 'price_max' => 20000000]) }}">Từ 10 triệu đến 20 triệu</a>
                                    <a class="dropdown-item" href="{{ route('frontend.sanpham', ['price_min' => 20000000, 'price_max' => 50000000]) }}">Từ 20 triệu đến 50 triệu</a>
                                    <a class="dropdown-item" href="{{ route('frontend.sanpham', ['price_min' => 50000000]) }}">Trên 50 triệu</a>
                                </div>
                                <div class="mega-column">
                                    <div class="mega-title">Loại máy</div>
                                    <a class="dropdown-item" href="{{ route('frontend.sanpham') }}">Tất cả loại máy</a>
                                    @foreach($loaisanpham as $lsp)
                                        <a class="dropdown-item" href="{{ route('frontend.sanpham.phanloai', $lsp->tenloai_slug) }}">{{ $lsp->tenloai }}</a>
                                    @endforeach
                                </div>
                                <div class="mega-column">
                                    <div class="mega-title">Chất liệu dây</div>
                                    @foreach($chatlieudayMenu as $item)
                                        <a class="dropdown-item" href="{{ route('frontend.sanpham', ['chatlieuday' => $item->tenchatlieu]) }}">{{ $item->tenchatlieu }}</a>
                                    @endforeach
                                </div>
                                <div class="mega-column">
                                    <div class="mega-title">Phong cách</div>
                                    @foreach($phongcachMenu as $item)
                                        <a class="dropdown-item" href="{{ route('frontend.sanpham', ['phongcach' => $item->tenphongcach]) }}">{{ $item->tenphongcach }}</a>
                                    @endforeach
                                </div>
                            </li>
                        </ul>
                    </li>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown">Thương hiệu</a>
                        <ul class="dropdown-menu">
                            @foreach($hangsanxuatMenu as $hsx)
                                <li><a class="dropdown-item" href="{{ route('frontend.sanpham', ['hangsanxuat_id' => $hsx->id]) }}"><i class="fas fa-angle-right me-2" style="color:var(--ws-muted);"></i>{{ $hsx->tenhang }}</a></li>
                            @endforeach
                        </ul>
                    </li>
                    <li class="nav-item"><a class="nav-link {{ request()->routeIs('frontend.sanpham') && !request()->route('tenloai_slug') ? 'active' : '' }}" href="{{ route('frontend.sanpham') }}">Sản phẩm</a></li>
                    <li class="nav-item"><a class="nav-link {{ request()->routeIs('frontend.tuyendung') ? 'active' : '' }}" href="{{ route('frontend.tuyendung') }}">Tuyển dụng</a></li>
                    <li class="nav-item"><a class="nav-link {{ request()->routeIs('frontend.lienhe') ? 'active' : '' }}" href="{{ route('frontend.lienhe') }}">Liên hệ</a></li>
                </ul>
                <div class="d-none d-lg-flex align-items-center gap-3" style="color:var(--ws-gold-light); font-size:.82rem; letter-spacing:.5px;">
                    <i class="fas fa-gem"></i>
                    <span style="color:#b8b8b8;">Hàng chính hãng · Bảo hành 5 năm</span>
                </div>
            </div>
        </nav>
    </header>

    <!-- Quick search offcanvas (mobile) -->
    <div class="offcanvas offcanvas-top" tabindex="-1" id="offcanvasSearch" style="height: auto;">
        <div class="offcanvas-header">
            <h5 class="offcanvas-title"><i class="fas fa-search me-2"></i>Tìm kiếm</h5>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas"></button>
        </div>
        <div class="offcanvas-body">
            <form method="GET" action="{{ route('frontend.sanpham') }}">
                <div class="input-group">
                    <input type="text" name="search" class="form-control" placeholder="Tìm kiếm sản phẩm..." autofocus>
                    <button class="btn btn-gold" type="submit"><i class="fas fa-search"></i></button>
                </div>
            </form>
        </div>
    </div>

    <!-- Mini cart offcanvas -->
    <div class="offcanvas offcanvas-end" tabindex="-1" id="offcanvasCart" style="width: 400px;">
        <div class="offcanvas-header">
            <h5 class="offcanvas-title"><i class="fas fa-shopping-bag me-2"></i>Giỏ hàng ({{ $cartQuantity }})</h5>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas"></button>
        </div>
        <div class="offcanvas-body">
            @forelse($cart as $rowId => $item)
                <div class="d-flex justify-content-between align-items-start border-bottom pb-3 mb-3">
                    <div class="d-flex align-items-start me-2">
                        @if(! empty($item['image']))
                            @php
                                $offcanvasImage = str_starts_with($item['image'], 'http')
                                    ? $item['image']
                                    : route('frontend.hinhanh', ['path' => $item['image']]);
                            @endphp
                            <img src="{{ $offcanvasImage }}" alt="{{ $item['name'] }}"
                                 class="rounded me-2" style="width:56px;height:56px;object-fit:cover;">
                        @endif
                        <div>
                            <div class="fw-semibold" style="font-size:.9rem;">{{ $item['name'] }}</div>
                            <small class="text-muted">{{ $item['qty'] }} x {{ number_format($item['price'], 0, ',', '.') }} đ</small>
                            <div class="small fw-bold mt-1">{{ number_format($item['qty'] * $item['price'], 0, ',', '.') }} đ</div>
                        </div>
                    </div>
                    <a href="{{ route('frontend.giohang.xoa', $rowId) }}" class="text-danger" aria-label="Xóa"><i class="fas fa-trash"></i></a>
                </div>
            @empty
                <p class="text-center text-muted py-4"><i class="fas fa-box-open fa-2x mb-2 d-block"></i>Giỏ hàng đang trống</p>
            @endforelse
        </div>
        <div class="border-top p-3 bg-white">
            <div class="d-flex justify-content-between mb-3"><span><strong>Tổng tiền:</strong></span><span class="fw-bold" style="color:var(--ws-gold);">{{ number_format($cartTotal, 0, ',', '.') }} đ</span></div>
            @if($cartQuantity > 0)
                <a href="{{ route('user.dathang') }}" class="btn btn-gold w-100 mb-2">Tiến hành thanh toán</a>
            @endif
            <a href="{{ route('frontend.giohang') }}" class="btn btn-outline-dark w-100">Xem giỏ hàng</a>
        </div>
    </div>

    <!-- Main content -->
    <main class="container py-4">
        @if(session('success'))
            <div class="alert ws-alert alert-dismissible fade show" role="alert"><i class="fas fa-circle-check me-2"></i>{{ session('success') }}<button type="button" class="btn-close btn-close-white" data-bs-dismiss="alert"></button></div>
        @endif
        @if(session('warning'))
            <div class="alert ws-alert ws-alert-warning alert-dismissible fade show" role="alert"><i class="fas fa-triangle-exclamation me-2"></i>{{ session('warning') }}<button type="button" class="btn-close btn-close-white" data-bs-dismiss="alert"></button></div>
        @endif
        @if(session('error'))
            <div class="alert ws-alert ws-alert-error alert-dismissible fade show" role="alert"><i class="fas fa-circle-exclamation me-2"></i>{{ session('error') }}<button type="button" class="btn-close btn-close-white" data-bs-dismiss="alert"></button></div>
        @endif
        @yield('content')
    </main>

    <!-- Footer -->
    <footer>
        @php
            $footerZaloDigits = preg_replace('/\D+/', '', (string) config('contact.zalo'));
            $footerZaloLink = $footerZaloDigits !== '' ? 'https://zalo.me/'.$footerZaloDigits : null;
        @endphp
        <div class="container">
            <div class="footer-trust">
                <div class="row g-3 text-center">
                    <div class="col-6 col-lg-3">
                        <div class="trust-item">
                            <i class="fas fa-gem"></i>
                            <h6>Chính hãng 100%</h6>
                            <p>Đền 20 lần nếu phát hiện hàng giả</p>
                        </div>
                    </div>
                    <div class="col-6 col-lg-3">
                        <div class="trust-item">
                            <i class="fas fa-shield-halved"></i>
                            <h6>Bảo hành 5 năm</h6>
                            <p>Áp dụng cho mọi sản phẩm bán ra</p>
                        </div>
                    </div>
                    <div class="col-6 col-lg-3">
                        <div class="trust-item">
                            <i class="fas fa-truck-fast"></i>
                            <h6>Giao hàng toàn quốc</h6>
                            <p>Miễn phí vận chuyển cho đơn từ 1.000.000đ</p>
                        </div>
                    </div>
                    <div class="col-6 col-lg-3">
                        <div class="trust-item">
                            <i class="fas fa-rotate-left"></i>
                            <h6>Đổi trả trong 7 ngày</h6>
                            <p>Hoàn tiền về tài khoản trong 2–5 ngày làm việc</p>
                        </div>
                    </div>
                </div>
            </div>
            <div class="row g-4">
                <div class="col-lg-4 col-md-6">
                    <div class="d-flex align-items-center gap-2">
                        <svg viewBox="0 0 64 64" style="width:40px;height:40px;flex:none;" role="img" aria-label="Logo WatchShop" xmlns="http://www.w3.org/2000/svg">
                            <defs>
                                <linearGradient id="wsGoldF" x1="0" y1="0" x2="1" y2="1">
                                    <stop offset="0" stop-color="#f0d97a"/>
                                    <stop offset=".5" stop-color="#c9a227"/>
                                    <stop offset="1" stop-color="#8f6f14"/>
                                </linearGradient>
                            </defs>
                            <circle cx="32" cy="32" r="24.5" fill="#111111"/>
                            <circle cx="32" cy="32" r="28.5" fill="none" stroke="url(#wsGoldF)" stroke-width="3.5"/>
                            <g stroke="#e3c766" stroke-linecap="round">
                                <line x1="32" y1="8" x2="32" y2="12.5" stroke-width="2.6"/>
                                <line x1="44" y1="11.2" x2="42.3" y2="14.3" stroke-width="1.8"/>
                                <line x1="52.8" y1="20" x2="49.8" y2="21.8" stroke-width="1.8"/>
                                <line x1="56" y1="32" x2="51.5" y2="32" stroke-width="2.6"/>
                                <line x1="52.8" y1="44" x2="49.8" y2="42.3" stroke-width="1.8"/>
                                <line x1="44" y1="52.8" x2="42.3" y2="49.8" stroke-width="1.8"/>
                                <line x1="32" y1="56" x2="32" y2="51.5" stroke-width="2.6"/>
                                <line x1="20" y1="52.8" x2="21.8" y2="49.8" stroke-width="1.8"/>
                                <line x1="11.2" y1="44" x2="14.3" y2="42.3" stroke-width="1.8"/>
                                <line x1="8" y1="32" x2="12.5" y2="32" stroke-width="2.6"/>
                                <line x1="11.2" y1="20" x2="14.3" y2="21.8" stroke-width="1.8"/>
                                <line x1="20" y1="11.2" x2="21.8" y2="14.3" stroke-width="1.8"/>
                            </g>
                            <g stroke="#e3c766" stroke-linecap="round">
                                <line x1="32" y1="32" x2="20.7" y2="25.5" stroke-width="3.4"/>
                                <line x1="32" y1="32" x2="47.6" y2="23" stroke-width="2.6"/>
                            </g>
                            <circle cx="32" cy="32" r="2.6" fill="#e3c766"/>
                        </svg>
                        <div>
                            <div class="footer-brand">WATCH<span>SHOP</span></div>
                            <div class="footer-tagline">Đồng hồ chính hãng</div>
                        </div>
                    </div>
                    <p class="small mt-3 mb-0">Website bán đồng hồ chính hãng, chất lượng cao, giá tốt nhất thị trường. Đồng hành cùng bạn trên mọi hành trình.</p>
                    <div class="footer-social">
                        @if(config('contact.facebook'))<a href="{{ config('contact.facebook') }}" target="_blank" rel="noopener" title="Facebook của shop"><i class="fab fa-facebook-f"></i></a>@endif
                        @if(config('contact.instagram'))<a href="{{ config('contact.instagram') }}" target="_blank" rel="noopener" title="Instagram của shop"><i class="fab fa-instagram"></i></a>@endif
                        @if(config('contact.tiktok'))<a href="{{ config('contact.tiktok') }}" target="_blank" rel="noopener" title="TikTok của shop"><i class="fab fa-tiktok"></i></a>@endif
                        @if($footerZaloLink)<a href="{{ $footerZaloLink }}" target="_blank" rel="noopener" title="Zalo của shop"><span class="zalo-txt">Zalo</span></a>@endif
                    </div>
                </div>
                <div class="col-lg-2 col-md-6">
                    <h5>Khám phá</h5>
                    <ul class="list-unstyled">
                        <li><a href="{{ route('frontend.home') }}">Trang chủ</a></li>
                        <li><a href="{{ route('frontend.sanpham') }}">Sản phẩm</a></li>
                        <li><a href="{{ route('frontend.chinhsach') }}">Chính sách</a></li>
                        <li><a href="{{ route('frontend.tuyendung') }}">Tuyển dụng</a></li>
                        <li><a href="{{ route('frontend.lienhe') }}">Liên hệ</a></li>
                    </ul>
                </div>
                <div class="col-lg-3 col-md-6">
                    <h5>Hỗ trợ khách hàng</h5>
                    <ul class="list-unstyled">
                        <li><a href="{{ route('frontend.tracuu.donhang') }}"><i class="fas fa-magnifying-glass me-2"></i>Tra cứu đơn hàng</a></li>
                        <li><a href="{{ route('frontend.tracuu.baohanh') }}"><i class="fas fa-shield-halved me-2"></i>Tra cứu bảo hành</a></li>
                        <li><a href="{{ route('frontend.chinhsach') }}#giao-hang"><i class="fas fa-shipping-fast me-2"></i>Chính sách giao hàng</a></li>
                        <li><a href="{{ route('frontend.chinhsach') }}#doi-tra"><i class="fas fa-undo me-2"></i>Chính sách đổi trả</a></li>
                        <li><a href="{{ route('frontend.chinhsach') }}#bao-hanh"><i class="fas fa-award me-2"></i>Chính sách bảo hành</a></li>
                        <li><a href="{{ route('frontend.lienhe') }}"><i class="fas fa-headset me-2"></i>Liên hệ hỗ trợ</a></li>
                    </ul>
                </div>
                <div class="col-lg-3 col-md-6">
                    <h5>Liên hệ</h5>
                    <ul class="footer-contact">
                        <li><i class="fas fa-map-marker-alt"></i><span>123 Đường Đồng Hồ, Quận 1, TP. Hồ Chí Minh</span></li>
                        <li><i class="fas fa-phone"></i><a href="tel:{{ preg_replace('/\D+/', '', (string) config('contact.hotline')) }}">{{ config('contact.hotline') }}</a></li>
                        <li><i class="fas fa-envelope"></i><a href="mailto:{{ config('contact.email') }}">{{ config('contact.email') }}</a></li>
                        <li><i class="fas fa-clock"></i><span>8:00 - 21:00 (Thứ 2 - Chủ Nhật)</span></li>
                    </ul>
                </div>
            </div>
            <hr class="my-4" style="border-color:#2a2a2a;">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-center gap-3 pb-2">
                <div class="small text-center text-md-start">&copy; {{ date('Y') }} WatchShop. Mọi quyền được bảo lưu. Giá trên website đã bao gồm VAT.</div>
                <div class="pay-methods" style="margin-top:0;">
                    <span class="pay-method">COD</span><span class="pay-method">VietQR</span><span class="pay-method">Chuyển khoản</span>
                </div>
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    document.addEventListener('DOMContentLoaded', function () {
        window.watchShopInitGroupedNumbers = function (root) {
            (root || document).querySelectorAll('[data-thousands]').forEach(function (input) {
                var decimals = parseInt(input.dataset.decimals || '0', 10);
                function formatInteger(value) {
                    var digits = String(value || '').replace(/\D/g, '');
                    return digits.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
                }
                function formatInput() {
                    if (!decimals) {
                        input.value = formatInteger(input.value);
                        return;
                    }
                    var value = input.value.replace(/\./g, '');
                    var parts = value.split(',');
                    var integer = formatInteger(parts[0]);
                    var fraction = (parts[1] || '').replace(/\D/g, '').slice(0, decimals);
                    input.value = integer + (parts.length > 1 ? ',' + fraction : '');
                }
                if (!input.dataset.groupedInitialized) {
                    input.dataset.groupedInitialized = '1';
                    if (decimals && input.value && input.value.indexOf(',') === -1 && input.value.indexOf('.') !== -1) {
                        var decimalParts = input.value.split('.');
                        input.value = formatInteger(decimalParts[0]) + (decimalParts[1] ? ',' + decimalParts[1] : '');
                    } else if (input.value) {
                        formatInput();
                    }
                    input.addEventListener('input', formatInput);
                    input.addEventListener('blur', formatInput);
                }
            });
        };
        window.watchShopInitGroupedNumbers();
        document.querySelectorAll('form').forEach(function (form) {
            form.addEventListener('submit', function () {
                form.querySelectorAll('[data-thousands]').forEach(function (input) {
                    var decimals = parseInt(input.dataset.decimals || '0', 10);
                    input.value = decimals
                        ? input.value.replace(/\./g, '').replace(',', '.')
                        : input.value.replace(/\./g, '');
                });
            });
        });
    });
    </script>
    @stack('scripts')
</body>
</html>