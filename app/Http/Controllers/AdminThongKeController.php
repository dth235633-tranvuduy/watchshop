<?php

namespace App\Http\Controllers;

use App\Exports\ThongKeExport;
use App\Models\DonHang_ChiTiet;
use App\Services\StockReceiptService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class AdminThongKeController extends Controller
{
    /**
     * Thống kê doanh thu theo khoảng ngày (chỉ Admin). "Doanh thu" của shop
     * được hiểu là phần 5% trong công thức giá bán (giá bán = giá nhập × 1,15):
     * từ tổng tiền bán suy ngược ra tiền nhập (vốn) và thuế VAT 10%, phần còn
     * lại là doanh thu thực. Đơn đã hủy không tính.
     */
    public function index(Request $request): View
    {
        $tuNgay = $request->date('tu_ngay') ?? now()->startOfMonth();
        $denNgay = $request->date('den_ngay') ?? now();

        if ($denNgay->lessThan($tuNgay)) {
            [$tuNgay, $denNgay] = [$denNgay, $tuNgay];
        }

        $khoang = [$tuNgay->copy()->startOfDay(), $denNgay->copy()->endOfDay()];

        $dongDoanhThu = fn () => DB::table('donhang_chitiet')
            ->join('donhang', 'donhang.id', '=', 'donhang_chitiet.donhang_id')
            ->join('tinhtrang', 'tinhtrang.id', '=', 'donhang.tinhtrang_id')
            ->where('tinhtrang.tinhtrang', '!=', 'Đã hủy')
            ->whereBetween('donhang.created_at', $khoang);

        $tongTienBan = (float) $dongDoanhThu()
            ->selectRaw('COALESCE(SUM(soluongban * dongiaban), 0) AS total')
            ->value('total');

        $tachTong = StockReceiptService::tachTienBan($tongTienBan);

        $soDon = (int) DB::table('donhang')
            ->join('tinhtrang', 'tinhtrang.id', '=', 'donhang.tinhtrang_id')
            ->where('tinhtrang.tinhtrang', '!=', 'Đã hủy')
            ->whereBetween('donhang.created_at', $khoang)
            ->count();

        $dateExpression = DB::connection()->getDriverName() === 'sqlite'
            ? 'date(donhang.created_at)'
            : 'DATE(donhang.created_at)';

        $theoNgayRows = $dongDoanhThu()
            ->selectRaw($dateExpression.' AS ngay, SUM(soluongban * dongiaban) AS total')
            ->groupByRaw($dateExpression)
            ->pluck('total', 'ngay');

        $theoNgay = [];
        for ($ngay = $tuNgay->copy()->startOfDay(); $ngay->lessThanOrEqualTo($denNgay); $ngay->addDay()) {
            $key = $ngay->format('Y-m-d');
            $tienBanNgay = (float) ($theoNgayRows[$key] ?? 0);
            $theoNgay[] = [
                'ngay' => $ngay->copy(),
                'tienban' => $tienBanNgay,
                'doanhthu' => StockReceiptService::tachTienBan($tienBanNgay)['doanh_thu'],
            ];
        }

        $topSanPham = DonHang_ChiTiet::query()
            ->select('sanpham_id', DB::raw('SUM(soluongban) AS total_quantity'), DB::raw('SUM(soluongban * dongiaban) AS total_revenue'))
            ->join('donhang', 'donhang.id', '=', 'donhang_chitiet.donhang_id')
            ->join('tinhtrang', 'tinhtrang.id', '=', 'donhang.tinhtrang_id')
            ->where('tinhtrang.tinhtrang', '!=', 'Đã hủy')
            ->whereBetween('donhang.created_at', $khoang)
            ->with('SanPham')
            ->groupBy('sanpham_id')
            ->orderByDesc('total_revenue')
            ->take(10)
            ->get();

        $topSanPham->each(function (DonHang_ChiTiet $item): void {
            $item->doanh_thu_thuc = StockReceiptService::tachTienBan((float) $item->total_revenue)['doanh_thu'];
        });

        return view('admin.thongke.index', [
            'tuNgay' => $tuNgay,
            'denNgay' => $denNgay,
            'tongTienBan' => $tongTienBan,
            'tienNhap' => $tachTong['tien_nhap'],
            'thueVat' => $tachTong['thue_vat'],
            'doanhThuThuc' => $tachTong['doanh_thu'],
            'soDon' => $soDon,
            'giaTriDonTrungBinh' => $soDon > 0 ? $tongTienBan / $soDon : 0,
            'theoNgay' => $theoNgay,
            'topSanPham' => $topSanPham,
        ]);
    }

    /**
     * Xuất thống kê doanh thu theo khoảng ngày đang lọc ra file Excel, gồm tiền bán, tiền nhập, VAT và doanh thu thực (5%).
     */
    public function getXuat(Request $request): BinaryFileResponse
    {
        $tuNgay = $request->date('tu_ngay') ?? now()->startOfMonth();
        $denNgay = $request->date('den_ngay') ?? now();

        if ($denNgay->lessThan($tuNgay)) {
            [$tuNgay, $denNgay] = [$denNgay, $tuNgay];
        }

        return Excel::download(new ThongKeExport($tuNgay, $denNgay), 'thong-ke-doanh-thu.xlsx');
    }
}
