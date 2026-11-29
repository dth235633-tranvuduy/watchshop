@extends('layouts.frontend')

@section('title', $sanpham->tensanpham . ' - Watch Shop')
@section('meta_description', 'Mua ' . $sanpham->tensanpham . ' chính hãng tại WatchShop — giá ' . number_format((float) $sanpham->dongia, 0, ',', '.') . ' đ, bảo hành 5 năm, đổi trả 7 ngày, giao hàng toàn quốc.')

@push('styles')
<style>
    .product-gallery { border: 1px solid var(--ws-line); background: #fff; padding: 16px; }
    .product-gallery img { width: 100%; aspect-ratio: 1/1; object-fit: cover; }
    .spec-table th { width: 40%; background: var(--ws-cream); font-weight: 600; }
    .qty-input { max-width: 90px; text-align: center; }
    .price-panel { background: var(--ws-cream); border: 1px solid var(--ws-line); border-left: 4px solid var(--ws-gold); padding: 14px 18px; }
    .highlight-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 10px; }
    @media (min-width: 576px) { .highlight-grid { grid-template-columns: repeat(4, 1fr); } }
    .highlight-item { border: 1px solid var(--ws-line); background: #fff; padding: 10px 8px; text-align: center; }
    .highlight-item i { color: var(--ws-gold); font-size: 1.15rem; margin-bottom: 4px; }
    .highlight-item .hl-label { display: block; font-size: .72rem; text-transform: uppercase; letter-spacing: .06em; color: var(--ws-muted); }
    .highlight-item .hl-value { display: block; font-size: .85rem; font-weight: 700; line-height: 1.3; }
    .trust-list li { margin-bottom: 8px; font-size: .92rem; }
    .trust-list i { color: var(--ws-gold); width: 20px; }
</style>
@endpush

@section('content')
<nav aria-label="breadcrumb" class="mb-3">
    <ol class="breadcrumb small">
        <li class="breadcrumb-item"><a href="{{ route('frontend.home') }}" class="text-decoration-none">Trang chủ</a></li>
        <li class="breadcrumb-item"><a href="{{ route('frontend.sanpham') }}" class="text-decoration-none">Sản phẩm</a></li>
        @if($sanpham->LoaiSanPham)
            <li class="breadcrumb-item"><a href="{{ route('frontend.sanpham.phanloai', $sanpham->LoaiSanPham->tenloai_slug) }}" class="text-decoration-none">{{ $sanpham->LoaiSanPham->tenloai }}</a></li>
        @endif
        <li class="breadcrumb-item active" aria-current="page">{{ $sanpham->tensanpham }}</li>
    </ol>
</nav>

<div class="row g-4 mb-5">
    <div class="col-lg-6">
        <div class="product-gallery position-relative">
            @php
                $imgUrl = !empty($sanpham->hinhanh)
                    ? (str_starts_with($sanpham->hinhanh, 'http') ? $sanpham->hinhanh : route('frontend.hinhanh', ['path' => $sanpham->hinhanh]))
                    : route('frontend.hinhanh', ['path' => '__missing__']);
            @endphp
            <img src="{{ $imgUrl }}"
                 alt="{{ $sanpham->tensanpham }}"
                 onerror="this.onerror=null;this.src='{{ route('frontend.hinhanh', ['path' => '__missing__']) }}';">
            @if($sanpham->giamgia > 0)
                <span class="badge badge-discount position-absolute top-0 start-0 m-3 fs-6">-{{ $sanpham->giamgia }}%</span>
            @endif
            @if($sanpham->soluong <= 0)
                <span class="badge bg-dark position-absolute top-0 end-0 m-3 fs-6">Hết hàng</span>
            @endif
        </div>
    </div>

    <div class="col-lg-6">
        <div class="d-flex align-items-center gap-2 mb-2">
            @if($sanpham->HangSanXuat)
                <span class="badge bg-dark">{{ $sanpham->HangSanXuat->tenhang }}</span>
            @endif
            <span class="small fw-semibold" style="color:var(--ws-gold);"><i class="fas fa-certificate me-1"></i>Chính hãng 100%</span>
        </div>
        <h1 class="h2 mb-2">{{ $sanpham->tensanpham }}</h1>
        <div class="rating-stars mb-3">
            @for($star = 1; $star <= 5; $star++)
                <i class="fas fa-star{{ $star <= round($sanpham->danhgia) ? '' : ' text-muted' }}"></i>
            @endfor
            <span class="text-muted ms-2 small">{{ number_format($sanpham->danhgia, 1) }}/5</span>
            <a href="#danh-gia" class="small text-decoration-none ms-2">({{ $reviews->count() }} đánh giá)</a>
        </div>

        @php $salePrice = $sanpham->dongia * (100 - $sanpham->giamgia) / 100; @endphp
        <div class="price-panel mb-3">
            <div class="d-flex align-items-baseline flex-wrap gap-2">
                <span class="price fs-3">{{ number_format($salePrice, 0, ',', '.') }} đ</span>
                @if($sanpham->giamgia > 0)
                    <span class="original-price fs-6">{{ number_format($sanpham->dongia, 0, ',', '.') }} đ</span>
                    <span class="badge badge-discount">-{{ $sanpham->giamgia }}%</span>
                @endif
            </div>
            @if($sanpham->giamgia > 0)
                <div class="small fw-semibold mt-1" style="color:#2e7d32;">Tiết kiệm {{ number_format($sanpham->dongia - $salePrice, 0, ',', '.') }} đ so với giá niêm yết</div>
            @endif
            <div class="small text-muted mt-1">Giá đã gồm VAT · Miễn phí vận chuyển cho đơn từ 1.000.000 đ</div>
        </div>

        <div class="highlight-grid mb-3">
            <div class="highlight-item">
                <i class="fas fa-gears"></i>
                <span class="hl-label">Bộ máy</span>
                <span class="hl-value">{{ $sanpham->LoaiSanPham->tenloai ?? 'Đang cập nhật' }}</span>
            </div>
            <div class="highlight-item">
                <i class="fas fa-gem"></i>
                <span class="hl-label">Mặt kính</span>
                <span class="hl-value">{{ $sanpham->matkinh ?: 'Đang cập nhật' }}</span>
            </div>
            <div class="highlight-item">
                <i class="fas fa-droplet"></i>
                <span class="hl-label">Chống nước</span>
                <span class="hl-value">{{ $sanpham->dochieunuoc ?: 'Đang cập nhật' }}</span>
            </div>
            <div class="highlight-item">
                <i class="fas fa-award"></i>
                <span class="hl-label">Phong cách</span>
                <span class="hl-value">{{ $sanpham->phongcach ?: 'Đang cập nhật' }}</span>
            </div>
        </div>

        @if($sanpham->motasanpham)
            <p class="text-muted">{!! nl2br(e($sanpham->motasanpham)) !!}</p>
        @else
            <p class="text-muted">Chưa có mô tả chi tiết.</p>
        @endif

        <h5 class="fw-bold mt-4 mb-2">Thông số kỹ thuật</h5>
        <table class="table table-sm table-bordered spec-table mb-4">
            <tbody>
                <tr><th>Thương hiệu</th><td>{{ $sanpham->HangSanXuat->tenhang ?? 'Đang cập nhật' }}</td></tr>
                <tr><th>Bộ máy</th><td>{{ $sanpham->LoaiSanPham->tenloai ?? 'Đang cập nhật' }}</td></tr>
                <tr><th>Phong cách</th><td>{{ $sanpham->phongcach ?: 'Đang cập nhật' }}</td></tr>
                <tr><th>Chất liệu dây</th><td>{{ $sanpham->chatlieuday ?: 'Đang cập nhật' }}</td></tr>
                <tr><th>Mặt kính</th><td>{{ $sanpham->matkinh ?: 'Đang cập nhật' }}</td></tr>
                <tr><th>Độ chịu nước</th><td>{{ $sanpham->dochieunuoc ?: 'Đang cập nhật' }}</td></tr>
                <tr>
                    <th>Tình trạng</th>
                    <td>
                        @if($sanpham->soluong > 0)
                            <span class="badge rounded-pill" style="background:rgba(46,125,50,.12); color:#2e7d32;"><i class="fas fa-check-circle me-1"></i>Còn hàng</span>
                        @else
                            <span class="badge rounded-pill" style="background:rgba(198,40,40,.10); color:#c62828;"><i class="fas fa-times-circle me-1"></i>Hết hàng</span>
                        @endif
                    </td>
                </tr>
            </tbody>
        </table>

        @if($sanpham->soluong > 0)
            <form method="GET" action="{{ route('frontend.giohang.them', $sanpham->tensanpham_slug) }}" class="d-flex gap-2 align-items-center mb-3">
                <label for="quantity" class="fw-semibold mb-0">Số lượng</label>
                <input id="quantity" name="quantity" type="text" inputmode="numeric" data-thousands data-decimals="0" value="1" min="1" max="{{ $sanpham->soluong }}" class="form-control qty-input">
                <button class="btn btn-gold flex-grow-1" type="submit"><i class="fas fa-cart-plus me-1"></i>Thêm vào giỏ hàng</button>
            </form>
        @else
            <button class="btn btn-secondary w-100 mb-3" disabled>Hết hàng</button>
            <form method="POST" action="{{ route('frontend.hangve.dangky', $sanpham->id) }}" class="mb-3">
                @csrf
                <label class="form-label fw-semibold" for="lien_he_hangve"><i class="fas fa-bell me-1" style="color:var(--ws-gold);"></i>Báo tôi khi có hàng</label>
                <div class="input-group">
                    <input id="lien_he_hangve" name="lien_he" type="text" class="form-control @error('lien_he') is-invalid @enderror"
                           value="{{ old('lien_he') }}" placeholder="Email hoặc số điện thoại" maxlength="100" required>
                    <button class="btn btn-outline-gold" type="submit">Đăng ký</button>
                </div>
                @error('lien_he')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                <div class="form-text">Để lại email, hệ thống sẽ tự gửi thông báo ngay khi hàng về; để lại số điện thoại, shop sẽ liên hệ trực tiếp.</div>
            </form>
        @endif

        <ul class="list-unstyled trust-list mb-3">
            <li><i class="fas fa-shield-halved"></i>Bảo hành chính hãng 5 năm — đền 20 lần nếu phát hiện hàng giả</li>
            <li><i class="fas fa-truck-fast"></i>Giao hàng toàn quốc, miễn phí vận chuyển cho đơn từ 1.000.000 đ</li>
            <li><i class="fas fa-rotate-left"></i>Đổi trả dễ dàng trong 7 ngày kể từ ngày nhận hàng</li>
        </ul>

        <a href="{{ route('frontend.sanpham') }}" class="btn btn-outline-dark"><i class="fas fa-arrow-left me-1"></i>Quay lại</a>
    </div>
</div>

<div class="border rounded-3 bg-white p-4 mb-5" id="danh-gia">
    <h3 class="section-title">Đánh giá sản phẩm</h3>
    @forelse($reviews as $review)
        <div class="border-bottom py-3">
            <div class="d-flex justify-content-between"><strong>{{ $review->User?->name }}</strong><span class="text-warning">{{ str_repeat('★', $review->sosao) }}</span></div>
            <p class="mb-1 mt-2">{{ $review->binhluan }}</p>
            @if($review->phanhoi_admin)<div class="small text-muted bg-light rounded p-2">Phản hồi từ Watch Shop: {{ $review->phanhoi_admin }}</div>@endif
        </div>
    @empty
        <p class="text-muted">Chưa có đánh giá hiển thị.</p>
    @endforelse
    @auth
        <form method="POST" action="{{ route('user.danhgia.luu', $sanpham->id) }}" class="border-top mt-3 pt-3">
            @csrf
            <div class="row g-2 align-items-end"><div class="col-md-3"><label class="form-label">Số sao</label><select name="sosao" class="form-select"><option value="5">5 sao</option><option value="4">4 sao</option><option value="3">3 sao</option><option value="2">2 sao</option><option value="1">1 sao</option></select></div><div class="col-md-7"><label class="form-label">Nhận xét</label><textarea name="binhluan" class="form-control" rows="2" placeholder="Chia sẻ trải nghiệm của bạn"></textarea></div><div class="col-md-2"><button class="btn btn-gold w-100" type="submit">Gửi đánh giá</button></div></div>
        </form>
    @else
        <p class="small text-muted border-top mt-3 pt-3">Vui lòng đăng nhập để gửi đánh giá.</p>
    @endauth
</div>

<hr class="my-5">
<h3 class="section-title">Sản Phẩm Liên Quan</h3>
<div class="row row-cols-1 row-cols-sm-2 row-cols-md-4 g-4">
    @forelse($related as $sp)
        <div class="col">
            @include('frontend.partials.product_card', ['sp' => $sp])
        </div>
    @empty
        <p class="text-muted">Không có sản phẩm liên quan.</p>
    @endforelse
</div>
@endsection
