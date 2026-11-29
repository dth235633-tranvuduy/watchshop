<?php

namespace App\Http\Controllers;

use App\Exports\TinhTrangExport;
use App\Models\DonHang;
use App\Models\TinhTrang;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class TinhTrangController extends Controller
{
    /**
     * Trang danh sách tình trạng đơn hàng ở khu vực quản trị.
     */
    public function getDanhSach()
    {
        $tinhtrang = TinhTrang::all();

        return view('admin.tinhtrang.danhsach', compact('tinhtrang'));
    }

    /**
     * Trang thêm mới tình trạng đơn hàng.
     */
    public function getThem()
    {
        return view('admin.tinhtrang.them');
    }

    /**
     * Xử lý thêm mới tình trạng đơn hàng.
     */
    public function postThem(Request $request)
    {
        $request->validate([
            'tinhtrang' => 'required|string|max:255',
        ]);

        TinhTrang::create([
            'tinhtrang' => $request->tinhtrang,
        ]);

        return redirect()->route('admin.tinhtrang.danhsach')->with('success', 'Thêm tình trạng thành công.');
    }

    /**
     * Trang chỉnh sửa tình trạng đơn hàng.
     */
    public function getSua(int $id)
    {
        $tinhtrang = TinhTrang::findOrFail($id);

        return view('admin.tinhtrang.sua', compact('tinhtrang'));
    }

    /**
     * Xử lý cập nhật tình trạng đơn hàng.
     */
    public function postSua(Request $request, int $id)
    {
        $tinhtrang = TinhTrang::findOrFail($id);

        $request->validate([
            'tinhtrang' => 'required|string|max:255',
        ]);

        $tinhtrang->tinhtrang = $request->tinhtrang;
        $tinhtrang->save();

        return redirect()->route('admin.tinhtrang.danhsach')->with('success', 'Cập nhật tình trạng thành công.');
    }

    /**
     * Xóa tình trạng đơn hàng.
     */
    public function getXoa(int $id)
    {
        $tinhtrang = TinhTrang::findOrFail($id);

        if (DonHang::where('tinhtrang_id', $id)->exists()) {
            return redirect()->route('admin.tinhtrang.danhsach')
                ->with('error', 'Không thể xóa tình trạng đang được dùng bởi đơn hàng.');
        }

        $tinhtrang->delete();

        return redirect()->route('admin.tinhtrang.danhsach')->with('success', 'Xóa tình trạng thành công.');
    }

    /**
     * Xuất danh sách tình trạng đơn hàng ra file Excel.
     */
    public function getXuat(): BinaryFileResponse
    {
        return Excel::download(new TinhTrangExport, 'danh-sach-tinh-trang.xlsx');
    }
}
