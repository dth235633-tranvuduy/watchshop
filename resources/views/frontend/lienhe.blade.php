@extends('layouts.frontend')

@section('title', 'Liên Hệ - Watch Shop')

@section('content')
    @php
        $contactEmail = config('contact.email');
        $contactHotline = config('contact.hotline');
        $zaloSo = trim((string) config('contact.zalo'));
        $zaloDigits = preg_replace('/\D+/', '', $zaloSo);
        $zaloLink = $zaloDigits !== '' ? 'https://zalo.me/'.$zaloDigits : null;
        $facebookLink = trim((string) config('contact.facebook')) ?: null;
    @endphp
    <div class="container py-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2><i class="fas fa-envelope me-2"></i>Liên Hệ</h2>
            <a href="{{ route('frontend.home') }}" class="btn btn-outline-info btn-sm"><i class="fas fa-arrow-left me-1"></i>Về trang chủ</a>
        </div>

        <div class="row g-4">
            <!-- Thông tin liên hệ -->
            <div class="col-lg-4">
                <div class="card shadow-sm h-100">
                    <div class="card-body">
                        <h5 class="card-title"><i class="fas fa-info-circle me-2 text-info"></i>Thông tin liên hệ</h5>
                        <ul class="list-unstyled mb-0">
                            <li class="mb-3"><i class="fas fa-map-marker-alt me-2 text-info"></i> <strong>Địa chỉ:</strong> 123 Đường Đồng Hồ, Quận 1, TP. Hồ Chí Minh</li>
                            <li class="mb-3"><i class="fas fa-phone me-2 text-info"></i> <strong>Hotline:</strong> {{ $contactHotline }}</li>
                            <li class="mb-3"><i class="fas fa-envelope me-2 text-info"></i> <strong>Email:</strong> <a href="mailto:{{ $contactEmail }}">{{ $contactEmail }}</a></li>
                            <li><i class="fas fa-clock me-2 text-info"></i> <strong>Giờ làm việc:</strong> 8:00 - 21:00 (Thứ 2 - Chủ Nhật)</li>
                        </ul>
                    </div>
                </div>
            </div>

            <!-- Kênh liên hệ của chủ shop -->
            <div class="col-lg-8">
                <div class="card shadow-sm h-100">
                    <div class="card-body">
                        <h5 class="card-title mb-2">Liên hệ nhanh với chủ shop</h5>
                        <p class="text-muted mb-4">Chọn kênh tiện nhất cho bạn — shop phản hồi trong giờ làm việc 8:00 - 21:00 hằng ngày.</p>
                        <div class="row g-3">
                            <div class="col-md-4">
                                <div class="border rounded p-3 h-100 text-center">
                                    <div class="fs-2 mb-2" style="color:#0068ff;"><i class="fas fa-comments"></i></div>
                                    <h6 class="fw-bold">Chat Zalo</h6>
                                    @if($zaloLink)
                                        <p class="small text-muted mb-3">{{ $zaloSo }}</p>
                                        <a href="{{ $zaloLink }}" target="_blank" rel="noopener" class="btn btn-sm text-white" style="background:#0068ff;">Nhắn Zalo ngay</a>
                                    @else
                                        <p class="small text-muted mb-3">Đang cập nhật số Zalo</p>
                                        <button type="button" class="btn btn-sm btn-outline-secondary" disabled>Chưa khả dụng</button>
                                    @endif
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="border rounded p-3 h-100 text-center">
                                    <div class="fs-2 mb-2" style="color:#1877f2;"><i class="fab fa-facebook-f"></i></div>
                                    <h6 class="fw-bold">Facebook</h6>
                                    @if($facebookLink)
                                        <p class="small text-muted mb-3">Trang Facebook của shop</p>
                                        <a href="{{ $facebookLink }}" target="_blank" rel="noopener" class="btn btn-sm text-white" style="background:#1877f2;">Mở Facebook</a>
                                    @else
                                        <p class="small text-muted mb-3">Đang cập nhật trang Facebook</p>
                                        <button type="button" class="btn btn-sm btn-outline-secondary" disabled>Chưa khả dụng</button>
                                    @endif
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="border rounded p-3 h-100 text-center">
                                    <div class="fs-2 mb-2" style="color:#d93025;"><i class="fas fa-envelope"></i></div>
                                    <h6 class="fw-bold">Gmail</h6>
                                    <p class="small text-muted mb-3" style="word-break:break-all;">{{ $contactEmail }}</p>
                                    <a href="mailto:{{ $contactEmail }}" class="btn btn-sm text-white" style="background:#d93025;">Gửi email</a>
                                </div>
                            </div>
                        </div>
                        <p class="small text-muted mt-4 mb-0">Ngoài giờ làm việc, bạn cứ để lại tin nhắn Zalo hoặc email — shop sẽ trả lời ngay khi mở cửa. Cần kiểm tra đơn đã đặt, dùng trang <a href="{{ route('frontend.tracuu.donhang') }}">Tra cứu đơn hàng</a>.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
