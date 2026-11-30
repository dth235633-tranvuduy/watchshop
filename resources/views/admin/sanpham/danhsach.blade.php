@extends('layouts.app')

@section('content')
    <div class="container mt-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
            <h2 class="mb-0" style="font-family:'Playfair Display',serif; font-weight:800;"><i class="fas fa-tag me-2" style="color:var(--ws-gold);"></i>Danh sách Sản Phẩm</h2>
            <div class="d-flex align-items-center gap-2">
                <a href="{{ route('admin.sanpham.xuat') }}" class="btn btn-outline-gold px-4 py-2">
                    <i class="fas fa-file-export me-1"></i>Xuất Excel
                </a>
                @if(auth()->user()->role === 'admin')<a href="{{ route('admin.sanpham.them') }}" class="btn btn-gold px-4 py-2">
                    <i class="fas fa-plus me-1"></i>Thêm mới
                </a>@else<button type="button" class="btn btn-gold px-4 py-2" disabled>
                    <i class="fas fa-plus me-1"></i>Thêm mới
                </button>@endif
            </div>
        </div>

        <table class="table table-bordered table-hover bg-white shadow">
            <thead class="bg-warning text-dark">
                <tr>
                    <th class="text-center" style="width: 50px;">#</th>
                    <th class="text-center" style="width: 100px;">Hình ảnh</th>
                    <th>Loại máy</th>
                    <th>Thương hiệu</th>
                    <th>Tên sản phẩm</th>
                    <th class="text-center" style="width: 80px;">SL</th>
                    <th class="text-end" style="width: 120px;">Đơn giá</th>
                    <th class="text-center" style="width: 100px;">Sửa</th>
                    <th class="text-center" style="width: 100px;">Xóa</th>
                </tr>
            </thead>
            <tbody>
                @if($sanpham->count() > 0)
                    @php $stt = 1; @endphp
                    @foreach($sanpham as $value)
                    <tr>
                        <td class="text-center">{{ $stt++ }}</td>
                        <td class="text-center">
                            @if(!empty($value->hinhanh))
                                <img src="{{ route('frontend.hinhanh', ['path' => $value->hinhanh]) }}" alt="{{ $value->tensanpham }}" 
                                     class="img-thumbnail" style="width: 60px; height: 60px; object-fit: cover;">
                            @else
                                <span class="text-muted small">Không có ảnh</span>
                            @endif
                        </td>
                        <td>{{ optional($value->LoaiSanPham)->tenloai }}</td>
                        <td>{{ optional($value->HangSanXuat)->tenhang }}</td>
                        <td>{{ $value->tensanpham }}</td>
                        <td class="text-center">{{ $value->soluong }}</td>
                        <td class="text-end">{{ number_format($value->dongia, 0, ',', '.') }} đ</td>
                        <td class="text-center">
                            @if(auth()->user()->role === 'admin')<a href="{{ route('admin.sanpham.sua', ['id' => $value->id]) }}" class="btn btn-sm btn-outline-gold px-3">
                                <i class="fas fa-pen"></i>
                            </a>@else<button type="button" class="btn btn-sm btn-outline-gold px-3" disabled>
                                <i class="fas fa-pen"></i>
                            </button>@endif
                        </td>
                        <td class="text-center">
                            @if(auth()->user()->role === 'admin')<button type="button" class="btn btn-sm btn-soft-danger px-3" data-xoa-loai="sanpham" data-xoa-id="{{ $value->id }}" data-xoa-ten="sản phẩm {{ $value->tensanpham }}">
                                <i class="fas fa-trash"></i>
                            </button>@else<button type="button" class="btn btn-sm btn-soft-danger px-3" disabled>
                                <i class="fas fa-trash"></i>
                            </button>@endif
                        </td>
                    </tr>
                    @endforeach
                @else
                    <tr>
                        <td colspan="9" class="text-center text-muted py-4">Không có dữ liệu</td>
                    </tr>
                @endif
            </tbody>
        </table>
    </div>
@endsection