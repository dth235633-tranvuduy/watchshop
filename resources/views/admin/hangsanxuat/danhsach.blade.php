@extends('layouts.app')

@section('content')
    <div class="container mt-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
            <h2 class="mb-0" style="font-family:'Playfair Display',serif; font-weight:800;"><i class="fas fa-copyright me-2" style="color:var(--ws-gold);"></i>Danh sách Thương hiệu</h2>
            <div class="d-flex align-items-center gap-2">
                @if(auth()->user()->role === 'admin')
<button type="button" class="btn btn-outline-gold px-4 py-2" data-bs-toggle="modal" data-bs-target="#importModal">
                    <i class="fas fa-file-import me-1"></i>Nhập file Excel
                </button>
@else
<button type="button" class="btn btn-outline-gold px-4 py-2" disabled>
                    <i class="fas fa-file-import me-1"></i>Nhập file Excel
                </button>
@endif
                <a href="{{ route('admin.hangsanxuat.xuat') }}" class="btn btn-outline-gold px-4 py-2">
                    <i class="fas fa-file-export me-1"></i>Xuất Excel
                </a>
                @if(auth()->user()->role === 'admin')<a href="{{ route('admin.hangsanxuat.them') }}" class="btn btn-gold px-4 py-2">
                    <i class="fas fa-plus me-1"></i>Thêm mới
                </a>@else<button type="button" class="btn btn-gold px-4 py-2" disabled>
                    <i class="fas fa-plus me-1"></i>Thêm mới
                </button>@endif
            </div>
        </div>

        @if(auth()->user()->role === 'admin')
<div class="modal fade" id="importModal" tabindex="-1" aria-labelledby="importModalLabel" aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content">
                    <form method="POST" action="{{ route('admin.hangsanxuat.nhap') }}" enctype="multipart/form-data">
                        @csrf
                        <div class="modal-header">
                            <h5 class="modal-title" id="importModalLabel">Nhập thương hiệu từ Excel</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body">
                            <label for="hangExcelFile" class="form-label fw-semibold">Chọn file XLSX hoặc XLS</label>
                            <input id="hangExcelFile" name="file" type="file" accept=".xlsx,.xls" class="form-control" required>
                            <div class="form-text">Cột bắt buộc: <strong>Tên hãng</strong>. Có thể dùng <strong>tenhang</strong>, <strong>Hang san xuat</strong> hoặc <strong>Brand</strong>.</div>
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

        <table class="table table-bordered table-hover bg-white shadow">
            <thead class="bg-info text-dark">
                <tr>
                    <th class="text-center" style="width: 50px;">#</th>
                    <th class="text-center" style="width: 120px;">Hình ảnh</th>
                    <th>Tên hãng</th>
                    <th>Tên hãng không dấu</th>
                    <th class="text-center" style="width: 120px;">Sửa</th>
                    <th class="text-center" style="width: 120px;">Xóa</th>
                </tr>
            </thead>
            <tbody>
                @if($hangsanxuat->count() > 0)
                    @php $stt = 1; @endphp
                    @foreach($hangsanxuat as $value)
                    <tr>
                        <td class="text-center">{{ $stt++ }}</td>
                        <td class="text-center">
                            @if(!empty($value->hinhanh))
                                @php
                                    $brandImage = str_starts_with($value->hinhanh, 'http')
                                        ? $value->hinhanh
                                        : route('frontend.hinhanh', ['path' => $value->hinhanh]);
                                @endphp
                                <img src="{{ $brandImage }}" alt="{{ $value->tenhang }}"
                                     class="img-thumbnail" style="width: 60px; height: 60px; object-fit: cover;">
                            @else
                                <span class="text-muted small">Không có ảnh</span>
                            @endif
                        </td>
                        <td>{{ $value->tenhang }}</td>
                        <td>{{ $value->tenhang_slug ?? '' }}</td>
                        <td class="text-center">
                            @if(auth()->user()->role === 'admin')<a href="{{ route('admin.hangsanxuat.sua', ['id' => $value->id]) }}" class="btn btn-sm btn-outline-gold px-3">
                                <i class="fas fa-pen"></i>
                            </a>@else<button type="button" class="btn btn-sm btn-outline-gold px-3" disabled>
                                <i class="fas fa-pen"></i>
                            </button>@endif
                        </td>
                        <td class="text-center">
                            @if(auth()->user()->role === 'admin')<button type="button" class="btn btn-sm btn-soft-danger px-3" data-xoa-loai="hangsanxuat" data-xoa-id="{{ $value->id }}" data-xoa-ten="hãng sản xuất {{ $value->tenhang }}">
                                <i class="fas fa-trash"></i>
                            </button>@else<button type="button" class="btn btn-sm btn-soft-danger px-3" disabled>
                                <i class="fas fa-trash"></i>
                            </button>@endif
                        </td>
                    </tr>
                    @endforeach
                @else
                    <tr>
                        <td colspan="6" class="text-center text-muted py-4">Không có dữ liệu</td>
                    </tr>
                @endif
            </tbody>
        </table>
    </div>
    </div>
@endsection