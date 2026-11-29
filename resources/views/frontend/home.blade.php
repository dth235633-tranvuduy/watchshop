@extends('layouts.frontend')

@section('title', 'Trang chủ - Watch Shop')
@section('meta_description', 'WatchShop — cửa hàng đồng hồ chính hãng: Longines, Mido, Tissot, Seiko... Bảo hành 5 năm, đền 20 lần nếu bán hàng giả, freeship đơn từ 1.000.000 đ.')

@push('styles')
<style>
    .hero-slider, .hero-slider .carousel-item { height: 480px; }
    .hero-slider .carousel-item img { height: 480px; object-fit: cover; filter: brightness(.62); }
    .hero-slider .carousel-caption { bottom: 0; top: 0; display: flex; flex-direction: column; justify-content: center; align-items: flex-start; text-align: left; padding-left: 8%; }
    .hero-slider .carousel-caption .eyebrow { color: var(--ws-gold-light); text-transform: uppercase; letter-spacing: 3px; font-size: .8rem; font-weight: 600; margin-bottom: 10px; }
    .hero-slider .carousel-caption h2 { font-family: 'Playfair Display', serif; font-size: 3rem; font-weight: 800; color: #fff; text-shadow: 0 2px 10px rgba(0,0,0,.5); }
    .hero-slider .carousel-caption p { font-size: 1.1rem; color: #eee; margin-bottom: 22px; }
    .promo-banner { background: linear-gradient(120deg, var(--ws-black) 0%, #2b2413 100%); color: #fff; padding: 40px; border: 1px solid var(--ws-gold); }
    .promo-banner .big { font-family: 'Playfair Display', serif; font-size: 2.2rem; font-weight: 800; color: var(--ws-gold-light); }
    .service-card { border: 1px solid var(--ws-line); background: #fff; transition: transform .2s, box-shadow .2s; border-radius: 0; }
    .service-card:hover { transform: translateY(-4px); box-shadow: 0 12px 26px rgba(0,0,0,.1); }
    .service-card i { color: var(--ws-gold); }
    .product-actions { opacity: 0; transform: translateY(6px); transition: opacity .2s, transform .2s; }
    .product-card:hover .product-actions { opacity: 1; transform: translateY(0); }
    /* Dải cam kết: chữ gõ, huy hiệu xoay, chữ chạy ngang */
    .trust-band-head { background: linear-gradient(120deg, #0c0c0c 0%, #2b2413 100%); clip-path: polygon(0 0, 100% 0, 100% 82%, 0 100%); padding: 42px 0 80px; text-align: center; }
    .trust-eyebrow { color: var(--ws-gold-light); letter-spacing: 4px; font-size: .78rem; font-weight: 700; text-transform: uppercase; }
    .trust-type { color: #fff; font-weight: 800; text-transform: uppercase; letter-spacing: 1px; font-size: clamp(1.25rem, 3.4vw, 2.3rem); margin: 12px 0 0; min-height: 1.4em; }
    .type-cursor { color: var(--ws-gold); font-weight: 300; animation: trust-blink 1s steps(1) infinite; }
    @keyframes trust-blink { 50% { opacity: 0; } }
    .trust-items { margin-top: -50px; position: relative; z-index: 2; }
    .trust-item { text-align: center; padding: 0 12px; opacity: 0; transform: translateY(28px); transition: opacity .7s ease, transform .7s ease; }
    .trust-item.in-view { opacity: 1; transform: none; }
    .trust-medal { position: relative; width: 104px; height: 104px; margin: 0 auto 14px; border-radius: 50%; background: #101010; color: var(--ws-gold); display: flex; align-items: center; justify-content: center; font-size: 2.1rem; box-shadow: 0 14px 30px rgba(0,0,0,.25); }
    .trust-medal.gold { background: linear-gradient(140deg, #eecf7a, #b8860b); color: #191204; font-family: 'Playfair Display', serif; font-weight: 800; font-size: 1.7rem; }
    .trust-ring { position: absolute; inset: -9px; border-radius: 50%; background: conic-gradient(from 0deg, transparent 0 42%, var(--ws-gold) 50%, transparent 58% 100%); -webkit-mask: radial-gradient(farthest-side, transparent calc(100% - 3px), #000 calc(100% - 3px)); mask: radial-gradient(farthest-side, transparent calc(100% - 3px), #000 calc(100% - 3px)); animation: trust-spin 12s linear infinite; }
    @keyframes trust-spin { to { transform: rotate(360deg); } }
    .trust-item h4 { font-weight: 800; text-transform: uppercase; font-size: 1.05rem; margin-bottom: 2px; }
    .trust-item p { text-transform: uppercase; color: #555; letter-spacing: .5px; margin: 0; }
    .trust-marquee { overflow: hidden; border-top: 1px solid var(--ws-line); border-bottom: 1px solid var(--ws-line); background: #fff; padding: 12px 0; margin-top: 42px; }
    .trust-marquee-track { display: flex; width: max-content; animation: trust-marquee 28s linear infinite; }
    .trust-marquee:hover .trust-marquee-track { animation-play-state: paused; }
    .trust-marquee-track .mq-item { font-weight: 700; letter-spacing: 2px; text-transform: uppercase; white-space: nowrap; color: #222; margin-right: 1.6rem; }
    .trust-marquee-track .sep { color: var(--ws-gold); margin-right: 1.6rem; }
    @keyframes trust-marquee { to { transform: translateX(-50%); } }
    @media (prefers-reduced-motion: reduce) {
        .trust-ring, .type-cursor, .trust-marquee-track { animation: none !important; }
        .trust-item { opacity: 1; transform: none; transition: none; }
    }
    @media (max-width: 767px) {
        .hero-slider, .hero-slider .carousel-item, .hero-slider .carousel-item img { height: 420px; }
        .hero-slider .carousel-caption h2 { font-size: 2rem; }
    }
    /* Dải thống kê sang trọng */
    .stats-band { background: linear-gradient(120deg, #0c0c0c 0%, #2b2413 100%); border-top: 1px solid var(--ws-gold); border-bottom: 1px solid var(--ws-gold); padding: 44px 0; }
    .stat-item { text-align: center; color: #ddd; padding: 10px 6px; }
    .stat-item .stat-num { font-family: 'Playfair Display', serif; font-size: 2.5rem; font-weight: 800; color: var(--ws-gold-light); line-height: 1.1; }
    .stat-item .stat-label { text-transform: uppercase; letter-spacing: 1.6px; font-size: .78rem; margin-top: 6px; }
    .stat-item i { color: var(--ws-gold); font-size: 1.3rem; margin-bottom: 8px; }
    /* Bản cam kết đóng khung vàng kiểu chứng nhận */
    .cert-plaque { position: relative; background: linear-gradient(160deg, #fffdf6, #faf3df); border: 1px solid var(--ws-gold); outline: 1px solid rgba(201,162,39,.45); outline-offset: 5px; padding: 30px 22px 24px; text-align: center; height: 100%; }
    .cert-plaque::before, .cert-plaque::after { content: '◆'; position: absolute; color: var(--ws-gold); font-size: .8rem; }
    .cert-plaque::before { top: 6px; left: 10px; }
    .cert-plaque::after { bottom: 6px; right: 10px; }
    .cert-seal { width: 74px; height: 74px; margin: 0 auto 14px; border-radius: 50%; background: radial-gradient(circle at 35% 30%, #eecf7a, #b8860b); color: #fff; display: flex; align-items: center; justify-content: center; font-size: 1.7rem; box-shadow: 0 8px 18px rgba(184,134,11,.35), inset 0 0 0 3px rgba(255,255,255,.35); }
    .cert-plaque h5 { font-family: 'Playfair Display', serif; font-weight: 800; font-size: 1.12rem; margin-bottom: 8px; }
    .cert-plaque p { font-size: .9rem; color: #555; margin-bottom: 14px; }
    .cert-sign { border-top: 1px solid rgba(201,162,39,.5); padding-top: 10px; font-size: .78rem; letter-spacing: 2px; text-transform: uppercase; color: #8a6d1c; font-weight: 700; }
    /* Thẻ cảm nhận khách hàng + cẩm nang */
    .testi-card { background: #fff; border: 1px solid var(--ws-line); border-top: 3px solid var(--ws-gold); padding: 24px; height: 100%; }
    .testi-card .quote-icon { color: var(--ws-gold); font-size: 1.4rem; }
    .guide-card { background: #fff; border: 1px solid var(--ws-line); height: 100%; transition: transform .25s, box-shadow .25s; }
    .guide-card:hover { transform: translateY(-5px); box-shadow: 0 14px 30px rgba(0,0,0,.12); }
    .guide-card img { width: 100%; height: 190px; object-fit: cover; }
    .guide-card .gc-body { padding: 18px 20px 20px; }
    .guide-card h5 { font-weight: 700; font-size: 1.05rem; line-height: 1.45; }
</style>
@endpush

@section('content')
{{-- Hero Slider --}}
{{-- Banner trang chủ: toàn bộ slide lấy từ trang quản trị Banner, không còn slide cứng --}}
@if($banners->isNotEmpty())
<div id="heroCarousel" class="carousel slide hero-slider mb-5" data-bs-ride="carousel">
    @if($banners->count() > 1)
        <div class="carousel-indicators">
            @foreach($banners as $index => $banner)<button type="button" data-bs-target="#heroCarousel" data-bs-slide-to="{{ $index }}" class="{{ $index === 0 ? 'active' : '' }}"></button>@endforeach
        </div>
    @endif
    <div class="carousel-inner">
        @foreach($banners as $index => $banner)
            @php $bannerImage = str_starts_with($banner->hinh_anh, 'http') ? $banner->hinh_anh : route('frontend.hinhanh', ['path' => $banner->hinh_anh]); @endphp
            <div class="carousel-item {{ $index === 0 ? 'active' : '' }}">
                <img src="{{ $bannerImage }}" class="d-block w-100" alt="{{ $banner->tieu_de }}">
                <div class="carousel-caption">
                    <span class="eyebrow">{{ $banner->tieu_de_phu ?: 'Watch Shop' }}</span>
                    <h2>{{ $banner->tieu_de }}</h2>
                    @if($banner->mo_ta)<p>{{ $banner->mo_ta }}</p>@endif
                    @if($banner->duong_dan)<a href="{{ $banner->duong_dan }}" class="btn btn-gold btn-lg px-4">Mua ngay <i class="fas fa-arrow-right ms-1"></i></a>@endif
                </div>
            </div>
        @endforeach
    </div>
    @if($banners->count() > 1)
        <button class="carousel-control-prev" type="button" data-bs-target="#heroCarousel" data-bs-slide="prev"><span class="carousel-control-prev-icon"></span></button>
        <button class="carousel-control-next" type="button" data-bs-target="#heroCarousel" data-bs-slide="next"><span class="carousel-control-next-icon"></span></button>
    @endif
</div>
@endif

{{-- Dải cam kết: chữ gõ typewriter, huy hiệu xoay, chữ chạy ngang --}}
<section class="mb-5">
    <div class="trust-band-head">
        <div class="container">
            <div class="trust-eyebrow">Watch Shop — Cam kết vàng</div>
            <h2 class="trust-type"><span id="typewriter"></span><span class="type-cursor">|</span></h2>
        </div>
    </div>
    <div class="container trust-items">
        <div class="row g-4 justify-content-center">
            <div class="col-md-4 trust-item">
                <div class="trust-medal"><span class="trust-ring"></span><i class="fas fa-shield-halved"></i></div>
                <h4>Bảo hành chính hãng</h4>
                <p>Lên đến 5 năm toàn quốc</p>
            </div>
            <div class="col-md-4 trust-item" style="transition-delay:.15s">
                <div class="trust-medal gold"><span class="trust-ring"></span>WS</div>
                <h4>Thương hiệu uy tín</h4>
                <p>Được khách hàng tin chọn</p>
            </div>
            <div class="col-md-4 trust-item" style="transition-delay:.3s">
                <div class="trust-medal"><span class="trust-ring"></span><i class="fas fa-hand-holding-dollar"></i></div>
                <h4>Đền 20 lần nếu bán</h4>
                <p>Hàng fake</p>
            </div>
        </div>
    </div>
    <div class="trust-marquee" aria-hidden="true">
        <div class="trust-marquee-track">
            @for($lan = 0; $lan < 2; $lan++)
                @foreach(['Hàng chính hãng 100%', 'Bảo hành 5 năm', 'Đền 20 lần nếu bán hàng fake', 'Miễn phí vận chuyển đơn từ 1 triệu', 'Đổi trả trong 7 ngày'] as $camKet)
                    <span class="mq-item">{{ $camKet }}</span><span class="sep">✦</span>
                @endforeach
            @endfor
        </div>
    </div>
</section>

{{-- Promo banner --}}
<div class="container mb-5">
    <div class="promo-banner d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
        <div>
            <div class="big">Đại Tiệc Thời Gian</div>
            <div class="text-uppercase" style="letter-spacing:2px;color:#ddd;">Giảm giá đến 50% — số lượng có hạn</div>
        </div>
        <a href="{{ route('frontend.sanpham') }}" class="btn btn-gold btn-lg">Khám phá ngay</a>
    </div>
</div>

{{-- Brands --}}
<section class="container mb-5">
    <h3 class="section-title text-center d-block">Thương Hiệu Nổi Tiếng</h3>
    <div class="row justify-content-center g-3">
        @foreach($hangsanxuat as $hsx)
            <div class="col-6 col-md-3 col-lg-2">
                <a href="{{ route('frontend.sanpham', ['hangsanxuat_id' => $hsx->id]) }}" class="brand-card">
                    @if(!empty($hsx->hinhanh))
                        @php $brandImg = str_starts_with($hsx->hinhanh, 'http') ? $hsx->hinhanh : route('frontend.hinhanh', ['path' => $hsx->hinhanh]); @endphp
                        <img src="{{ $brandImg }}" alt="{{ $hsx->tenhang }}">
                    @else
                        <i class="fas fa-gem"></i>
                    @endif
                    <span class="small fw-semibold mt-1">{{ $hsx->tenhang }}</span>
                </a>
            </div>
        @endforeach
    </div>
</section>

{{-- Featured products --}}
<section class="container mb-5">
    <div class="d-flex justify-content-between align-items-end mb-4">
        <h3 class="section-title mb-0">Sản Phẩm Nổi Bật</h3>
        <a href="{{ route('frontend.sanpham') }}" class="btn btn-outline-gold btn-sm">Xem tất cả <i class="fas fa-arrow-right ms-1"></i></a>
    </div>
    <div class="row row-cols-1 row-cols-sm-2 row-cols-md-3 row-cols-lg-4 g-4">
        @forelse($sanpham as $sp)
            <div class="col">
                @include('frontend.partials.product_card', ['sp' => $sp])
            </div>
        @empty
            <div class="col-12 text-center text-muted py-5">Chưa có sản phẩm nào</div>
        @endforelse
    </div>
</section>

{{-- Sản phẩm bán chạy: tính từ đơn hàng thật, ẩn khi chưa có dữ liệu bán --}}
@if($sanPhamBanChay->isNotEmpty())
<section class="container mb-5">
    <div class="d-flex justify-content-between align-items-end mb-4">
        <h3 class="section-title mb-0"><i class="fas fa-fire me-2" style="color:var(--ws-gold);"></i>Sản Phẩm Bán Chạy</h3>
        <a href="{{ route('frontend.sanpham') }}" class="btn btn-outline-gold btn-sm">Xem tất cả <i class="fas fa-arrow-right ms-1"></i></a>
    </div>
    <div class="row row-cols-1 row-cols-sm-2 row-cols-md-3 row-cols-lg-4 g-4">
        @foreach($sanPhamBanChay as $sp)
            <div class="col">
                @include('frontend.partials.product_card', ['sp' => $sp])
            </div>
        @endforeach
    </div>
</section>
@endif

{{-- Dải thống kê: số liệu thật của cửa hàng --}}
<section class="stats-band mb-5">
    <div class="container">
        <div class="row g-3">
            <div class="col-6 col-lg-3">
                <div class="stat-item">
                    <i class="fas fa-clock"></i>
                    <div class="stat-num"><span data-count="{{ $thongKe['san_pham'] }}">0</span>+</div>
                    <div class="stat-label">Mẫu đồng hồ chính hãng</div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="stat-item">
                    <i class="fas fa-gem"></i>
                    <div class="stat-num"><span data-count="{{ $thongKe['thuong_hieu'] }}">0</span>+</div>
                    <div class="stat-label">Thương hiệu phân phối</div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="stat-item">
                    <i class="fas fa-bag-shopping"></i>
                    <div class="stat-num"><span data-count="{{ $thongKe['don_hang'] }}">0</span>+</div>
                    <div class="stat-label">Đơn hàng đã phục vụ</div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="stat-item">
                    <i class="fas fa-star"></i>
                    <div class="stat-num"><span data-count="{{ $thongKe['danh_gia'] }}">0</span>+</div>
                    <div class="stat-label">Lượt đánh giá từ khách hàng</div>
                </div>
            </div>
        </div>
    </div>
</section>

{{-- Cam kết vàng: các bản cam kết của chính WatchShop, đóng khung kiểu chứng nhận --}}
<section class="container mb-5">
    <div class="text-center mb-4">
        <h3 class="section-title mb-2">Cam Kết Vàng Của WatchShop</h3>
        <p class="text-muted mx-auto" style="max-width: 640px;">Uy tín không đến từ lời nói — mỗi cam kết dưới đây là chính sách áp dụng thật cho mọi đơn hàng tại WatchShop, được ghi rõ trong đơn và lịch sử xử lý của bạn.</p>
    </div>
    <div class="row g-4">
        <div class="col-md-6 col-xl-3">
            <div class="cert-plaque">
                <div class="cert-seal"><i class="fas fa-shield-halved"></i></div>
                <h5>Chính Hãng 100%</h5>
                <p>Mọi đồng hồ bán ra đều là hàng chính hãng, đầy đủ hộp và thẻ bảo hành. Phát hiện hàng giả, WatchShop đền <strong>20 lần</strong> giá trị đơn hàng.</p>
                <div class="cert-sign">WatchShop · Cam kết 01</div>
            </div>
        </div>
        <div class="col-md-6 col-xl-3">
            <div class="cert-plaque">
                <div class="cert-seal"><i class="fas fa-award"></i></div>
                <h5>Bảo Hành 5 Năm</h5>
                <p>Bảo hành chính hãng lên đến <strong>5 năm</strong> cho mọi sản phẩm, hỗ trợ bảo dưỡng và thay pin bởi đội ngũ kỹ thuật tận tâm.</p>
                <div class="cert-sign">WatchShop · Cam kết 02</div>
            </div>
        </div>
        <div class="col-md-6 col-xl-3">
            <div class="cert-plaque">
                <div class="cert-seal"><i class="fas fa-rotate-left"></i></div>
                <h5>Đổi Trả 7 Ngày</h5>
                <p>Đổi hoặc trả hàng dễ dàng trong <strong>7 ngày</strong> kể từ ngày nhận. Tiền hoàn về đúng tài khoản bạn cung cấp trong 2–5 ngày làm việc.</p>
                <div class="cert-sign">WatchShop · Cam kết 03</div>
            </div>
        </div>
        <div class="col-md-6 col-xl-3">
            <div class="cert-plaque">
                <div class="cert-seal"><i class="fas fa-hand-holding-dollar"></i></div>
                <h5>Giá Tốt & Hậu Mãi</h5>
                <p>Giá niêm yết minh bạch, miễn phí vận chuyển cho đơn từ <strong>1.000.000 đ</strong> và đội ngũ tư vấn sẵn sàng hỗ trợ 24/7.</p>
                <div class="cert-sign">WatchShop · Cam kết 04</div>
            </div>
        </div>
    </div>
</section>

{{-- Cảm nhận khách hàng: lấy từ đánh giá thật đang hiển thị trên sản phẩm --}}
@if($danhGiaNoiBat->isNotEmpty())
<section class="container mb-5">
    <h3 class="section-title text-center d-block">Khách Hàng Nói Về WatchShop</h3>
    <div class="row g-4">
        @foreach($danhGiaNoiBat as $dg)
            <div class="col-md-6 col-lg-4">
                <div class="testi-card">
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <span class="quote-icon"><i class="fas fa-quote-left"></i></span>
                        <span class="text-warning">{{ str_repeat('★', $dg->sosao) }}</span>
                    </div>
                    <p class="mb-3">{{ \Illuminate\Support\Str::limit($dg->binhluan, 180) }}</p>
                    <div class="small">
                        <strong>{{ $dg->User?->name ?? 'Khách hàng' }}</strong>
                        @if($dg->SanPham)
                            <span class="text-muted">· đã mua {{ \Illuminate\Support\Str::limit($dg->SanPham->tensanpham, 42) }}</span>
                        @endif
                    </div>
                </div>
            </div>
        @endforeach
    </div>
</section>
@endif

{{-- Cẩm nang chọn mua --}}
<section class="container mb-5">
    <h3 class="section-title text-center d-block">Cẩm Nang Chọn Mua</h3>
    <div class="row g-4">
        <div class="col-md-4">
            <article class="guide-card">
                <img src="https://images.unsplash.com/photo-1523170335258-f5ed11844a49?auto=format&fit=crop&w=900&q=80" alt="Chọn kích thước mặt đồng hồ chuẩn cổ tay" loading="lazy">
                <div class="gc-body">
                    <h5>Chọn kích thước mặt đồng hồ chuẩn cổ tay</h5>
                    <p class="text-muted small mb-3">Cổ tay dưới 16cm hợp mặt 36–40mm, cổ tay 16–18cm hợp 40–42mm, cổ tay lớn trên 18cm cứ tự tin với 42–46mm. Mặt đồng hồ nên nằm gọn giữa cổ tay, không lấn ra hai bên xương.</p>
                    <a href="{{ route('frontend.sanpham') }}" class="btn btn-outline-gold btn-sm">Khám phá sản phẩm <i class="fas fa-arrow-right ms-1"></i></a>
                </div>
            </article>
        </div>
        <div class="col-md-4">
            <article class="guide-card">
                <img src="https://images.unsplash.com/photo-1547996160-81dfa63595aa?auto=format&fit=crop&w=900&q=80" alt="So sánh máy Quartz và máy cơ Automatic" loading="lazy">
                <div class="gc-body">
                    <h5>Quartz hay Automatic — chọn bộ máy nào?</h5>
                    <p class="text-muted small mb-3">Máy Quartz (pin) chính xác, mỏng nhẹ, giá dễ tiếp cận. Máy cơ Automatic chinh phục người chơi bằng chuyển động kim trôi mượt và giá trị sưu tầm — hợp với ai yêu cơ khí tinh xảo.</p>
                    <a href="{{ route('frontend.sanpham') }}" class="btn btn-outline-gold btn-sm">Khám phá sản phẩm <i class="fas fa-arrow-right ms-1"></i></a>
                </div>
            </article>
        </div>
        <div class="col-md-4">
            <article class="guide-card">
                <img src="https://images.unsplash.com/photo-1434056886845-dac89ffe9b56?auto=format&fit=crop&w=900&q=80" alt="Bảo quản đồng hồ đúng cách" loading="lazy">
                <div class="gc-body">
                    <h5>5 thói quen bảo quản đồng hồ luôn như mới</h5>
                    <p class="text-muted small mb-3">Tránh va đập và từ trường mạnh, không chỉnh lịch trong "khung giờ cấm" 21h–3h, vệ sinh dây định kỳ, bảo dưỡng máy cơ mỗi 3–5 năm và cất nơi khô ráo khi không đeo.</p>
                    <a href="{{ route('frontend.sanpham') }}" class="btn btn-outline-gold btn-sm">Khám phá sản phẩm <i class="fas fa-arrow-right ms-1"></i></a>
                </div>
            </article>
        </div>
    </div>
</section>

{{-- Service commitments --}}
<section class="container pb-4">
    <div class="row g-3">
        @foreach([
            ['icon' => 'fa-truck-fast', 'title' => 'Miễn phí vận chuyển', 'text' => 'Cho đơn hàng từ 1.000.000 đ'],
            ['icon' => 'fa-shield-halved', 'title' => 'Bảo hành chính hãng 5 năm', 'text' => 'An tâm sử dụng sản phẩm'],
            ['icon' => 'fa-rotate-left', 'title' => 'Đổi trả trong 7 ngày', 'text' => 'Hỗ trợ nhanh chóng, minh bạch'],
            ['icon' => 'fa-headset', 'title' => 'Hỗ trợ 24/7', 'text' => 'Tư vấn viên luôn sẵn sàng'],
        ] as $service)
            <div class="col-6 col-md-3">
                <div class="service-card h-100 p-3 text-center">
                    <i class="fas {{ $service['icon'] }} fa-2x mb-2"></i>
                    <h6 class="mb-1">{{ $service['title'] }}</h6>
                    <p class="mb-0 text-muted small">{{ $service['text'] }}</p>
                </div>
            </div>
        @endforeach
    </div>
</section>
@endsection

@push('scripts')
<script>
(function () {
    var el = document.getElementById('typewriter');
    if (el) {
        var phrases = ['Hàng chính hãng 100%', 'Bảo hành chính hãng 5 năm', 'Đền 20 lần nếu bán hàng fake', 'Miễn phí vận chuyển đơn từ 1 triệu'];
        var reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        if (phrases.length > 0 && !reduceMotion) {
            var phraseIndex = 0, charIndex = 0, deleting = false;
            (function tick() {
                var current = phrases[phraseIndex];
                el.textContent = current.substring(0, charIndex);
                var delay = deleting ? 38 : 78;
                if (!deleting && charIndex === current.length) {
                    delay = 2100;
                    deleting = true;
                } else if (deleting && charIndex === 0) {
                    deleting = false;
                    phraseIndex = (phraseIndex + 1) % phrases.length;
                    delay = 350;
                }
                charIndex += deleting ? -1 : 1;
                setTimeout(tick, delay);
            })();
        } else if (phrases.length > 0) {
            el.textContent = phrases[0];
        }
    }

    var items = document.querySelectorAll('.trust-item');
    if ('IntersectionObserver' in window) {
        var observer = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (entry.isIntersecting) {
                    entry.target.classList.add('in-view');
                    observer.unobserve(entry.target);
                }
            });
        }, { threshold: 0.25 });
        items.forEach(function (item) { observer.observe(item); });
    } else {
        items.forEach(function (item) { item.classList.add('in-view'); });
    }
})();

/* Đếm số liệu thống kê chạy dần khi cuộn tới */
(function () {
    var counters = document.querySelectorAll('[data-count]');
    if (counters.length === 0) {
        return;
    }
    var reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    function runCounter(el) {
        var target = parseInt(el.getAttribute('data-count'), 10) || 0;
        if (reduceMotion) {
            el.textContent = target.toLocaleString('vi-VN');
            return;
        }
        var start = null;
        function step(ts) {
            if (start === null) {
                start = ts;
            }
            var progress = Math.min((ts - start) / 1400, 1);
            el.textContent = Math.floor(target * progress).toLocaleString('vi-VN');
            if (progress < 1) {
                requestAnimationFrame(step);
            }
        }
        requestAnimationFrame(step);
    }
    if ('IntersectionObserver' in window) {
        var statObserver = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (entry.isIntersecting) {
                    runCounter(entry.target);
                    statObserver.unobserve(entry.target);
                }
            });
        }, { threshold: 0.4 });
        counters.forEach(function (el) { statObserver.observe(el); });
    } else {
        counters.forEach(runCounter);
    }
})();
</script>
@endpush
