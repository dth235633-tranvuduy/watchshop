<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Admin - Watch Shop')</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Playfair+Display:wght@600;700;800&display=swap" rel="stylesheet">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <link rel="apple-touch-icon" href="{{ asset('favicon.svg') }}">
    <meta name="theme-color" content="#0d0d0d">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --ws-gold: #c9a227;
            --ws-gold-light: #e3c766;
            --ws-black: #0d0d0d;
            --ws-cream: #faf8f3;
            --ws-line: #e6e2d8;
            --ws-ink: #222;
            --ws-muted: #7a7a7a;
        }

        * { -webkit-font-smoothing: antialiased; -moz-osx-font-smoothing: grayscale; }

        body {
            font-family: 'Inter', system-ui, sans-serif;
            background: var(--ws-cream);
            color: var(--ws-ink);
            padding-top: 72px;
            font-size: 16px;
            line-height: 1.65;
        }

        ::-webkit-scrollbar { width: 9px; height: 9px; }
        ::-webkit-scrollbar-track { background: var(--ws-cream); }
        ::-webkit-scrollbar-thumb { background: #d8d2c4; border-radius: 8px; }
        ::-webkit-scrollbar-thumb:hover { background: var(--ws-gold); }

        h1, h2, h3, h4, h5, h6, .font-display { font-family: 'Inter', system-ui, sans-serif; }
        h1 { font-size: 2rem; font-weight: 800; line-height: 1.25; }
        h2 { font-size: 1.65rem; font-weight: 800; line-height: 1.3; }
        h3 { font-size: 1.35rem; font-weight: 750; line-height: 1.35; }
        h4, h5, h6 { font-weight: 700; line-height: 1.4; }
        p, td, th, label, input, select, textarea, button, a { line-height: 1.55; }
        .table { font-size: .95rem; color: var(--ws-ink); }
        .table td, .table th { padding-top: .85rem; padding-bottom: .85rem; }
        .form-control, .form-select { font-size: 1rem; }
        .btn { font-size: .95rem; font-weight: 700; }
        .text-muted { color: #686868 !important; }

        /* ---------- Admin navbar ---------- */
        .ws-admin-nav {
            background: var(--ws-black);
            box-shadow: 0 4px 18px rgba(0,0,0,.22);
            padding: 14px 0;
            border-bottom: 1px solid rgba(201,162,39,.18);
        }
        .ws-admin-brand {
            font-family: 'Inter', system-ui, sans-serif;
            font-weight: 800;
            font-size: 1.45rem;
            color: #fff !important;
            letter-spacing: .3px;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 10px;
            white-space: nowrap;
        }
        .ws-admin-brand .ws-logo-mark { width: 40px; height: 40px; flex: none; }
        .ws-admin-brand .brand-text { display: flex; flex-direction: column; line-height: 1.1; }
        .ws-admin-brand .brand-name { font-family: 'Playfair Display', Georgia, serif; color: #fff; font-size: 1.18rem; font-weight: 800; letter-spacing: .12em; white-space: nowrap; }
        .ws-admin-brand .brand-name span { color: var(--ws-gold); }
        .ws-admin-brand .brand-role { color: var(--ws-gold); font-weight: 700; font-size: .62rem; letter-spacing: .18em; text-transform: uppercase; margin-top: 3px; }

        .ws-admin-nav .nav-link {
            color: #cfcfcf !important;
            font-size: .9rem;
            font-weight: 600;
            padding: 14px 4px !important;
            margin: 0 12px;
            position: relative;
            transition: color .2s ease;
            display: flex;
            align-items: center;
            gap: 7px;
            text-transform: none;
            letter-spacing: 0;
        }
        .ws-admin-nav .nav-link i { font-size: .82rem; opacity: .7; transition: opacity .2s, color .2s; }
        .ws-admin-nav .nav-link::after {
            content: '';
            position: absolute;
            left: 50%;
            bottom: 4px;
            transform: translateX(-50%) scaleX(0);
            width: 100%;
            height: 2px;
            background: var(--ws-gold);
            transition: transform .25s ease;
            transform-origin: center;
        }
        .ws-admin-nav .nav-link:hover { color: var(--ws-gold-light) !important; }
        .ws-admin-nav .nav-link:hover i { opacity: 1; color: var(--ws-gold); }
        .ws-admin-nav .nav-link:hover::after { transform: translateX(-50%) scaleX(1); }
        .ws-admin-nav .nav-link.active { color: var(--ws-gold-light) !important; }
        .ws-admin-nav .nav-link.active i { opacity: 1; color: var(--ws-gold); }
        .ws-admin-nav .nav-link.active::after { transform: translateX(-50%) scaleX(1); }

        .ws-admin-nav .dropdown-menu {
            border: none;
            border-radius: 14px;
            padding: 8px;
            box-shadow: 0 16px 40px rgba(0,0,0,.18);
            margin-top: 8px;
        }
        .ws-admin-nav .dropdown-item {
            border-radius: 9px;
            padding: 9px 14px;
            font-size: .9rem;
        }
        .ws-admin-nav .dropdown-item:hover { background: var(--ws-cream); color: var(--ws-gold); }

        /* ---------- Shared action buttons ---------- */
        .btn-gold {
            background: linear-gradient(135deg, var(--ws-gold) 0%, #b8911f 100%);
            border: none;
            color: #fff;
            font-weight: 600;
            border-radius: 12px;
            box-shadow: 0 4px 14px rgba(201,162,39,.28);
            transition: transform .15s, box-shadow .2s;
        }
        .btn-gold:hover { transform: translateY(-1px); box-shadow: 0 6px 18px rgba(201,162,39,.4); color: #fff; }

        .btn-outline-gold {
            border: 1px solid var(--ws-gold);
            color: var(--ws-gold);
            font-weight: 600;
            border-radius: 12px;
            transition: .2s;
        }
        .btn-outline-gold:hover { background: var(--ws-gold); color: #fff; }

        .btn-soft-danger {
            background: rgba(198,40,40,.10);
            border: 1px solid rgba(198,40,40,.22);
            color: #b3261e;
            font-weight: 600;
            border-radius: 12px;
            transition: .2s;
        }
        .btn-soft-danger:hover { background: #b3261e; border-color: #b3261e; color: #fff; }

        /* ---------- Cards & tables ---------- */
        .vip-card {
            border: 1px solid var(--ws-line);
            border-radius: 20px;
            background: #fff;
            box-shadow: 0 10px 28px rgba(13,13,13,.05);
        }
        .vip-card .card-header {
            background: #fff;
            border-bottom: 1px solid var(--ws-line);
            border-radius: 20px 20px 0 0 !important;
            font-weight: 700;
            padding: 18px 22px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .vip-card .card-header i { color: var(--ws-gold); }

        .table-vip thead th {
            background: var(--ws-cream);
            border-bottom: 1px solid var(--ws-line);
            font-size: .78rem;
            text-transform: uppercase;
            letter-spacing: .07em;
            color: #6f6f6f;
            font-weight: 700;
            padding: 14px 16px;
        }
        .table-vip tbody td { vertical-align: middle; padding: 14px 16px; }
        .table-vip tbody tr:hover { background: #fcfaf5; }

        /* ---------- Utility ---------- */
        .text-gold { color: var(--ws-gold) !important; }
        .bg-gold-soft { background: rgba(201,162,39,.10); color: var(--ws-gold); }
        .status-update-form { display: none !important; }

        /* ---------- Desktop sidebar ---------- */
        @media (min-width: 992px) {
            body {
                padding-top: 0;
            }

            .ws-admin-nav {
                width: 252px;
                height: 100vh;
                padding: 24px 16px;
                align-items: stretch;
                overflow: hidden;
            }

            .ws-admin-nav > .container-xxl {
                width: 100%;
                height: 100%;
                padding: 0;
                margin: 0;
                display: flex;
                flex-direction: column;
                align-items: stretch;
            }

            .ws-admin-brand {
                margin: 0 8px 30px;
                font-size: 1.25rem;
            }

            .ws-admin-brand .ws-logo-mark { width: 36px; height: 36px; }

            .ws-admin-nav .navbar-collapse {
                display: flex !important;
                flex: 1;
                flex-direction: column;
                align-items: stretch;
                min-height: 0;
            }

            .ws-admin-nav .navbar-nav {
                width: 100%;
                display: flex;
                flex-direction: column;
                align-items: stretch;
                margin-left: 0 !important;
                margin-right: 0 !important;
            }

            .ws-admin-nav .navbar-nav:first-child { gap: 5px; }

            .sidebar-menu {
                flex: 1;
                min-height: 0;
                overflow-y: auto;
                padding-right: 4px;
            }

            .sidebar-menu::-webkit-scrollbar { width: 5px; }
            .sidebar-menu::-webkit-scrollbar-thumb {
                background: rgba(201,162,39,.45);
                border-radius: 999px;
            }

            .sidebar-section { margin-bottom: 10px; }

            .sidebar-section-title {
                padding: 8px 14px 5px;
                color: #9b9b9b;
                font-size: .69rem;
                font-weight: 800;
                letter-spacing: .12em;
                text-transform: uppercase;
            }

            .sidebar-section .navbar-nav { gap: 2px; }

            .ws-admin-nav .nav-link {
                margin: 0;
                padding: 12px 14px !important;
                border-radius: 12px;
                justify-content: flex-start;
            }

            .ws-admin-nav .nav-link::after {
                left: 0;
                bottom: 0;
                width: 3px;
                height: 100%;
                border-radius: 0 4px 4px 0;
                transform: scaleY(0);
                transform-origin: center;
            }

            .ws-admin-nav .nav-link:hover::after,
            .ws-admin-nav .nav-link.active::after {
                transform: scaleY(1);
            }

            .ws-admin-nav .nav-link:hover,
            .ws-admin-nav .nav-link.active { background: rgba(201,162,39,.12); }

            .ws-admin-nav .admin-account {
                flex: 0 0 auto;
                padding-top: 18px;
                border-top: 1px solid rgba(255,255,255,.10);
                margin-top: 8px;
            }

            .ws-admin-nav .admin-account .nav-link {
                padding: 10px 8px !important;
            }

            .ws-admin-nav .admin-account .dropdown-menu {
                top: auto;
                bottom: 100%;
                right: 0;
                left: auto;
                margin-top: 0;
                margin-bottom: 8px;
            }

            main.container-xxl {
                max-width: none;
                margin-left: 252px;
                width: calc(100% - 252px);
                padding-left: clamp(24px, 4vw, 64px) !important;
                padding-right: clamp(24px, 4vw, 64px) !important;
            }
        }

        @media (max-width: 991.98px) {
            .ws-admin-nav .navbar-nav { gap: 0; }
        }

        /* Nút "Xem cửa hàng" nằm gọn trong thanh menu trên cùng, cạnh tên tài
           khoản — trước đây là nút nổi fixed ở góc dưới nên che nội dung trang. */
        .admin-store-link {
            display: inline-flex;
            align-items: center;
            align-self: center;
            gap: 8px;
            margin-left: auto;
            white-space: nowrap;
            color: var(--ws-ink);
            text-decoration: none;
            font-size: .88rem;
            font-weight: 600;
            padding: 7px 14px;
            border: 1px solid var(--ws-line);
            border-radius: 999px;
            background: rgba(255,255,255,.92);
            transition: .2s ease;
        }

        .admin-store-link i { color: var(--ws-gold); }
        .admin-store-link:hover { color: var(--ws-gold); border-color: var(--ws-gold); }

        /* Hộp thông báo (flash modal + tóm tắt lỗi) theo tông đen – vàng của web,
           thay cho xanh lá / đỏ mặc định của Bootstrap. */
        .flash-modal-content { border-radius: 14px; overflow: hidden; }
        .flash-modal-header { background: #0d0d0d; border-bottom: 3px solid var(--ws-gold); color: #fff; }
        .flash-modal-header .modal-title { font-weight: 700; letter-spacing: .02em; }
        .flash-modal-header .modal-title i { color: var(--ws-gold); }
        .flash-modal-header.is-error { border-bottom-color: #c44536; }
        .flash-modal-header.is-error .modal-title i { color: #e88a7d; }

        .ws-error-summary { background: #fff; border: 1px solid var(--ws-line); border-left: 4px solid #c44536; padding: 14px 16px; }
        .ws-error-summary .summary-title { color: #c44536; }
    </style>
    @stack('styles')
</head>
<body>
    <nav class="navbar navbar-expand-lg ws-admin-nav fixed-top">
        <div class="container-xxl">
            <a class="ws-admin-brand" href="{{ route('admin.home') }}">
                <svg class="ws-logo-mark" viewBox="0 0 64 64" role="img" aria-label="Logo WatchShop" xmlns="http://www.w3.org/2000/svg">
                    <defs>
                        <linearGradient id="wsGoldA" x1="0" y1="0" x2="1" y2="1">
                            <stop offset="0" stop-color="#f0d97a"/>
                            <stop offset=".5" stop-color="#c9a227"/>
                            <stop offset="1" stop-color="#8f6f14"/>
                        </linearGradient>
                    </defs>
                    <circle cx="32" cy="32" r="24.5" fill="#111111"/>
                    <circle cx="32" cy="32" r="28.5" fill="none" stroke="url(#wsGoldA)" stroke-width="3.5"/>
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
                <span class="brand-text"><span class="brand-name">WATCH<span>SHOP</span></span><span class="brand-role">{{ auth()->user()?->role === 'admin' ? 'Admin' : 'Nhân viên' }}</span></span>
            </a>
            <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#adminNavbar" aria-label="Menu">
                <span class="navbar-toggler-icon" style="filter: invert(1);"></span>
            </button>
            <div class="collapse navbar-collapse" id="adminNavbar">
                <div class="sidebar-menu">
                    <div class="sidebar-section">
                        <div class="sidebar-section-title">Quản trị dữ liệu</div>
                        <ul class="navbar-nav">
                            <li class="nav-item">
                                <a class="nav-link {{ request()->routeIs('admin.loaisanpham.*') ? 'active' : '' }}" href="{{ route('admin.loaisanpham.danhsach') }}"><i class="fas fa-gears"></i>Loại máy</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link {{ request()->routeIs('admin.hangsanxuat.*') ? 'active' : '' }}" href="{{ route('admin.hangsanxuat.danhsach') }}"><i class="fas fa-copyright"></i>Thương hiệu</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link {{ request()->routeIs('admin.sanpham.*') ? 'active' : '' }}" href="{{ route('admin.sanpham.danhsach') }}"><i class="fas fa-tag"></i>Sản phẩm</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link {{ request()->routeIs('admin.chatlieuday.*') ? 'active' : '' }}" href="{{ route('admin.chatlieuday.index') }}"><i class="fas fa-link"></i>Chất liệu dây</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link {{ request()->routeIs('admin.phongcach.*') ? 'active' : '' }}" href="{{ route('admin.phongcach.index') }}"><i class="fas fa-palette"></i>Phong cách</a>
                            </li>
                        </ul>
                    </div>
                    <div class="sidebar-section">
                        <div class="sidebar-section-title">Bán hàng</div>
                        <ul class="navbar-nav">
                            <li class="nav-item">
                                <a class="nav-link {{ request()->routeIs('admin.donhang.*') ? 'active' : '' }}" href="{{ route('admin.donhang.danhsach') }}"><i class="fas fa-shopping-cart"></i>Đơn hàng</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link {{ request()->routeIs('admin.doitra.*') ? 'active' : '' }}" href="{{ route('admin.doitra.danhsach') }}"><i class="fas fa-rotate-left"></i>Đổi trả</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link {{ request()->routeIs('admin.kho.*') ? 'active' : '' }}" href="{{ route('admin.kho.danhsach') }}"><i class="fas fa-boxes-stacked"></i>Kho hàng</a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link {{ request()->routeIs('admin.nhacungcap.*') ? 'active' : '' }}" href="{{ route('admin.nhacungcap.danhsach') }}"><i class="fas fa-truck"></i>Nhà cung cấp</a>
                            </li>
                            @if(auth()->user()?->role === 'admin')
                                <li class="nav-item">
                                    <a class="nav-link {{ request()->routeIs('admin.thongke') ? 'active' : '' }}" href="{{ route('admin.thongke') }}"><i class="fas fa-chart-line"></i>Thống kê doanh thu</a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link {{ request()->routeIs('admin.nguoidung.*') ? 'active' : '' }}" href="{{ route('admin.nguoidung.danhsach') }}"><i class="fas fa-users"></i>Người dùng</a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link {{ request()->routeIs('admin.lichsu.*') ? 'active' : '' }}" href="{{ route('admin.lichsu.danhsach') }}"><i class="fas fa-clock-rotate-left"></i>Lịch sử</a>
                                </li>
                            @endif
                        </ul>
                    </div>
                    <div class="sidebar-section">
                        <div class="sidebar-section-title">Marketing</div>
                        <ul class="navbar-nav">
                            @if(auth()->user()?->role === 'admin')
                                <li class="nav-item">
                                    <a class="nav-link {{ request()->routeIs('admin.voucher.*') ? 'active' : '' }}" href="{{ route('admin.voucher.danhsach') }}"><i class="fas fa-ticket"></i>Voucher</a>
                                </li>
                            @endif
                            <li class="nav-item">
                                <a class="nav-link {{ request()->routeIs('admin.danhgia.*') ? 'active' : '' }}" href="{{ route('admin.danhgia.danhsach') }}"><i class="fas fa-star"></i>Đánh giá</a>
                            </li>
                            @if(auth()->user()?->role === 'admin')
                                <li class="nav-item">
                                    <a class="nav-link {{ request()->routeIs('admin.banner.*') ? 'active' : '' }}" href="{{ route('admin.banner.danhsach') }}"><i class="fas fa-images"></i>Banner</a>
                                </li>
                            @endif
                        </ul>
                    </div>
                </div>
                <a class="admin-store-link" href="{{ route('frontend.home') }}" target="_blank" aria-label="Xem cửa hàng">
                    <i class="fas fa-store"></i>Xem cửa hàng
                </a>
                <ul class="navbar-nav admin-account">
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="adminDropdown" data-bs-toggle="dropdown" style="color:#fff !important;">
                            <i class="fas fa-user-circle" style="color:var(--ws-gold);"></i>{{ Auth::user()->name }}
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><a class="dropdown-item" href="{{ route('frontend.home') }}" target="_blank"><i class="fas fa-globe me-2 text-muted"></i>Xem cửa hàng</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li>
                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf
                                    <button type="submit" class="dropdown-item text-danger"><i class="fas fa-sign-out-alt me-2"></i>Đăng xuất</button>
                                </form>
                            </li>
                        </ul>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <main class="container-xxl py-4">
        @if($errors->any())
            <div class="ws-error-summary rounded-3">
                <div class="summary-title fw-semibold mb-1"><i class="fas fa-triangle-exclamation me-1"></i>Chưa lưu được — vui lòng kiểm tra lại:</div>
                <ul class="mb-0 ps-3">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif
        @yield('content')
    </main>

    @if(session('success') || session('error'))
        <div class="modal fade" id="flashMessageModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content flash-modal-content border-0 shadow">
                    @if(session('success'))
                        <div class="modal-header flash-modal-header border-0">
                            <h5 class="modal-title"><i class="fas fa-circle-check me-2"></i>Thành công</h5>
                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Đóng"></button>
                        </div>
                        <div class="modal-body">{{ session('success') }}</div>
                    @else
                        <div class="modal-header flash-modal-header is-error border-0">
                            <h5 class="modal-title"><i class="fas fa-triangle-exclamation me-2"></i>Chưa thực hiện được</h5>
                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Đóng"></button>
                        </div>
                        <div class="modal-body">{{ session('error') }}</div>
                    @endif
                    <div class="modal-footer border-0">
                        <button type="button" class="btn btn-gold px-4" data-bs-dismiss="modal">Đã hiểu</button>
                    </div>
                </div>
            </div>
        </div>
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                new bootstrap.Modal(document.getElementById('flashMessageModal')).show();
            });
        </script>
    @endif

    @if(auth()->user() && auth()->user()->role === 'admin')
        {{-- Hộp thoại xóa dữ liệu: bắt buộc nhập lại mật khẩu admin --}}
        <div class="modal fade" id="xacNhanXoaModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <form method="POST" action="{{ route('admin.xacnhanxoa') }}" class="modal-content border-0 shadow">
                    @csrf
                    <input type="hidden" name="loai" id="xoaLoai">
                    <input type="hidden" name="id" id="xoaId">
                    <div class="modal-header flash-modal-header is-error border-0">
                        <h5 class="modal-title"><i class="fas fa-trash me-2"></i>Xác nhận xóa</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Đóng"></button>
                    </div>
                    <div class="modal-body">
                        <p class="mb-3">Bạn sắp xóa <strong id="xoaTen">mục này</strong>. Hành động này <strong>không khôi phục được</strong>.</p>
                        <label for="xoaPassword" class="form-label">Nhập lại mật khẩu quản trị viên để xác nhận</label>
                        <input type="password" name="password" id="xoaPassword" class="form-control" required autocomplete="current-password" placeholder="Mật khẩu của bạn">
                    </div>
                    <div class="modal-footer border-0">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Hủy bỏ</button>
                        <button type="submit" class="btn btn-danger px-4"><i class="fas fa-trash me-1"></i>Xóa</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    @if(auth()->user() && auth()->user()->role === 'admin')
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                var modalEl = document.getElementById('xacNhanXoaModal');
                if (!modalEl) return;
                var modal = new bootstrap.Modal(modalEl);
                document.querySelectorAll('[data-xoa-loai]').forEach(function (btn) {
                    btn.addEventListener('click', function () {
                        document.getElementById('xoaLoai').value = btn.getAttribute('data-xoa-loai');
                        document.getElementById('xoaId').value = btn.getAttribute('data-xoa-id') || '';
                        document.getElementById('xoaTen').textContent = btn.getAttribute('data-xoa-ten') || 'mục này';
                        document.getElementById('xoaPassword').value = '';
                        modal.show();
                    });
                });
                modalEl.addEventListener('shown.bs.modal', function () {
                    document.getElementById('xoaPassword').focus();
                });
            });
        </script>
    @endif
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

                    input.addEventListener('blur', formatInput);
                }
            });
        };

        window.watchShopInitGroupedNumbers();

        document.querySelectorAll('form').forEach(function (form) {
            form.addEventListener('submit', function () {
                form.querySelectorAll('[data-thousands]').forEach(function (input) {
                    var decimals = parseInt(input.dataset.decimals || '0', 10);
                    if (decimals) {
                        input.value = input.value.replace(/\./g, '').replace(',', '.');
                    } else {
                        input.value = input.value.replace(/\./g, '');
                    }
                });
            });
        });
    });
    </script>
    <script>
        // Giữ nguyên vị trí cuộn của menu admin sau mỗi lần chuyển trang:
        // khôi phục vị trí đã lưu và đảm bảo mục đang active luôn nằm trong
        // tầm nhìn, tránh việc menu tự nhảy về đầu trang.
        (function () {
            var menu = document.querySelector('.sidebar-menu');
            if (!menu) {
                return;
            }

            var saved = sessionStorage.getItem('ws-admin-sidebar-scroll');
            if (saved !== null) {
                menu.scrollTop = parseInt(saved, 10) || 0;
            }

            var active = menu.querySelector('.nav-link.active');
            if (active) {
                var menuRect = menu.getBoundingClientRect();
                var linkRect = active.getBoundingClientRect();
                if (linkRect.top < menuRect.top || linkRect.bottom > menuRect.bottom) {
                    active.scrollIntoView({ block: 'nearest' });
                }
            }

            menu.addEventListener('scroll', function () {
                sessionStorage.setItem('ws-admin-sidebar-scroll', String(menu.scrollTop));
            }, { passive: true });
        })();
    </script>
    @stack('scripts')
</body>
</html>
