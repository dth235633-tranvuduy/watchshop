@extends('layouts.frontend')

@section('title', 'Tra cứu bảo hành - WatchShop')
@section('meta_description', 'Tra cứu thời hạn bảo hành chính hãng 5 năm cho đồng hồ đã mua tại WatchShop bằng số điện thoại mua hàng.')

@section('content')
<div class="container py-5" style="max-width: 860px;">
    <div class="text-center mb-4">
        <span class="section-kicker">Hỗ trợ khách hàng</span>
        <h1 class="fw-bold" style="font-family:'Playfair Display',serif;">Tra cứu bảo hành</h1>
        <p class="text-muted">Đồng hồ mua tại WatchShop được bảo hành chính hãng <strong>5 năm</strong> kể từ ngày giao hàng. Nhập số điện thoại mua hàng để xem thời hạn bảo hành của từng sản phẩm.</p>
    </div>

    <div class="vip-card p-4 mb-4">
        <form method="POST" action="{{ route('frontend.tracuu.baohanh') }}" class="row g-3">
            @csrf
            <div class="col-md-9">
                <label class="form-label fw-semibold" for="dienthoai">Số điện thoại mua hàng</label>
                <input id="dienthoai" name="dienthoai" type="tel" class="form-control @error('dienthoai') is-invalid @enderror"
                       value="{{ old('dienthoai') }}" placeholder="Ví dụ: 0909123456" required>
                @error('dienthoai')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-3 d-flex align-items-end">
                <button class="btn btn-gold w-100" type="submit"><i class="fas fa-shield-halved me-1"></i>Tra cứu</button>
            </div>
        </form>
    </div>

    @if($daTraCuu && empty($ketQua))
        <div class="alert alert-warning">
            <i class="fas fa-triangle-exclamation me-1"></i>Không tìm thấy sản phẩm đã giao nào gắn với số điện thoại này. Bảo hành chỉ áp dụng cho đơn hàng đã giao thành công; nếu cần hỗ trợ thêm, gọi hotline <strong>0909 123 456</strong>.
        </div>
    @endif

    @if(! empty($ketQua))
        <div class="vip-card p-4">
            <h5 class="mb-3">Sản phẩm đã mua ({{ count($ketQua) }})</h5>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead><tr><th>Sản phẩm</th><th>Đơn hàng</th><th>Ngày giao</th><th>Bảo hành đến</th><th class="text-end">Trạng thái</th></tr></thead>
                    <tbody>
                        @foreach($ketQua as $dong)
                            <tr>
                                <td class="fw-semibold">{{ $dong['tensanpham'] }}</td>
                                <td>#{{ $dong['ma_don'] }}</td>
                                <td>{{ $dong['ngay_giao']->format('d/m/Y') }}</td>
                                <td>{{ $dong['het_bao_hanh']->format('d/m/Y') }}</td>
                                <td class="text-end">
                                    @if($dong['con_bao_hanh'])
                                        <span class="badge bg-success">Còn bảo hành</span>
                                    @else
                                        <span class="badge bg-secondary">Hết bảo hành</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <p class="small text-muted mt-3 mb-0">Khi cần bảo hành, mang theo sản phẩm và cho nhân viên biết số điện thoại mua hàng hoặc mã đơn — shop tra cứu và tiếp nhận ngay, không cần giữ thẻ bảo hành giấy.</p>
        </div>
    @endif
</div>
@endsection
