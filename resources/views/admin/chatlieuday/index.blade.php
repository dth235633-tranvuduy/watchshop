@extends('layouts.app')

@section('title', 'Chất liệu dây - Watch Shop Admin')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h2><i class="fas fa-link me-2" style="color:var(--ws-gold);"></i>Chất liệu dây</h2>
    <div class="d-flex gap-2">
        <button type="button" class="btn btn-outline-gold px-4 py-2" data-bs-toggle="modal" data-bs-target="#importChatLieuModal">
            <i class="fas fa-file-import me-1"></i>Nhập file Excel
        </button>
        <a href="{{ route('admin.chatlieuday.xuat') }}" class="btn btn-outline-gold px-4 py-2">
            <i class="fas fa-file-export me-1"></i>Xuất Excel
        </a>
    </div>
</div>

<div class="modal fade" id="importChatLieuModal" tabindex="-1" aria-labelledby="importChatLieuModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="{{ route('admin.chatlieuday.nhap') }}" enctype="multipart/form-data">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title" id="importChatLieuModalLabel">Nhập chất liệu dây từ Excel</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <label for="chatLieuExcelFile" class="form-label fw-semibold">Chọn file XLSX hoặc XLS</label>
                    <input id="chatLieuExcelFile" name="file" type="file" accept=".xlsx,.xls" class="form-control" required>
                    <div class="form-text">Cột bắt buộc: <strong>Tên chất liệu dây</strong>. Có thể dùng tên cột <strong>tenchatlieu</strong>, <strong>Tên chất liệu dây</strong> hoặc <strong>Material</strong>. Sau khi tải lên, bạn sẽ được xem trước và chỉnh sửa dữ liệu trước khi nhập.</div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Hủy</button>
                    <button type="submit" class="btn btn-gold"><i class="fas fa-eye me-1"></i>Tải lên &amp; Xem trước</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="card shadow-sm mb-4">
    <div class="card-body">
        <form method="POST" action="{{ route('admin.chatlieuday.store') }}" class="row g-2 align-items-end">
            @csrf
            <div class="col-md-9">
                <label for="tenchatlieu" class="form-label fw-semibold">Tên chất liệu dây</label>
                <input id="tenchatlieu" name="tenchatlieu" type="text" maxlength="255" class="form-control"
                       value="{{ old('tenchatlieu') }}" placeholder="Ví dụ: Dây da, Dây cao su, Thép không gỉ..." required>
                @error('tenchatlieu')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-3">
                <button type="submit" class="btn btn-gold w-100"><i class="fas fa-plus me-1"></i>Thêm mới</button>
            </div>
        </form>
    </div>
</div>

<div class="card shadow-sm overflow-hidden">
    <table class="table table-hover align-middle mb-0">
        <thead class="table-light">
            <tr>
                <th class="text-center" style="width:70px;">#</th>
                <th>Chất liệu dây</th>
                <th>Tên không dấu</th>
                <th class="text-center" style="width:150px;">Thao tác</th>
            </tr>
        </thead>
        <tbody>
            @forelse($items as $item)
                <tr>
                    <td class="text-center">{{ $loop->iteration }}</td>
                    <td>
                        <form method="POST" action="{{ route('admin.chatlieuday.update', $item) }}" class="d-flex gap-2">
                            @csrf
                            @method('PUT')
                            <input name="tenchatlieu" type="text" maxlength="255" class="form-control form-control-sm"
                                   value="{{ $item->tenchatlieu }}" required>
                            <button type="submit" class="btn btn-sm btn-primary text-nowrap">Cập nhật</button>
                        </form>
                    </td>
                    <td class="text-muted">{{ $item->tenchatlieu_slug }}</td>
                    <td class="text-center">
                        <form method="POST" action="{{ route('admin.chatlieuday.destroy', $item) }}"
                              onsubmit="return confirm('Xóa chất liệu dây này?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-sm btn-danger"><i class="fas fa-trash me-1"></i>Xóa</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="4" class="text-center text-muted py-4">Chưa có chất liệu dây</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
