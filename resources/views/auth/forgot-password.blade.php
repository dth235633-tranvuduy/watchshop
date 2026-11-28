@extends('layouts.auth')

@section('title', 'Quên mật khẩu - Watch Shop')

@section('cover-eyebrow', 'Khôi phục mật khẩu')
@section('cover-title', 'Lấy lại mật khẩu qua email')
@section('cover-text', 'Nhập email đã đăng ký, Watch Shop sẽ gởi cho bạn một liên kết đặt lại mật khẩu an toàn, hết hạn sau 60 phút.')

@section('form')
<div class="text-center text-lg-start mb-4">
    <h2 class="font-display fw-bold mb-1">Quên mật khẩu</h2>
    <p class="text-muted mb-0">Nhập email của bạn để nhận liên kết khôi phục mật khẩu</p>
</div>

@if(session('status'))
    <div class="alert alert-success small py-2">{{ session('status') }}</div>
@endif

<form method="POST" action="{{ route('password.email') }}" novalidate>
    @csrf

    <div class="mb-3">
        <label for="email" class="form-label small fw-semibold">Địa chỉ email</label>
        <input id="email" name="email" type="email" value="{{ old('email') }}"
               class="form-control form-control-lg auth-control @error('email') is-invalid @enderror"
               placeholder="ban@example.com" required autofocus autocomplete="email">
        @error('email')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <button type="submit" class="btn btn-auth btn-lg rounded-pill shadow-sm w-100 mb-4">Gởi liên kết khôi phục</button>

    <p class="text-center small text-muted mb-0">
        Nhớ lại mật khẩu rồi?
        <a href="{{ route('login') }}" class="fw-semibold text-decoration-none" style="color:var(--ws-gold);">Quay lại đăng nhập</a>
    </p>
</form>
@endsection
