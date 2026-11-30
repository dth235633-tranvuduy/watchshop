@extends('layouts.app')

@section('title', 'Phong cách - Watch Shop Admin')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <h2 class="mb-0" style="font-family:'Playfair Display',serif; font-weight:800;"><i class="fas fa-palette me-2" style="color:var(--ws-gold);"></i>Phong cách</h2>
    <div class="d-flex gap-2">
        @if(auth()->user()->role === 'admin')
<button type="button" class="btn btn-outline-gold px-4 py-2" data-bs-toggle="modal" data-bs-target="#importPhongCachModal">
            <i class="fas fa-file-import me-1"></i>Nhập file Excel
        </button>
@else
<button type="button" class="btn btn-outline-gold px-4 py-2" disabled>
            <i class="fas fa-file-import me-1"></i>Nhập file Excel
        </button>
@endif
        <a href="{{ route('admin.phongcach.xuat') }}" class="btn btn-outline-gold px-4 py-2">
            <i class="fas fa-file-export me-1"></i>Xuất Excel
        </a>
    </div>
</div>

@if(auth()->user()->role === 'admin')
<div class="modal fade" id="importPhongCachModal" tabindex="-1" aria-labelledby="importPhongCachModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="{{ route('admin.phongcach.nhap') }}" enctype="multipart/form-data">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title" id="importPhongCachModalLabel">Nhập phong cách từ Excel</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <label for="phongCachExcelFile" class="form-label fw-semibold">Chọn file XLSX hoặc XLS</label>
                    <input id="phongCachExcelFile" name="file" type="file" accept=".xlsx,.xls" class="form-control" required>
                    <div class="form-text">Cột bắt buộc: <strong>Tên phong cách</strong>. Có thể dùng tên cột <strong>tenphongcach</strong>, <strong>Tên phong cách</strong> hoặc <strong>Style</strong>. Sau khi tải lên, bạn sẽ được xem trước và chỉnh sửa dữ liệu trước khi nhập.</div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Hủy</button>
                    <button type="submit" class="btn btn-gold"><i class="fas fa-eye me-1"></i>Tải lên &amp; Xem trước</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif

<div class="card vip-card mb-4">
    <div class="card-body p-4">
<form method="POST" action="{{ route('admin.phongcach.store') }}" class="row g-2 align-items-end">
            @csrf
            <div class="col-md-9">
                <label for="tenphongcach" class="form-label fw-semibold">Tên phong cách</label>
                <input id="tenphongcach" name="tenphongcach" type="text" maxlength="255" class="form-control"
                       value="{{ old('tenphongcach') }}" placeholder="Ví dụ: Sang trọng, Thể thao, Quân đội..." {{ auth()->user()->role !== 'admin' ? 'disabled' : '' }} required>
                @error('tenphongcach')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-3">
                <button type="submit" class="btn btn-gold w-100" {{ auth()->user()->role !== 'admin' ? 'disabled' : '' }}><i class="fas fa-plus me-1"></i>Thêm mới</button>
            </div>
        </form>
    </div>
</div>

<div class="card vip-card overflow-hidden">
    <div class="table-responsive">
        <table class="table table-hover table-vip align-middle mb-0">
            <thead>
                <tr>
                    <th class="text-center ps-4" style="width: 60px;">#</th>
                    <th>Phong cách</th>
                    <th>Tên không dấu</th>
                    <th class="text-center" style="width: 110px;">Sửa</th>
                    <th class="text-center pe-4" style="width: 110px;">Xóa</th>
                </tr>
            </thead>
            <tbody>
                @forelse($items as $item)
                    <tr>
                        <td class="text-center ps-4">{{ $loop->iteration }}</td>
                        <td class="fw-semibold">{{ $item->tenphongcach }}</td>
                        <td class="text-muted small">{{ $item->tenphongcach_slug }}</td>
                        <td class="text-center">
                            @if(auth()->user()->role === 'admin')<a href="{{ route('admin.phongcach.sua', $item) }}" class="btn btn-sm btn-outline-gold px-3">
                                <i class="fas fa-pen"></i>
                            </a>@else<button type="button" class="btn btn-sm btn-outline-gold px-3" disabled>
                                <i class="fas fa-pen"></i>
                            </button>@endif
                        </td>
                        <td class="text-center pe-4">
                            @if(auth()->user()->role === 'admin')<button type="button" class="btn btn-sm btn-soft-danger px-3" data-xoa-loai="phongcach" data-xoa-id="{{ $item->id }}" data-xoa-ten="phong cách {{ $item->tenphongcach }}"><i class="fas fa-trash"></i></button>@else<button type="button" class="btn btn-sm btn-soft-danger px-3" disabled>id }}" data-xoa-ten="phong cách {{ $item->tenphongcach }}"><i class="fas fa-trash"></i></button>@endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="text-center text-muted py-4">Chưa có phong cách</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
