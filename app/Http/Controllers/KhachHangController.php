<?php

namespace App\Http\Controllers;

use App\Mail\DatHangThanhCongEmail;
use App\Models\DanhGia;
use App\Models\DonHang;
use App\Models\DonHang_ChiTiet;
use App\Models\SanPham;
use App\Models\TinhTrang;
use App\Models\User;
use App\Models\Voucher;
use App\Models\YeuCauDoiTra;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

class KhachHangController extends Controller
{
    /**
     * Áp middleware đăng nhập cho mọi trang tài khoản, trừ các bước đặt hàng và áp mã giảm giá vốn mở cho khách vãng lai.
     */
    public function __construct()
    {
        // Đặt hàng và áp mã giảm giá mở cho khách vãng lai; các trang tài khoản vẫn bắt đăng nhập.
        $this->middleware('auth')->except(['getDatHang', 'postDatHang', 'getDatHangThanhCong', 'postApDungVoucher']);
    }

    /**
     * Trang tổng quan tài khoản của khách hàng.
     */
    public function getHome()
    {
        /** @var User $user */
        $user = Auth::user();

        if (! $user) {
            return redirect()->route('login')->with('error', 'Vui lòng đăng nhập.');
        }

        $user->load(['DonHang' => function ($query): void {
            $query->with(['TinhTrang', 'DonHang_ChiTiet.SanPham'])->latest();
        }]);

        return view('user.home', compact('user'));
    }

    /**
     * Trang hồ sơ cá nhân của khách hàng.
     */
    public function getHoSo()
    {
        /** @var User $user */
        $user = Auth::user();

        if (! $user) {
            return redirect()->route('login')->with('error', 'Vui lòng đăng nhập.');
        }

        $user->load('DonHang');

        return view('user.home', compact('user'));
    }

    /**
     * Trang đổi mật khẩu.
     */
    public function getDoiMatKhau()
    {
        return view('user.doimatkhau');
    }

    /**
     * Trang danh sách đơn hàng của khách hàng, kèm trạng thái đổi/trả mới nhất của từng đơn.
     */
    public function getDonHang()
    {
        /** @var User $user */
        $user = Auth::user();

        if (! $user) {
            return redirect()->route('login')->with('error', 'Vui lòng đăng nhập.');
        }

        $user->load(['DanhGia', 'DonHang' => function ($query): void {
            $relations = ['TinhTrang', 'DonHang_ChiTiet.SanPham'];
            if (DonHang::coBangLichSu()) {
                $relations[] = 'LichSu';
            }
            if (YeuCauDoiTra::coBang()) {
                $relations[] = 'YeuCauDoiTra.ChiTiet';
            }
            $query->with($relations)
                ->latest();
        }]);

        return view('user.donhang', compact('user'));
    }

    /**
     * Trang thanh toán: hiển thị giỏ hàng với giá đã làm mới và kiểm tra lại mã giảm giá trong phiên trước khi cho đặt hàng.
     */
    public function getDatHang()
    {
        $cart = session()->get('cart', []);

        if (empty($cart)) {
            return redirect()->route('frontend.giohang')
                ->with('error', 'Giỏ hàng đang trống.');
        }

        // Khách vãng lai được đặt hàng không cần đăng nhập; $user chỉ dùng để điền sẵn thông tin.
        $user = Auth::user();

        $cart = $this->lamMoiGiaGioHang($cart);
        $subtotal = collect($cart)->sum(fn (array $item): float => $item['price'] * $item['qty']);
        $voucher = session('voucher');
        $discount = 0;

        // Mã đã lưu trong phiên có thể không còn hợp lệ với người đang xem
        // (đổi tài khoản, sai đối tượng, đã dùng rồi) — kiểm tra lại trước khi hiển thị.
        if ($voucher) {
            $voucherModel = Voucher::find($voucher['id'] ?? null);
            if (! $voucherModel || ! $voucherModel->isUsable($subtotal) || $voucherModel->lyDoKhongApDungCho(Auth::user())) {
                session()->forget('voucher');
                $voucher = null;
            } else {
                // Tính lại số tiền giảm theo đúng tổng tiền hiện tại (mã giảm
                // theo % sẽ sai nếu vẫn dùng số đã lưu lúc áp mã).
                $discount = $voucherModel->discountFor($subtotal);
            }
        }
        $shipping = 0;
        // Giá bán đã bao gồm VAT và các phí (giá được tính từ giá nhập × 1,15
        // khi nhập kho) nên trang thanh toán không cộng thêm thuế nữa —
        // khách chỉ trả đúng tổng tiền hàng trừ giảm giá và phí vận chuyển.
        $total = max(0, $subtotal - $discount + $shipping);

        return view('user.dathang', compact('cart', 'subtotal', 'discount', 'shipping', 'total', 'voucher', 'user'));
    }

