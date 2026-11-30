@extends('layouts.app')

@section('title', 'Yêu cầu đổi/trả - Watch Shop Admin')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <h2 class="mb-0" style="font-family:'Playfair Display',serif; font-weight:800;"><i class="fas fa-rotate-left me-2" style="color:var(--ws-gold);"></i>Yêu cầu đổi / trả hàng</h2>
    <a href="{{ route('admin.doitra.xuat') }}" class="btn btn-outline-gold px-4 py-2"><i class="fas fa-file-export me-1"></i>Xuất Excel</a>
</div>
<p class="text-muted small mb-4">Khách gửi yêu cầu trong vòng 7 ngày sau khi đơn được giao. Duyệt yêu cầu, chờ khách gửi hàng về, rồi bấm Hoàn tất để hệ thống cộng lại tồn kho.</p>

@if(session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
@endif
@if(session('error'))
    <div class="alert alert-danger">{{ session('error') }}</div>
@endif

<div class="d-flex flex-wrap gap-2 mb-3">
    <a href="{{ route('admin.doitra.danhsach') }}" class="btn btn-sm {{ $trangThai ? 'btn-outline-secondary' : 'btn-dark' }}">Tất cả</a>
    @foreach(\App\Models\YeuCauDoiTra::TRANG_THAI as $maTrangThai => $nhanTrangThai)
        <a href="{{ route('admin.doitra.danhsach', ['trangthai' => $maTrangThai]) }}"
           class="btn btn-sm {{ $trangThai === $maTrangThai ? 'btn-dark' : 'btn-outline-secondary' }}">
            {{ $nhanTrangThai }}
            @if($maTrangThai === 'cho_duyet' && $soChoDuyet > 0)
                <span class="badge bg-danger">{{ $soChoDuyet }}</span>
            @endif
        </a>
    @endforeach
</div>

<div class="vip-card">
    <div class="table-responsive">
        <table class="table table-vip mb-0">
            <thead>
                <tr>
                    <th>Yêu cầu</th>
                    <th>Khách hàng</th>
                    <th>Đơn hàng</th>
                    <th>Loại</th>
                    <th>Sản phẩm</th>
                    <th class="text-end">Giá trị hàng</th>
                    <th>Trạng thái</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse($yeuCau as $yc)
                    @php
                        $badgeDoiTra = match ($yc->trangthai) {
                            'da_duyet' => 'info',
                            'tu_choi' => 'danger',
                            'hoan_tat' => 'success',
                            'da_huy' => 'secondary',
                            default => 'warning',
                        };
                    @endphp
                    <tr>
                        <td><strong>#{{ $yc->id }}</strong><br><small class="text-muted">{{ $yc->created_at?->format('d/m/Y H:i') }}</small></td>
                        <td>{{ $yc->User?->name }}<br><small class="text-muted">{{ $yc->User?->email }}</small></td>
                        <td><a href="{{ route('admin.donhang.sua', $yc->donhang_id) }}">#{{ $yc->donhang_id }}</a></td>
                        <td>{{ $yc->loai === 'doi' ? 'Đổi hàng' : 'Trả hàng' }}</td>
                        <td style="min-width:200px">
                            @foreach($yc->ChiTiet as $ct)
                                <div>{{ $ct->tensanpham_snapshot ?: $ct->SanPham?->tensanpham ?: 'Sản phẩm đã xóa' }} × {{ $ct->soluong }}</div>
                            @endforeach
                        </td>
                        <td class="text-end fw-semibold">{{ number_format($yc->tongTien(), 0, ',', '.') }} đ</td>
                        <td><span class="badge bg-{{ $badgeDoiTra }}">{{ $yc->tenTrangThai() }}</span></td>
                        <td><a href="{{ route('admin.doitra.chitiet', $yc->id) }}" class="btn btn-sm btn-outline-gold">Xử lý</a></td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="text-center text-muted py-5">Chưa có yêu cầu đổi/trả nào.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="card-body">{{ $yeuCau->links() }}</div>
</div>
@endsection
