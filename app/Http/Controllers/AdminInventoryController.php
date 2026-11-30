<?php

namespace App\Http\Controllers;

use App\Exports\PhieuNhapExport;
use App\Imports\PhieuNhapImport;
use App\Models\DangKyHangVe;
use App\Models\NhaCungCap;
use App\Models\PhieuNhap;
use App\Models\SanPham;
use App\Services\StockReceiptService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class AdminInventoryController extends Controller
{
    /**
     * Tiêm StockReceiptService — nơi tập trung toàn bộ logic nhập kho.
     */
    public function __construct(private readonly StockReceiptService $stockReceipts) {}

    /**
     * Trang quản lý kho: danh sách phiếu nhập, sản phẩm sắp hết hàng (tồn dưới 3) và khách đăng ký thông báo khi có hàng.
     */
    public function index(): View
    {
        $receipts = PhieuNhap::with(['NhaCungCap', 'User', 'ChiTiet.SanPham'])->latest('ngaynhap')->paginate(15);
        $lowStock = SanPham::with('HangSanXuat')->where('soluong', '<', 3)->orderBy('soluong')->get();

        $dangKyHangVe = DangKyHangVe::coBang()
            ? DangKyHangVe::with('SanPham')->latest()->take(15)->get()
            : collect();

        return view('admin.kho.index', compact('receipts', 'lowStock', 'dangKyHangVe'));
    }

    /**
     * Trang tạo phiếu nhập kho thủ công (có mục thêm nhanh các sản phẩm sắp hết hàng).
     */
    public function create(Request $request): View
    {
        $suppliers = NhaCungCap::where('trangthai', true)->orderBy('tennhacungcap')->get();
        $products = SanPham::query()
            ->orderByRaw('CASE WHEN soluong < 3 THEN 0 ELSE 1 END')
            ->orderBy('soluong')
            ->orderBy('tensanpham')
            ->get();

        $selectedProducts = collect($request->query('sanpham', []))
            ->map(fn ($id) => $products->firstWhere('id', (int) $id))
            ->filter()
            ->values();

        return view('admin.kho.create', compact('suppliers', 'products', 'selectedProducts'));
    }

    /**
     * Lưu phiếu nhập kho thủ công qua StockReceiptService::receive(): tồn kho tăng và giá bán được tính lại (giá nhập × 1,15) trong cùng một transaction.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'nhacungcap_id' => ['required', 'exists:nhacungcap,id'],
            'ngaynhap' => ['required', 'date'],
            'ghichu' => ['nullable', 'string', 'max:1000'],
            'sanpham_id' => ['required', 'array', 'min:1'],
            'sanpham_id.*' => ['required', 'distinct', 'exists:sanpham,id'],
            'soluong' => ['required', 'array'],
            'soluong.*' => ['required', 'integer', 'min:1'],
            'dongianhap' => ['required', 'array'],
            'dongianhap.*' => ['required', 'numeric', 'min:0'],
        ]);

        $items = [];
        foreach ($validated['sanpham_id'] as $index => $productId) {
            $items[] = [
                'sanpham_id' => (int) $productId,
                'soluong' => (int) $validated['soluong'][$index],
                'dongianhap' => (float) $validated['dongianhap'][$index],
            ];
        }

        $this->stockReceipts->receive(
            (int) $validated['nhacungcap_id'],
            $items,
            $validated['ngaynhap'],
            $validated['ghichu'] ?? null,
        );

        return redirect()->route('admin.kho.danhsach')->with('success', 'Đã nhập kho và cập nhật tồn sản phẩm.');
    }

    /**
     * Thêm nhanh một nhà cung cấp ngay trong trang nhập kho.
     */
    public function storeSupplier(Request $request)
    {
        $validated = $request->validate([
            'tennhacungcap' => ['required', 'string', 'max:255', 'unique:nhacungcap,tennhacungcap'],
            'email' => ['nullable', 'email', 'max:255'],
            'sodienthoai' => ['nullable', 'string', 'max:30'],
            'diachi' => ['nullable', 'string', 'max:255'],
        ]);

        NhaCungCap::create($validated);

        return back()->with('success', 'Đã thêm nhà cung cấp.');
    }

    /**
     * Tải file Excel nhập kho lên và đọc dữ liệu vào trang xem trước (chưa lưu).
     */
    public function postNhapExcel(Request $request): RedirectResponse
    {
        $request->validate([
            'nhacungcap_id' => ['required', 'exists:nhacungcap,id'],
            'ngaynhap' => ['required', 'date'],
            'ghichu' => ['nullable', 'string', 'max:1000'],
            'file' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:20480'],
        ], [
            'file.required' => 'Vui lòng chọn file cần nhập.',
            'file.mimes' => 'File phải có định dạng XLSX, XLS hoặc CSV.',
            'file.max' => 'File không được vượt quá 20MB.',
        ]);

        $import = new PhieuNhapImport;
        try {
            Excel::import($import, $request->file('file'));
        } catch (\Throwable $e) {
            return back()->with('error', 'Không đọc được file: '.$e->getMessage())->withInput();
        }

        if (empty($import->items)) {
            $msg = $import->errors ? implode('<br>', $import->errors) : 'File không có dòng dữ liệu hợp lệ.';

            return back()->with('error', $msg)->withInput();
        }

        session([
            'kho_nhap_excel' => [
                'nhacungcap_id' => (int) $request->nhacungcap_id,
                'ngaynhap' => $request->ngaynhap,
                'ghichu' => $request->ghichu ?? null,
                'items' => $import->items,
                'errors' => $import->errors,
            ],
        ]);

        return redirect()->route('admin.kho.nhap-excel-preview');
    }

    /**
     * Trang xem trước dữ liệu Excel nhập kho: chỉnh sửa số lượng và đơn giá từng dòng, xem tổng tiền trực tiếp trước khi xác nhận.
     */
    public function getNhapExcelPreview()
    {
        $data = session('kho_nhap_excel');

        if (! $data || empty($data['items'])) {
            return redirect()->route('admin.kho.them')->with('error', 'Không có dữ liệu nhập để xác nhận.');
        }

        $suppliers = NhaCungCap::where('trangthai', true)->orderBy('tennhacungcap')->get();
        $selectedSupplier = $suppliers->where('id', $data['nhacungcap_id'])->first();

        return view('admin.kho.nhap-excel-preview', compact('data', 'suppliers', 'selectedSupplier'));
    }

    /**
     * Xác nhận nhập kho từ dữ liệu đã xem trước, qua StockReceiptService::receive().
     */
    public function postXacNhanNhap(Request $request): RedirectResponse
    {
        $data = session('kho_nhap_excel');

        if (! $data || empty($data['items'])) {
            return redirect()->route('admin.kho.danhsach')->with('error', 'Không có dữ liệu nhập để xác nhận.');
        }

        // Số lượng và đơn giá lấy từ form xem trước (admin có thể đã sửa tay
        // hoặc xóa bớt dòng); sản phẩm phải thuộc đúng danh sách đã đọc từ file.
        $sanPhamHopLe = collect($data['items'])->pluck('sanpham_id')->all();
        $items = [];

        foreach ((array) $request->input('items', []) as $item) {
            $sanphamId = (int) ($item['sanpham_id'] ?? 0);
            $soLuong = (int) ($item['soluong'] ?? 0);
            $donGiaNhap = (float) ($item['dongianhap'] ?? 0);

            if (in_array($sanphamId, $sanPhamHopLe, true) && $soLuong >= 1 && $donGiaNhap >= 0) {
                $items[] = [
                    'sanpham_id' => $sanphamId,
                    'soluong' => $soLuong,
                    'dongianhap' => $donGiaNhap,
                ];
            }
        }

        if (empty($items)) {
            return back()->with('error', 'Không còn dòng hàng hợp lệ nào để nhập. Vui lòng kiểm tra lại số lượng và đơn giá.');
        }

        try {
            $this->stockReceipts->receive(
                $data['nhacungcap_id'],
                $items,
                $data['ngaynhap'],
                $data['ghichu'],
            );
        } catch (\Throwable $e) {
            return back()->with('error', 'Lỗi khi nhập kho: '.$e->getMessage());
        }

        session()->forget('kho_nhap_excel');

        return redirect()->route('admin.kho.danhsach')->with('success', 'Đã nhập kho từ file Excel và cập nhật tồn sản phẩm.');
    }

    /**
     * Xuất danh sách phiếu nhập kho ra file Excel.
     */
    public function getXuat(): BinaryFileResponse
    {
        return Excel::download(new PhieuNhapExport, 'danh-sach-phieu-nhap.xlsx');
    }

    /**
     * Hủy phiên nhập Excel kho đang chờ (xóa dữ liệu tạm trong session).
     */
    public function huyNhapExcel(): RedirectResponse
    {
        session()->forget('kho_nhap_excel');

        return redirect()->route('admin.kho.them')->with('success', 'Đã hủy nhập Excel.');
    }
}