    /**
     * Cập nhật lại giá (và tên) của từng dòng giỏ theo dữ liệu sản phẩm
     * hiện tại rồi ghi lại vào session, để số tiền khách nhìn thấy ở giỏ
     * hàng và trang thanh toán luôn là số tiền sẽ bị tính khi đặt hàng —
     * kể cả khi giá sản phẩm đã thay đổi sau lúc thêm vào giỏ.
     *
     * @param  array<int, array<string, mixed>>  $cart
     * @return array<int, array<string, mixed>>
     */
    private function lamMoiGiaGioHang(array $cart): array
    {
        $sanPhamMap = SanPham::whereIn('id', array_column($cart, 'product_id'))->get()->keyBy('id');

        foreach ($cart as $key => $item) {
            $sanpham = $sanPhamMap[$item['product_id'] ?? 0] ?? null;

            if ($sanpham) {
                $cart[$key]['price'] = round((float) $sanpham->dongia * (100 - (int) $sanpham->giamgia) / 100, 2);
                $cart[$key]['name'] = $sanpham->tensanpham;
            }
        }

        session()->put('cart', $cart);

        return $cart;
    }

    /**
     * Áp một mã giảm giá vào phiên mua hàng sau khi kiểm tra điều kiện đơn tối thiểu, đối tượng áp dụng và giới hạn lượt dùng.
     */
    public function postApDungVoucher(Request $request)
    {
        $request->validate(['code' => ['required', 'string', 'max:50']]);
        $cart = session('cart', []);
        $subtotal = collect($cart)->sum(fn (array $item): float => $item['price'] * $item['qty']);
        $voucher = Voucher::where('code', strtoupper(trim($request->string('code')->toString())))->first();

        if (! $voucher) {
            return back()->with('error', 'Không tìm thấy mã giảm giá này.');
        }
        if (! $voucher->isUsable($subtotal)) {
            return back()->with('error', $voucher->unavailableReason($subtotal) ?? 'Mã giảm giá chưa thể áp dụng.');
        }

        if ($lyDoDoiTuong = $voucher->lyDoKhongApDungCho(Auth::user())) {
            return back()->with('error', $lyDoDoiTuong);
        }

        session()->put('voucher', [
            'id' => $voucher->id,
            'code' => $voucher->code,
            'discount' => $voucher->discountFor($subtotal),
        ]);

        return back()->with('success', 'Đã áp dụng mã giảm giá.');
    }

    /**
     * Đăng đánh giá sản phẩm của khách hàng (đánh giá hiển thị ngay trên trang sản phẩm).
     */
    public function postDanhGia(Request $request, int $sanphamId)
    {
        $validated = $request->validate([
            'sosao' => ['required', 'integer', 'between:1,5'],
            'binhluan' => ['nullable', 'string', 'max:2000'],
        ]);
        DanhGia::create([
            'sanpham_id' => $sanphamId,
            'user_id' => Auth::id(),
            'sosao' => $validated['sosao'],
            'binhluan' => $validated['binhluan'] ?? null,
            'trangthai' => 'hien_thi',
        ]);

        return back()->with('success', 'Cảm ơn bạn! Đánh giá đã được đăng lên trang sản phẩm.');
    }

