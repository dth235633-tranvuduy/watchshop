<?php

namespace App\Http\Controllers;

use App\Exports\SanPhamExport;
use App\Models\ChatLieuDay;
use App\Models\HangSanXuat;
use App\Models\LoaiSanPham;
use App\Models\PhongCach;
use App\Models\SanPham;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;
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
            'dongia' => str_replace('.', '', $request->input('dongia', '')),
        ]);

        $request->validate([
            'loaisanpham_id' => 'required|exists:loaisanpham,id',
            'hangsanxuat_id' => 'required|exists:hangsanxuat,id',
            'tensanpham' => 'required|string|max:255|unique:sanpham,tensanpham',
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
            // Tồn kho của sản phẩm mới luôn bắt đầu bằng 0: số lượng chỉ được
            // đưa vào kho bằng Phiếu nhập (mục Kho hàng) để mọi biến động tồn
            // đều có chứng từ, tránh lệch giá/tồn với phía phiếu nhập.
            'soluong' => 0,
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

        // Lưu xong quay lại form thêm mới (đã trống) kèm thông báo thành công,
        // để thêm liên tiếp nhiều sản phẩm mà không phải mở lại trang.
        return redirect()->route('admin.sanpham.them')->with('success', 'Thêm sản phẩm thành công. Sản phẩm đang có tồn kho 0 — hãy tạo Phiếu nhập ở mục Kho hàng để nhập số lượng và giá nhập.');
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
            'dongia' => str_replace('.', '', $request->input('dongia', '')),
        ]);

        $request->validate([
            'loaisanpham_id' => 'required|exists:loaisanpham,id',
            'hangsanxuat_id' => 'required|exists:hangsanxuat,id',
            'tensanpham' => 'required|string|max:255|unique:sanpham,tensanpham,'.$id,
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
        // Không cập nhật soluong tại đây: tồn kho chỉ thay đổi qua Phiếu nhập,
        // đơn hàng và đổi/trả để mọi biến động đều có chứng từ đi kèm.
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

    public function getXuat(): BinaryFileResponse
    {
        return Excel::download(new SanPhamExport, 'danh-sach-san-pham.xlsx');
    }
}
