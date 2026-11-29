@extends('layouts.app')

@section('title', 'Thống kê doanh thu - Watch Shop Admin')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h3 class="mb-1 fw-bold">Thống kê doanh thu</h3>
            <p class="text-muted mb-0 small">Chỉ tính đơn hàng chưa hủy. Doanh thu thực là phần 5% trong giá bán (giá bán = giá nhập × 1,15, gồm VAT 10% + doanh thu 5%). Trang này chỉ dành cho Admin.</p>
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
        <div class="col-lg-3 col-md-6">
            <div class="vip-card p-4 h-100">
                <div class="text-muted small text-uppercase fw-semibold mb-1">Doanh thu thực (5%)</div>
                <div class="fs-3 fw-bold" style="color:var(--ws-gold);">{{ number_format($doanhThuThuc, 0, ',', '.') }} đ</div>
                <div class="small text-muted">Phần shop thực nhận sau khi trừ tiền nhập và VAT</div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6">
            <div class="vip-card p-4 h-100">
                <div class="text-muted small text-uppercase fw-semibold mb-1">Tổng tiền bán</div>
                <div class="fs-3 fw-bold">{{ number_format($tongTienBan, 0, ',', '.') }} đ</div>
                <div class="small text-muted">{{ $tuNgay->format('d/m/Y') }} — {{ $denNgay->format('d/m/Y') }}</div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6">
            <div class="vip-card p-4 h-100">
                <div class="text-muted small text-uppercase fw-semibold mb-1">Tiền nhập (vốn)</div>
                <div class="fs-3 fw-bold">{{ number_format($tienNhap, 0, ',', '.') }} đ</div>
                <div class="small text-muted">Tiền bán ÷ 1,15</div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6">
            <div class="vip-card p-4 h-100">
                <div class="text-muted small text-uppercase fw-semibold mb-1">Thuế VAT (10%)</div>
                <div class="fs-3 fw-bold">{{ number_format($thueVat, 0, ',', '.') }} đ</div>
                <div class="small text-muted">Tiền bán × 10/115</div>
            </div>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-lg-6">
            <div class="vip-card p-4 h-100">
                <h5 class="fw-bold mb-3">Phân tách doanh thu</h5>
                <table class="table table-sm align-middle mb-0">
                    <tbody>
                        <tr>
                            <td>Tổng tiền bán</td>
                            <td class="text-end fw-semibold">{{ number_format($tongTienBan, 0, ',', '.') }} đ</td>
                        </tr>
                        <tr>
                            <td>Trừ tiền nhập (vốn)</td>
                            <td class="text-end text-danger">− {{ number_format($tienNhap, 0, ',', '.') }} đ</td>
                        </tr>
                        <tr>
                            <td>Trừ thuế VAT 10%</td>
                            <td class="text-end text-danger">− {{ number_format($thueVat, 0, ',', '.') }} đ</td>
                        </tr>
                        <tr>
                            <td class="fw-bold">= Doanh thu thực của shop (5%)</td>
                            <td class="text-end fw-bold" style="color:var(--ws-gold);">{{ number_format($doanhThuThuc, 0, ',', '.') }} đ</td>
                        </tr>
                    </tbody>
                </table>
                <div class="small text-muted mt-3">Tính trên giá nhập: vốn 100% + VAT 10% + doanh thu 5% = giá bán 115%.</div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6">
            <div class="vip-card p-4 h-100">
                <div class="text-muted small text-uppercase fw-semibold mb-1">Số đơn hàng</div>
                <div class="fs-3 fw-bold">{{ number_format($soDon) }}</div>
                <div class="small text-muted">Đơn chưa hủy trong khoảng</div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6">
            <div class="vip-card p-4 h-100">
                <div class="text-muted small text-uppercase fw-semibold mb-1">Giá trị đơn trung bình</div>
                <div class="fs-3 fw-bold">{{ number_format($giaTriDonTrungBinh, 0, ',', '.') }} đ</div>
                <div class="small text-muted">Tiền bán / số đơn</div>
            </div>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-lg-7">
            <div class="vip-card p-4 h-100">
                <h5 class="fw-bold mb-3">Doanh thu thực theo ngày</h5>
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
                <h5 class="fw-bold mb-3">Top sản phẩm theo doanh thu thực</h5>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead><tr><th>Sản phẩm</th><th class="text-center">Đã bán</th><th class="text-end">Doanh thu (5%)</th></tr></thead>
                        <tbody>
                            @forelse($topSanPham as $item)
                                <tr>
                                    <td>{{ $item->SanPham?->tensanpham ?? 'Sản phẩm đã xóa' }}</td>
                                    <td class="text-center">{{ $item->total_quantity }}</td>
                                    <td class="text-end fw-semibold">{{ number_format((float) $item->doanh_thu_thuc, 0, ',', '.') }} đ</td>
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
