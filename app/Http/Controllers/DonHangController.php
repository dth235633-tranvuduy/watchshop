<?php

namespace App\Http\Controllers;

use App\Imports\DonHangImport;
use App\Models\DonHang;
use App\Models\DonHang_ChiTiet;
use App\Models\TinhTrang;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Color;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

class DonHangController extends Controller
{
    /**
     * Trang danh sách đơn hàng ở khu vực quản trị.
     */
    public function getDanhSach(Request $request)
    {
        $this->ensureDefaultStatuses();
        $filters = $request->validate([
            'from_date' => ['nullable', 'date'],
            'to_date' => ['nullable', 'date', 'after_or_equal:from_date'],
            'status' => ['nullable', 'integer', 'exists:tinhtrang,id'],
            'payment' => ['nullable', 'string', 'in:cod,bank'],
        ]);

        $donhang = $this->filteredOrders($filters)->get();
        $tinhtrang = TinhTrang::orderBy('id')->get();

        return view('admin.donhang.danhsach', compact('donhang', 'tinhtrang', 'filters'));
    }

    /**
     * Trang chỉnh sửa đơn hàng.
     */
    public function getSua(int $id)
    {
        $relations = ['User', 'TinhTrang', 'DonHang_ChiTiet.SanPham'];
        if (DonHang::coBangLichSu()) {
            $relations[] = 'LichSu.User';
        }
        $donhang = DonHang::with($relations)->findOrFail($id);
        $this->ensureDefaultStatuses();
        $tinhtrang = TinhTrang::all();

        return view('admin.donhang.sua', compact('donhang', 'tinhtrang'));
    }

    /**
     * Cập nhật thông tin người nhận của đơn hàng (họ tên, điện thoại, địa chỉ, ghi chú).
     */
    public function postSua(Request $request, int $id)
    {
        $donhang = DonHang::findOrFail($id);

        $validated = $request->validate([
            'dienthoaigiaohang' => ['required', 'string', 'max:20'],
            'diachigiaohang' => ['required', 'string', 'max:255'],
            'tennguoinhan' => ['required', 'string', 'max:255'],
            'ghichu' => ['nullable', 'string', 'max:1000'],
        ]);

        $donhang->tennguoinhan = $validated['tennguoinhan'];
        $donhang->dienthoaigiaohang = $validated['dienthoaigiaohang'];
        $donhang->diachigiaohang = $validated['diachigiaohang'];
        $donhang->ghichu = $validated['ghichu'] ?? null;
        $donhang->save();

        return redirect()->route('admin.donhang.danhsach')->with('success', 'Cập nhật đơn hàng thành công.');
    }

    /**
     * Đổi trạng thái đơn hàng kèm hệ quả kho và thanh toán: sang "Đã hủy" thì hoàn kho và trả lượt voucher (chặn nếu đơn đã thanh toán), rời "Đã hủy" thì trừ kho lại (chặn nếu thiếu hàng), đơn COD sang "Đã giao" thì ghi nhận đã thanh toán.
     */
    public function updateStatus(Request $request, int $id)
    {
        $validated = $request->validate([
            'tinhtrang_id' => ['required', 'integer', 'exists:tinhtrang,id'],
        ]);

        try {
            DB::transaction(function () use ($id, $validated): void {
                $donhang = DonHang::with(['TinhTrang', 'DonHang_ChiTiet'])
                    ->lockForUpdate()
                    ->findOrFail($id);

                if ((int) $validated['tinhtrang_id'] === (int) $donhang->tinhtrang_id) {
                    return;
                }

                $trangThaiCu = $donhang->TinhTrang?->tinhtrang;
                $trangThaiMoi = TinhTrang::findOrFail($validated['tinhtrang_id'])->tinhtrang;

                // Đơn đã thu tiền thì không hủy ở đây: muốn hủy phải đi kèm
                // hoàn tiền cho khách (xử lý qua mục Đổi trả).
                if ($trangThaiMoi === 'Đã hủy' && $donhang->da_thanh_toan) {
                    abort(422, 'Đơn hàng đã thanh toán không thể hủy. Nếu cần, hãy xử lý hoàn tiền qua mục Đổi trả.');
                }

                // Giữ bất biến của kho: đơn còn hiệu lực thì kho đã bị trừ,
                // đơn hủy thì kho đã được hoàn — chuyển trạng thái phải đi
                // kèm hoàn/trừ kho tương ứng, giống hệt khi khách tự hủy.
                if ($trangThaiMoi === 'Đã hủy') {
                    $donhang->hoanKhoVaTraVoucher();
                } elseif ($trangThaiCu === 'Đã hủy') {
                    $donhang->truKhoKhiMoLaiDon();
                }

                $donhang->update(['tinhtrang_id' => $validated['tinhtrang_id']]);
                $donhang->ghiLichSu(Auth::id(), 'Quản trị viên cập nhật trạng thái đơn hàng.');

                // Đơn COD được ghi nhận đã thanh toán ngay khi giao thành
                // công, vì tiền mặt được thu tại thời điểm giao hàng.
                if ($trangThaiMoi === 'Đã giao'
                    && $donhang->phuongthucthanhtoan === 'cod'
                    && ! $donhang->da_thanh_toan) {
                    $donhang->update(['da_thanh_toan' => true]);
                    $donhang->ghiLichSu(Auth::id(), 'Đã thu tiền mặt khi giao hàng (COD).', 'Đã thanh toán');
                }
            });
        } catch (\Throwable $exception) {
            if ($exception instanceof HttpExceptionInterface) {
                return back()->with('error', $exception->getMessage());
            }

            if ($exception instanceof \RuntimeException) {
                return back()->with('error', $exception->getMessage());
            }

            report($exception);

            return back()->with('error', 'Cập nhật tình trạng đơn hàng không thành công. Vui lòng thử lại.');
        }

        return back()->with('success', 'Đã cập nhật tình trạng đơn hàng.');
    }

