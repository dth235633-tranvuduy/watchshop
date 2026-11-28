@extends('layouts.auth')

@section('title', 'Đặt lại mật khẩu - Watch Shop')

@section('cover-eyebrow', 'Khôi phục mật khẩu')
@section('cover-title', 'Tạo mật khẩu mới')
@section('cover-text', 'Chọn một mật khẩu mạnh mà bạn chưa dùng ở nơi khác để bảo vệ tài khoản và đơn hàng của mình.')

@section('form')
<div class="text-center text-lg-start mb-4">
    <h2 class="font-display fw-bold mb-1">Đặt lại mật khẩu</h2>
    <p class="text-muted mb-0">Nhập mật khẩu mới cho tài khoản của bạn</p>
</div>

<form method="POST" action="{{ route('password.update') }}" novalidate>
    @csrf
    <input type="hidden" name="token" value="{{ $token }}">

    <div class="mb-3">
        <label for="email" class="form-label small fw-semibold">Địa chỉ email</label>
        <input id="email" name="email" type="email" value="{{ old('email', $email) }}"
               class="form-control form-control-lg auth-control @error('email') is-invalid @enderror"
               placeholder="ban@example.com" required autocomplete="email">
        @error('email')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="mb-3">
        <label for="password" class="form-label small fw-semibold">Mật khẩu mới</label>
        <div class="password-field">
            <input id="password" name="password" type="password"
                   class="form-control form-control-lg auth-control @error('password') is-invalid @enderror"
                   placeholder="Ít nhất 8 ký tự" required autocomplete="new-password">
            <button type="button" class="password-toggle" data-target="password" aria-label="Hiện/ẩn mật khẩu">
                <i class="fas fa-eye"></i>
            </button>
            @error('password')
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>
    </div>

    <div class="mb-4">
        <label for="password_confirmation" class="form-label small fw-semibold">Xác nhận mật khẩu mới</label>
        <div class="password-field">
            <input id="password_confirmation" name="password_confirmation" type="password"
                   class="form-control form-control-lg auth-control"
                   placeholder="Nhập lại mật khẩu mới" required autocomplete="new-password">
            <button type="button" class="password-toggle" data-target="password_confirmation" aria-label="Hiện/ẩn mật khẩu">
                <i class="fas fa-eye"></i>
            </button>
        </div>
    </div>

    <button type="submit" class="btn btn-auth btn-lg rounded-pill shadow-sm w-100 mb-4">Đặt lại mật khẩu</button>

    <p class="text-center small text-muted mb-0">
        <a href="{{ route('login') }}" class="fw-semibold text-decoration-none" style="color:var(--ws-gold);">Quay lại đăng nhập</a>
    </p>
</form>
@endsection
