<?php

namespace App\Http\Controllers;

use App\Exports\HangSanXuatExport;
use App\Imports\HangSanXuatImport;
use App\Models\HangSanXuat;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class HangSanXuatController extends Controller
{
    public function getDanhSach()
    {
        $hangsanxuat = HangSanXuat::all();

        return view('admin.hangsanxuat.danhsach', compact('hangsanxuat'));
    }

    public function getThem()
    {
        return view('admin.hangsanxuat.them');
    }

    public function postThem(Request $request)
    {
        $request->validate([
            'tenhang' => 'required|unique:hangsanxuat,tenhang',
            'hinhanh' => 'required|image|mimes:jpeg,png,jpg,gif|max:2048',
        ]);

        $hinhanh = null;
        if ($request->hasFile('hinhanh')) {
            $hinhanh = $request->file('hinhanh')->store('hangsanxuat', 'private');
        }

        HangSanXuat::create([
            'tenhang' => $request->tenhang,
            'tenhang_slug' => Str::slug($request->tenhang, '-'),
            'hinhanh' => $hinhanh,
        ]);

        return redirect()->route('admin.hangsanxuat.danhsach')->with('success', 'Thêm thương hiệu thành công.');
    }

    public function getSua(int $id)
    {
        $hangsanxuat = HangSanXuat::findOrFail($id);

        return view('admin.hangsanxuat.sua', compact('hangsanxuat'));
    }

    public function postSua(Request $request, int $id)
    {
        $hangsanxuat = HangSanXuat::findOrFail($id);

        $request->validate([
            'tenhang' => 'required|unique:hangsanxuat,tenhang,'.$id,
            'hinhanh' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
        ]);

        $hangsanxuat->tenhang = $request->tenhang;
        $hangsanxuat->tenhang_slug = Str::slug($request->tenhang, '-');

        if ($request->hasFile('hinhanh')) {
            $hangsanxuat->hinhanh = $request->file('hinhanh')->store('hangsanxuat', 'private');
        }

        $hangsanxuat->save();

        return redirect()->route('admin.hangsanxuat.danhsach')->with('success', 'Cập nhật thương hiệu thành công.');
    }

    public function getXoa(int $id)
    {
        $hangsanxuat = HangSanXuat::findOrFail($id);
        $hangsanxuat->delete();

        return redirect()->route('admin.hangsanxuat.danhsach')->with('success', 'Xóa hãng sản xuất thành công.');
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

        $import = new HangSanXuatImport;

        try {
            Excel::import($import, $request->file('file'));
        } catch (\Throwable $exception) {
            return back()->with('error', 'Không đọc được file: '.$exception->getMessage());
        }

        if (empty($import->rows)) {
            return back()->with('error', 'File không có dòng dữ liệu nào.');
        }

        session(['nhap_excel_hangsanxuat' => $import->rows]);

        return redirect()->route('admin.hangsanxuat.nhap.xemtruoc');
    }

    public function getNhapXemTruoc()
    {
        $rows = session('nhap_excel_hangsanxuat');

        if (empty($rows)) {
            return redirect()->route('admin.hangsanxuat.danhsach')
                ->with('error', 'Không có dữ liệu nhập để xem trước. Vui lòng chọn file lại.');
        }

        return view('admin.excel.xem-truoc', [
            'tieuDe' => 'Xem trước nhập Thương hiệu',
            'cot' => [
                ['key' => 'tenhang', 'label' => 'Tên thương hiệu', 'width' => '280px'],
                ['key' => 'hinhanh', 'label' => 'Đường dẫn hình ảnh'],
            ],
            'rows' => $rows,
            'routeXacNhan' => route('admin.hangsanxuat.nhap.xacnhan'),
            'routeHuy' => route('admin.hangsanxuat.nhap.huy'),
            'routeQuayLai' => route('admin.hangsanxuat.danhsach'),
        ]);
    }

    public function postNhapXacNhan(Request $request)
    {
        if (empty(session('nhap_excel_hangsanxuat'))) {
            return redirect()->route('admin.hangsanxuat.danhsach')
                ->with('error', 'Không có dữ liệu nhập để xác nhận. Vui lòng chọn file lại.');
        }

        $import = new HangSanXuatImport;
        $daNhap = 0;
        $boQua = 0;

        foreach ((array) $request->input('rows', []) as $dong) {
            if (is_array($dong) && $import->luu($dong)) {
                $daNhap++;
            } else {
                $boQua++;
            }
        }

        session()->forget('nhap_excel_hangsanxuat');

        $message = "Đã nhập {$daNhap} thương hiệu.";
        if ($boQua > 0) {
            $message .= " Bỏ qua {$boQua} dòng trùng tên hoặc thiếu dữ liệu.";
        }

        return redirect()->route('admin.hangsanxuat.danhsach')
            ->with($daNhap > 0 ? 'success' : 'error', $message);
    }

    public function getNhapHuy()
    {
        session()->forget('nhap_excel_hangsanxuat');

        return redirect()->route('admin.hangsanxuat.danhsach')->with('success', 'Đã hủy nhập Excel.');
    }

    public function getXuat(): BinaryFileResponse
    {
        return Excel::download(new HangSanXuatExport, 'danh-sach-hang-san-xuat.xlsx');
    }
}
