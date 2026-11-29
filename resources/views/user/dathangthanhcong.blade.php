@extends('layouts.frontend')

@section('title', 'Đặt Hàng Thành Công - Watch Shop')

@push('styles')
<style>
    .ck-steps { display: flex; align-items: center; gap: .5rem; }
    .ck-step { display: flex; align-items: center; gap: .45rem; font-size: .9rem; color: var(--bs-secondary-color); text-decoration: none; white-space: nowrap; }
    .ck-step .ck-dot { width: 28px; height: 28px; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; font-size: .8rem; font-weight: 700; border: 2px solid rgba(128,128,128,.4); flex: none; }
    .ck-step.done { color: inherit; }
    .ck-step.done .ck-dot { background: var(--ws-gold); border-color: var(--ws-gold); color: #fff; }
    .ck-step.active { color: inherit; font-weight: 600; }
    .ck-step.active .ck-dot { border-color: var(--ws-gold); color: var(--ws-gold); box-shadow: 0 0 0 4px rgba(201,162,39,.15); }
    .ck-line { width: 34px; border-top: 2px dashed rgba(128,128,128,.4); }
    @media (max-width: 575.98px) { .ck-step span.ck-label { display: none; } .ck-step.active span.ck-label { display: inline; } }
    .pay-row { display: flex; justify-content: space-between; align-items: center; gap: .75rem; padding: .45rem 0; border-bottom: 1px dashed rgba(128,128,128,.25); }
    .pay-row:last-child { border-bottom: 0; }
    .copy-btn { border: 1px solid rgba(128,128,128,.4); background: transparent; border-radius: .375rem; padding: .1rem .5rem; font-size: .8rem; }
    .copy-btn:hover { border-color: var(--ws-gold); color: var(--ws-gold); }
</style>
@endpush

@section('content')
@php
    $laThanhToanNganHang = $order && $order->phuongthucthanhtoan === 'bank' && ! $order->da_thanh_toan;
    $bank = config('payment.bank');
    $amount = $order ? (int) round((float) $order->tongtien) : 0;
    $transferInfo = $order ? 'Thanh toan don hang #' . $order->id : '';
    $bankQrUrl = $laThanhToanNganHang && $bank['account_no']
        ? 'https://img.vietqr.io/image/' . urlencode($bank['bank_id']) . '-' . urlencode($bank['account_no']) . '-' . urlencode($bank['template']) . '.png?'
            . 'amount=' . $amount
            . '&addInfo=' . urlencode($transferInfo)
            . '&accountName=' . urlencode($bank['account_name'])
        : null;
    $choXacNhan = $order ? (bool) ($order->cho_xac_nhan_thanh_toan ?? false) : false;
    $laChuDon = $order && auth()->check() && (int) $order->user_id === (int) auth()->id();
@endphp

@if($laThanhToanNganHang)
<div class="container py-4" style="max-width:820px;">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <h2 class="mb-0"><i class="fas fa-qrcode me-2 text-gold"></i>Thanh toán</h2>
        <nav class="ck-steps" aria-label="Các bước đặt hàng">
            <span class="ck-step done">
                <span class="ck-dot"><i class="fas fa-check"></i></span><span class="ck-label">Đặt hàng</span>
            </span>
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

    <div class="vip-card p-4 p-md-5">
        <div class="text-center mb-4">
            <h3 class="mb-2">Thanh toán đơn hàng #{{ $order->id }}</h3>
            @if($choXacNhan)
                <span class="badge rounded-pill px-3 py-2" style="background:#fdf3d7;color:#8a6d1a;"><i class="fas fa-hourglass-half me-1"></i>Chờ xác nhận thanh toán</span>
            @else
                <span class="badge rounded-pill px-3 py-2 bg-warning text-dark"><i class="fas fa-circle-exclamation me-1"></i>Chưa thanh toán</span>
            @endif
            <p class="text-muted small mt-2 mb-0">Đơn hàng của bạn đã được tạo. Quét mã QR bằng ứng dụng ngân hàng để chuyển khoản đúng số tiền và nội dung bên dưới.</p>
        </div>

        <div id="pay-countdown-wrap" class="alert alert-warning d-flex justify-content-between align-items-center py-2">
            <span class="small"><i class="fas fa-hourglass-half me-1"></i>Vui lòng hoàn tất chuyển khoản trong</span>
            <strong id="pay-countdown" class="fs-5">15:00</strong>
        </div>

        <div class="row g-4 align-items-center">
            <div class="col-md-5 text-center">
                @if($bankQrUrl)
                    <img src="{{ $bankQrUrl }}" alt="Mã QR thanh toán đơn hàng #{{ $order->id }}"
                         class="img-fluid rounded border bg-white p-2" style="max-width:270px;">
                    <div class="small text-muted mt-2">Mở app ngân hàng và quét mã để chuyển khoản</div>
                @else
                    <div class="alert alert-warning mb-0">Chưa cấu hình tài khoản ngân hàng. Shop sẽ liên hệ để hướng dẫn chuyển khoản cho đơn hàng này.</div>
                @endif
            </div>
            <div class="col-md-7">
                <div class="pay-row">
                    <span class="text-muted">Số tiền cần chuyển</span>
                    <strong class="text-gold fs-4">{{ number_format($amount, 0, ',', '.') }} đ</strong>
                </div>
                @if($bank['account_no'])
                    <div class="pay-row">
                        <span class="text-muted">Ngân hàng</span>
                        <strong>{{ $bank['bank_id'] }}</strong>
                    </div>
                    <div class="pay-row">
                        <span class="text-muted">Số tài khoản</span>
                        <span><strong>{{ $bank['account_no'] }}</strong>
                            <button type="button" class="copy-btn" data-copy="{{ $bank['account_no'] }}" title="Sao chép số tài khoản"><i class="far fa-copy"></i></button>
                        </span>
                    </div>
                    @if($bank['account_name'])
                        <div class="pay-row">
                            <span class="text-muted">Chủ tài khoản</span>
                            <strong>{{ $bank['account_name'] }}</strong>
                        </div>
                    @endif
                @endif
                <div class="pay-row">
                    <span class="text-muted">Nội dung chuyển khoản</span>
                    <span><strong>{{ $transferInfo }}</strong>
                        <button type="button" class="copy-btn" data-copy="{{ $transferInfo }}" title="Sao chép nội dung chuyển khoản"><i class="far fa-copy"></i></button>
                    </span>
                </div>
                <div class="pay-row">
                    <span class="text-muted">Mã đơn hàng</span>
                    <strong>#{{ $order->id }}</strong>
                </div>
            </div>
        </div>

        <hr class="my-4">
        @if($choXacNhan)
            <div class="alert alert-info mb-3"><i class="fas fa-hourglass-half me-1"></i>Bạn đã báo chuyển khoản. Shop đang đối soát giao dịch và sẽ xác nhận thanh toán trong thời gian sớm nhất.</div>
        @elseif($laChuDon)
            <form id="pay-report-form" method="POST" action="{{ route('user.donhang.thanhtoan', $order->id) }}" onsubmit="return confirm('Bạn đã hoàn tất chuyển khoản cho đơn hàng #{{ $order->id }}?');">
                @csrf
                <button type="submit" class="btn btn-gold btn-lg w-100"><i class="fas fa-check-circle me-1"></i>Tôi đã chuyển khoản</button>
            </form>
            <p class="small text-muted text-center mt-2 mb-0">Chỉ bấm nút này sau khi bạn đã chuyển khoản thật — shop sẽ đối soát trước khi xác nhận.</p>
        @else
            <div class="alert alert-light border small mb-3">Nếu bạn đã chuyển khoản, hãy giữ lại <strong>mã đơn #{{ $order->id }}</strong> và gọi hotline <strong>{{ config('contact.hotline') }}</strong> để shop xác nhận nhanh hơn. Khách có tài khoản có thể bấm nút báo đã chuyển khoản ngay trong chi tiết đơn hàng.</div>
        @endif
        @auth
            <a href="{{ route('user.donhang') }}" class="btn btn-outline-dark w-100 mt-2">Thanh toán sau — xem đơn hàng của tôi</a>
        @else
            <a href="{{ route('frontend.tracuu.donhang') }}" class="btn btn-outline-dark w-100 mt-2">Thanh toán sau — tra cứu đơn hàng</a>
        @endauth
    </div>

    <div class="text-center mt-4">
        <a href="{{ route('frontend.sanpham') }}" class="btn btn-outline-dark">Tiếp tục mua sắm</a>
    </div>
</div>

@push('scripts')
<script>
(function () {
    var el = document.getElementById('pay-countdown');
    var wrap = document.getElementById('pay-countdown-wrap');
    if (el && wrap) {
        var conLai = 15 * 60;
        var timer = setInterval(function () {
            conLai--;
            if (conLai <= 0) {
                clearInterval(timer);
                wrap.innerHTML = '<span class="small"><i class="fas fa-circle-info me-1"></i>Đã hết thời gian hiển thị — mã QR vẫn dùng được, bạn cứ chuyển khoản rồi báo cho shop như thường.</span>';
                return;
            }
            var phut = Math.floor(conLai / 60);
            var giay = conLai % 60;
            el.textContent = (phut < 10 ? '0' : '') + phut + ':' + (giay < 10 ? '0' : '') + giay;
        }, 1000);
    }
    document.querySelectorAll('[data-copy]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            if (navigator.clipboard) {
                navigator.clipboard.writeText(btn.getAttribute('data-copy'));
            }
            var goc = btn.innerHTML;
            btn.innerHTML = '<i class="fas fa-check"></i>';
            setTimeout(function () { btn.innerHTML = goc; }, 1500);
        });
    });
})();
</script>
@endpush