    /**
     * Admin đối soát thanh toán chuyển khoản của khách.
     *
     * hanh_dong = xac_nhan: đã nhận được tiền → bật da_thanh_toan, tắt cờ chờ
     * xác nhận và ghi mốc "Đã thanh toán" vào lịch sử. (Lượt dùng voucher
     * được tính ngay từ lúc đơn được tạo, không tính ở bước này.)
     * hanh_dong = tu_choi: chưa nhận được tiền → tắt cờ chờ xác nhận để khách
     * kiểm tra và báo lại; đơn vẫn ở trạng thái chưa thanh toán.
     */
    public function postXacNhanThanhToan(Request $request, int $id)
    {
        $validated = $request->validate([
            'hanh_dong' => ['required', 'in:xac_nhan,tu_choi'],
        ]);

        if (! DonHang::coCotChoXacNhanThanhToan()) {
            return back()->with('error', 'Chưa thể xác nhận thanh toán: hãy chạy php artisan migrate để thêm cột chờ xác nhận thanh toán.');
        }

        $donhang = DonHang::with('TinhTrang')->findOrFail($id);

        if ($donhang->phuongthucthanhtoan !== 'bank') {
            return back()->with('error', 'Chỉ đơn chuyển khoản ngân hàng mới cần xác nhận thanh toán.');
        }

        if ($donhang->TinhTrang?->tinhtrang === 'Đã hủy') {
            return back()->with('error', 'Đơn hàng đã hủy không thể xác nhận thanh toán.');
        }

        if ($validated['hanh_dong'] === 'tu_choi') {
            if (! $donhang->cho_xac_nhan_thanh_toan) {
                return back()->with('error', 'Khách hàng chưa báo chuyển khoản cho đơn này.');
            }

            $donhang->update(['cho_xac_nhan_thanh_toan' => false]);
            $donhang->ghiLichSu(Auth::id(), 'Shop chưa nhận được tiền — khách vui lòng kiểm tra lại giao dịch.', 'Chưa thanh toán');

            return back()->with('success', 'Đã ghi nhận chưa nhận được tiền. Đơn quay về trạng thái chưa thanh toán.');
        }

        if ($donhang->da_thanh_toan) {
            return back()->with('success', 'Đơn hàng này đã được xác nhận thanh toán trước đó.');
        }

        DB::transaction(function () use ($id): void {
            $donhang = DonHang::lockForUpdate()->findOrFail($id);
            $donhang->update([
                'da_thanh_toan' => true,
                'cho_xac_nhan_thanh_toan' => false,
            ]);

            $donhang->ghiLichSu(Auth::id(), 'Shop đã xác nhận nhận được tiền chuyển khoản.', 'Đã thanh toán');
        });

        return back()->with('success', 'Đã xác nhận thanh toán cho đơn hàng.');
    }

    private function ensureDefaultStatuses(): void
    {
        foreach (DonHang::LUONG_TRANG_THAI as $status) {
            TinhTrang::firstOrCreate(['tinhtrang' => $status]);
        }
    }

    private function filteredOrders(array $filters)
    {
        $query = DonHang::with(['User', 'TinhTrang', 'DonHang_ChiTiet.SanPham'])
            ->latest();

        if (! empty($filters['from_date'])) {
            $query->whereDate('created_at', '>=', $filters['from_date']);
        }
        if (! empty($filters['to_date'])) {
            $query->whereDate('created_at', '<=', $filters['to_date']);
        }
        if (! empty($filters['status'])) {
            $query->where('tinhtrang_id', $filters['status']);
        }
        if (! empty($filters['payment'])) {
            $query->where('phuongthucthanhtoan', $filters['payment']);
        }

        return $query;
    }

    /**
     * Trang in hóa đơn bán hàng của một đơn (bản in tông đen — vàng, giá đã gồm VAT).
     */
    public function getIn(int $id)
    {
        $donhang = DonHang::with(['User', 'TinhTrang', 'Voucher', 'DonHang_ChiTiet.SanPham'])
            ->findOrFail($id);

        return view('admin.donhang.in', compact('donhang'));
    }

    /**
     * Xuất danh sách đơn hàng ra file Excel.
     */
    public function exportExcel(Request $request): StreamedResponse
    {
        $filters = $request->validate([
            'from_date' => ['nullable', 'date'],
            'to_date' => ['nullable', 'date', 'after_or_equal:from_date'],
            'status' => ['nullable', 'integer', 'exists:tinhtrang,id'],
            'payment' => ['nullable', 'string', 'in:cod,bank'],
        ]);

        $orders = $this->filteredOrders($filters)->get();
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Hoa don');

        $headers = [
            'Mã đơn',
            'Ngày đặt',
            'Khách hàng',
            'Người nhận',
            'Điện thoại',
            'Địa chỉ',
            'Phương thức thanh toán',
            'Tên sản phẩm',
            'Số lượng',
            'Đơn giá',
            'Thành tiền',
            'Giảm giá',
            'Tổng thanh toán',
            'Tình trạng',
            'Ghi chú',
            'Lý do hủy',
        ];
        $sheet->fromArray($headers, null, 'A1');

        $row = 2;
        foreach ($orders as $order) {
            $details = $order->DonHang_ChiTiet;
            if ($details->isEmpty()) {
                $details = collect([null]);
            }

            foreach ($details as $detail) {
                $productName = $detail?->tensanpham_snapshot
                    ?: $detail?->SanPham?->tensanpham
                    ?: 'Sản phẩm đã xóa';
                $quantity = $detail ? (int) $detail->soluongban : 0;
                $unitPrice = $detail ? (float) $detail->dongiaban : 0;
                $lineTotal = $quantity * $unitPrice;

                $sheet->fromArray([
                    '#'.$order->id,
                    optional($order->created_at)->format('d/m/Y H:i'),
                    optional($order->User)->name,
                    $order->tennguoinhan ?: optional($order->User)->name,
                    $order->dienthoaigiaohang,
                    $order->diachigiaohang,
                    $order->phuongthucthanhtoan === 'bank'
                        ? 'Chuyển khoản ngân hàng'
                        : 'Thanh toán khi nhận hàng (COD)',
                    $productName,
                    $quantity,
                    $unitPrice,
                    $lineTotal,
                    (float) $order->tiengiam,
                    (float) $order->tongtien,
                    optional($order->TinhTrang)->tinhtrang,
                    $order->ghichu,
                    $order->lydo_huy,
                ], null, 'A'.$row);
                $row++;
            }
        }

        $sheet->getStyle('A1:P1')->getFont()->setBold(true);
        $sheet->getStyle('A1:P1')->getFill()
            ->setFillType(Fill::FILL_SOLID)
            ->setStartColor(new Color('D9EAD3'));
        foreach (range('A', 'P') as $column) {
            $sheet->getColumnDimension($column)->setAutoSize(true);
        }
        $sheet->freezePane('A2');

        $fileName = 'hoa-don-'.now()->format('Ymd-His').'.xlsx';

        return response()->streamDownload(function () use ($spreadsheet): void {
            $writer = IOFactory::createWriter($spreadsheet, 'Xlsx');
            $writer->save('php://output');
        }, $fileName, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /**
     * Xóa đơn hàng — chỉ xóa được đơn đã hủy, để không làm lệch kho và không mất lịch sử, yêu cầu đổi trả của đơn đang hoạt động.
     */
    public function getXoa(int $id)
    {
        $donhang = DonHang::with('TinhTrang')->findOrFail($id);

        // Chỉ xóa được đơn đã hủy: đơn còn hiệu lực đã trừ kho và tính lượt
        // voucher, xóa thẳng sẽ làm lệch kho và mất toàn bộ lịch sử, yêu cầu
        // đổi trả của đơn. Muốn xóa một đơn, hãy hủy đơn đó trước.
        if ($donhang->TinhTrang?->tinhtrang !== 'Đã hủy') {
            return redirect()->route('admin.donhang.danhsach')
                ->with('error', 'Chỉ xóa được đơn hàng đã hủy. Hãy hủy đơn trước khi xóa để kho và lịch sử được xử lý đúng.');
        }

        // Xóa hết chi tiết đơn hàng trước để tránh lỗi ràng buộc khóa ngoại (foreign key)
        DonHang_ChiTiet::where('donhang_id', $id)->delete();

        $donhang->delete();

        return redirect()->route('admin.donhang.danhsach')->with('success', 'Xóa đơn hàng thành công.');
    }

    /**
     * Tải file Excel đơn hàng lên và đọc dữ liệu vào trang xem trước — chưa lưu vào cơ sở dữ liệu.
     */
    public function postNhap(Request $request): RedirectResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,xls', 'max:20480'],
        ], [
            'file.required' => 'Vui lòng chọn file cần nhập.',
            'file.mimes' => 'File phải có định dạng XLSX hoặc XLS.',
            'file.max' => 'File không được vượt quá 20MB.',
        ]);

