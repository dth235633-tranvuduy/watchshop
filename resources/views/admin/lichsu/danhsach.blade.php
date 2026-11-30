@extends('layouts.app')

@section('title', 'Lịch sử hoạt động - Watch Shop Admin')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
    <div>
        <h2 class="mb-0" style="font-family:'Playfair Display',serif; font-weight:800;"><i class="fas fa-clock-rotate-left me-2" style="color:var(--ws-gold);"></i>Lịch sử hoạt động</h2>
        <p class="text-muted mb-0 mt-2">Theo dõi các thao tác đã được thực hiện trên website.</p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('admin.lichsu.xuat') }}" class="btn btn-outline-gold px-4 py-2"><i class="fas fa-file-export me-2"></i>Xuất Excel</a>
        <button class="btn btn-soft-danger px-4 py-2" type="button" data-xoa-loai="lichsuhet" data-xoa-id="" data-xoa-ten="toàn bộ lịch sử hoạt động"><i class="fas fa-trash me-2"></i>Xóa toàn bộ</button>
    </div>
</div>

<div class="vip-card mb-4">
    <div class="card-body">
        <form method="GET" class="row g-3 align-items-end">
            <div class="col-md-4">
                <label class="form-label small fw-semibold">Tìm kiếm</label>
                <input type="text" name="search" value="{{ request('search') }}" class="form-control" placeholder="Tên người dùng, nội dung hoặc IP">
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold">Loại hành động</label>
                <select name="action" class="form-select">
                    <option value="">Tất cả</option>
                    @foreach(['view' => 'Xem', 'create' => 'Thêm mới', 'update' => 'Cập nhật', 'delete' => 'Xóa', 'login' => 'Đăng nhập', 'register' => 'Đăng ký'] as $value => $label)
                        <option value="{{ $value }}" @selected(request('action') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2"><label class="form-label small fw-semibold">Từ ngày</label><input type="date" name="date_from" value="{{ request('date_from') }}" class="form-control"></div>
            <div class="col-md-2"><label class="form-label small fw-semibold">Đến ngày</label><input type="date" name="date_to" value="{{ request('date_to') }}" class="form-control"></div>
            <div class="col-md-2 d-flex gap-2"><button class="btn btn-gold flex-grow-1" type="submit"><i class="fas fa-filter me-1"></i>Lọc</button><a class="btn btn-outline-secondary" href="{{ route('admin.lichsu.danhsach') }}" title="Xóa lọc"><i class="fas fa-rotate-left"></i></a></div>
        </form>
    </div>
</div>

<div class="vip-card">
    <div class="card-header"><i class="fas fa-clock-rotate-left"></i>Danh sách bản ghi ({{ $logs->total() }})</div>
    <div class="table-responsive">
        <table class="table table-vip table-hover align-middle mb-0">
            <thead><tr><th>Thời gian</th><th>Người thực hiện</th><th>Hành động</th><th>Nội dung</th><th>IP</th><th class="text-end">Xóa</th></tr></thead>
            <tbody>
                @forelse($logs as $log)
                    <tr>
                        <td class="small text-nowrap">{{ $log->created_at->format('d/m/Y H:i:s') }}</td>
                        <td><strong>{{ $log->user?->name ?? 'Không xác định' }}</strong><br><small class="text-muted">{{ $log->user?->email }}</small></td>
                        <td><span class="badge rounded-pill bg-gold-soft">{{ $log->nhanHanhDong() }}</span></td>
                        <td>{{ $log->moTaBangChu() }}</td>
                        <td class="small">{{ $log->ip_address ?? '—' }}</td>
                        <td class="text-end"><button type="button" class="btn btn-sm btn-soft-danger" title="Xóa" data-xoa-loai="lichsu" data-xoa-id="{{ $log->id }}" data-xoa-ten="bản ghi lịch sử #{{ $log->id }}"><i class="fas fa-trash"></i></button></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted py-5">Chưa có lịch sử hoạt động.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($logs->hasPages())<div class="card-body">{{ $logs->links() }}</div>@endif
</div>
@endsection