@else
<div class="text-center py-5">
    <i class="fas fa-check-circle fa-4x mb-3" style="color:var(--ws-gold);"></i>
    <h2 class="mb-2">Đặt hàng thành công</h2>
    <p class="text-muted mb-4">Cảm ơn bạn đã mua hàng. Đơn hàng đang được xử lý và sẽ sớm được giao đến bạn.</p>

    @if($order && $order->phuongthucthanhtoan === 'bank' && $order->da_thanh_toan)
        <div class="alert alert-success mx-auto" style="max-width:720px;"><i class="fas fa-circle-check me-1"></i>Đơn hàng này đã được shop xác nhận thanh toán.</div>
    @endif

    @if($order)
        <div class="vip-card mx-auto p-3 mb-4" style="max-width:720px;">
            <span class="text-muted">Mã đơn hàng của bạn:</span>
            <strong class="fs-5 ms-1">#{{ $order->id }}</strong>
            @guest
                <div class="small text-muted mt-1">Hãy lưu lại mã đơn và số điện thoại giao hàng (<strong>{{ $order->dienthoaigiaohang }}</strong>) để tra cứu tình trạng đơn bất cứ lúc nào.</div>
            @endguest
        </div>
    @endif

    @auth
        <a href="{{ route('user.donhang') }}" class="btn btn-gold me-2"><i class="fas fa-shopping-bag me-1"></i>Xem đơn hàng</a>
    @else
        <a href="{{ route('frontend.tracuu.donhang') }}" class="btn btn-gold me-2"><i class="fas fa-magnifying-glass me-1"></i>Tra cứu đơn hàng</a>
    @endauth
    <a href="{{ route('frontend.sanpham') }}" class="btn btn-outline-dark">Tiếp tục mua sắm</a>
</div>
@endif
@endsection
