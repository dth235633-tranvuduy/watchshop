@extends('layouts.app')

@section('title', $tieuDe . ' - Watch Shop Admin')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <p class="text-muted small text-uppercase fw-bold mb-1">Nhập dữ liệu từ Excel</p>
        <h1 class="mb-0">{{ $tieuDe }}</h1>
    </div>
    <a href="{{ $routeQuayLai }}" class="btn btn-outline-secondary"><i class="fas fa-arrow-left me-1"></i>Quay lại danh sách</a>
</div>

<div class="alert alert-info">
    <i class="fas fa-circle-info me-1"></i>
    Đây là toàn bộ dữ liệu đọc được từ file của bạn — <strong>chưa có dòng nào được lưu</strong>.
    Bạn có thể <strong>sửa trực tiếp</strong> vào từng ô, <strong>xóa dòng</strong> không muốn nhập bằng nút thùng rác,
    rồi mới bấm <strong>Xác nhận nhập</strong> ở cuối trang. Các dòng bị đánh dấu đỏ đang có vấn đề
    (thiếu dữ liệu hoặc trùng) — hãy sửa lại, nếu không chúng sẽ bị bỏ qua khi nhập.
    Trạng thái chỉ là gợi ý lúc đọc file, hệ thống sẽ kiểm tra lại lần nữa khi bạn xác nhận.
</div>

<form method="POST" action="{{ $routeXacNhan }}">
    @csrf
    <div class="vip-card overflow-hidden">
        <div class="table-responsive">
            <table class="table table-vip align-middle mb-0">
                <thead>
                    <tr>
                        <th class="text-center" style="width:50px;">#</th>
                        <th class="text-center" style="width:70px;">Dòng file</th>
                        @foreach($cot as $c)
                            <th @if(!empty($c['width'])) style="min-width:{{ $c['width'] }}" @endif>{{ $c['label'] }}</th>
                        @endforeach
                        <th style="min-width:170px;">Trạng thái</th>
                        <th class="text-center" style="width:60px;">Xóa</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($rows as $i => $row)
                        <tr>
                            <td class="text-center">{{ $i + 1 }}</td>
                            <td class="text-center text-muted">{{ $row['_dong'] ?? '' }}</td>
                            @foreach($cot as $c)
                                <td>
                                    @if(($c['type'] ?? 'text') === 'number')
                                        <input type="number" step="any" min="0" class="form-control form-control-sm"
                                               name="rows[{{ $i }}][{{ $c['key'] }}]" value="{{ $row[$c['key']] ?? '' }}">
                                    @else
                                        <input type="text" class="form-control form-control-sm"
                                               name="rows[{{ $i }}][{{ $c['key'] }}]" value="{{ $row[$c['key']] ?? '' }}">
                                    @endif
                                </td>
                            @endforeach
                            <td>
                                @if(!empty($row['_loi']))
                                    <span class="badge rounded-pill bg-danger"><i class="fas fa-triangle-exclamation me-1"></i>{{ $row['_loi'] }}</span>
                                @else
                                    <span class="badge rounded-pill bg-success"><i class="fas fa-check me-1"></i>Hợp lệ</span>
                                @endif
                            </td>
                            <td class="text-center">
                                <button type="button" class="btn btn-sm btn-soft-danger" title="Xóa dòng này khỏi danh sách nhập"
                                        onclick="this.closest('tr').remove()">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <div class="d-flex flex-wrap justify-content-between gap-2 mt-4">
        <a href="{{ $routeHuy }}" class="btn btn-outline-secondary" onclick="return confirm('Hủy toàn bộ lần nhập này? Dữ liệu trong file sẽ không được lưu.');">
            <i class="fas fa-times me-1"></i>Hủy nhập
        </a>
        <button type="submit" class="btn btn-gold px-4">
            <i class="fas fa-file-import me-1"></i>Xác nhận nhập ({{ count($rows) }} dòng)
        </button>
    </div>
</form>
@endsection