    /**
     * Tạo đơn hàng từ giỏ hàng: khóa và định giá lại từng sản phẩm theo giá hiện tại, trừ tồn kho, tính lượt dùng voucher, gửi email xác nhận cho khách có tài khoản — toàn bộ trong một transaction.
     */
    public function postDatHang(Request $request)
    {
        $validated = $request->validate([
            'tennguoinhan' => ['required', 'string', 'max:255'],
            'dienthoaigiaohang' => ['required', 'string', 'max:255'],
            'diachigiaohang' => ['required', 'string', 'max:255'],
            'ghichu' => ['nullable', 'string', 'max:1000'],
            'phuongthucthanhtoan' => ['required', 'string', 'in:cod,bank'],
        ]);

        $cart = session()->get('cart', []);

        if (empty($cart)) {
            return redirect()->route('frontend.giohang')
                ->with('error', 'Giỏ hàng đang trống.');
        }

        try {
            DB::beginTransaction();

            // Định giá lại toàn bộ giỏ theo giá HIỆN TẠI của sản phẩm, đồng
            // thời khóa dòng tồn kho: tổng tiền của đơn luôn khớp với tổng
            // các dòng chi tiết, kể cả khi giá đã thay đổi (ví dụ sau một
            // phiếu nhập) từ lúc khách thêm sản phẩm vào giỏ.
            $dongSanPham = [];
            $subtotal = 0.0;

            foreach ($cart as $item) {
                $soluong = (int) ($item['qty'] ?? 0);
                $sanpham = SanPham::whereKey($item['product_id'] ?? null)
                    ->lockForUpdate()
                    ->first();

                if (! $sanpham || $soluong < 1 || $sanpham->soluong < $soluong) {
                    DB::rollBack();

                    return back()->withInput()->with('error', 'Sản phẩm "'.($item['name'] ?? 'không xác định').'" không đủ số lượng tồn kho. Vui lòng kiểm tra lại giỏ hàng.');
                }

                $dongiaban = round((float) $sanpham->dongia * (100 - (int) $sanpham->giamgia) / 100, 2);
                $dongSanPham[] = [$sanpham, $soluong, $dongiaban];
                $subtotal += $dongiaban * $soluong;
            }

            $donhang = new DonHang;
            $donhang->user_id = Auth::id();
            $status = TinhTrang::firstOrCreate(['tinhtrang' => 'Chờ xác nhận']);
            $donhang->tinhtrang_id = $status->id;
            $donhang->da_thanh_toan = false;
            $voucherData = session('voucher');
            $voucher = $voucherData ? Voucher::lockForUpdate()->find($voucherData['id']) : null;
            // Kiểm tra lại đối tượng áp dụng ngay lúc đặt hàng: phiên áp mã và
            // tài khoản đặt hàng có thể khác nhau (áp mã lúc chưa đăng nhập...).
            $voucherHopLe = $voucher
                && $voucher->isUsable($subtotal)
                && ! $voucher->lyDoKhongApDungCho(Auth::user());
            $voucherBiGo = $voucherData && ! $voucherHopLe;
            $discount = $voucherHopLe ? $voucher->discountFor($subtotal) : 0;
            $shipping = 0;
            $donhang->voucher_id = $voucherHopLe ? $voucher->id : null;
            $donhang->tiengiam = $discount;
            // Giá bán đã gồm VAT và các phí — tổng tiền không cộng thêm thuế.
            $donhang->tongtien = max(0, $subtotal - $discount + $shipping);
            $donhang->tennguoinhan = $validated['tennguoinhan'];
            $donhang->dienthoaigiaohang = $validated['dienthoaigiaohang'];
            $donhang->diachigiaohang = $validated['diachigiaohang'];
            $donhang->ghichu = $validated['ghichu'] ?? null;
            $donhang->phuongthucthanhtoan = $validated['phuongthucthanhtoan'];
            $donhang->save();
            $donhang->ghiLichSu(Auth::id(), 'Đơn hàng được tạo.');

            foreach ($dongSanPham as [$sanpham, $soluong, $dongiaban]) {
                $chitiet = new DonHang_ChiTiet;
                $chitiet->donhang_id = $donhang->id;
                $chitiet->sanpham_id = $sanpham->id;
                $chitiet->tensanpham_snapshot = $sanpham->tensanpham;
                $chitiet->soluongban = $soluong;
                $chitiet->dongiaban = $dongiaban;
                $chitiet->save();

                $sanpham->decrement('soluong', $soluong);
            }

            // Lượt dùng voucher được tính ngay khi đơn được tạo thành công
            // (và được trả lại khi đơn bị hủy — xem hoanKhoVaTraVoucher) để
            // giới hạn tổng lượt dùng của mã luôn có hiệu lực, kể cả với
            // đơn COD hoặc đơn chuyển khoản chưa được xác nhận tiền.
            if ($voucherHopLe) {
                $voucher->increment('daludung');
            }

            DB::commit();
            session()->forget('cart');
            session()->forget('voucher');
            session()->flash('latest_order_id', $donhang->id);

            // Gởi email xác nhận đặt hàng cho khách có tài khoản (khách
            // vãng lai không có email). Lỗi gởi mail không làm hỏng đơn.
            if (Auth::check() && Auth::user()->email) {
                try {
                    Mail::to(Auth::user()->email)->send(new DatHangThanhCongEmail($donhang->load('DonHang_ChiTiet')));
                } catch (Throwable $mailException) {
                    report($mailException);
                }
            }

            $redirect = redirect()->route('user.dathangthanhcong');

            if ($voucherBiGo) {
                $redirect->with('warning', 'Mã giảm giá đã được gỡ khỏi đơn vì không áp dụng cho tài khoản hiện tại của bạn.');
            }

            return $redirect;
        } catch (Throwable $exception) {
            DB::rollBack();

            report($exception);

            return back()->withInput()->with('error', 'Đặt hàng không thành công. Vui lòng thử lại.');
        }
    }

