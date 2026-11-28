@extends('layouts.app')

@section('title', 'Yêu cầu đổi/trả #' . $yeuCau->id . ' - Watch Shop Admin')

@section('content')
<div class="mb-4">
    <p class="text-muted small text-uppercase fw-bold mb-1">Chăm sóc khách hàng</p>
    <h1 class="mb-0">Yêu cầu đổi/trả #{{ $yeuCau->id }}</h1>
    <div class="mt-3">
        <a href="{{ route('admin.doitra.danhsach') }}" class="btn btn-outline-secondary"><i class="fas fa-arrow-left me-1"></i>Quay lại danh sách</a>
    </div>
</div>

@if(session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
@endif
@if(session('error'))
    <div class="alert alert-danger">{{ session('error') }}</div>
@endif
@if($errors->any())
    <div class="alert alert-danger">{{ $errors->first() }}</div>
@endif

@php
    $badgeDoiTra = match ($yeuCau->trangthai) {
        'da_duyet' => 'info',
        'tu_choi' => 'danger',
        'hoan_tat' => 'success',
        'da_huy' => 'secondary',
        default => 'warning',
    };
    $donHang = $yeuCau->DonHang;
@endphp

<div class="row g-3">
    <div class="col-lg-7">
        <div class="vip-card p-3 mb-3">
            <h5 class="fw-bold mb-3">Thông tin yêu cầu</h5>
            <table class="table table-sm mb-0">
                <tr><th style="width:180px;">Khách hàng</th><td>{{ $yeuCau->User?->name }} ({{ $yeuCau->User?->email }})</td></tr>
                <tr><th>Đơn hàng</th><td><a href="{{ route('admin.donhang.sua', $yeuCau->donhang_id) }}">#{{ $yeuCau->donhang_id }}</a> <span class="badge bg-success ms-1">{{ $donHang?->TinhTrang?->tinhtrang }}</span> <span class="ms-1">{{ $donHang?->da_thanh_toan ? 'Đã thanh toán' : 'Chưa thanh toán' }}</span></td></tr>
                <tr><th>Người nhận / SĐT</th><td>{{ $donHang?->tennguoinhan }} · {{ $donHang?->dienthoaigiaohang }}</td></tr>
                <tr><th>Loại yêu cầu</th><td>{{ $yeuCau->tenLoai() }}</td></tr>
                <tr><th>Trạng thái</th><td><span class="badge bg-{{ $badgeDoiTra }}">{{ $yeuCau->tenTrangThai() }}</span></td></tr>
                <tr><th>Ngày gửi</th><td>{{ $yeuCau->created_at?->format('H:i · d/m/Y') }}</td></tr>
                <tr><th>Lý do của khách</th><td>{{ $yeuCau->lydo }}</td></tr>
                @if($yeuCau->loai === 'tra')
                    <tr><th>SĐT hoàn tiền</th><td>{{ $yeuCau->sdt_hoan_tien ?: 'Chưa cung cấp' }}</td></tr>
                    <tr><th>Ngân hàng</th><td>{{ $yeuCau->ngan_hang ?: 'Chưa cung cấp' }}</td></tr>
                    <tr><th>Số tài khoản</th><td><strong>{{ $yeuCau->so_tai_khoan ?: 'Chưa cung cấp' }}</strong></td></tr>
                    <tr><th>Chủ tài khoản</th><td>{{ $yeuCau->ten_chu_tai_khoan ?: 'Chưa cung cấp' }}</td></tr>
                    @if($yeuCau->ghichu_hoan_tien)
                        <tr><th>Ghi chú hoàn tiền</th><td>{{ $yeuCau->ghichu_hoan_tien }}</td></tr>
                    @endif
                    <tr><th>Thời gian hoàn tiền</th><td>Chuyển khoản vào tài khoản trên trong <strong>2–5 ngày làm việc</strong> sau khi hoàn tất yêu cầu.</td></tr>
                @endif
                @if($yeuCau->ghichu_admin)
                    <tr><th>Ghi chú cho khách</th><td>{{ $yeuCau->ghichu_admin }}</td></tr>
                @endif
            </table>
        </div>

        <div class="vip-card p-3">
            <h5 class="fw-bold mb-3">Sản phẩm đổi/trả</h5>
            <div class="table-responsive">
                <table class="table table-sm table-bordered mb-0">
                    <thead>
                        <tr>
                            <th>Sản phẩm</th>
                            <th class="text-center" style="width:90px;">Số lượng</th>
                            <th class="text-end" style="width:140px;">Đơn giá lúc mua</th>
                            <th class="text-end" style="width:140px;">Thành tiền</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($yeuCau->ChiTiet as $ct)
                            <tr>
                                <td>{{ $ct->tensanpham_snapshot ?: $ct->SanPham?->tensanpham ?: 'Sản phẩm đã xóa' }}</td>
                                <td class="text-center">{{ $ct->soluong }}</td>
                                <td class="text-end">{{ number_format((float) $ct->dongia, 0, ',', '.') }} đ</td>
                                <td class="text-end">{{ number_format($ct->soluong * (float) $ct->dongia, 0, ',', '.') }} đ</td>
                            </tr>
                        @endforeach
                        <tr class="fw-bold">
                            <td colspan="3" class="text-end">{{ $yeuCau->loai === 'tra' ? 'Số tiền hoàn dự kiến:' : 'Giá trị hàng nhận lại:' }}</td>
                            <td class="text-end">{{ number_format($yeuCau->tongTien(), 0, ',', '.') }} đ</td>
                        </tr>
                    </tbody>
                </table>
            </div>
            @if($yeuCau->da_hoan_kho)
                <p class="small text-success mt-2 mb-0"><i class="fas fa-check-circle me-1"></i>Tồn kho của các sản phẩm trên đã được cộng lại khi hoàn tất.</p>
            @endif
        </div>
    </div>

    <div class="col-lg-5">
        <div class="vip-card p-3">
            <h5 class="fw-bold mb-3">Xử lý yêu cầu</h5>
            @if($yeuCau->trangthai === 'cho_duyet')
                <form method="POST" action="{{ route('admin.doitra.trangthai', $yeuCau->id) }}" class="mb-3">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="trangthai" value="da_duyet">
                    <label class="form-label fw-semibold">Ghi chú cho khách (không bắt buộc)</label>
                    <textarea name="ghichu_admin" rows="2" class="form-control mb-2" maxlength="1000" placeholder="Ví dụ: bạn gửi hàng về địa chỉ cửa hàng kèm mã đơn nhé."></textarea>
                    <button type="submit" class="btn btn-success w-100"><i class="fas fa-check me-1"></i>Duyệt yêu cầu</button>
                </form>
                <form method="POST" action="{{ route('admin.doitra.trangthai', $yeuCau->id) }}">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="trangthai" value="tu_choi">
                    <label class="form-label fw-semibold">Lý do từ chối <span class="text-danger">*</span></label>
                    <textarea name="ghichu_admin" rows="2" class="form-control mb-2" maxlength="1000" required placeholder="Khách sẽ nhìn thấy lý do này..."></textarea>
                    <button type="submit" class="btn btn-outline-danger w-100"><i class="fas fa-times me-1"></i>Từ chối yêu cầu</button>
                </form>
            @elseif($yeuCau->trangthai === 'da_duyet')
                <p class="small text-muted">Yêu cầu đã duyệt. Khi khách gửi hàng về và cửa hàng đã nhận, kiểm tra xong hàng thì bấm Hoàn tất — hệ thống sẽ cộng lại tồn kho cho các sản phẩm trong yêu cầu{{ $yeuCau->loai === 'tra' ? ' và ghi nhận số tiền cần hoàn cho khách' : '' }}.</p>
                <form method="POST" action="{{ route('admin.doitra.trangthai', $yeuCau->id) }}" class="mb-3"
                      onsubmit="return confirm('Xác nhận đã nhận lại hàng? Tồn kho sẽ được cộng lại ngay.');">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="trangthai" value="hoan_tat">
                    <label class="form-label fw-semibold">Ghi chú cho khách (không bắt buộc)</label>
                    <textarea name="ghichu_admin" rows="2" class="form-control mb-2" maxlength="1000" placeholder="{{ $yeuCau->loai === 'tra' ? 'Ví dụ: cửa hàng đã nhận hàng, tiền hoàn sẽ về tài khoản của bạn trong 2–5 ngày làm việc.' : 'Ví dụ: cửa hàng đã nhận hàng và đang gửi sản phẩm đổi cho bạn.' }}"></textarea>
                    <button type="submit" class="btn btn-gold w-100"><i class="fas fa-flag-checkered me-1"></i>Hoàn tất — đã nhận hàng</button>
                </form>
                <form method="POST" action="{{ route('admin.doitra.trangthai', $yeuCau->id) }}">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="trangthai" value="tu_choi">
                    <label class="form-label fw-semibold">Hoặc từ chối ở bước này — lý do <span class="text-danger">*</span></label>
                    <textarea name="ghichu_admin" rows="2" class="form-control mb-2" maxlength="1000" required placeholder="Ví dụ: hàng gửi về không đúng tình trạng đã mô tả..."></textarea>
                    <button type="submit" class="btn btn-outline-danger w-100"><i class="fas fa-times me-1"></i>Từ chối yêu cầu</button>
                </form>
            @else
                <p class="mb-0">Yêu cầu đang ở trạng thái cuối: <span class="badge bg-{{ $badgeDoiTra }}">{{ $yeuCau->tenTrangThai() }}</span></p>
                @if($yeuCau->ghichu_admin)
                    <p class="small text-muted mt-2 mb-0">Ghi chú cho khách: {{ $yeuCau->ghichu_admin }}</p>
                @endif
            @endif
        </div>
    </div>
</div>
@endsection
