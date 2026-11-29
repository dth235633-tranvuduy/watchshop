{{-- Thẻ sản phẩm dùng chung cho trang chủ, trang danh sách và sản phẩm liên quan. Biến vào: $sp (SanPham). --}}
@php
    $salePrice = $sp->dongia * (100 - $sp->giamgia) / 100;
    $imgUrl = !empty($sp->hinhanh)
        ? (str_starts_with($sp->hinhanh, 'http') ? $sp->hinhanh : route('frontend.hinhanh', ['path' => $sp->hinhanh]))
        : route('frontend.hinhanh', ['path' => '__missing__']);
    $detailUrl = route('frontend.sanpham.chitiet', ['tenloai_slug' => $sp->LoaiSanPham->tenloai_slug ?? 'san-pham', 'tensanpham_slug' => $sp->tensanpham_slug]);
    $specBits = array_filter([$sp->matkinh, $sp->dochieunuoc]);
@endphp
<div class="card product-card h-100">
    <div class="position-relative overflow-hidden">
        <a href="{{ $detailUrl }}">
            <img src="{{ $imgUrl }}"
                 class="card-img-top product-image"
                 alt="{{ $sp->tensanpham }}"
                 loading="lazy"
                 onerror="this.onerror=null;this.src='{{ route('frontend.hinhanh', ['path' => '__missing__']) }}';">
        </a>
        @if($sp->giamgia > 0)
            <span class="badge badge-discount position-absolute top-0 start-0 m-2">-{{ $sp->giamgia }}%</span>
        @endif
        @if($sp->soluong <= 0)
            <span class="badge bg-dark position-absolute top-0 end-0 m-2">Hết hàng</span>
        @endif
    </div>
    <div class="card-body d-flex flex-column">
        @if($sp->HangSanXuat)
            <small class="product-brand mb-1">{{ $sp->HangSanXuat->tenhang }}</small>
        @endif
        <h6 class="card-title product-name mb-2">
            <a href="{{ $detailUrl }}" class="text-decoration-none text-dark">{{ $sp->tensanpham }}</a>
        </h6>
        <div class="rating-stars small mb-2">
            @for($star = 1; $star <= 5; $star++)
                <i class="fas fa-star{{ $star <= round($sp->danhgia) ? '' : ' text-muted' }}"></i>
            @endfor
            @if($sp->danhgia > 0)
                <span class="text-muted ms-1">{{ number_format($sp->danhgia, 1) }}/5</span>
            @else
                <span class="text-muted ms-1">Chưa có đánh giá</span>
            @endif
        </div>
        @if($specBits)
            <div class="product-spec-mini text-muted mb-2">
                <i class="fas fa-gem me-1"></i>{{ implode(' · ', $specBits) }}
            </div>
        @endif
        @if(!empty($sp->da_ban))
            <div class="product-sold small mb-2">
                <i class="fas fa-fire me-1" style="color:var(--ws-gold);"></i>Đã bán {{ number_format($sp->da_ban, 0, ',', '.') }}
            </div>
        @endif
        <div class="mt-auto">
            <div class="mb-1">
                <span class="price">{{ number_format($salePrice, 0, ',', '.') }} đ</span>
                @if($sp->giamgia > 0)
                    <span class="original-price">{{ number_format($sp->dongia, 0, ',', '.') }} đ</span>
                @endif
            </div>
            @if($sp->giamgia > 0)
                <div class="product-save mb-2">Tiết kiệm {{ number_format($sp->dongia - $salePrice, 0, ',', '.') }} đ</div>
            @endif
            <div class="d-flex gap-2">
                <a href="{{ $detailUrl }}" class="btn btn-outline-gold btn-sm" title="Xem chi tiết"><i class="fas fa-eye"></i></a>
                @if($sp->soluong > 0)
                    <a href="{{ route('frontend.giohang.them', $sp->tensanpham_slug) }}" class="btn btn-add-cart btn-sm flex-grow-1"><i class="fas fa-cart-plus me-1"></i>Thêm vào giỏ</a>
                @else
                    <button class="btn btn-secondary btn-sm flex-grow-1" disabled>Hết hàng</button>
                @endif
            </div>
        </div>
    </div>
</div>
