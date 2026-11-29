@extends('layouts.app')

@section('title', 'Sửa Phong cách - Watch Shop Admin')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2><i class="fas fa-edit me-2" style="color:var(--ws-gold);"></i>Sửa Phong Cách</h2>
        <a href="{{ route('admin.phongcach.index') }}" class="btn btn-outline-secondary">
            <i class="fas fa-arrow-left me-1"></i>Quay lại
        </a>
    </div>

    <div class="card vip-card">
        <div class="card-body p-4">
            <form method="POST" action="{{ route('admin.phongcach.update', $phongcach) }}">
                @csrf
                @method('PUT')
                <div class="mb-3">
                    <label for="tenphongcach" class="form-label fw-semibold">Tên phong cách <span class="text-danger">*</span></label>
                    <input type="text" name="tenphongcach" id="tenphongcach" maxlength="255"
                           class="form-control @error('tenphongcach') is-invalid @enderror"
                           value="{{ old('tenphongcach', $phongcach->tenphongcach) }}"
                           placeholder="Ví dụ: Sang trọng, Thể thao, Quân đội..." required>
                    @error('tenphongcach')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                <div class="d-flex justify-content-end gap-2">
                    <a href="{{ route('admin.phongcach.index') }}" class="btn btn-outline-secondary">Hủy bỏ</a>
                    <button type="submit" class="btn btn-gold">
                        <i class="fas fa-save me-1"></i>Cập nhật
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection
