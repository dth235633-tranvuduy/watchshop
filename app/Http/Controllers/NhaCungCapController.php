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
    /**
     * Trang danh sách nhà cung cấp ở khu vực quản trị.
     */
    public function getDanhSach(): View
    {
        $nhacungcap = NhaCungCap::orderBy('tennhacungcap')->paginate(15);

        return view('admin.nhacungcap.danhsach', compact('nhacungcap'));
    }

    /**
     * Trang thêm mới nhà cung cấp.
     */
    public function getThem(): View
    {
        return view('admin.nhacungcap.them');
    }

    /**
     * Xử lý thêm mới nhà cung cấp (tên không được trùng).
     */
    public function postThem(Request $request): RedirectResponse
    {
        $duLieu = $request->validate([
            'tennhacungcap' => ['required', 'string', 'max:255', 'unique:nhacungcap,tennhacungcap'],
            'email' => ['nullable', 'email', 'max:255'],
            'sodienthoai' => ['nullable', 'string', 'max:30'],
            'diachi' => ['nullable', 'string', 'max:255'],
        ]);

        NhaCungCap::create($duLieu);

        return redirect()->route('admin.nhacungcap.danhsach')->with('success', 'Đã thêm nhà cung cấp.');
    }

    /**
     * Trang sửa nhà cung cấp.
     */
    public function getSua(int $id): View
    {
        $nhacungcap = NhaCungCap::findOrFail($id);

        return view('admin.nhacungcap.sua', compact('nhacungcap'));
    }

    /**
     * Xử lý cập nhật nhà cung cấp (tên không được trùng với nhà cung cấp khác).
     */
    public function postSua(Request $request, int $id): RedirectResponse
    {
        $nhacungcap = NhaCungCap::findOrFail($id);

        $duLieu = $request->validate([
            'tennhacungcap' => ['required', 'string', 'max:255', 'unique:nhacungcap,tennhacungcap,'.$id],
            'email' => ['nullable', 'email', 'max:255'],
            'sodienthoai' => ['nullable', 'string', 'max:30'],
            'diachi' => ['nullable', 'string', 'max:255'],
        ]);

        $nhacungcap->update($duLieu);

        return redirect()->route('admin.nhacungcap.danhsach')->with('success', 'Đã cập nhật nhà cung cấp.');
    }

    /**
     * Xóa nhà cung cấp — chặn khi đã có phiếu nhập thuộc nhà cung cấp này.
     * Chỉ được gọi qua endpoint xác nhận bằng mật khẩu của admin.
     */
    public function getXoa(int $id): RedirectResponse
    {
        $nhacungcap = NhaCungCap::findOrFail($id);

        if ($nhacungcap->PhieuNhap()->exists()) {
            return redirect()->route('admin.nhacungcap.danhsach')
                ->with('error', 'Không thể xóa nhà cung cấp "'.$nhacungcap->tennhacungcap.'" vì đã có phiếu nhập thuộc nhà cung cấp này.');
        }

        $nhacungcap->delete();

        return redirect()->route('admin.nhacungcap.danhsach')->with('success', 'Đã xóa nhà cung cấp.');
    }

    /**
     * Tải file Excel nhà cung cấp lên và đọc dữ liệu vào trang xem trước — chưa lưu vào cơ sở dữ liệu.
     */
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

    /**
     * Trang xem trước dữ liệu Excel nhà cung cấp: hiển thị mọi dòng để chỉnh sửa trước khi lưu.
     */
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

    /**
     * Xác nhận nhập Excel nhà cung cấp: lưu các dòng ở trang xem trước vào cơ sở dữ liệu.
     */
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

    /**
     * Hủy phiên nhập Excel nhà cung cấp đang chờ (xóa dữ liệu tạm trong session).
     */
    public function getNhapHuy(): RedirectResponse
    {
        session()->forget('nhap_excel_nhacungcap');

        return redirect()->route('admin.nhacungcap.danhsach')->with('success', 'Đã hủy nhập Excel.');
    }

    /**
     * Xuất danh sách nhà cung cấp ra file Excel.
     */
    public function getXuat(): BinaryFileResponse
    {
        return Excel::download(new NhaCungCapExport, 'danh-sach-nha-cung-cap.xlsx');
    }
}
