<?php

namespace App\Http\Controllers;

use App\Exports\NhaCungCapExport;
use App\Imports\NhaCungCapImport;
use App\Models\NhaCungCap;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class NhaCungCapController extends Controller
{
    public function getDanhSach(): View
    {
        $nhacungcap = NhaCungCap::orderBy('tennhacungcap')->paginate(15);

        return view('admin.nhacungcap.danhsach', compact('nhacungcap'));
    }

    public function postNhap(Request $request): RedirectResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:20480'],
        ], [
            'file.required' => 'Vui lòng chọn file cần nhập.',
            'file.mimes' => 'File phải có định dạng XLSX, XLS hoặc CSV.',
            'file.max' => 'File không được vượt quá 20MB.',
        ]);

        $import = new NhaCungCapImport;

        try {
            Excel::import($import, $request->file('file'));
        } catch (\Throwable $e) {
            return back()->with('error', 'Không đọc được file: '.$e->getMessage());
        }

        if (empty($import->rows)) {
            return back()->with('error', 'File không có dòng dữ liệu nào.');
        }

        session(['nhap_excel_nhacungcap' => $import->rows]);

        return redirect()->route('admin.nhacungcap.nhap.xemtruoc');
    }

    public function getNhapXemTruoc()
    {
        $rows = session('nhap_excel_nhacungcap');

        if (empty($rows)) {
            return redirect()->route('admin.nhacungcap.danhsach')
                ->with('error', 'Không có dữ liệu nhập để xem trước. Vui lòng chọn file lại.');
        }

        return view('admin.excel.xem-truoc', [
            'tieuDe' => 'Xem trước nhập Nhà cung cấp',
            'cot' => [
                ['key' => 'tennhacungcap', 'label' => 'Tên nhà cung cấp', 'width' => '240px'],
                ['key' => 'sodienthoai', 'label' => 'Số điện thoại'],
                ['key' => 'email', 'label' => 'Email'],
                ['key' => 'diachi', 'label' => 'Địa chỉ', 'width' => '240px'],
            ],
            'rows' => $rows,
            'routeXacNhan' => route('admin.nhacungcap.nhap.xacnhan'),
            'routeHuy' => route('admin.nhacungcap.nhap.huy'),
            'routeQuayLai' => route('admin.nhacungcap.danhsach'),
        ]);
    }

    public function postNhapXacNhan(Request $request): RedirectResponse
    {
        if (empty(session('nhap_excel_nhacungcap'))) {
            return redirect()->route('admin.nhacungcap.danhsach')
                ->with('error', 'Không có dữ liệu nhập để xác nhận. Vui lòng chọn file lại.');
        }

        $import = new NhaCungCapImport;
        $daNhap = 0;
        $boQua = 0;

        foreach ((array) $request->input('rows', []) as $dong) {
            if (is_array($dong) && $import->luu($dong)) {
                $daNhap++;
            } else {
                $boQua++;
            }
        }

        session()->forget('nhap_excel_nhacungcap');

        $message = "Đã nhập {$daNhap} nhà cung cấp.";
        if ($boQua > 0) {
            $message .= " Bỏ qua {$boQua} dòng trùng tên hoặc thiếu dữ liệu.";
        }

        return redirect()->route('admin.nhacungcap.danhsach')
            ->with($daNhap > 0 ? 'success' : 'error', $message);
    }

    public function getNhapHuy(): RedirectResponse
    {
        session()->forget('nhap_excel_nhacungcap');

        return redirect()->route('admin.nhacungcap.danhsach')->with('success', 'Đã hủy nhập Excel.');
    }

    public function getXuat(): BinaryFileResponse
    {
        return Excel::download(new NhaCungCapExport, 'danh-sach-nha-cung-cap.xlsx');
    }
}
