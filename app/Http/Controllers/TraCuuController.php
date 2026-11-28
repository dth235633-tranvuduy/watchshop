<?php

namespace App\Http\Controllers;

use App\Models\DonHang;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TraCuuController extends Controller
{
    /** Số năm bảo hành chính hãng tính từ ngày giao hàng. */
    public const SO_NAM_BAO_HANH = 5;

    public function getDonHang(): View
    {
        return view('frontend.tracuu_donhang', ['donhang' => null, 'daTraCuu' => false]);
    }

    public function postDonHang(Request $request): View
    {
        $validated = $request->validate([
            'ma_don' => ['required', 'integer', 'min:1'],
            'dienthoai' => ['required', 'string', 'max:20'],
        ], [
            'ma_don.required' => 'Vui lòng nhập mã đơn hàng.',
            'dienthoai.required' => 'Vui lòng nhập số điện thoại giao hàng.',
        ]);

        $donhang = DonHang::with(['TinhTrang', 'DonHang_ChiTiet.SanPham'])
            ->whereKey((int) $validated['ma_don'])
            ->where('dienthoaigiaohang', trim($validated['dienthoai']))
            ->first();

        return view('frontend.tracuu_donhang', [
            'donhang' => $donhang,
            'daTraCuu' => true,
        ]);
    }

    public function getBaoHanh(): View
    {
        return view('frontend.tracuu_baohanh', ['ketQua' => null, 'daTraCuu' => false]);
    }

    public function postBaoHanh(Request $request): View
    {
        $validated = $request->validate([
            'dienthoai' => ['required', 'string', 'max:20'],
        ], [
            'dienthoai.required' => 'Vui lòng nhập số điện thoại mua hàng.',
        ]);

        $donHangs = DonHang::with(['TinhTrang', 'DonHang_ChiTiet.SanPham'])
            ->where('dienthoaigiaohang', trim($validated['dienthoai']))
            ->whereHas('TinhTrang', fn ($query) => $query->where('tinhtrang', 'Đã giao'))
            ->latest('id')
            ->get();

        $ketQua = [];
        foreach ($donHangs as $donhang) {
            $ngayGiao = $donhang->thoiDiemGiaoHang();
            if (! $ngayGiao) {
                continue;
            }
            $hetBaoHanh = $ngayGiao->copy()->addYears(self::SO_NAM_BAO_HANH);
            foreach ($donhang->DonHang_ChiTiet as $chitiet) {
                $ketQua[] = [
                    'ma_don' => $donhang->id,
                    'tensanpham' => $chitiet->tensanpham_snapshot ?? $chitiet->SanPham?->tensanpham ?? 'Sản phẩm',
                    'ngay_giao' => $ngayGiao,
                    'het_bao_hanh' => $hetBaoHanh,
                    'con_bao_hanh' => now()->lessThanOrEqualTo($hetBaoHanh),
                ];
            }
        }

        return view('frontend.tracuu_baohanh', [
            'ketQua' => $ketQua,
            'daTraCuu' => true,
        ]);
    }
}
