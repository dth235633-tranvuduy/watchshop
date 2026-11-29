<?php

namespace App\Http\Controllers;

use App\Exports\LoaiSanPhamExport;
use App\Imports\LoaiSanPhamImport;
use App\Models\LoaiSanPham;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class LoaiSanPhamController extends Controller
{
    public function getDanhSach()
    {
        $loaisanpham = LoaiSanPham::all();

        return view('admin.loaisanpham.danhsach', compact('loaisanpham'));
    }

    public function getThem()
    {
        return view('admin.loaisanpham.them');
    }

    public function postThem(Request $request)
    {
        $request->validate([
            'tenloai' => 'required|unique:loaisanpham,tenloai',
        ]);

        LoaiSanPham::create([
            'tenloai' => $request->tenloai,
            'tenloai_slug' => Str::slug($request->tenloai, '-'),
        ]);

        return redirect()->route('admin.loaisanpham.danhsach')->with('success', 'Thêm loại máy thành công.');
    }

    public function getSua(int $id)
    {
        $loaisanpham = LoaiSanPham::findOrFail($id);

        return view('admin.loaisanpham.sua', compact('loaisanpham'));
    }

    public function postSua(Request $request, int $id)
    {
        $loaisanpham = LoaiSanPham::findOrFail($id);

        $request->validate([
            'tenloai' => 'required|unique:loaisanpham,tenloai,'.$id,
        ]);

        $loaisanpham->tenloai = $request->tenloai;
        $loaisanpham->tenloai_slug = Str::slug($request->tenloai, '-');
        $loaisanpham->save();

        return redirect()->route('admin.loaisanpham.danhsach')->with('success', 'Cập nhật loại máy thành công.');
    }

    public function getXoa(int $id)
    {
        $loaisanpham = LoaiSanPham::findOrFail($id);
        $loaisanpham->delete();

        return redirect()->route('admin.loaisanpham.danhsach')->with('success', 'Xóa loại sản phẩm thành công.');
    }

    public function postNhap(Request $request)
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,xls', 'max:20480'],
        ], [
            'file.required' => 'Vui lòng chọn file cần nhập.',
            'file.mimes' => 'File phải có định dạng XLSX hoặc XLS.',
            'file.max' => 'File không được vượt quá 20MB.',
        ]);

        $import = new LoaiSanPhamImport;

        try {
            Excel::import($import, $request->file('file'));
        } catch (\Throwable $exception) {
            return back()->with('error', 'Không đọc được file: '.$exception->getMessage());
        }

        if (empty($import->rows)) {
            return back()->with('error', 'File không có dòng dữ liệu nào.');
        }

        session(['nhap_excel_loaisanpham' => $import->rows]);

        return redirect()->route('admin.loaisanpham.nhap.xemtruoc');
    }

    public function getNhapXemTruoc()
    {
        $rows = session('nhap_excel_loaisanpham');

        if (empty($rows)) {
            return redirect()->route('admin.loaisanpham.danhsach')
                ->with('error', 'Không có dữ liệu nhập để xem trước. Vui lòng chọn file lại.');
        }

        return view('admin.excel.xem-truoc', [
            'tieuDe' => 'Xem trước nhập Loại máy',
            'cot' => [
                ['key' => 'tenloai', 'label' => 'Tên loại máy', 'width' => '320px'],
            ],
            'rows' => $rows,
            'routeXacNhan' => route('admin.loaisanpham.nhap.xacnhan'),
            'routeHuy' => route('admin.loaisanpham.nhap.huy'),
            'routeQuayLai' => route('admin.loaisanpham.danhsach'),
        ]);
    }

    public function postNhapXacNhan(Request $request)
    {
        if (empty(session('nhap_excel_loaisanpham'))) {
            return redirect()->route('admin.loaisanpham.danhsach')
                ->with('error', 'Không có dữ liệu nhập để xác nhận. Vui lòng chọn file lại.');
        }

        $import = new LoaiSanPhamImport;
        $daNhap = 0;
        $boQua = 0;

        foreach ((array) $request->input('rows', []) as $dong) {
            if (is_array($dong) && $import->luu($dong)) {
                $daNhap++;
            } else {
                $boQua++;
            }
        }

        session()->forget('nhap_excel_loaisanpham');

        $message = "Đã nhập {$daNhap} loại máy.";
        if ($boQua > 0) {
            $message .= " Bỏ qua {$boQua} dòng trùng tên hoặc thiếu dữ liệu.";
        }

        return redirect()->route('admin.loaisanpham.danhsach')
            ->with($daNhap > 0 ? 'success' : 'error', $message);
    }

    public function getNhapHuy()
    {
        session()->forget('nhap_excel_loaisanpham');

        return redirect()->route('admin.loaisanpham.danhsach')->with('success', 'Đã hủy nhập Excel.');
    }

    public function getXuat(): BinaryFileResponse
    {
        return Excel::download(new LoaiSanPhamExport, 'danh-sach-loai-san-pham.xlsx');
    }
}
