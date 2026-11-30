@extends('layouts.frontend')

@section('title', 'Đơn Hàng Của Tôi - Watch Shop')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h2 class="section-title mb-0">Đơn Hàng Của Tôi</h2>
    <a href="{{ route('user.home') }}" class="btn btn-outline-dark btn-sm"><i class="fas fa-arrow-left me-1"></i>Trang cá nhân</a>
</div>

@php
    $danhGiaTheoSanPham = $user->DanhGia->keyBy('sanpham_id');
@endphp

@if($user->DonHang->count() > 0)
    <div class="table-responsive card border-0 shadow-sm">
        <table class="table table-hover align-middle mb-0">
            <thead style="background:var(--ws-black);color:#fff;">
                <tr>
                    <th class="text-center" style="width:60px;">#</th>
                    <th>Mã đơn</th>
                    <th class="text-center" style="width:150px;">Ngày đặt</th>
                    <th class="text-end" style="width:150px;">Tổng tiền</th>
                    <th class="text-center" style="width:190px;">Tình trạng</th>
                    <th class="text-center" style="width:110px;">Chi tiết</th>
                    <th class="text-center" style="width:130px;">Thao tác</th>
                </tr>
            </thead>
            <tbody>
                @foreach($user->DonHang as $dh)
                    @php
                        $tong = $dh->DonHang_ChiTiet->sum(fn ($ct) => $ct->soluongban * $ct->dongiaban);
                        $statusName = optional($dh->TinhTrang)->tinhtrang;
                        $statusClass = match ($statusName) {
                            'Đã giao' => 'success',
                            'Đã hủy' => 'danger',
                            'Đang giao' => 'primary',
                            'Đã xác nhận' => 'info',
                            default => 'warning',
                        };
                        $paymentMethodName = $dh->phuongthucthanhtoan === 'bank'
                            ? 'Thanh toán chuyển khoản'
                            : 'Thanh toán khi nhận hàng (COD)';
                        $coTheHuy = in_array($statusName, ['Chờ xác nhận', 'Đã xác nhận'], true) && ! $dh->da_thanh_toan;
                        $cacYeuCauDoiTra = $dh->danhSachDoiTra();
                        $yeuCauDoiTraMoiNhat = $cacYeuCauDoiTra->firstWhere(fn ($yc) => $yc->trangthai !== 'da_huy');
                        $badgeYeuCauMoiNhat = $yeuCauDoiTraMoiNhat ? match ($yeuCauDoiTraMoiNhat->trangthai) {
                            'da_duyet' => 'info',
                            'tu_choi' => 'danger',
                            'hoan_tat' => 'success',
                            default => 'warning',
                        } : null;
                        $conHanDoiTra = $statusName === 'Đã giao' && $dh->conHanDoiTra();
                        $soLuongConLaiDoiTra = [];
                        foreach ($dh->DonHang_ChiTiet as $ctDem) {
                            $soLuongConLaiDoiTra[$ctDem->id] = $ctDem->sanpham_id
                                ? $ctDem->soluongban - $dh->soLuongDaYeuCauDoiTra((int) $ctDem->sanpham_id)
                                : 0;
                        }
                        $conSanPhamDoiTra = collect($soLuongConLaiDoiTra)->max() > 0;
                    @endphp
                    <tr>
                        <td class="text-center">{{ $loop->iteration }}</td>
                        <td><strong>#{{ $dh->id }}</strong></td>
                        <td class="text-center">{{ optional($dh->created_at)->format('d/m/Y H:i') }}</td>
                        <td class="text-end fw-semibold">{{ number_format($tong, 0, ',', '.') }} đ</td>
                        <td class="text-center">
                            <div class="d-flex flex-column align-items-center gap-2">
                                <span class="badge bg-{{ $statusClass }}">{{ optional($dh->TinhTrang)->tinhtrang }}</span>
                                <span class="small text-muted">{{ $paymentMethodName }}</span>
                                @if($dh->da_thanh_toan)
                                    <span class="small fw-semibold text-success"><i class="fas fa-check-circle me-1"></i>Đã thanh toán</span>
                                @elseif($dh->cho_xac_nhan_thanh_toan && $statusName !== 'Đã hủy')
                                    <span class="small fw-semibold" style="color:var(--ws-gold);"><i class="fas fa-hourglass-half me-1"></i>Chờ xác nhận thanh toán</span>
                                @elseif($dh->phuongthucthanhtoan === 'bank' && $statusName !== 'Đã hủy')
                                    <span class="small fw-semibold text-warning"><i class="fas fa-clock me-1"></i>Chưa thanh toán</span>
                                @endif
                                @if($yeuCauDoiTraMoiNhat)
                                    <span class="badge bg-{{ $badgeYeuCauMoiNhat }}"><i class="fas fa-rotate-left me-1"></i>{{ $yeuCauDoiTraMoiNhat->loai === 'doi' ? 'Đổi hàng' : 'Trả hàng' }}: {{ $yeuCauDoiTraMoiNhat->tenTrangThai() }}</span>
                                @endif
                            </div>
                        </td>
                        <td class="text-center">
                            <button class="btn btn-outline-gold btn-sm" data-bs-toggle="collapse" data-bs-target="#chiTiet{{ $dh->id }}"><i class="fas fa-eye"></i></button>
                        </td>
                        <td class="text-center">
                            <div class="d-flex flex-column align-items-center gap-1">
                                @if($coTheHuy)
                                    <button type="button" class="btn btn-sm btn-outline-danger"
                                            data-bs-toggle="modal" data-bs-target="#huyDon{{ $dh->id }}">
                                        <i class="fas fa-times me-1"></i>Hủy đơn
                                    </button>
                                @endif
                                @if($conHanDoiTra && $conSanPhamDoiTra)
                                    <button type="button" class="btn btn-sm btn-outline-gold"
                                            data-bs-toggle="modal" data-bs-target="#doiTra{{ $dh->id }}">
                                        <i class="fas fa-rotate-left me-1"></i>Đổi / Trả
                                    </button>
                                @endif
                                @if(! $coTheHuy && ! ($conHanDoiTra && $conSanPhamDoiTra))
                                    @if($statusName === 'Đã hủy')
                                        <span class="small text-danger fw-semibold">Đã hủy</span>
                                    @elseif($yeuCauDoiTraMoiNhat && in_array($yeuCauDoiTraMoiNhat->trangthai, ['cho_duyet', 'da_duyet'], true))
                                        <span class="small fw-semibold" style="color:var(--ws-gold);"><i class="fas fa-rotate-left me-1"></i>Đang xử lý đổi/trả</span>
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                @endif
                            </div>
                        </td>
                    </tr>
                    <tr>
                        <td colspan="7" class="p-0 border-0">
                            <div class="collapse" id="chiTiet{{ $dh->id }}">
                                <div class="p-3" style="background:var(--ws-cream);">
                                    <p class="mb-2 small"><strong>Người nhận:</strong> {{ $dh->tennguoinhan ?: $user->name }} · <strong>SĐT:</strong> {{ $dh->dienthoaigiaohang }}</p>
                                    <p class="mb-3 small"><strong>Địa chỉ:</strong> {{ $dh->diachigiaohang }} @if($dh->ghichu) · <strong>Ghi chú:</strong> {{ $dh->ghichu }} @endif</p>
                                    @if($dh->lydo_huy)
                                        <p class="mb-3 small text-danger"><strong>Lý do hủy:</strong> {{ $dh->lydo_huy }}</p>
                                    @endif
                                    @if($dh->phuongthucthanhtoan === 'bank' && ! $dh->da_thanh_toan && $statusName !== 'Đã hủy')
                                        @if($dh->cho_xac_nhan_thanh_toan)
                                            <div class="border rounded bg-white p-3 mb-3">
                                                <strong><i class="fas fa-hourglass-half me-1" style="color:var(--ws-gold);"></i>Đã báo chuyển khoản — chờ shop xác nhận</strong>
                                                <div class="small text-muted mt-1">Shop đang đối soát giao dịch của bạn. Khi nhận được tiền, trạng thái sẽ chuyển thành <strong>Đã thanh toán</strong>; nếu chưa nhận được, shop sẽ mở lại để bạn kiểm tra và chuyển khoản lại.</div>
                                            </div>
                                        @else
                                        @php
                                            $bank = config('payment.bank');
                                            $bankAmount = (int) round((float) $dh->tongtien);
                                            $bankTransferInfo = 'Thanh toan don hang #' . $dh->id;
                                            $bankQrUrl = $bank['account_no']
                                                ? 'https://img.vietqr.io/image/' . urlencode($bank['bank_id']) . '-' . urlencode($bank['account_no']) . '-' . urlencode($bank['template']) . '.png?'
                                                    . 'amount=' . $bankAmount
                                                    . '&addInfo=' . urlencode($bankTransferInfo)
                                                    . '&accountName=' . urlencode($bank['account_name'])
                                                : null;
                                        @endphp
                                        <div class="border rounded bg-white p-3 mb-3">
                                            <div class="row align-items-center g-3">
                                                <div class="col-sm-4 text-center">
                                                    @if($bankQrUrl)
                                                        <img src="{{ $bankQrUrl }}" alt="Mã QR VietQR đơn hàng #{{ $dh->id }}"
                                                             class="img-fluid rounded border" style="max-width:180px;">
                                                    @endif
                                                </div>
                                                <div class="col-sm-8">
                                                    <strong>Thanh toán chuyển khoản đơn #{{ $dh->id }}</strong>
                                                    @if($bank['account_no'])
                                                        <div class="small mt-1">Ngân hàng: {{ $bank['bank_id'] }} · STK: {{ $bank['account_no'] }}</div>
                                                    @endif
                                                    <div class="small">Số tiền: <strong class="text-gold">{{ number_format($bankAmount, 0, ',', '.') }} đ</strong></div>
                                                    <div class="small">Nội dung: {{ $bankTransferInfo }}</div>
                                                    <form method="POST" action="{{ route('user.donhang.thanhtoan', $dh->id) }}" class="mt-2"
                                                          onsubmit="return confirm('Bạn đã hoàn tất chuyển khoản cho đơn này? Shop sẽ đối soát và xác nhận.');">
                                                        @csrf
                                                        <button type="submit" class="btn btn-gold btn-sm"><i class="fas fa-paper-plane me-1"></i>Tôi đã chuyển khoản</button>
                                                        <span class="small text-muted ms-1">Bấm sau khi đã chuyển tiền để shop xác nhận nhanh hơn.</span>
                                                    </form>
                                                </div>
                                            </div>
                                        </div>
                                        @endif
                                    @endif
                                    <div class="table-responsive">
                                        <table class="table table-sm table-bordered bg-white mb-0">
                                            <thead style="background:#fff;">
                                                <tr>
                                                    <th class="text-center" style="width:50px;">#</th>
                                                    <th>Tên sản phẩm</th>
                                                    <th class="text-center" style="width:100px;">SL</th>
                                                    <th class="text-end" style="width:130px;">Đơn giá</th>
                                                    <th class="text-end" style="width:140px;">Thành tiền</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach($dh->DonHang_ChiTiet as $ct)
                                                    <tr>
                                                        <td class="text-center">{{ $loop->iteration }}</td>
                                                        <td>
                                                            {{ $ct->tensanpham_snapshot ?: optional($ct->SanPham)->tensanpham ?: 'Sản phẩm đã xóa' }}
                                                            @if($statusName === 'Đã giao' && $ct->sanpham_id)
                                                                @php $dg = $danhGiaTheoSanPham->get($ct->sanpham_id); @endphp
                                                                <div class="mt-1">
                                                                    @if($dg)
                                                                        <span class="small">
                                                                            @for($sao = 1; $sao <= 5; $sao++)
                                                                                <i class="fas fa-star {{ $sao <= $dg->sosao ? 'sao-sang' : 'sao-mo' }}"></i>
                                                                            @endfor
                                                                        </span>
                                                                        <span class="small text-muted">
                                                                            · {{ $dg->trangthai === 'an' ? 'Đánh giá đã bị quản trị viên ẩn' : 'Đánh giá đang hiển thị trên trang sản phẩm' }}
                                                                        </span>
                                                                    @else
                                                                        <button type="button" class="btn btn-sm btn-outline-gold"
                                                                                data-bs-toggle="modal" data-bs-target="#danhGia{{ $dh->id }}_{{ $ct->sanpham_id }}">
                                                                            <i class="fas fa-star me-1"></i>Đánh giá sản phẩm
                                                                        </button>
                                                                    @endif
                                                                </div>
                                                            @endif
                                                        </td>
                                                        <td class="text-center">{{ $ct->soluongban }}</td>
                                                        <td class="text-end">{{ number_format($ct->dongiaban, 0, ',', '.') }} đ</td>
                                                        <td class="text-end">{{ number_format($ct->soluongban * $ct->dongiaban, 0, ',', '.') }} đ</td>
                                                    </tr>
                                                @endforeach
                                                <tr class="fw-bold">
                                                    <td colspan="4" class="text-end">Tổng tiền:</td>
                                                    <td class="text-end">{{ number_format($tong, 0, ',', '.') }} đ</td>
                                                </tr>
                                            </tbody>
                                        </table>
                                    </div>
                                    @if($cacYeuCauDoiTra->isNotEmpty())
                                        <div class="mt-3 bg-white border rounded p-3">
                                            <h6 class="fw-bold mb-3"><i class="fas fa-rotate-left me-1" style="color:var(--ws-gold);"></i>Yêu cầu đổi / trả của đơn này</h6>
                                            @foreach($cacYeuCauDoiTra as $yc)
                                                @php
                                                    $badgeDoiTra = match ($yc->trangthai) {
                                                        'da_duyet' => 'info',
                                                        'tu_choi' => 'danger',
                                                        'hoan_tat' => 'success',
                                                        'da_huy' => 'secondary',
                                                        default => 'warning',
                                                    };
                                                @endphp
                                                <div class="border rounded p-2 mb-2">
                                                    <div class="d-flex flex-wrap align-items-center gap-2">
                                                        <strong>Yêu cầu #{{ $yc->id }}</strong>
                                                        <span class="badge bg-secondary">{{ $yc->tenLoai() }}</span>
                                                        <span class="badge bg-{{ $badgeDoiTra }}">{{ $yc->tenTrangThai() }}</span>
                                                        <span class="small text-muted">{{ optional($yc->created_at)->format('H:i · d/m/Y') }}</span>
                                                        @if($yc->trangthai === 'cho_duyet')
                                                            <form method="POST" action="{{ route('user.donhang.doitra.huy', [$dh->id, $yc->id]) }}" class="ms-auto"
                                                                  onsubmit="return confirm('Bạn chắc chắn muốn hủy yêu cầu đổi/trả này?');">
                                                                @csrf
                                                                @method('PATCH')
                                                                <button type="submit" class="btn btn-sm btn-outline-danger">Hủy yêu cầu</button>
                                                            </form>
                                                        @endif
                                                    </div>
                                                    <div class="small mt-1">
                                                        @foreach($yc->ChiTiet as $ctyc)
                                                            <div>{{ $ctyc->tensanpham_snapshot ?: optional($ctyc->SanPham)->tensanpham ?: 'Sản phẩm đã xóa' }} × {{ $ctyc->soluong }}</div>
                                                        @endforeach
                                                    </div>
                                                    <div class="small mt-1"><strong>Lý do:</strong> {{ $yc->lydo }}</div>
                                                    @if($yc->loai === 'tra' && $yc->so_tai_khoan)
                                                        <div class="small mt-1"><strong>Hoàn tiền về:</strong> {{ $yc->ngan_hang }} — STK {{ $yc->so_tai_khoan }} ({{ $yc->ten_chu_tai_khoan }}) · SĐT {{ $yc->sdt_hoan_tien }}</div>
                                                        @if($yc->ghichu_hoan_tien)
                                                            <div class="small mt-1"><strong>Ghi chú hoàn tiền:</strong> {{ $yc->ghichu_hoan_tien }}</div>
                                                        @endif
                                                    @endif
                                                    @if($yc->ghichu_admin)
                                                        <div class="small mt-1 text-muted"><strong>Phản hồi của cửa hàng:</strong> {{ $yc->ghichu_admin }}</div>
                                                    @endif
                                                    @if($yc->trangthai === 'da_duyet')
                                                        <div class="small mt-1" style="color:var(--ws-gold);"><i class="fas fa-truck me-1"></i>Yêu cầu đã được duyệt — bạn gửi hàng về cửa hàng kèm mã đơn #{{ $dh->id }} nhé. @if($yc->loai === 'tra')Cửa hàng nhận được hàng sẽ chuyển tiền hoàn vào tài khoản bạn đã cung cấp, tiền về trong <strong>2–5 ngày làm việc</strong>.@else Cửa hàng nhận được hàng sẽ gửi sản phẩm đổi cho bạn.@endif</div>
                                                    @endif
                                                    @if($yc->trangthai === 'hoan_tat' && $yc->loai === 'tra')
                                                        <div class="small mt-1 text-success"><i class="fas fa-check-circle me-1"></i>Đã hoàn tất — tiền hoàn đang được chuyển về STK {{ $yc->so_tai_khoan }} ({{ $yc->ngan_hang }}), dự kiến về trong 2–5 ngày làm việc.</div>
                                                    @endif
                                                </div>
                                            @endforeach
                                        </div>
                                    @endif
                                    @php
                                        $mocThoiGian = collect();
                                        $lichSuDon = $dh->lichSuTrangThai();
                                        if ($lichSuDon->isEmpty()) {
                                            $mocThoiGian->push(['ten' => 'Đơn hàng được tạo', 'luc' => $dh->created_at, 'ghichu' => null]);
                                            if ($statusName && $dh->updated_at && $dh->updated_at->gt($dh->created_at)) {
                                                $mocThoiGian->push(['ten' => $statusName, 'luc' => $dh->updated_at, 'ghichu' => null]);
                                            }
                                        } else {
                                            foreach ($lichSuDon as $ls) {
                                                $mocThoiGian->push(['ten' => $ls->ten_trang_thai, 'luc' => $ls->created_at, 'ghichu' => $ls->ghichu]);
                                            }
                                        }
                                    @endphp
                                    @if($statusName === 'Đã hủy')
                                        <div class="alert alert-danger mt-3 mb-0 py-2 small"><i class="fas fa-ban me-1"></i>Đơn hàng này đã bị hủy.</div>
                                    @else
                                        @php
                                            $cacBuoc = ['Chờ xác nhận', 'Đã xác nhận', 'Đang giao', 'Đã giao'];
                                            $buocTimThay = array_search($statusName, $cacBuoc, true);
                                            $buocHienTai = $buocTimThay === false ? 0 : $buocTimThay;
                                        @endphp
                                        <div class="bg-white border rounded mt-3 px-3 pt-3 pb-2">
                                            <div class="d-flex">
                                                @foreach($cacBuoc as $i => $tenBuoc)
                                                    <div class="flex-fill text-center position-relative">
                                                        @if($i > 0)
                                                            <span class="position-absolute buoc-noi {{ $i <= $buocHienTai ? 'buoc-noi-xong' : '' }}" style="top:11px; left:-50%; width:100%;"></span>
                                                        @endif
                                                        <span class="d-inline-flex justify-content-center align-items-center rounded-circle position-relative buoc-tron {{ $i <= $buocHienTai ? 'buoc-tron-xong' : '' }}" style="width:24px; height:24px;">
                                                            @if($i < $buocHienTai)
                                                                <i class="fas fa-check" style="font-size:11px;"></i>
                                                            @else
                                                                <span style="font-size:11px;">{{ $i + 1 }}</span>
                                                            @endif
                                                        </span>
                                                        <div class="small {{ $i === $buocHienTai ? 'fw-bold' : 'text-muted' }} mt-1">{{ $tenBuoc }}</div>
                                                    </div>
                                                @endforeach
                                            </div>
                                            @if($statusName === 'Đang giao')
                                                <p class="small text-center mb-1 mt-1" style="color:var(--ws-gold);"><i class="fas fa-truck me-1"></i>Đơn hàng đang trên đường giao — bạn để ý điện thoại để nhận hàng nhé.</p>
                                            @endif
                                        </div>
                                    @endif
                                    <div class="mt-3 bg-white border rounded p-3">
                                        <h6 class="fw-bold mb-3"><i class="fas fa-route me-1" style="color:var(--ws-gold);"></i>Theo dõi trạng thái đơn hàng</h6>
                                        <div class="ps-4" style="border-left:2px solid var(--ws-line); margin-left:6px;">
                                            @foreach($mocThoiGian as $moc)
                                                <div class="position-relative {{ $loop->last ? '' : 'pb-3' }}">
                                                    <span class="position-absolute rounded-circle moc-cham {{ $loop->last ? 'moc-cham-cuoi' : '' }}" style="left:-30px; top:4px; width:12px; height:12px;"></span>
                                                    <div class="fw-semibold {{ $loop->last ? '' : 'text-muted' }}">{{ $moc['ten'] }}</div>
                                                    <div class="small text-muted">{{ optional($moc['luc'])->format('H:i · d/m/Y') }}</div>
                                                    @if($moc['ghichu'])
                                                        <div class="small">{{ $moc['ghichu'] }}</div>
                                                    @endif
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@else
    <div class="text-center py-5">
        <i class="fas fa-inbox fa-4x text-muted mb-3"></i>
        <h4>Bạn chưa có đơn hàng nào</h4>
        <p class="text-muted">Hãy chọn sản phẩm yêu thích và đặt hàng ngay hôm nay.</p>
        <a href="{{ route('frontend.sanpham') }}" class="btn btn-gold"><i class="fas fa-tag me-1"></i>Xem sản phẩm</a>
    </div>
