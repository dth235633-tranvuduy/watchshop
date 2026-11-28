<x-mail::message>
Xin chào {{ $donhang->tennguoinhan }}!

Xin cảm ơn bạn đã đặt hàng tại {{ config('app.name', 'Laravel') }}. Đơn hàng **#{{ $donhang->id }}** của bạn đã được ghi nhận và đang chờ shop xác nhận.

## Thông tin giao hàng:

Người nhận: **{{ $donhang->tennguoinhan }}**

Điện thoại: **{{ $donhang->dienthoaigiaohang }}**

Địa chỉ giao hàng: **{{ $donhang->diachigiaohang }}**

## Thông tin đơn hàng đã đặt:

<x-mail::table>
| #    | Sản phẩm                       | SL    | Đơn giá   | Thành tiền |
|:-----|:-------------------------------|:-----:|----------:|------------:|
@foreach($donhang->DonHang_ChiTiet as $chitiet)
| {{ $loop->iteration }} | {{ $chitiet->tensanpham_snapshot }} | {{ $chitiet->soluongban }} | {{ number_format($chitiet->dongiaban) }}đ | {{ number_format($chitiet->soluongban * $chitiet->dongiaban) }}đ |
@endforeach
</x-mail::table>
@if($donhang->tiengiam > 0)

Giảm giá voucher: **-{{ number_format($donhang->tiengiam) }}đ**
@endif

Tổng thanh toán: **{{ number_format($donhang->tongtien) }}đ**
@if($donhang->phuongthucthanhtoan === 'bank')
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

## Thanh toán chuyển khoản:
@if($bankQrUrl)

Ngân hàng: **{{ $bank['bank_id'] }}** — Số tài khoản: **{{ $bank['account_no'] }}**@if($bank['account_name']) — Chủ tài khoản: **{{ $bank['account_name'] }}**@endif

Số tiền: **{{ number_format($bankAmount) }}đ** — Nội dung chuyển khoản: **{{ $bankTransferInfo }}**

![Mã QR VietQR thanh toán đơn hàng]({{ $bankQrUrl }})
@else

Shop sẽ liên hệ để hướng dẫn chuyển khoản cho đơn hàng này.
@endif

Sau khi chuyển khoản, đăng nhập website, mở chi tiết đơn và bấm **"Tôi đã chuyển khoản"** để shop xác nhận nhanh hơn.
@endif

Shop sẽ gọi điện xác nhận trước khi giao hàng. Bạn có thể theo dõi trạng thái đơn trong mục "Đơn hàng của tôi" trên website.

Trân trọng,<br>
{{ config('app.name') }}
</x-mail::message>
