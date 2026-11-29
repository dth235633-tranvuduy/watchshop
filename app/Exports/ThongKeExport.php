<?php

namespace App\Exports;

use App\Services\StockReceiptService;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;

/**
 * Xuất thống kê theo từng ngày trong khoảng đang chọn ở trang Thống kê —
 * cùng cách tính với AdminThongKeController: từ tiền bán mỗi ngày suy ngược
 * ra tiền nhập, thuế VAT 10% và doanh thu thực 5% (chỉ tính đơn chưa hủy).
 */
class ThongKeExport implements FromCollection, ShouldAutoSize, WithHeadings
{
    /**
     * Nhận dữ liệu thống kê doanh thu đã tính sẵn từ AdminThongKeController để xuất ra file Excel.
     */
    public function __construct(
        private readonly Carbon $tuNgay,
        private readonly Carbon $denNgay,
    ) {}

    /**
     * Tiêu đề các cột của file Excel thống kê doanh thu.
     */
    public function headings(): array
    {
        return [
            'Ngày',
            'Tiền bán (đ)',
            'Tiền nhập (đ)',
            'Thuế VAT 10% (đ)',
            'Doanh thu thực 5% (đ)',
        ];
    }

    /**
     * Dữ liệu thống kê doanh thu theo ngày (tiền bán, tiền nhập, VAT, doanh thu thực) để xuất ra file Excel.
     */
    public function collection(): Collection
    {
        $khoang = [$this->tuNgay->copy()->startOfDay(), $this->denNgay->copy()->endOfDay()];

        $dateExpression = DB::connection()->getDriverName() === 'sqlite'
            ? 'date(donhang.created_at)'
            : 'DATE(donhang.created_at)';

        $theoNgayRows = DB::table('donhang_chitiet')
            ->join('donhang', 'donhang.id', '=', 'donhang_chitiet.donhang_id')
            ->join('tinhtrang', 'tinhtrang.id', '=', 'donhang.tinhtrang_id')
            ->where('tinhtrang.tinhtrang', '!=', 'Đã hủy')
            ->whereBetween('donhang.created_at', $khoang)
            ->selectRaw($dateExpression.' AS ngay, SUM(soluongban * dongiaban) AS total')
            ->groupByRaw($dateExpression)
            ->pluck('total', 'ngay');

        $rows = [];
        $tongBan = 0.0;
        $tongNhap = 0.0;
        $tongVat = 0.0;
        $tongThuc = 0.0;

        for ($ngay = $this->tuNgay->copy()->startOfDay(); $ngay->lessThanOrEqualTo($this->denNgay); $ngay->addDay()) {
            $tienBan = (float) ($theoNgayRows[$ngay->format('Y-m-d')] ?? 0);
            $tach = StockReceiptService::tachTienBan($tienBan);
            $tongBan += $tienBan;
            $tongNhap += $tach['tien_nhap'];
            $tongVat += $tach['thue_vat'];
            $tongThuc += $tach['doanh_thu'];
            $rows[] = [$ngay->format('d/m/Y'), round($tienBan), round($tach['tien_nhap']), round($tach['thue_vat']), round($tach['doanh_thu'])];
        }

        $rows[] = ['Tổng cộng', round($tongBan), round($tongNhap), round($tongVat), round($tongThuc)];

        return collect($rows);
    }
}