    /**
     * Trang sau khi đặt hàng thành công; với đơn chuyển khoản chưa thanh toán, đây là màn hình thanh toán (mã VietQR kèm mã đơn, đếm ngược 15 phút, nút báo đã chuyển khoản).
     */
    public function getDatHangThanhCong()
    {
        session()->forget('cart');
        session()->forget('voucher');

        $orderId = session('latest_order_id');
        $order = null;

        if ($orderId) {
            $query = DonHang::with('TinhTrang');
            // Khách có tài khoản chỉ xem được đơn của mình; khách vãng lai xem theo phiên đặt hàng.
            if (Auth::check()) {
                $query->where('user_id', Auth::id());
            }
            $order = $query->find($orderId);
        } elseif (Auth::check()) {
            $order = DonHang::with('TinhTrang')
                ->where('user_id', Auth::id())
                ->where('phuongthucthanhtoan', 'bank')
                ->latest('id')
                ->first();
        }

        return view('user.dathangthanhcong', compact('order'));
    }

    /**
     * Khách bấm "Tôi đã chuyển khoản" cho đơn thanh toán qua ngân hàng.
     *
     * Đây mới chỉ là lời báo của khách: đơn chuyển sang trạng thái chờ xác
     * nhận (cho_xac_nhan_thanh_toan) chứ CHƯA tính là đã thanh toán. Chỉ khi
     * admin đối soát và xác nhận đã nhận tiền (DonHangController::postXacNhanThanhToan)
     * thì da_thanh_toan mới bật. (Lượt dùng voucher được tính ngay từ lúc
     * đơn được tạo, không chờ tới bước này.)
     */
    public function postThanhToan(int $id)
    {
        if (! DonHang::coCotChoXacNhanThanhToan()) {
            return back()->with('error', 'Tính năng xác nhận thanh toán chưa sẵn sàng. Vui lòng thử lại sau.');
        }

        try {
            DB::transaction(function () use ($id): void {
                $order = DonHang::where('user_id', Auth::id())
                    ->with('TinhTrang')
                    ->lockForUpdate()
                    ->findOrFail($id);

                if ($order->TinhTrang?->tinhtrang === 'Đã hủy') {
                    abort(422, 'Đơn hàng đã hủy không thể thanh toán.');
                }

                if ($order->phuongthucthanhtoan !== 'bank') {
                    abort(422, 'Đơn thanh toán khi nhận hàng (COD) không cần báo chuyển khoản.');
                }

                if ($order->da_thanh_toan || $order->cho_xac_nhan_thanh_toan) {
                    return;
                }

                $order->update(['cho_xac_nhan_thanh_toan' => true]);
                $order->ghiLichSu(Auth::id(), 'Khách hàng báo đã chuyển khoản, chờ shop đối soát.', 'Chờ xác nhận thanh toán');
            });
        } catch (Throwable $exception) {
            if ($exception instanceof HttpExceptionInterface) {
                return back()->with('error', $exception->getMessage());
            }

            report($exception);

            return back()->with('error', 'Không ghi nhận được. Vui lòng thử lại.');
        }

        return back()->with('success', 'Đã ghi nhận! Shop sẽ đối soát giao dịch và xác nhận thanh toán cho bạn.');
    }

