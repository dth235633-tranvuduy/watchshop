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

Shop sẽ gọi điện xác nhận trước khi giao hàng. Bạn có thể theo dõi trạng thái đơn trong mục "Đơn hàng của tôi" trên website.

Trân trọng,<br>
{{ config('app.name') }}
</x-mail::message>
