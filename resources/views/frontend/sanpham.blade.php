@extends('layouts.frontend')

@section('title', 'Sản Phẩm - Watch Shop')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="section-title mb-0">Danh Sách Sản Phẩm</h2>
        <p class="text-muted small mb-0 mt-3">Tìm thấy {{ $sanpham->total() }} sản phẩm</p>
    </div>
    <a href="{{ route('frontend.home') }}" class="btn btn-outline-dark btn-sm"><i class="fas fa-arrow-left me-1"></i>Trang chủ</a>
</div>

<div class="card border-0 shadow-sm mb-4" style="background:#fff;">
    <div class="card-body">
        <form method="GET" action="{{ route('frontend.sanpham') }}" class="row g-3 align-items-end">
            <div class="col-md-2">
                <label class="form-label small fw-semibold">Loại máy</label>
                <select class="form-select form-select-sm" name="category" onchange="this.form.submit()">
                    <option value="">Tất cả loại máy</option>
                    @foreach($loaisanpham as $lsp)
                        <option value="{{ $lsp->tenloai_slug }}" {{ $tenloai_slug === $lsp->tenloai_slug ? 'selected' : '' }}>{{ $lsp->tenloai }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold">Thương hiệu</label>
                <select class="form-select form-select-sm" name="hangsanxuat_id" onchange="this.form.submit()">
                    <option value="">Tất cả thương hiệu</option>
                    @foreach($hangsanxuat as $hsx)
                        <option value="{{ $hsx->id }}" {{ (int) $hangsanxuatId === $hsx->id ? 'selected' : '' }}>{{ $hsx->tenhang }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold">Phong cách</label>
                <select class="form-select form-select-sm" name="phongcach" onchange="this.form.submit()">
                    <option value="">Tất cả phong cách</option>
                    @foreach($phongcach as $style)
                        <option value="{{ $style->tenphongcach }}" @selected(($phongcachFilter ?? '') === $style->tenphongcach)>
                            {{ $style->tenphongcach }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold">Giá từ</label>
                <input type="text" inputmode="numeric" data-thousands data-decimals="0" name="price_min" min="0" step="1000" value="{{ $priceMin ?: '' }}" class="form-control form-control-sm" placeholder="0">
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold">Giá đến</label>
                <input type="text" inputmode="numeric" data-thousands data-decimals="0" name="price_max" min="0" step="1000" value="{{ $priceMax ?: '' }}" class="form-control form-control-sm" placeholder="Không giới hạn">
            </div>
            <div class="col-md-2">
                <button class="btn btn-gold btn-sm w-100" type="submit"><i class="fas fa-filter me-1"></i>Lọc</button>
            </div>
            <div class="col-md-9">
                <div class="input-group input-group-sm">
                    <input type="search" name="search" value="{{ $search }}" class="form-control" placeholder="Tìm theo tên hoặc mô tả sản phẩm...">
                    <button class="btn btn-outline-gold" type="submit"><i class="fas fa-search"></i></button>
                </div>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Sắp xếp</label>
                <select class="form-select form-select-sm" name="sapxep" onchange="this.form.submit()">
                    <option value="moi_nhat" @selected(($sapXep ?? 'moi_nhat') === 'moi_nhat')>Mới nhất</option>
                    <option value="gia_thap" @selected(($sapXep ?? '') === 'gia_thap')>Giá: thấp đến cao</option>
                    <option value="gia_cao" @selected(($sapXep ?? '') === 'gia_cao')>Giá: cao đến thấp</option>
                </select>
            </div>
        </form>
    </div>
</div>

<div class="row row-cols-1 row-cols-sm-2 row-cols-md-3 row-cols-lg-4 g-4" id="productList">
    @forelse($sanpham as $sp)
        <div class="col">
            @include('frontend.partials.product_card', ['sp' => $sp])
        </div>
    @empty
        <div class="col-12 text-center py-5">
            <i class="fas fa-box-open fa-3x text-muted mb-3"></i>
            <h5>Không tìm thấy sản phẩm nào</h5>
            <p class="text-muted">Hãy thử điều chỉnh bộ lọc hoặc từ khóa tìm kiếm.</p>
            <a href="{{ route('frontend.sanpham') }}" class="btn btn-gold">Xem tất cả sản phẩm</a>
        </div>
    @endforelse
</div>

<div class="mt-4 d-flex justify-content-center">
    {{ $sanpham->links() }}
</div>
@endsection