    /**
     * Khách hủy đơn của mình (chỉ khi chưa thanh toán và chưa giao): hoàn tồn kho và trả lượt voucher qua DonHang::hoanKhoVaTraVoucher().
     */
    public function postHuyDon(Request $request, int $id)
    {
        $validated = $request->validate([
            'lydo_huy' => ['required', 'string', 'max:1000'],
        ]);

        try {
            DB::transaction(function () use ($id, $validated): void {
                $order = DonHang::where('user_id', Auth::id())
                    ->with('TinhTrang')
                    ->with('DonHang_ChiTiet')
                    ->lockForUpdate()
                    ->findOrFail($id);

                if ($order->da_thanh_toan) {
                    abort(422, 'Đơn hàng đã thanh toán không thể hủy.');
                }
                if ($order->TinhTrang?->tinhtrang === 'Đã hủy') {
                    return;
                }
                if (in_array($order->TinhTrang?->tinhtrang, ['Đang giao', 'Đã giao'], true)) {
                    abort(422, 'Đơn hàng đang được giao hoặc đã giao nên không thể hủy.');
                }

                $cancelledStatus = TinhTrang::firstOrCreate(['tinhtrang' => 'Đã hủy']);
                $order->hoanKhoVaTraVoucher();

                $order->update([
                    'tinhtrang_id' => $cancelledStatus->id,
                    'lydo_huy' => trim($validated['lydo_huy']),
                ]);
                $order->ghiLichSu(Auth::id(), 'Khách hàng hủy đơn. Lý do: '.trim($validated['lydo_huy']));
            });
        } catch (Throwable $exception) {
            if ($exception instanceof HttpExceptionInterface) {
                return back()->with('error', $exception->getMessage());
            }

            report($exception);

            return back()->with('error', 'Hủy đơn hàng không thành công. Vui lòng thử lại.');
        }

        return back()->with('success', 'Đã hủy đơn hàng và hoàn lại tồn kho.');
    }