@endif

@foreach($user->DonHang as $dh)
    @if(in_array(optional($dh->TinhTrang)->tinhtrang, ['Chờ xác nhận', 'Đã xác nhận'], true) && ! $dh->da_thanh_toan)
        <div class="modal fade" id="huyDon{{ $dh->id }}" tabindex="-1"
             aria-labelledby="huyDonLabel{{ $dh->id }}" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <form method="POST" action="{{ route('user.donhang.huy', $dh->id) }}" class="modal-content">
                    @csrf
                    @method('PATCH')
                    <div class="modal-header">
                        <h5 class="modal-title" id="huyDonLabel{{ $dh->id }}">Hủy đơn hàng #{{ $dh->id }}</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button>
                    </div>
                    <div class="modal-body">
                        <label for="lydo_huy{{ $dh->id }}" class="form-label fw-semibold">
                            Lý do hủy đơn <span class="text-danger">*</span>
                        </label>
                        <textarea id="lydo_huy{{ $dh->id }}" name="lydo_huy" rows="4"
                                  class="form-control" maxlength="1000" required
                                  placeholder="Ví dụ: đặt nhầm sản phẩm, đổi ý, thay đổi địa chỉ...">{{ old('lydo_huy') }}</textarea>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Không hủy</button>
                        <button type="submit" class="btn btn-danger">Xác nhận hủy</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
