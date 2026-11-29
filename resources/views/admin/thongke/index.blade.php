@extends('layouts.app')

@section('title', 'Thống kê doanh thu - Watch Shop Admin')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h3 class="mb-1 fw-bold">Thống kê doanh thu</h3>
            <p class="text-muted mb-0 small">Chỉ tính đơn hàng chưa hủy. Trang này chỉ dành cho Admin.</p>
        </div>
        <form method="GET" action="{{ route('admin.thongke') }}" class="d-flex flex-wrap gap-2 align-items-end">
            <div>
                <label class="form-label small mb-1" for="tu_ngay">Từ ngày</label>
                <input id="tu_ngay" name="tu_ngay" type="date" class="form-control" value="{{ $tuNgay->format('Y-m-d') }}">
            </div>
            <div>
                <label class="form-label small mb-1" for="den_ngay">Đến ngày</label>
                <input id="den_ngay" name="den_ngay" type="date" class="form-control" value="{{ $denNgay->format('Y-m-d') }}">
            </div>
            <button class="btn btn-gold" type="submit"><i class="fas fa-filter me-1"></i>Lọc</button>
            <a class="btn btn-outline-gold" href="{{ route('admin.thongke.xuat', ['tu_ngay' => $tuNgay->format('Y-m-d'), 'den_ngay' => $denNgay->format('Y-m-d')]) }}"><i class="fas fa-file-export me-1"></i>Xuất Excel</a>
        </form>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="vip-card p-4 h-100">
                <div class="text-muted small text-uppercase fw-semibold mb-1">Tổng doanh thu</div>
                <div class="fs-3 fw-bold" style="color:var(--ws-gold);">{{ number_format($tongDoanhThu, 0, ',', '.') }} đ</div>
                <div class="small text-muted">{{ $tuNgay->format('d/m/Y') }} — {{ $denNgay->format('d/m/Y') }}</div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="vip-card p-4 h-100">
                <div class="text-muted small text-uppercase fw-semibold mb-1">Số đơn hàng</div>
                <div class="fs-3 fw-bold">{{ number_format($soDon) }}</div>
                <div class="small text-muted">Đơn chưa hủy trong khoảng</div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="vip-card p-4 h-100">
                <div class="text-muted small text-uppercase fw-semibold mb-1">Giá trị đơn trung bình</div>
                <div class="fs-3 fw-bold">{{ number_format($giaTriDonTrungBinh, 0, ',', '.') }} đ</div>
                <div class="small text-muted">Doanh thu / số đơn</div>
            </div>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-lg-7">
            <div class="vip-card p-4 h-100">
                <h5 class="fw-bold mb-3">Doanh thu theo ngày</h5>
                @php $maxNgay = max(1, collect($theoNgay)->max('doanhthu')); @endphp
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead><tr><th style="width:110px;">Ngày</th><th>Doanh thu</th><th class="text-end" style="width:150px;">Số tiền</th></tr></thead>
                        <tbody>
                            @foreach($theoNgay as $dong)
                                <tr>
                                    <td>{{ $dong['ngay']->format('d/m/Y') }}</td>
                                    <td>
                                        <div class="rounded" style="height:14px; width:{{ max(2, $dong['doanhthu'] / $maxNgay * 100) }}%; background:linear-gradient(90deg,#b8860b,#eecf7a);"></div>
                                    </td>
                                    <td class="text-end fw-semibold">{{ number_format($dong['doanhthu'], 0, ',', '.') }} đ</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <div class="col-lg-5">
            <div class="vip-card p-4 h-100">
                <h5 class="fw-bold mb-3">Top sản phẩm theo doanh thu</h5>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead><tr><th>Sản phẩm</th><th class="text-center">Đã bán</th><th class="text-end">Doanh thu</th></tr></thead>
                        <tbody>
                            @forelse($topSanPham as $item)
                                <tr>
                                    <td>{{ $item->SanPham?->tensanpham ?? 'Sản phẩm đã xóa' }}</td>
                                    <td class="text-center">{{ $item->total_quantity }}</td>
                                    <td class="text-end fw-semibold">{{ number_format((float) $item->total_revenue, 0, ',', '.') }} đ</td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="text-center text-muted py-3">Chưa có dữ liệu trong khoảng này.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