    /**
     * Khách gửi yêu cầu đổi/trả cho đơn đã giao trong vòng 7 ngày; yêu cầu trả hàng bắt buộc kèm thông tin tài khoản ngân hàng để nhận tiền hoàn.
     */
    public function postDoiTra(Request $request, int $id)
    {
        if (! YeuCauDoiTra::coBang()) {
            return back()->with('error', 'Tính năng đổi/trả chưa sẵn sàng. Vui lòng thử lại sau.');
        }

        $validated = $request->validate([
            'loai' => ['required', 'string', 'in:'.implode(',', array_keys(YeuCauDoiTra::LOAI))],
            'lydo' => ['required', 'string', 'max:1000'],
            'soluong' => ['required', 'array'],
            'soluong.*' => ['nullable', 'integer', 'min:0'],
            // Trả hàng hoàn tiền bắt buộc có thông tin nhận tiền; đổi hàng thì không cần.
            'sdt_hoan_tien' => ['required_if:loai,tra', 'nullable', 'string', 'max:20'],
            'ngan_hang' => ['required_if:loai,tra', 'nullable', 'string', 'max:100'],
            'so_tai_khoan' => ['required_if:loai,tra', 'nullable', 'string', 'max:30'],
            'ten_chu_tai_khoan' => ['required_if:loai,tra', 'nullable', 'string', 'max:100'],
            'ghichu_hoan_tien' => ['nullable', 'string', 'max:1000'],
        ], [
            'sdt_hoan_tien.required_if' => 'Vui lòng nhập số điện thoại liên hệ để cửa hàng hoàn tiền.',
            'ngan_hang.required_if' => 'Vui lòng nhập tên ngân hàng nhận tiền hoàn.',
            'so_tai_khoan.required_if' => 'Vui lòng nhập số tài khoản nhận tiền hoàn.',
            'ten_chu_tai_khoan.required_if' => 'Vui lòng nhập tên chủ tài khoản nhận tiền hoàn.',
        ]);

        try {
            DB::transaction(function () use ($id, $validated): void {
                $order = DonHang::where('user_id', Auth::id())
                    ->with('TinhTrang')
                    ->with('DonHang_ChiTiet')
                    ->lockForUpdate()
                    ->findOrFail($id);

                if ($order->TinhTrang?->tinhtrang !== 'Đã giao') {
                    abort(422, 'Chỉ đơn hàng đã giao mới có thể yêu cầu đổi/trả.');
                }
                if (! $order->conHanDoiTra()) {
                    abort(422, 'Đơn hàng đã quá hạn '.YeuCauDoiTra::SO_NGAY_DUOC_DOI_TRA.' ngày đổi/trả kể từ ngày giao.');
                }

                $chiTietChon = [];
                foreach ($order->DonHang_ChiTiet as $detail) {
                    $soLuongMuon = (int) ($validated['soluong'][$detail->id] ?? 0);
                    if ($soLuongMuon <= 0 || ! $detail->sanpham_id) {
                        continue;
                    }
                    $soLuongConLai = $detail->soluongban - $order->soLuongDaYeuCauDoiTra((int) $detail->sanpham_id);
                    if ($soLuongMuon > $soLuongConLai) {
                        abort(422, 'Số lượng đổi/trả của sản phẩm "'.($detail->tensanpham_snapshot ?: 'không rõ').'" vượt quá số lượng còn được đổi/trả ('.$soLuongConLai.').');
                    }
                    $chiTietChon[] = [$detail, $soLuongMuon];
                }

                if ($chiTietChon === []) {
                    abort(422, 'Vui lòng chọn ít nhất một sản phẩm để đổi/trả.');
                }

                $laTraHang = $validated['loai'] === 'tra';
                $yeuCau = YeuCauDoiTra::create([
                    'donhang_id' => $order->id,
                    'user_id' => Auth::id(),
                    'loai' => $validated['loai'],
                    'lydo' => trim($validated['lydo']),
                    'sdt_hoan_tien' => $laTraHang ? trim((string) $validated['sdt_hoan_tien']) : null,
                    'ngan_hang' => $laTraHang ? trim((string) $validated['ngan_hang']) : null,
                    'so_tai_khoan' => $laTraHang ? trim((string) $validated['so_tai_khoan']) : null,
                    'ten_chu_tai_khoan' => $laTraHang ? trim((string) $validated['ten_chu_tai_khoan']) : null,
                    'ghichu_hoan_tien' => $laTraHang && ! blank($validated['ghichu_hoan_tien'] ?? null) ? trim($validated['ghichu_hoan_tien']) : null,
                    'trangthai' => 'cho_duyet',
                ]);

                foreach ($chiTietChon as [$detail, $soLuongMuon]) {
                    $yeuCau->ChiTiet()->create([
                        'sanpham_id' => $detail->sanpham_id,
                        'tensanpham_snapshot' => $detail->tensanpham_snapshot,
                        'soluong' => $soLuongMuon,
                        'dongia' => $detail->dongiaban,
                    ]);
                }

                $order->ghiLichSu(Auth::id(), 'Khách hàng gửi yêu cầu '.($validated['loai'] === 'doi' ? 'đổi hàng' : 'trả hàng').' #'.$yeuCau->id.'. Lý do: '.trim($validated['lydo']));
            });
        } catch (Throwable $exception) {
            if ($exception instanceof HttpExceptionInterface) {
                return back()->with('error', $exception->getMessage());
            }

            report($exception);

            return back()->with('error', 'Gửi yêu cầu đổi/trả không thành công. Vui lòng thử lại.');
        }

        return back()->with('success', 'Đã gửi yêu cầu đổi/trả. Cửa hàng sẽ xem xét và phản hồi sớm nhất.');
    }