        $import = new DonHangImport;

        try {
            Excel::import($import, $request->file('file'));
        } catch (\Throwable $exception) {
            return back()->with('error', 'Không đọc được file: '.$exception->getMessage());
        }

        if (empty($import->rows)) {
            return back()->with('error', 'File không có dòng dữ liệu nào.');
        }

        session(['nhap_excel_donhang' => $import->rows]);

        return redirect()->route('admin.donhang.nhap.xemtruoc');
    }

    /**
     * Trang xem trước dữ liệu Excel đơn hàng: hiển thị mọi dòng để chỉnh sửa trước khi lưu.
     */
    public function getNhapXemTruoc()
    {
        $rows = session('nhap_excel_donhang');

        if (empty($rows)) {
            return redirect()->route('admin.donhang.danhsach')
                ->with('error', 'Không có dữ liệu nhập để xem trước. Vui lòng chọn file lại.');
        }

        return view('admin.excel.xem-truoc', [
            'tieuDe' => 'Xem trước nhập Đơn hàng',
            'cot' => [
                ['key' => 'tennguoinhan', 'label' => 'Tên người nhận', 'width' => '170px'],
                ['key' => 'dienthoaigiaohang', 'label' => 'SĐT giao hàng'],
                ['key' => 'diachigiaohang', 'label' => 'Địa chỉ giao hàng', 'width' => '200px'],
                ['key' => 'tensanpham', 'label' => 'Tên sản phẩm', 'width' => '200px'],
                ['key' => 'soluong', 'label' => 'Số lượng', 'type' => 'number'],
                ['key' => 'dongia', 'label' => 'Đơn giá bán (đ) — 0 = giá web', 'type' => 'number'],
                ['key' => 'phuongthucthanhtoan', 'label' => 'Thanh toán (cod/bank)'],
                ['key' => 'tinhtrang', 'label' => 'Tình trạng'],
                ['key' => 'ghichu', 'label' => 'Ghi chú'],
            ],
            'rows' => $rows,
            'routeXacNhan' => route('admin.donhang.nhap.xacnhan'),
            'routeHuy' => route('admin.donhang.nhap.huy'),
            'routeQuayLai' => route('admin.donhang.danhsach'),
        ]);
    }

    /**
     * Xác nhận nhập Excel đơn hàng: lưu các dòng ở trang xem trước vào cơ sở dữ liệu.
     */
    public function postNhapXacNhan(Request $request): RedirectResponse
    {
        if (empty(session('nhap_excel_donhang'))) {
            return redirect()->route('admin.donhang.danhsach')
                ->with('error', 'Không có dữ liệu nhập để xác nhận. Vui lòng chọn file lại.');
        }

        $import = new DonHangImport;
        $daNhap = 0;
        $boQua = 0;

        foreach ((array) $request->input('rows', []) as $dong) {
            if (is_array($dong) && $import->luu($dong)) {
                $daNhap++;
            } else {
                $boQua++;
            }
        }

        session()->forget('nhap_excel_donhang');

        $message = "Đã nhập {$daNhap} đơn hàng.";
        if ($boQua > 0) {
            $message .= " Bỏ qua {$boQua} dòng thiếu dữ liệu, sản phẩm chưa có hoặc không đủ tồn kho.";
        }

        return redirect()->route('admin.donhang.danhsach')
            ->with($daNhap > 0 ? 'success' : 'error', $message);
    }

    /**
     * Hủy phiên nhập Excel đơn hàng đang chờ (xóa dữ liệu tạm trong session).
     */
    public function getNhapHuy(): RedirectResponse
    {
        session()->forget('nhap_excel_donhang');

        return redirect()->route('admin.donhang.danhsach')->with('success', 'Đã hủy nhập Excel.');
    }
}
