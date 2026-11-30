@extends('layouts.app')

@section('title', 'Sửa Nhà cung cấp - Watch Shop Admin')

@section('content')
    <div class="container mt-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2><i class="fas fa-edit me-2"></i>Sửa Nhà Cung Cấp</h2>
            <a href="{{ route('admin.nhacungcap.danhsach') }}" class="btn btn-secondary">
                <i class="fas fa-arrow-left me-1"></i>Quay lại
            </a>
        </div>

        <div class="card shadow">
            <div class="card-body">
                <form method="POST" action="{{ route('admin.nhacungcap.postsua', ['id' => $nhacungcap->id]) }}">
                    @csrf
                    <div class="mb-3">
                        <label for="tennhacungcap" class="form-label">Tên nhà cung cấp <span class="text-danger">*</span></label>
                        <input type="text" name="tennhacungcap" id="tennhacungcap" class="form-control @error('tennhacungcap') is-invalid @enderror" value="{{ old('tennhacungcap') ?? $nhacungcap->tennhacungcap }}" required>
                        @error('tennhacungcap') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="mb-3">
                        <label for="sodienthoai" class="form-label">Số điện thoại</label>
                        <input type="text" name="sodienthoai" id="sodienthoai" class="form-control @error('sodienthoai') is-invalid @enderror" value="{{ old('sodienthoai') ?? $nhacungcap->sodienthoai }}" placeholder="0900 000 000">
                        @error('sodienthoai') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="mb-3">
                        <label for="email" class="form-label">Email</label>
                        <input type="email" name="email" id="email" class="form-control @error('email') is-invalid @enderror" value="{{ old('email') ?? $nhacungcap->email }}" placeholder="lienhe@congty.vn">
                        @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="mb-3">
                        <label for="diachi" class="form-label">Địa chỉ</label>
                        <input type="text" name="diachi" id="diachi" class="form-control @error('diachi') is-invalid @enderror" value="{{ old('diachi') ?? $nhacungcap->diachi }}" placeholder="Số nhà, đường, quận/huyện, tỉnh/thành">
                        @error('diachi') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                        <a href="{{ route('admin.nhacungcap.danhsach') }}" class="btn btn-secondary me-2">Hủy bỏ</a>
                        <button type="submit" class="btn btn-warning"><i class="fas fa-save me-1"></i>Cập nhật</button>
                        <button type="button" class="btn btn-danger ms-2" data-xoa-loai="nhacungcap" data-xoa-id="{{ $nhacungcap->id }}" data-xoa-ten="nhà cung cấp {{ $nhacungcap->tennhacungcap }}"><i class="fas fa-trash me-1"></i>Xóa</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