@endforeach

@foreach($user->DonHang as $dh)
    @php
        $statusModal = optional($dh->TinhTrang)->tinhtrang;
        $soLuongConLaiModal = [];
        foreach ($dh->DonHang_ChiTiet as $ctModal) {
            $soLuongConLaiModal[$ctModal->id] = $ctModal->sanpham_id
                ? $ctModal->soluongban - $dh->soLuongDaYeuCauDoiTra((int) $ctModal->sanpham_id)
                : 0;
        }
    @endphp
    @if($statusModal === 'Đã giao' && $dh->conHanDoiTra() && collect($soLuongConLaiModal)->max() > 0)
        <div class="modal fade" id="doiTra{{ $dh->id }}" tabindex="-1"
             aria-labelledby="doiTraLabel{{ $dh->id }}" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered modal-lg">
                <form method="POST" action="{{ route('user.donhang.doitra', $dh->id) }}" class="modal-content">
                    @csrf
                    <div class="modal-header">
                        <h5 class="modal-title" id="doiTraLabel{{ $dh->id }}">Yêu cầu đổi / trả — đơn #{{ $dh->id }}</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Bạn muốn <span class="text-danger">*</span></label>
                            <div class="d-flex gap-3">
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="loai" id="loaiTra{{ $dh->id }}" value="tra" checked>
                                    <label class="form-check-label" for="loaiTra{{ $dh->id }}">Trả hàng — hoàn tiền</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="loai" id="loaiDoi{{ $dh->id }}" value="doi">
                                    <label class="form-check-label" for="loaiDoi{{ $dh->id }}">Đổi sản phẩm khác</label>
                                </div>
                            </div>
                        </div>
                        <label class="form-label fw-semibold">Chọn sản phẩm và số lượng <span class="text-danger">*</span></label>
                        <div class="table-responsive mb-3">
                            <table class="table table-sm table-bordered mb-0">
                                <thead>
                                    <tr>
                                        <th>Sản phẩm</th>
                                        <th class="text-center" style="width:130px;">Đã mua</th>
                                        <th class="text-center" style="width:150px;">Số lượng đổi/trả</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($dh->DonHang_ChiTiet as $ct)
                                        <tr>
                                            <td>{{ $ct->tensanpham_snapshot ?: optional($ct->SanPham)->tensanpham ?: 'Sản phẩm đã xóa' }}</td>
                                            <td class="text-center">{{ $ct->soluongban }}</td>
                                            <td>
                                                @if($soLuongConLaiModal[$ct->id] > 0)
                                                    <input type="number" class="form-control form-control-sm text-center"
                                                           name="soluong[{{ $ct->id }}]" min="0" max="{{ $soLuongConLaiModal[$ct->id] }}" value="0">
                                                    <div class="small text-muted text-center">Còn được đổi/trả: {{ $soLuongConLaiModal[$ct->id] }}</div>
                                                @else
                                                    <div class="small text-muted text-center">Đã yêu cầu đổi/trả hết</div>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        <label for="lydoDoiTra{{ $dh->id }}" class="form-label fw-semibold">
                            Lý do đổi/trả <span class="text-danger">*</span>
                        </label>
                        <textarea id="lydoDoiTra{{ $dh->id }}" name="lydo" rows="3"
                                  class="form-control" maxlength="1000" required
                                  placeholder="Ví dụ: sản phẩm lỗi, sai kích thước, muốn đổi mẫu khác..."></textarea>
                        <div class="refund-fields border rounded p-3 mt-3" style="background:#fdfaf2;">
                            <p class="fw-semibold mb-1"><i class="fas fa-money-bill-wave me-1" style="color:var(--ws-gold);"></i>Thông tin nhận tiền hoàn</p>
                            <p class="small text-muted">Chỉ cần khi trả hàng. Nếu yêu cầu được duyệt và cửa hàng đã nhận lại hàng, tiền sẽ được chuyển vào đúng tài khoản này trong <strong>2–5 ngày làm việc</strong>.</p>
                            <div class="row g-2">
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold">Số điện thoại liên hệ <span class="text-danger">*</span></label>
                                    <input type="text" name="sdt_hoan_tien" class="form-control" maxlength="20" data-required-if-tra required placeholder="Ví dụ: 0901234567">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold">Ngân hàng <span class="text-danger">*</span></label>
                                    <input type="text" name="ngan_hang" class="form-control" maxlength="100" data-required-if-tra required placeholder="Ví dụ: Vietcombank">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold">Số tài khoản <span class="text-danger">*</span></label>
                                    <input type="text" name="so_tai_khoan" class="form-control" maxlength="30" data-required-if-tra required placeholder="Nhập số tài khoản nhận tiền hoàn">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold">Tên chủ tài khoản <span class="text-danger">*</span></label>
                                    <input type="text" name="ten_chu_tai_khoan" class="form-control" maxlength="100" data-required-if-tra required placeholder="Viết hoa, không dấu như trên thẻ">
                                </div>
                                <div class="col-12">
                                    <label class="form-label small fw-semibold">Ghi chú cho cửa hàng</label>
                                    <textarea name="ghichu_hoan_tien" rows="2" class="form-control" maxlength="1000" placeholder="Ghi chú thêm về việc hoàn tiền (không bắt buộc)..."></textarea>
                                </div>
                            </div>
                        </div>
                        <p class="small text-muted mt-2 mb-0">Chính sách của cửa hàng: đổi/trả trong vòng 7 ngày kể từ ngày giao hàng. Sau khi cửa hàng duyệt, bạn gửi hàng về kèm mã đơn; cửa hàng nhận được hàng sẽ hoàn tiền (vào tài khoản bạn đã cung cấp, trong 2–5 ngày làm việc) hoặc gửi sản phẩm đổi cho bạn.</p>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Để sau</button>
                        <button type="submit" class="btn btn-gold">Gửi yêu cầu</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
