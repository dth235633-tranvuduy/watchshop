<x-mail::message>
Xin chào bạn!

Sản phẩm bạn đã đăng ký nhận thông báo tại {{ config('app.name', 'Laravel') }} vừa được nhập về:

## {{ $sanpham->tensanpham }}

Giá bán: **{{ number_format($sanpham->dongia) }}đ**

Số lượng hiện có: **{{ $sanpham->soluong }}**

<x-mail::button :url="$urlSanPham">
Xem sản phẩm và đặt mua
</x-mail::button>

Số lượng nhập về thường có hạn, bạn nhanh tay đặt mua để không bỏ lỡ nhé. Nếu bạn đã mua được sản phẩm này rồi, vui lòng bỏ qua email.

Trân trọng,<br>
{{ config('app.name') }}
</x-mail::message>
