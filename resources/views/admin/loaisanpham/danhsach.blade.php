@extends('layouts.app')

@section('title', 'Loại máy - Watch Shop Admin')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <h2 class="mb-0" style="font-family:'Playfair Display',serif; font-weight:800;">
        <i class="fas fa-gears me-2" style="color:var(--ws-gold);"></i>Danh sách Loại máy
    </h2>
    <div class="d-flex gap-2">
        @if(auth()->user()->role === 'admin')
<button type="button" class="btn btn-outline-gold px-4 py-2" data-bs-toggle="modal" data-bs-target="#importLoaiModal">
            <i class="fas fa-file-import me-1"></i>Nhập file Excel
        </button>
@else
<button type="button" class="btn btn-outline-gold px-4 py-2" disabled>
            <i class="fas fa-file-import me-1"></i>Nhập file Excel
        </button>
@endif
        <a href="{{ route('admin.loaisanpham.xuat') }}" class="btn btn-outline-gold px-4 py-2">
            <i class="fas fa-file-export me-1"></i>Xuất Excel
        </a>
        @if(auth()->user()->role === 'admin')<a href="{{ route('admin.loaisanpham.them') }}" class="btn btn-gold px-4 py-2">
            <i class="fas fa-plus me-1"></i>Thêm mới
        </a>@else<button type="button" class="btn btn-gold px-4 py-2" disabled>
            <i class="fas fa-plus me-1"></i>Thêm mới
        </button>@endif
    </div>
</div>

@if(auth()->user()->role === 'admin')
<div class="modal fade" id="importLoaiModal" tabindex="-1" aria-labelledby="importLoaiModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="{{ route('admin.loaisanpham.nhap') }}" enctype="multipart/form-data">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title" id="importLoaiModalLabel">Nhập loại máy từ Excel</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <label for="loaiExcelFile" class="form-label fw-semibold">Chọn file XLSX hoặc XLS</label>
                    <input id="loaiExcelFile" name="file" type="file" accept=".xlsx,.xls" class="form-control" required>
                    <div class="form-text">Cột bắt buộc: <strong>Tên loại máy</strong>. Có thể dùng tên cột <strong>tenloai</strong>, <strong>Tên loại máy</strong> hoặc <strong>Machine type</strong>.</div>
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

<div class="card vip-card overflow-hidden">
    <div class="table-responsive">
        <table class="table table-hover table-vip align-middle mb-0">
            <thead>
                <tr>
                    <th class="text-center ps-4" style="width: 60px;">#</th>
                    <th>Tên loại máy</th>
                    <th>Tên loại máy không dấu</th>
                    <th class="text-center" style="width: 110px;">Sửa</th>
                    <th class="text-center pe-4" style="width: 110px;">Xóa</th>
                </tr>
            </thead>
            <tbody>
                @forelse($loaisanpham as $loai)
                    <tr>
                        <td class="text-center ps-4">{{ $loop->iteration }}</td>
                        <td class="fw-semibold">{{ $loai->tenloai }}</td>
                        <td class="text-muted small">{{ $loai->tenloai_slug ?? '' }}</td>
                        <td class="text-center">
                            @if(auth()->user()->role === 'admin')<a href="{{ route('admin.loaisanpham.sua', ['id' => $loai->id]) }}" class="btn btn-sm btn-outline-gold px-3">
                                <i class="fas fa-pen"></i>
                            </a>@else<button type="button" class="btn btn-sm btn-outline-gold px-3" disabled>
                                <i class="fas fa-pen"></i>
                            </button>@endif
                        </td>
                        <td class="text-center pe-4">
                            @if(auth()->user()->role === 'admin')<button type="button" class="btn btn-sm btn-soft-danger px-3" data-xoa-loai="loaisanpham" data-xoa-id="{{ $loai->id }}" data-xoa-ten="loại sản phẩm {{ $loai->tenloai }}">
                                <i class="fas fa-trash"></i>
                            </button>@else<button type="button" class="btn btn-sm btn-soft-danger px-3" disabled>id }}" data-xoa-ten="loại sản phẩm {{ $loai->tenloai }}">
                                <i class="fas fa-trash"></i>
                            </button>@endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="text-center text-muted py-4">Không có dữ liệu</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection