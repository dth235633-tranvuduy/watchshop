@extends('layouts.frontend')

@section('title', 'Đặt Hàng Thành Công - Watch Shop')

@section('content')
<div class="text-center py-5">
    <i class="fas fa-check-circle fa-4x mb-3" style="color:var(--ws-gold);"></i>
    <h2 class="mb-2">Đặt hàng thành công</h2>
    <p class="text-muted mb-4">Cảm ơn bạn đã mua hàng. Đơn hàng đang được xử lý và sẽ sớm được giao đến bạn.</p>

    @if($order && $order->phuongthucthanhtoan === 'bank')
        @php
            $bank = config('payment.bank');
            $amount = (int) round((float) $order->tongtien);
            $transferInfo = 'Thanh toan don hang #' . $order->id;
            $bankQrUrl = $bank['account_no']
                ? 'https://img.vietqr.io/image/' . urlencode($bank['bank_id']) . '-' . urlencode($bank['account_no']) . '-' . urlencode($bank['template']) . '.png?'
                    . 'amount=' . $amount
                    . '&addInfo=' . urlencode($transferInfo)
                    . '&accountName=' . urlencode($bank['account_name'])
                : null;
        @endphp
        <div class="vip-card mx-auto p-4 mb-4 text-start" style="max-width:720px;">
            <h5 class="text-center mb-3">Quét mã VietQR để thanh toán đơn hàng #{{ $order->id }}</h5>
            <div class="row align-items-center g-3">
                <div class="col-sm-5 text-center">
                    @if($bankQrUrl)
                        <img src="{{ $bankQrUrl }}" alt="Mã QR thanh toán đơn hàng #{{ $order->id }}"
                             class="img-fluid rounded border bg-white"
                             style="max-width:240px;">
                    @else
                        <div class="alert alert-warning mb-0">Chưa cấu hình tài khoản ngân hàng.</div>
                    @endif
                </div>
                <div class="col-sm-7">
                    @if($bank['account_no'])
                        <p class="mb-1"><strong>Ngân hàng:</strong> {{ $bank['bank_id'] }}</p>
                        <p class="mb-1"><strong>Số tài khoản:</strong> {{ $bank['account_no'] }}</p>
                        @if($bank['account_name'])
                            <p class="mb-1"><strong>Chủ tài khoản:</strong> {{ $bank['account_name'] }}</p>
                        @endif
                    @endif
                    <p class="mb-1"><strong>Số tiền:</strong>
                        <span class="text-gold fs-5">{{ number_format($amount, 0, ',', '.') }} đ</span>
                    </p>
                    <p class="mb-0"><strong>Nội dung:</strong> {{ $transferInfo }}</p>
                </div>
            </div>
            <p class="small text-muted border-top mt-3 pt-3 mb-0">
                Sau khi chuyển khoản xong, hãy vào <strong>Đơn hàng của tôi</strong>, mở chi tiết đơn và bấm <strong>"Tôi đã chuyển khoản"</strong> — shop đối soát nhận được tiền sẽ xác nhận thanh toán cho bạn.
                @guest Nếu bạn đặt hàng không cần tài khoản, hãy giữ lại mã đơn bên dưới và gọi hotline <strong>0909 123 456</strong> để shop xác nhận nhanh hơn. @endguest
            </p>
        </div>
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
@endsection