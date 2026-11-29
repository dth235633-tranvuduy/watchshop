@extends('layouts.app')

@section('title', 'Sửa Chất liệu dây - Watch Shop Admin')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2><i class="fas fa-edit me-2" style="color:var(--ws-gold);"></i>Sửa Chất Liệu Dây</h2>
        <a href="{{ route('admin.chatlieuday.index') }}" class="btn btn-outline-secondary">
            <i class="fas fa-arrow-left me-1"></i>Quay lại
        </a>
    </div>

    <div class="card vip-card">
        <div class="card-body p-4">
            <form method="POST" action="{{ route('admin.chatlieuday.update', $chatlieuday) }}">
                @csrf
                @method('PUT')
                <div class="mb-3">
                    <label for="tenchatlieu" class="form-label fw-semibold">Tên chất liệu dây <span class="text-danger">*</span></label>
                    <input type="text" name="tenchatlieu" id="tenchatlieu" maxlength="255"
                           class="form-control @error('tenchatlieu') is-invalid @enderror"
                           value="{{ old('tenchatlieu', $chatlieuday->tenchatlieu) }}"
                           placeholder="Ví dụ: Dây da, Dây cao su, Thép không gỉ..." required>
                    @error('tenchatlieu')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                <div class="d-flex justify-content-end gap-2">
                    <a href="{{ route('admin.chatlieuday.index') }}" class="btn btn-outline-secondary">Hủy bỏ</a>
                    <button type="submit" class="btn btn-gold">
                        <i class="fas fa-save me-1"></i>Cập nhật
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection
