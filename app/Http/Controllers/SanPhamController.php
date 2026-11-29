<?php

namespace App\Http\Controllers;

use App\Exports\SanPhamExport;
use App\Imports\SanPhamImport;
use App\Models\ChatLieuDay;
use App\Models\HangSanXuat;
use App\Models\LoaiSanPham;
use App\Models\PhongCach;
use App\Models\SanPham;
use App\Services\StockReceiptService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx as XlsxWriter;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class SanPhamController extends Controller
{
    public function getDanhSach()
    {
        $sanpham = SanPham::all();

        return view('admin.sanpham.danhsach', compact('sanpham'));
    }

    public function getThem()
    {
        $loaisanpham = LoaiSanPham::all();
        $hangsanxuat = HangSanXuat::all();
        $chatlieuday = ChatLieuDay::orderBy('tenchatlieu')->get();
        $phongcach = PhongCach::orderBy('tenphongcach')->get();

        return view('admin.sanpham.them', compact('loaisanpham', 'hangsanxuat', 'chatlieuday', 'phongcach'));
    }

    public function postThem(Request $request)
    {
        $request->merge([
            'soluong' => str_replace('.', '', $request->input('soluong', '')),
            'dongia' => str_replace('.', '', $request->input('dongia', '')),
        ]);

        $request->validate([
            'loaisanpham_id' => 'required|exists:loaisanpham,id',
            'hangsanxuat_id' => 'required|exists:hangsanxuat,id',
            'tensanpham' => 'required|string|max:255|unique:sanpham,tensanpham',
            'soluong' => 'required|integer|min:0',
            'dongia' => 'required|numeric|min:0',
            'hinhanh' => 'required|image|mimes:jpeg,png,jpg,gif|max:2048',
            'giamgia' => ['required', 'integer', 'between:0,100'],
            'danhgia' => ['required', 'numeric', 'between:0,5'],
            'chatlieuday' => ['nullable', 'string', 'max:255'],
            'phongcach' => ['nullable', 'string', 'max:255'],
            'matkinh' => ['nullable', 'string', 'max:255'],
            'dochieunuoc' => ['nullable', 'string', 'max:255'],
        ]);

        $file = $request->file('hinhanh');
        $loaisanpham = LoaiSanPham::find($request->loaisanpham_id);
        $directory = $loaisanpham->tenloai_slug;
        $filename = Str::slug($request->tensanpham, '-').'.'.$file->getClientOriginalExtension();
        $path = $file->storeAs($directory, $filename, 'private');

        SanPham::create([
            'loaisanpham_id' => $request->loaisanpham_id,
            'hangsanxuat_id' => $request->hangsanxuat_id,
            'tensanpham' => $request->tensanpham,
            'tensanpham_slug' => Str::slug($request->tensanpham, '-'),
            'soluong' => $request->soluong,
            'dongia' => $request->dongia,
            'hinhanh' => $path,
            'motasanpham' => $request->motasanpham,
            'giamgia' => $request->giamgia,
            'danhgia' => $request->danhgia,
            'chatlieuday' => $request->chatlieuday,
            'phongcach' => $request->phongcach,
            'matkinh' => $request->matkinh,
            'dochieunuoc' => $request->dochieunuoc,
        ]);

        return redirect()->route('admin.sanpham.danhsach')->with('success', 'Thêm sản phẩm thành công.');
    }

    public function getSua(int $id)
    {
        $sanpham = SanPham::findOrFail($id);
        $loaisanpham = LoaiSanPham::all();
        $hangsanxuat = HangSanXuat::all();
        $chatlieuday = ChatLieuDay::orderBy('tenchatlieu')->get();
        $phongcach = PhongCach::orderBy('tenphongcach')->get();

        return view('admin.sanpham.sua', compact('sanpham', 'loaisanpham', 'hangsanxuat', 'chatlieuday', 'phongcach'));
    }

    public function postSua(Request $request, int $id)
    {
        $sanpham = SanPham::findOrFail($id);

        $request->merge([
            'soluong' => str_replace('.', '', $request->input('soluong', '')),
            'dongia' => str_replace('.', '', $request->input('dongia', '')),
        ]);

        $request->validate([
            'loaisanpham_id' => 'required|exists:loaisanpham,id',
            'hangsanxuat_id' => 'required|exists:hangsanxuat,id',
            'tensanpham' => 'required|string|max:255|unique:sanpham,tensanpham,'.$id,
            'soluong' => 'required|integer|min:0',
            'dongia' => 'required|numeric|min:0',
            'hinhanh' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            'giamgia' => ['required', 'integer', 'between:0,100'],
            'danhgia' => ['required', 'numeric', 'between:0,5'],
            'chatlieuday' => ['nullable', 'string', 'max:255'],
            'phongcach' => ['nullable', 'string', 'max:255'],
            'matkinh' => ['nullable', 'string', 'max:255'],
            'dochieunuoc' => ['nullable', 'string', 'max:255'],
        ]);

        $sanpham->loaisanpham_id = $request->loaisanpham_id;
        $sanpham->hangsanxuat_id = $request->hangsanxuat_id;
        $sanpham->tensanpham = $request->tensanpham;
        $sanpham->tensanpham_slug = Str::slug($request->tensanpham, '-');
        $sanpham->soluong = $request->soluong;
        $sanpham->dongia = $request->dongia;
        $sanpham->motasanpham = $request->motasanpham;
        $sanpham->giamgia = $request->giamgia;
        $sanpham->danhgia = $request->danhgia;
        $sanpham->chatlieuday = $request->chatlieuday;
        $sanpham->phongcach = $request->phongcach;
        $sanpham->matkinh = $request->matkinh;
        $sanpham->dochieunuoc = $request->dochieunuoc;

        if ($request->hasFile('hinhanh')) {
            if (! empty($sanpham->hinhanh)) {
                Storage::disk('private')->delete($sanpham->hinhanh);
            }

            $file = $request->file('hinhanh');
            $loaisanpham = LoaiSanPham::find($request->loaisanpham_id);
            $directory = $loaisanpham->tenloai_slug;
            $filename = Str::slug($request->tensanpham, '-').'.'.$file->getClientOriginalExtension();
            $sanpham->hinhanh = $file->storeAs($directory, $filename, 'private');
        }

        $sanpham->save();

        return redirect()->route('admin.sanpham.danhsach')->with('success', 'Cập nhật sản phẩm thành công.');
    }

    public function getXoa(int $id)
    {
        $sanpham = SanPham::findOrFail($id);

        if (! empty($sanpham->hinhanh)) {
            Storage::disk('private')->delete($sanpham->hinhanh);
        }

        $sanpham->delete();

        return redirect()->route('admin.sanpham.danhsach')->with('success', 'Xóa sản phẩm thành công.');
    }

    public function getNhap(): View
    {
        return view('admin.sanpham.nhap');
    }

    public function getMauNhap(): BinaryFileResponse
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('SanPham');

        $headers = [
            'Tên sản phẩm',
            'Loại máy',
            'Thương hiệu',
            'Số lượng',
            'Đơn giá',
            'Giảm giá (%)',
            'Đánh giá',
            'Mô tả',
            'Chất liệu dây',
            'Mặt kính',
            'Độ chịu nước',
        ];

        $sheet->fromArray($headers, null, 'A1');
        $sheet->getStyle('A1:K1')->getFont()->setBold(true);
        $sheet->getStyle('A1:K1')->getFill()
            ->setFillType(Fill::FILL_SOLID)
            ->getStartColor()->setARGB('FFE3C766');

        $tenloai = LoaiSanPham::query()->orderBy('tenloai')->value('tenloai') ?? 'Đồng hồ nam';
        $tenhang = HangSanXuat::query()->orderBy('tenhang')->value('tenhang') ?? 'Rolex';

        $sheet->fromArray([
            'Rolex Submariner Date',
            $tenloai,
            $tenhang,
            10,
            250000000,
            0,
            5,
            'Mô tả sản phẩm',
            'Thép không gỉ',
            'Sapphire',
            '300m',
        ], null, 'A2');

        foreach (range('A', 'K') as $column) {
            $sheet->getColumnDimension($column)->setAutoSize(true);
        }

        $tempFile = tempnam(sys_get_temp_dir(), 'mau-nhap-san-pham-');

        (new XlsxWriter($spreadsheet))->save($tempFile);
        $spreadsheet->disconnectWorksheets();

        return response()->download($tempFile, 'mau-nhap-san-pham.xlsx')->deleteFileAfterSend(true);
    }

    public function postNhap(Request $request): RedirectResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,xls', 'max:20480'],
        ], [
            'file.required' => 'Vui lòng chọn file cần nhập.',
            'file.mimes' => 'File phải có định dạng XLSX hoặc XLS.',
            'file.max' => 'File không được vượt quá 20MB.',
        ]);

        $import = new SanPhamImport(app(StockReceiptService::class));

        try {
            Excel::import($import, $request->file('file'));
        } catch (\Throwable $exception) {
            return back()->with('error', 'Không đọc được file: '.$exception->getMessage());
        }

        if (empty($import->rows)) {
            return back()->with('error', 'File không có dòng dữ liệu nào.');
        }

        session(['nhap_excel_sanpham' => $import->rows]);

        return redirect()->route('admin.sanpham.nhap.xemtruoc');
    }

    public function getNhapXemTruoc()
    {
        $rows = session('nhap_excel_sanpham');

        if (empty($rows)) {
            return redirect()->route('admin.sanpham.danhsach')
                ->with('error', 'Không có dữ liệu nhập để xem trước. Vui lòng chọn file lại.');
        }

        return view('admin.excel.xem-truoc', [
            'tieuDe' => 'Xem trước nhập Sản phẩm',
            'cot' => [
                ['key' => 'tensanpham', 'label' => 'Tên sản phẩm', 'width' => '220px'],
                ['key' => 'loaisanpham', 'label' => 'Loại máy'],
                ['key' => 'hangsanxuat', 'label' => 'Thương hiệu'],
                ['key' => 'dongia', 'label' => 'Đơn giá (đ)', 'type' => 'number'],
                ['key' => 'soluong', 'label' => 'Số lượng', 'type' => 'number'],
                ['key' => 'giamgia', 'label' => 'Giảm giá (%)', 'type' => 'number'],
                ['key' => 'danhgia', 'label' => 'Đánh giá (sao)', 'type' => 'number'],
                ['key' => 'chatlieuday', 'label' => 'Chất liệu dây'],
                ['key' => 'matkinh', 'label' => 'Mặt kính'],
                ['key' => 'dochieunuoc', 'label' => 'Độ chịu nước'],
                ['key' => 'motasanpham', 'label' => 'Mô tả', 'width' => '220px'],
            ],
            'rows' => $rows,
            'routeXacNhan' => route('admin.sanpham.nhap.xacnhan'),
            'routeHuy' => route('admin.sanpham.nhap.huy'),
            'routeQuayLai' => route('admin.sanpham.danhsach'),
        ]);
    }

    public function postNhapXacNhan(Request $request): RedirectResponse
    {
        if (empty(session('nhap_excel_sanpham'))) {
            return redirect()->route('admin.sanpham.danhsach')
                ->with('error', 'Không có dữ liệu nhập để xác nhận. Vui lòng chọn file lại.');
        }

        $import = new SanPhamImport(app(StockReceiptService::class));
        $daNhap = 0;
        $boQua = 0;

        foreach ((array) $request->input('rows', []) as $dong) {
            if (is_array($dong) && $import->luu($dong)) {
                $daNhap++;
            } else {
                $boQua++;
            }
        }

        session()->forget('nhap_excel_sanpham');

        $message = "Đã nhập {$daNhap} sản phẩm.";
        if ($boQua > 0) {
            $message .= " Bỏ qua {$boQua} dòng trùng tên hoặc thiếu dữ liệu.";
        }

        return redirect()->route('admin.sanpham.danhsach')
            ->with($daNhap > 0 ? 'success' : 'error', $message);
    }

    public function getNhapHuy(): RedirectResponse
    {
        session()->forget('nhap_excel_sanpham');

        return redirect()->route('admin.sanpham.danhsach')->with('success', 'Đã hủy nhập Excel.');
    }

    public function getXuat(): BinaryFileResponse
    {
        return Excel::download(new SanPhamExport, 'danh-sach-san-pham.xlsx');
    }
}
