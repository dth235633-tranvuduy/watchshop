@extends('layouts.app')

@section('content')
    <div class="container mt-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2><i class="fas fa-list me-2"></i>Danh sách Tình Trạng</h2>
            <div class="d-flex gap-2">
                <a href="{{ route('admin.tinhtrang.xuat') }}" class="btn btn-outline-warning">
                    <i class="fas fa-file-export me-1"></i>Xuất Excel
                </a>
                @if(auth()->user()->role === 'admin')<a href="{{ route('admin.tinhtrang.them') }}" class="btn btn-warning">
                    <i class="fas fa-plus me-1"></i>Thêm mới
                </a>@else<button type="button" class="btn btn-warning" disabled>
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
                            @if(auth()->user()->role === 'admin')<button type="button" class="btn btn-sm btn-danger" data-xoa-loai="tinhtrang" data-xoa-id="{{ $item->id }}" data-xoa-ten="tình trạng {{ $item->tinhtrang }}">
                                <i class="fas fa-trash"></i> Xóa
                            </button>@else<button type="button" class="btn btn-sm btn-danger" disabled>id }}" data-xoa-ten="tình trạng {{ $item->tinhtrang }}">
                                <i class="fas fa-trash"></i> Xóa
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