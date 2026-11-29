@extends('layouts.app')

@section('title', 'Xem trước nhập phiếu từ Excel - Watch Shop Admin')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <p class="text-muted small text-uppercase fw-bold mb-1">Kho hàng</p>
            <h1 class="mb-0">Xem trước nhập phiếu từ Excel</h1>
        </div>
        <a href="{{ route('admin.kho.them') }}" class="btn btn-outline-secondary"><i class="fas fa-arrow-left me-1"></i>Quay lại tạo phiếu</a>
    </div>

    @if($data['errors'] && count($data['errors']) > 0)
        <div class="alert alert-danger">
            <strong>Có lỗi trong file:</strong>
            <ul class="mb-0 mt-2">
                @foreach($data['errors'] as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="vip-card">
        <div class="card-header">
            <i class="fas fa-file-excel me-2"></i>Thông tin phiếu nhập
        </div>
        <div class="card-body">
            <form method="POST" action="{{ route('admin.kho.xac-nhan-nhap') }}">
                @csrf
                <div class="row g-3 mb-4">
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Nhà cung cấp</label>
                        <input type="text" class="form-control" value="{{ $selectedSupplier?->tennhacungcap ?? $data['nhacungcap_id'] }}" readonly>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Ngày nhập</label>
                        <input type="text" class="form-control" value="{{ \Carbon\Carbon::parse($data['ngaynhap'])->format('d/m/Y H:i') }}" readonly>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Ghi chú</label>
                        <input type="text" class="form-control" value="{{ $data['ghichu'] ?? '-' }}" readonly>
                    </div>
                </div>

                <div class="alert alert-info">
                    <i class="fas fa-circle-info me-1"></i>
                    Bạn có thể <strong>sửa số lượng và đơn giá nhập</strong> trực tiếp trong bảng, hoặc <strong>xóa dòng</strong> không muốn nhập,
                    trước khi bấm Xác nhận. Giá bán sẽ được tính lại theo đơn giá nhập sau khi sửa.
                </div>

                <div class="table-responsive">
                    <table class="table table-vip mb-0">
                        <thead>
                            <tr>
                                <th style="width: 60px;" class="text-center">#</th>
                                <th>Sản phẩm</th>
                                <th class="text-center" style="width: 130px;">Số lượng</th>
                                <th class="text-end" style="width: 170px;">Đơn giá nhập (đ)</th>
                                <th class="text-end" style="width: 170px;">Thành tiền</th>
                                <th class="text-center" style="width: 60px;">Xóa</th>
                            </tr>
                        </thead>
                        <tbody>
                            @php $stt = 1; $tongTien = 0; @endphp
                            @foreach($data['items'] as $i => $item)
                                <tr>
                                    <td class="text-center">{{ $stt++ }}</td>
                                    <td>
                                        <strong>{{ $item['tensanpham'] }}</strong>
                                        <input type="hidden" name="items[{{ $i }}][sanpham_id]" value="{{ $item['sanpham_id'] }}">
                                    </td>
                                    <td>
                                        <input type="number" min="1" step="1" class="form-control form-control-sm text-center kho-soluong"
                                               name="items[{{ $i }}][soluong]" value="{{ $item['soluong'] }}">
                                    </td>
                                    <td>
                                        <input type="number" min="0" step="any" class="form-control form-control-sm text-end kho-dongia"
                                               name="items[{{ $i }}][dongianhap]" value="{{ (float) $item['dongianhap'] }}">
                                    </td>
                                    <td class="text-end kho-thanhtien">{{ number_format($item['thanhtien'], 0, ',', '.') }} đ</td>
                                    <td class="text-center">
                                        <button type="button" class="btn btn-sm btn-soft-danger" title="Xóa dòng này khỏi phiếu nhập"
                                                onclick="this.closest('tr').remove(); tinhLaiTong();">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </td>
                                    @php $tongTien += $item['thanhtien']; @endphp
                                </tr>
                            @endforeach
                            <tr>
                                <td colspan="4" class="text-end fw-bold">Tổng tiền:</td>
                                <td class="text-end fw-bold" id="kho-tong-tien">{{ number_format($tongTien, 0, ',', '.') }} đ</td>
                                <td></td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="d-flex justify-content-between mt-4">
                    <a href="{{ route('admin.kho.huy-nhap-excel') }}" class="btn btn-outline-secondary">
                        <i class="fas fa-times me-1"></i>Hủy nhập Excel
                    </a>
                    <button type="submit" class="btn btn-gold">
                        <i class="fas fa-check me-1"></i>Xác nhận nhập hàng vào kho
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    function dinhDangTien(value) {
        return new Intl.NumberFormat('vi-VN').format(Math.round(value)) + ' đ';
    }

    function tinhLaiTong() {
        var tong = 0;
        document.querySelectorAll('tbody tr').forEach(function (row) {
            var sl = row.querySelector('.kho-soluong');
            var dg = row.querySelector('.kho-dongia');
            var tt = row.querySelector('.kho-thanhtien');
            if (!sl || !dg || !tt) {
                return;
            }
            var thanhTien = (parseFloat(sl.value) || 0) * (parseFloat(dg.value) || 0);
            tt.textContent = dinhDangTien(thanhTien);
            tong += thanhTien;
        });
        var tongEl = document.getElementById('kho-tong-tien');
        if (tongEl) {
            tongEl.textContent = dinhDangTien(tong);
        }
    }

    document.querySelectorAll('.kho-soluong, .kho-dongia').forEach(function (input) {
        input.addEventListener('input', tinhLaiTong);
    });
</script>
@endpush