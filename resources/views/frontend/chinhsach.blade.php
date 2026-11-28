@extends('layouts.frontend')

@section('title', 'Chính sách giao hàng, đổi trả & bảo hành - WatchShop')
@section('meta_description', 'Chính sách của WatchShop: miễn phí vận chuyển đơn từ 1.000.000 đ, đổi trả trong 7 ngày, hoàn tiền 2–5 ngày làm việc, bảo hành chính hãng 5 năm, đền 20 lần nếu bán hàng giả.')

@section('content')
<div class="container py-5" style="max-width: 900px;">
    <div class="text-center mb-5">
        <span class="section-kicker">WatchShop cam kết</span>
        <h1 class="fw-bold" style="font-family:'Playfair Display',serif;">Chính sách của WatchShop</h1>
        <p class="text-muted">Minh bạch từ lúc đặt hàng đến suốt vòng đời chiếc đồng hồ của bạn.</p>
    </div>

    <div class="vip-card p-4 p-md-5 mb-4" id="giao-hang">
        <h3 class="fw-bold mb-3"><i class="fas fa-truck-fast me-2" style="color:var(--ws-gold);"></i>Chính sách giao hàng</h3>
        <ul class="mb-0">
            <li class="mb-2"><strong>Miễn phí vận chuyển</strong> cho mọi đơn hàng từ <strong>1.000.000 đ</strong> trở lên trên toàn quốc.</li>
            <li class="mb-2">Đơn hàng được xác nhận qua điện thoại trước khi giao (trạng thái <em>Chờ xác nhận</em>), giúp tránh đơn ảo và giao nhầm.</li>
            <li class="mb-2">Thời gian giao dự kiến: 1–2 ngày tại TP. Hồ Chí Minh, 2–4 ngày với các tỉnh thành khác.</li>
            <li class="mb-2">Hỗ trợ <strong>thanh toán khi nhận hàng (COD)</strong> hoặc chuyển khoản trước qua VietQR.</li>
            <li>Khách vãng lai có thể theo dõi đơn tại trang <a href="{{ route('frontend.tracuu.donhang') }}">Tra cứu đơn hàng</a> bằng mã đơn + số điện thoại.</li>
        </ul>
    </div>

    <div class="vip-card p-4 p-md-5 mb-4" id="doi-tra">
        <h3 class="fw-bold mb-3"><i class="fas fa-rotate-left me-2" style="color:var(--ws-gold);"></i>Chính sách đổi / trả hàng</h3>
        <ul class="mb-0">
            <li class="mb-2">Đổi hoặc trả trong vòng <strong>7 ngày kể từ ngày nhận hàng</strong>, sản phẩm còn nguyên tem, chưa qua sử dụng, đầy đủ hộp và phụ kiện.</li>
            <li class="mb-2">Khách có tài khoản gửi yêu cầu ngay tại trang <em>Đơn hàng của tôi</em>; khách vãng lai vui lòng gọi hotline <strong>0909 123 456</strong> để nhân viên tạo yêu cầu hộ.</li>
            <li class="mb-2">Yêu cầu được duyệt sau khi shop nhận và kiểm tra sản phẩm; số lượng đổi/trả không vượt quá số lượng đã mua trong đơn.</li>
            <li class="mb-2">Trường hợp trả hàng: tiền được hoàn về <strong>tài khoản ngân hàng bạn đã cung cấp</strong> trong vòng <strong>2–5 ngày làm việc</strong> kể từ khi yêu cầu hoàn tất.</li>
            <li>Sản phẩm lỗi do nhà sản xuất được đổi mới hoặc bảo hành theo chính sách bảo hành bên dưới.</li>
        </ul>
    </div>

    <div class="vip-card p-4 p-md-5" id="bao-hanh">
        <h3 class="fw-bold mb-3"><i class="fas fa-shield-halved me-2" style="color:var(--ws-gold);"></i>Chính sách bảo hành</h3>
        <ul class="mb-0">
            <li class="mb-2">Mọi đồng hồ bán ra được <strong>bảo hành chính hãng 5 năm</strong> kể từ ngày giao hàng, áp dụng cho lỗi máy móc do nhà sản xuất.</li>
            <li class="mb-2">Không cần giữ thẻ bảo hành giấy: tra cứu thời hạn bất cứ lúc nào tại trang <a href="{{ route('frontend.tracuu.baohanh') }}">Tra cứu bảo hành</a> bằng số điện thoại mua hàng.</li>
            <li class="mb-2">WatchShop cam kết hàng chính hãng 100% — <strong>đền 20 lần giá trị sản phẩm</strong> nếu phát hiện hàng giả.</li>
            <li class="mb-2">Bảo hành không áp dụng cho hư hỏng do va đập, vào nước vượt mức chống nước công bố, hoặc tự ý mở máy tại nơi khác.</li>
            <li>Hết thời hạn bảo hành, shop vẫn hỗ trợ kiểm tra và sửa chữa với chi phí ưu đãi cho khách cũ.</li>
        </ul>
    </div>
</div>
@endsection
