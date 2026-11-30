@extends('layouts.app')

@section('content')
    <div class="container mt-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
            <h2 class="mb-0" style="font-family:'Playfair Display',serif; font-weight:800;"><i class="fas fa-list me-2" style="color:var(--ws-gold);"></i>Danh sách Tình Trạng</h2>
            <div class="d-flex gap-2">
                <a href="{{ route('admin.tinhtrang.xuat') }}" class="btn btn-outline-warning">
                    <i class="fas fa-file-export me-1"></i>Xuất Excel
                </a>
                @if(auth()->user()->role === 'admin')<a href="{{ route('admin.tinhtrang.them') }}" class="btn btn-gold">
                    <i class="fas fa-plus me-1"></i>Thêm mới
                </a>@else<button type="button" class="btn btn-gold" disabled>
                    <i class="fas fa-plus me-1"></i>Thêm mới
                </button>@endif
            </div>
        </div>

        <table class="table table-bordered table-hover bg-white shadow">
            <thead class="bg-info text-dark">
                <tr>
                    <th class="text-center" style="width: 50px;">#</th>
                    <th>Tình trạng</th>
                    <th class="text-center" style="width: 120px;">Sửa</th>
                    <th class="text-center" style="width: 120px;">Xóa</th>
                </tr>
            </thead>
            <tbody>
                @if($tinhtrang->count() > 0)
                    @php $stt = 1; @endphp
                    @foreach($tinhtrang as $item)
                    <tr>
                        <td class="text-center">{{ $stt++ }}</td>
                        <td>{{ $item->tinhtrang }}</td>
                        <td class="text-center">
                            @if(auth()->user()->role === 'admin')<a href="{{ route('admin.tinhtrang.sua', ['id' => $item->id]) }}" class="btn btn-sm btn-outline-gold px-3">
                                <i class="fas fa-pen"></i>
                            </a>@else<button type="button" class="btn btn-sm btn-outline-gold px-3" disabled>
                                <i class="fas fa-pen"></i>
                            </button>@endif
                        </td>
                        <td class="text-center">
                            @if(auth()->user()->role === 'admin')<button type="button" class="btn btn-sm btn-soft-danger px-3" data-xoa-loai="tinhtrang" data-xoa-id="{{ $item->id }}" data-xoa-ten="tình trạng {{ $item->tinhtrang }}">
                                <i class="fas fa-trash"></i>
                            </button>@else<button type="button" class="btn btn-sm btn-soft-danger px-3" disabled>
                                <i class="fas fa-trash"></i>
                            </button>@endif
                        </td>
                    </tr>
                    @endforeach
                @else
                    <tr>
                        <td colspan="4" class="text-center text-muted py-4">Không có dữ liệu</td>
                    </tr>
                @endif
            </tbody>
        </table>
    </div>
@endsection