@endforeach

<script>
    document.querySelectorAll('input[name="loai"]').forEach(function (radio) {
        radio.addEventListener('change', function () {
            var modal = radio.closest('.modal');
            var block = modal ? modal.querySelector('.refund-fields') : null;
            if (! block) {
                return;
            }
            var isTra = modal.querySelector('input[name="loai"]:checked').value === 'tra';
            block.style.display = isTra ? '' : 'none';
            block.querySelectorAll('[data-required-if-tra]').forEach(function (input) {
                input.required = isTra;
            });
        });
    });
</script>

<style>
    .star-rating .star-label { font-size: 30px; line-height: 1; color: #ddd6c4; cursor: pointer; transition: color .15s; }
    .star-rating input:checked ~ .star-label,
    .star-rating .star-label:hover,
    .star-rating .star-label:hover ~ .star-label { color: var(--ws-gold); }
    .sao-sang { color: var(--ws-gold); }
    .sao-mo { color: #ddd6c4; }
    .buoc-noi { border-top: 2px solid var(--ws-line); }
    .buoc-noi-xong { border-top-color: var(--ws-gold); }
    .buoc-tron { background: #e9e5da; color: #8a8578; }
    .buoc-tron-xong { background: var(--ws-gold); color: #fff; }
    .moc-cham { background: #c8c2b4; }
    .moc-cham-cuoi { background: var(--ws-gold); }
</style>

@foreach($user->DonHang as $dh)
    @if(optional($dh->TinhTrang)->tinhtrang === 'Đã giao')
        @foreach($dh->DonHang_ChiTiet as $ct)
            @if($ct->sanpham_id && ! $danhGiaTheoSanPham->has($ct->sanpham_id))
                <div class="modal fade" id="danhGia{{ $dh->id }}_{{ $ct->sanpham_id }}" tabindex="-1"
                     aria-labelledby="danhGiaLabel{{ $dh->id }}_{{ $ct->sanpham_id }}" aria-hidden="true">
                    <div class="modal-dialog modal-dialog-centered">
                        <form method="POST" action="{{ route('user.danhgia.luu', $ct->sanpham_id) }}" class="modal-content">
                            @csrf
                            <div class="modal-header">
                                <h5 class="modal-title" id="danhGiaLabel{{ $dh->id }}_{{ $ct->sanpham_id }}">Đánh giá sản phẩm</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button>
                            </div>
                            <div class="modal-body">
                                <p class="fw-semibold mb-2">{{ $ct->tensanpham_snapshot ?: optional($ct->SanPham)->tensanpham }}</p>
                                <label class="form-label fw-semibold d-block text-center">Bạn chấm mấy sao cho sản phẩm này?</label>
                                <div class="star-rating d-flex flex-row-reverse justify-content-center gap-1 mb-3">
                                    @for($sao = 5; $sao >= 1; $sao--)
                                        <input type="radio" class="btn-check" name="sosao"
                                               id="sao{{ $dh->id }}_{{ $ct->sanpham_id }}_{{ $sao }}"
                                               value="{{ $sao }}" {{ $sao === 5 ? 'checked' : '' }}>
                                        <label class="star-label" for="sao{{ $dh->id }}_{{ $ct->sanpham_id }}_{{ $sao }}" title="{{ $sao }} sao"><i class="fas fa-star"></i></label>
                                    @endfor
                                </div>
                                <label for="binhluan{{ $dh->id }}_{{ $ct->sanpham_id }}" class="form-label fw-semibold">Nhận xét của bạn</label>
                                <textarea id="binhluan{{ $dh->id }}_{{ $ct->sanpham_id }}" name="binhluan" rows="3"
                                          class="form-control" maxlength="2000"
                                          placeholder="Chia sẻ cảm nhận về sản phẩm (không bắt buộc)..."></textarea>
                                <p class="small text-muted mt-2 mb-0">Đánh giá của bạn sẽ hiển thị ngay trên trang sản phẩm để khách hàng khác cùng xem.</p>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Để sau</button>
                                <button type="submit" class="btn btn-gold">Gửi đánh giá</button>
                            </div>
                        </form>
                    </div>
                </div>
            @endif
        @endforeach
    @endif
@endforeach
@endsection
