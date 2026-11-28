@extends('layouts.frontend')

@section('title', 'Thanh toán - Watch Shop')

@push('styles')
<style>
    .ck-steps { display: flex; align-items: center; gap: .5rem; }
    .ck-step { display: flex; align-items: center; gap: .45rem; font-size: .9rem; color: var(--bs-secondary-color); text-decoration: none; white-space: nowrap; }
    .ck-step .ck-dot { width: 28px; height: 28px; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; font-size: .8rem; font-weight: 700; border: 2px solid rgba(128,128,128,.4); flex: none; }
    .ck-step.done { color: inherit; }
    .ck-step.done .ck-dot { background: var(--ws-gold); border-color: var(--ws-gold); color: #fff; }
    .ck-step.active { color: inherit; font-weight: 600; }
    .ck-step.active .ck-dot { border-color: var(--ws-gold); color: var(--ws-gold); box-shadow: 0 0 0 4px rgba(201,162,39,.15); }
    .ck-line { width: 34px; height: 2px; background: rgba(128,128,128,.35); border-radius: 2px; flex: none; }
    @media (max-width: 575.98px) { .ck-step span.ck-label { display: none; } .ck-step.active span.ck-label { display: inline; } }

    .ck-section-title { display: flex; align-items: center; gap: .6rem; font-size: 1.05rem; font-weight: 700; margin-bottom: 1.1rem; }
    .ck-section-title .ck-num { width: 30px; height: 30px; border-radius: 50%; background: var(--ws-gold); color: #fff; display: inline-flex; align-items: center; justify-content: center; font-size: .9rem; flex: none; }

    .pay-option { display: block; cursor: pointer; margin: 0; }
    .pay-option-input { position: absolute; opacity: 0; pointer-events: none; }
    .pay-option-body { display: flex; align-items: center; gap: .85rem; border: 1.5px solid rgba(128,128,128,.35); border-radius: 14px; padding: .9rem 1rem; transition: border-color .15s ease, background-color .15s ease, box-shadow .15s ease; }
    .pay-option:hover .pay-option-body { border-color: rgba(201,162,39,.65); }
    .pay-option-input:checked + .pay-option-body { border-color: var(--ws-gold); background: rgba(201,162,39,.08); box-shadow: 0 6px 18px rgba(201,162,39,.12); }
    .pay-option-input:focus-visible + .pay-option-body { outline: 2px solid var(--ws-gold); outline-offset: 2px; }
    .pay-option-icon { width: 44px; height: 44px; border-radius: 12px; background: rgba(201,162,39,.14); color: var(--ws-gold); display: inline-flex; align-items: center; justify-content: center; font-size: 1.15rem; flex: none; }
    .pay-option-check { margin-left: auto; color: var(--ws-gold); font-size: 1.25rem; opacity: 0; transform: scale(.6); transition: opacity .15s ease, transform .15s ease; flex: none; }
    .pay-option-input:checked + .pay-option-body .pay-option-check { opacity: 1; transform: scale(1); }

    .bank-panel { border: 1.5px dashed rgba(201,162,39,.55); background: rgba(201,162,39,.06); border-radius: 14px; }
    .bank-qr { background: #fff; border-radius: 12px; padding: 10px; display: inline-block; box-shadow: 0 4px 14px rgba(0,0,0,.08); }

    .sum-thumb { width: 56px; height: 56px; object-fit: cover; border-radius: 10px; flex: none; }
    .sum-name { display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; line-height: 1.3; }
</style>
@endpush

@section('content')
<div class="container py-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <h2 class="mb-0"><i class="fas fa-credit-card me-2 text-gold"></i>Thanh toán</h2>
        <nav class="ck-steps" aria-label="Các bước đặt hàng">
            <a href="{{ route('frontend.giohang') }}" class="ck-step done">
                <span class="ck-dot"><i class="fas fa-check"></i></span><span class="ck-label">Giỏ hàng</span>
            </a>
            <span class="ck-line"></span>
            <span class="ck-step active" aria-current="step">
                <span class="ck-dot">2</span><span class="ck-label">Thanh toán</span>
            </span>
            <span class="ck-line"></span>
            <span class="ck-step">
                <span class="ck-dot">3</span><span class="ck-label">Hoàn tất</span>
            </span>
        </nav>
    </div>

    <div class="row g-4">
        <div class="col-lg-7">
            <form method="POST" action="{{ route('user.dathang') }}">
                @csrf

                @guest
                    <div class="alert alert-warning small">
                        <i class="fas fa-circle-info me-1"></i>Bạn đang đặt hàng <strong>không cần tài khoản</strong>. Hãy ghi nhớ <strong>mã đơn hàng</strong> và số điện thoại giao hàng để tra cứu tình trạng đơn tại mục <em>Tra cứu đơn hàng</em> ở cuối trang. Có tài khoản sẽ tiện hơn: <a href="{{ route('register') }}">đăng ký miễn phí</a> để theo dõi đơn và yêu cầu đổi trả online.
                    </div>
                @endguest

                <div class="vip-card p-4 mb-4">
                    <h3 class="ck-section-title"><span class="ck-num">1</span>Thông tin giao hàng</h3>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="tennguoinhan" class="form-label fw-semibold">Họ tên người nhận <span class="text-danger">*</span></label>
                            <input id="tennguoinhan" name="tennguoinhan" type="text"
                                   value="{{ old('tennguoinhan', $user?->name) }}"
                                   class="form-control @error('tennguoinhan') is-invalid @enderror"
                                   placeholder="Ví dụ: Nguyễn Văn A" required>
                            @error('tennguoinhan')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-6">
                            <label for="dienthoaigiaohang" class="form-label fw-semibold">Điện thoại giao hàng <span class="text-danger">*</span></label>
                            <input id="dienthoaigiaohang" name="dienthoaigiaohang" type="tel"
                                   value="{{ old('dienthoaigiaohang') }}"
                                   class="form-control @error('dienthoaigiaohang') is-invalid @enderror"
                                   placeholder="Ví dụ: 0909 123 456" maxlength="255" required>
                            @error('dienthoaigiaohang')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-12">
                            <label for="diachigiaohang" class="form-label fw-semibold">Địa chỉ giao hàng <span class="text-danger">*</span></label>
                            <textarea id="diachigiaohang" name="diachigiaohang" rows="2"
                                      class="form-control @error('diachigiaohang') is-invalid @enderror"
                                      placeholder="Số nhà, tên đường, phường/xã, quận/huyện, tỉnh/thành phố" maxlength="255" required>{{ old('diachigiaohang') }}</textarea>
                            @error('diachigiaohang')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-12">
                            <label for="ghichu" class="form-label fw-semibold">Ghi chú <span class="text-muted fw-normal">(không bắt buộc)</span></label>
                            <textarea id="ghichu" name="ghichu" rows="2"
                                      class="form-control @error('ghichu') is-invalid @enderror"
                                      placeholder="Ví dụ: Giao giờ hành chính, gọi trước khi giao..." maxlength="1000">{{ old('ghichu') }}</textarea>
                            @error('ghichu')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    </div>
                </div>

                <div class="vip-card p-4">
                    <h3 class="ck-section-title"><span class="ck-num">2</span>Phương thức thanh toán</h3>

                    <div class="d-grid gap-2 mb-3">
                        <label class="pay-option">
                            <input type="radio" name="phuongthucthanhtoan" value="cod" class="pay-option-input"
                                   @checked(old('phuongthucthanhtoan', 'cod') === 'cod') required>
                            <span class="pay-option-body">
                                <span class="pay-option-icon"><i class="fas fa-money-bill-wave"></i></span>
                                <span>
                                    <strong class="d-block">Thanh toán khi nhận hàng (COD)</strong>
                                    <small class="text-muted">Trả tiền mặt hoặc quét mã cho shipper khi hàng tới</small>
                                </span>
                                <span class="pay-option-check"><i class="fas fa-circle-check"></i></span>
                            </span>
                        </label>
                        <label class="pay-option">
                            <input type="radio" name="phuongthucthanhtoan" value="bank" class="pay-option-input"
                                   @checked(old('phuongthucthanhtoan') === 'bank')>
                            <span class="pay-option-body">
                                <span class="pay-option-icon"><i class="fas fa-building-columns"></i></span>
                                <span>
                                    <strong class="d-block">Chuyển khoản ngân hàng</strong>
                                    <small class="text-muted">Quét mã VietQR — nhanh, không cần nhập số tài khoản</small>
                                </span>
                                <span class="pay-option-check"><i class="fas fa-circle-check"></i></span>
                            </span>
                        </label>
                    </div>
                    @error('phuongthucthanhtoan')<div class="text-danger small mb-3">{{ $message }}</div>@enderror

                    @php
                        $bank = config('payment.bank');
                        $bankQrUrl = $bank['account_no']
                            ? 'https://img.vietqr.io/image/' . urlencode($bank['bank_id']) . '-' . urlencode($bank['account_no']) . '-' . urlencode($bank['template']) . '.png?'
                                . 'amount=' . (int) round($total)
                                . '&addInfo=' . urlencode('Thanh toan don hang')
                                . '&accountName=' . urlencode($bank['account_name'])
                            : null;
                    @endphp
                    <div id="bank-payment-panel" class="bank-panel p-3 p-sm-4 mb-4 d-none">
                        <div class="row align-items-center g-3">
                            <div class="col-sm-5 text-center">
                                @if($bankQrUrl)
                                    <span class="bank-qr">
                                        <img src="{{ $bankQrUrl }}" alt="Mã QR thanh toán VietQR" class="img-fluid" style="max-width:210px;">
                                    </span>
                                    <div class="small text-muted mt-2">Mở app ngân hàng và quét mã</div>
                                @else
                                    <div class="alert alert-warning mb-0">Chưa cấu hình tài khoản ngân hàng.</div>
                                @endif
                            </div>
                            <div class="col-sm-7">
                                <h6 class="fw-bold mb-3">Thông tin chuyển khoản</h6>
                                @if($bank['account_no'])
                                    <p class="mb-1"><strong>Ngân hàng:</strong> {{ $bank['bank_id'] }}</p>
                                    <p class="mb-1 d-flex align-items-center flex-wrap gap-2">
                                        <span><strong>Số tài khoản:</strong> {{ $bank['account_no'] }}</span>
                                        <button type="button" class="btn btn-sm btn-outline-gold btn-copy py-0" data-copy="{{ $bank['account_no'] }}">
                                            <i class="fas fa-copy me-1"></i>Sao chép
                                        </button>
                                    </p>
                                    @if($bank['account_name'])
                                        <p class="mb-1"><strong>Chủ tài khoản:</strong> {{ $bank['account_name'] }}</p>
                                    @endif
                                @endif
                                <p class="mb-1"><strong>Số tiền:</strong>
                                    <span class="text-gold fs-5 fw-bold">{{ number_format($total, 0, ',', '.') }} đ</span>
                                </p>
                                <p class="mb-0"><strong>Nội dung:</strong> Thanh toán đơn hàng</p>
                                <small class="text-muted">Đơn chỉ được xác nhận sau khi shop nhận được chuyển khoản.</small>
                            </div>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-gold w-100 py-3 fs-5 fw-bold rounded-3">
                        <i class="fas fa-lock me-2"></i>Đặt hàng · {{ number_format($total, 0, ',', '.') }} đ
                    </button>
                    <p class="text-center small text-muted mt-2 mb-3">
                        <i class="fas fa-shield-halved me-1"></i>Thông tin của bạn được bảo mật. Bấm Đặt hàng là bạn đồng ý với <a href="{{ route('frontend.chinhsach') }}">chính sách mua hàng</a> của shop.
                    </p>
                    <div class="d-flex flex-wrap justify-content-center gap-3 small text-muted">
                        <span><i class="fas fa-certificate me-1 text-gold"></i>Chính hãng 100%</span>
                        <span><i class="fas fa-award me-1 text-gold"></i>Bảo hành 5 năm</span>
                        <span><i class="fas fa-rotate-left me-1 text-gold"></i>Đổi trả trong 7 ngày</span>
                    </div>
                    <div class="text-center mt-3">
                        <a href="{{ route('frontend.giohang') }}" class="small"><i class="fas fa-arrow-left me-1"></i>Quay lại giỏ hàng</a>
                    </div>
                </div>
            </form>
        </div>

        <div class="col-lg-5">
            <div class="vip-card p-4 sticky-top" style="top:1.25rem;">
                <h5 class="mb-3">Đơn hàng của bạn
                    <span class="badge rounded-pill text-bg-warning ms-1">{{ collect($cart)->sum('qty') }} sản phẩm</span>
                </h5>

                @foreach($cart as $item)
                    <div class="d-flex align-items-center gap-3 border-bottom py-2">
                        @if(! empty($item['image']))
                            @php
                                $itemImage = str_starts_with($item['image'], 'http')
                                    ? $item['image']
                                    : route('frontend.hinhanh', ['path' => $item['image']]);
                            @endphp
                            <img src="{{ $itemImage }}" alt="{{ $item['name'] }}" class="sum-thumb">
                        @endif
                        <div class="flex-grow-1 min-w-0">
                            <div class="fw-semibold sum-name">{{ $item['name'] }}</div>
                            <small class="text-muted">Số lượng: {{ $item['qty'] }}</small>
                        </div>
                        <span class="text-nowrap fw-semibold">{{ number_format($item['price'] * $item['qty'], 0, ',', '.') }} đ</span>
                    </div>
                @endforeach

                <form method="POST" action="{{ route('user.voucher.apdung') }}" class="input-group mt-3">
                    @csrf
                    <input name="code" class="form-control" placeholder="Nhập mã giảm giá"
                           value="{{ $voucher['code'] ?? '' }}" maxlength="50">
                    <button class="btn btn-outline-gold" type="submit">Áp dụng</button>
                </form>
                <p class="small text-muted mt-2 mb-0"><i class="fas fa-ticket me-1"></i>Một số mã chỉ dành cho nhóm khách nhất định (thành viên, nhân viên hoặc khách vãng lai) — hệ thống sẽ thông báo nếu mã không áp dụng cho bạn.</p>

                <div class="d-flex justify-content-between mt-3">
                    <span>Tổng tiền hàng</span>
                    <strong>{{ number_format($subtotal, 0, ',', '.') }} đ</strong>
                </div>
                @if($voucher)
                    <div class="d-flex justify-content-between mt-2 text-success">
                        <span>Giảm giá ({{ $voucher['code'] }})</span>
                        <strong>−{{ number_format($discount, 0, ',', '.') }} đ</strong>
                    </div>
                @endif
                <div class="d-flex justify-content-between mt-2">
                    <span>Phí vận chuyển</span>
                    <strong class="text-success">{{ $shipping === 0 ? 'Miễn phí' : number_format($shipping, 0, ',', '.') . ' đ' }}</strong>
                </div>
                <hr>
                <div class="d-flex justify-content-between align-items-center fw-bold">
                    <span class="fs-5">Tổng thanh toán</span>
                    <span class="text-gold fs-4">{{ number_format($total, 0, ',', '.') }} đ</span>
                </div>
                <p class="small text-muted mt-2 mb-0"><i class="fas fa-circle-check me-1 text-success"></i>Giá đã bao gồm VAT và mọi loại phí — bạn chỉ thanh toán đúng số tiền này, không phát sinh thêm.</p>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const bankPanel = document.getElementById('bank-payment-panel');
    const paymentInputs = document.querySelectorAll('input[name="phuongthucthanhtoan"]');

    function toggleBankPanel() {
        const selected = document.querySelector('input[name="phuongthucthanhtoan"]:checked');
        bankPanel?.classList.toggle('d-none', !selected || selected.value !== 'bank');
    }

    paymentInputs.forEach(function (input) {
        input.addEventListener('change', toggleBankPanel);
    });
    toggleBankPanel();

    document.querySelectorAll('.btn-copy').forEach(function (button) {
        button.addEventListener('click', function () {
            const original = button.innerHTML;
            function done() {
                button.innerHTML = '<i class="fas fa-check me-1"></i>Đã chép';
                setTimeout(function () { button.innerHTML = original; }, 1600);
            }
            if (navigator.clipboard && window.isSecureContext) {
                navigator.clipboard.writeText(button.dataset.copy).then(done).catch(done);
            } else {
                const area = document.createElement('textarea');
                area.value = button.dataset.copy;
                document.body.appendChild(area);
                area.select();
                document.execCommand('copy');
                area.remove();
                done();
            }
        });
    });
});
</script>
@endpush
