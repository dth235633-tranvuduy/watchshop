@extends('layouts.frontend')

@section('title', 'Tra cứu đơn hàng - WatchShop')
@section('meta_description', 'Tra cứu tình trạng đơn hàng WatchShop bằng mã đơn và số điện thoại giao hàng, không cần đăng nhập.')

@section('content')
<div class="container py-5" style="max-width: 860px;">
    <div class="text-center mb-4">
        <span class="section-kicker">Hỗ trợ khách hàng</span>
        <h1 class="fw-bold" style="font-family:'Playfair Display',serif;">Tra cứu đơn hàng</h1>
        <p class="text-muted">Nhập mã đơn hàng (ghi trên trang đặt hàng thành công) và số điện thoại giao hàng để xem tình trạng đơn.</p>
    </div>

    <div class="vip-card p-4 mb-4">
        <form method="POST" action="{{ route('frontend.tracuu.donhang') }}" class="row g-3">
            @csrf
            <div class="col-md-5">
                <label class="form-label fw-semibold" for="ma_don">Mã đơn hàng</label>
                <input id="ma_don" name="ma_don" type="number" min="1" class="form-control @error('ma_don') is-invalid @enderror"
                       value="{{ old('ma_don') }}" placeholder="Ví dụ: 12" required>
                @error('ma_don')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-5">
                <label class="form-label fw-semibold" for="dienthoai">Số điện thoại giao hàng</label>
                <input id="dienthoai" name="dienthoai" type="tel" class="form-control @error('dienthoai') is-invalid @enderror"
                       value="{{ old('dienthoai') }}" placeholder="Ví dụ: 0909123456" required>
                @error('dienthoai')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-2 d-flex align-items-end">
                <button class="btn btn-gold w-100" type="submit"><i class="fas fa-magnifying-glass me-1"></i>Tra cứu</button>
            </div>
        </form>
    </div>

    @if($daTraCuu && ! $donhang)
        <div class="alert alert-warning">
            <i class="fas fa-triangle-exclamation me-1"></i>Không tìm thấy đơn hàng khớp với mã đơn và số điện thoại đã nhập. Vui lòng kiểm tra lại, hoặc gọi hotline <strong>0909 123 456</strong> để được hỗ trợ.
        </div>
    @endif

    @if($donhang)
        <div class="vip-card p-4">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <h5 class="mb-0">Đơn hàng #{{ $donhang->id }}</h5>
                <span class="badge bg-dark">{{ $donhang->TinhTrang?->tinhtrang ?? 'Đang xử lý' }}</span>
            </div>
            <div class="row small mb-3">
                <div class="col-md-6">
                    <p class="mb-1"><strong>Người nhận:</strong> {{ $donhang->tennguoinhan }}</p>
                    <p class="mb-1"><strong>Điện thoại:</strong> {{ $donhang->dienthoaigiaohang }}</p>
                    <p class="mb-1"><strong>Địa chỉ:</strong> {{ $donhang->diachigiaohang }}</p>
                </div>
                <div class="col-md-6">
                    <p class="mb-1"><strong>Ngày đặt:</strong> {{ $donhang->created_at?->format('d/m/Y H:i') }}</p>
                    <p class="mb-1"><strong>Thanh toán:</strong> {{ $donhang->phuongthucthanhtoan === 'bank' ? 'Chuyển khoản' : 'COD' }} — {{ $donhang->nhanThanhToan() }}</p>
                    <p class="mb-1"><strong>Tổng tiền:</strong> <span class="text-gold fw-bold">{{ number_format((float) $donhang->tongtien, 0, ',', '.') }} đ</span></p>
                </div>
            </div>

            @if($donhang->phuongthucthanhtoan === 'bank' && ! $donhang->da_thanh_toan && $donhang->TinhTrang?->tinhtrang !== 'Đã hủy')
                @if($donhang->cho_xac_nhan_thanh_toan)
                    <div class="alert alert-info small">
                        <i class="fas fa-hourglass-half me-1"></i>Khách hàng đã báo chuyển khoản cho đơn này — shop đang đối soát và sẽ xác nhận thanh toán ngay khi nhận được tiền.
                    </div>
                @else
                    @php
                        $bank = config('payment.bank');
                        $bankAmount = (int) round((float) $donhang->tongtien);
                        $bankTransferInfo = 'Thanh toan don hang #' . $donhang->id;
                        $bankQrUrl = $bank['account_no']
                            ? 'https://img.vietqr.io/image/' . urlencode($bank['bank_id']) . '-' . urlencode($bank['account_no']) . '-' . urlencode($bank['template']) . '.png?'
                                . 'amount=' . $bankAmount
                                . '&addInfo=' . urlencode($bankTransferInfo)
                                . '&accountName=' . urlencode($bank['account_name'])
                            : null;
                    @endphp
                    @if($bankQrUrl)
                        <div class="border rounded p-3 mb-4">
                            <div class="row align-items-center g-3">
                                <div class="col-sm-4 text-center">
                                    <img src="{{ $bankQrUrl }}" alt="Mã QR VietQR đơn hàng #{{ $donhang->id }}" class="img-fluid rounded border" style="max-width:180px;">
                                </div>
                                <div class="col-sm-8 small">
                                    <strong>Thanh toán chuyển khoản đơn #{{ $donhang->id }}</strong>
                                    <div class="mt-1">Ngân hàng: {{ $bank['bank_id'] }} · STK: {{ $bank['account_no'] }}</div>
                                    <div>Số tiền: <strong class="text-gold">{{ number_format($bankAmount, 0, ',', '.') }} đ</strong></div>
                                    <div>Nội dung: {{ $bankTransferInfo }}</div>
                                    <div class="text-muted mt-1">Chuyển khoản xong, gọi hotline <strong>0909 123 456</strong> để shop xác nhận nhanh, hoặc đăng nhập tài khoản và bấm "Tôi đã chuyển khoản" trong chi tiết đơn.</div>
                                </div>
                            </div>
                        </div>
                    @endif
                @endif
            @endif

            <div class="table-responsive mb-4">
                <table class="table table-sm align-middle mb-0">
                    <thead><tr><th>Sản phẩm</th><th class="text-center">Số lượng</th><th class="text-end">Đơn giá</th><th class="text-end">Thành tiền</th></tr></thead>
                    <tbody>
                        @foreach($donhang->DonHang_ChiTiet as $chitiet)
                            <tr>
                                <td>{{ $chitiet->tensanpham_snapshot ?? $chitiet->SanPham?->tensanpham }}</td>
                                <td class="text-center">{{ $chitiet->soluongban }}</td>
                                <td class="text-end">{{ number_format((float) $chitiet->dongiaban, 0, ',', '.') }} đ</td>
                                <td class="text-end">{{ number_format((float) $chitiet->dongiaban * $chitiet->soluongban, 0, ',', '.') }} đ</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @php $lichSu = $donhang->lichSuTrangThai(); @endphp
            @if($lichSu->isNotEmpty())
                <h6 class="fw-bold mb-3"><i class="fas fa-timeline me-2" style="color:var(--ws-gold);"></i>Lịch sử trạng thái</h6>
                <ul class="list-unstyled mb-0">
                    @foreach($lichSu as $muc)
                        <li class="d-flex gap-3 pb-3">
                            <span class="rounded-circle flex-shrink-0" style="width:12px;height:12px;margin-top:5px;background:var(--ws-gold);"></span>
                            <span>
                                <strong>{{ $muc->ten_trang_thai }}</strong>
                                <span class="text-muted small d-block">{{ $muc->created_at?->format('d/m/Y H:i') }}@if($muc->ghichu) — {{ $muc->ghichu }}@endif</span>
                            </span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    @endif
</div>
@endsection