    /**
     * Khách hủy một yêu cầu đổi/trả đang chờ duyệt của mình, giải phóng số lượng sản phẩm đã giữ cho yêu cầu đó.
     */
    public function patchHuyYeuCauDoiTra(int $id, int $yeuCauId)
    {
        if (! YeuCauDoiTra::coBang()) {
            return back()->with('error', 'Tính năng đổi/trả chưa sẵn sàng. Vui lòng thử lại sau.');
        }

        try {
            DB::transaction(function () use ($id, $yeuCauId): void {
                $yeuCau = YeuCauDoiTra::where('user_id', Auth::id())
                    ->where('donhang_id', $id)
                    ->lockForUpdate()
                    ->findOrFail($yeuCauId);

                if ($yeuCau->trangthai !== 'cho_duyet') {
                    abort(422, 'Chỉ hủy được yêu cầu đang chờ duyệt.');
                }

                $yeuCau->update(['trangthai' => 'da_huy']);
                $yeuCau->DonHang->ghiLichSu(Auth::id(), 'Khách hàng đã hủy yêu cầu đổi/trả #'.$yeuCau->id.'.');
            });
        } catch (Throwable $exception) {
            if ($exception instanceof HttpExceptionInterface) {
                return back()->with('error', $exception->getMessage());
            }

            report($exception);

            return back()->with('error', 'Hủy yêu cầu đổi/trả không thành công. Vui lòng thử lại.');
        }

        return back()->with('success', 'Đã hủy yêu cầu đổi/trả.');
    }

    /**
     * Cập nhật hồ sơ cá nhân của khách hàng.
     */
    public function postHoSo(Request $request)
    {
        /** @var User $user */
        $user = Auth::user();

        if (! $user) {
            return redirect()->route('login')->with('error', 'Vui lòng đăng nhập.');
        }

        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email,'.$user->id,
        ]);

        $user->name = $request->name;
        $user->email = $request->email;
        $user->save();

        return redirect()->route('user.home')->with('success', 'Cập nhật hồ sơ thành công.');
    }

    /**
     * Đổi mật khẩu sau khi kiểm tra đúng mật khẩu hiện tại.
     */
    public function postDoiMatKhau(Request $request)
    {
        /** @var User $user */
        $user = Auth::user();

        if (! $user) {
            return redirect()->route('login')->with('error', 'Vui lòng đăng nhập.');
        }

        $request->validate([
            'old_password' => 'required',
            'new_password' => 'required|string|min:6|confirmed',
        ]);

        if (! Hash::check($request->old_password, $user->password)) {
            return back()->withErrors(['old_password' => 'Mật khẩu cũ không chính xác.']);
        }

        $user->password = Hash::make($request->new_password);
        $user->save();

        return redirect()->route('user.home')->with('success', 'Đổi mật khẩu thành công.');
    }

    /**
     * Đăng xuất khỏi tài khoản khách hàng.
     */
    public function postDangXuat(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('frontend.home')->with('success', 'Bạn đã đăng xuất thành công.');
    }
}
