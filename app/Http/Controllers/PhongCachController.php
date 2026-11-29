<?php

namespace App\Http\Controllers;

use App\Exports\PhongCachExport;
use App\Imports\PhongCachImport;
use App\Models\PhongCach;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class PhongCachController extends Controller
{
    public function index()
    {
        $items = PhongCach::orderBy('id')->get();

        return view('admin.phongcach.index', compact('items'));
    }

    public function edit(PhongCach $phongcach)
    {
        return view('admin.phongcach.sua', compact('phongcach'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'tenphongcach' => ['required', 'string', 'max:255', 'unique:phongcach,tenphongcach'],
        ]);
        PhongCach::create([
            'tenphongcach' => $validated['tenphongcach'],
            'tenphongcach_slug' => Str::slug($validated['tenphongcach']),
        ]);

        return back()->with('success', 'Đã thêm phong cách.');
    }

    public function update(Request $request, PhongCach $phongcach)
    {
        $validated = $request->validate([
            'tenphongcach' => ['required', 'string', 'max:255', 'unique:phongcach,tenphongcach,'.$phongcach->id],
        ]);
        $phongcach->update([
            'tenphongcach' => $validated['tenphongcach'],
            'tenphongcach_slug' => Str::slug($validated['tenphongcach']),
        ]);

        return redirect()->route('admin.phongcach.index')->with('success', 'Đã cập nhật phong cách.');
    }

    public function destroy(PhongCach $phongcach)
    {
        $phongcach->delete();

        return back()->with('success', 'Đã xóa phong cách.');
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

        $import = new PhongCachImport;

        try {
            Excel::import($import, $request->file('file'));
        } catch (\Throwable $exception) {
            return back()->with('error', 'Không đọc được file: '.$exception->getMessage());
        }

        if (empty($import->rows)) {
            return back()->with('error', 'File không có dòng dữ liệu nào.');
        }

        session(['nhap_excel_phongcach' => $import->rows]);

        return redirect()->route('admin.phongcach.nhap.xemtruoc');
    }

    public function getNhapXemTruoc()
    {
        $rows = session('nhap_excel_phongcach');

        if (empty($rows)) {
            return redirect()->route('admin.phongcach.index')
                ->with('error', 'Không có dữ liệu nhập để xem trước. Vui lòng chọn file lại.');
        }

        return view('admin.excel.xem-truoc', [
            'tieuDe' => 'Xem trước nhập Phong cách',
            'cot' => [
                ['key' => 'tenphongcach', 'label' => 'Tên phong cách', 'width' => '320px'],
            ],
            'rows' => $rows,
            'routeXacNhan' => route('admin.phongcach.nhap.xacnhan'),
            'routeHuy' => route('admin.phongcach.nhap.huy'),
            'routeQuayLai' => route('admin.phongcach.index'),
        ]);
    }

    public function postNhapXacNhan(Request $request)
    {
        if (empty(session('nhap_excel_phongcach'))) {
            return redirect()->route('admin.phongcach.index')
                ->with('error', 'Không có dữ liệu nhập để xác nhận. Vui lòng chọn file lại.');
        }

        $import = new PhongCachImport;
        $daNhap = 0;
        $boQua = 0;

        foreach ((array) $request->input('rows', []) as $dong) {
            if (is_array($dong) && $import->luu($dong)) {
                $daNhap++;
            } else {
                $boQua++;
            }
        }

        session()->forget('nhap_excel_phongcach');

        $message = "Đã nhập {$daNhap} phong cách.";
        if ($boQua > 0) {
            $message .= " Bỏ qua {$boQua} dòng trùng tên hoặc thiếu dữ liệu.";
        }

        return redirect()->route('admin.phongcach.index')
            ->with($daNhap > 0 ? 'success' : 'error', $message);
    }

    public function getNhapHuy()
    {
        session()->forget('nhap_excel_phongcach');

        return redirect()->route('admin.phongcach.index')->with('success', 'Đã hủy nhập Excel.');
    }

    public function getXuat(): BinaryFileResponse
    {
        return Excel::download(new PhongCachExport, 'danh-sach-phong-cach.xlsx');
    }
}
