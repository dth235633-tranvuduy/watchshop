<?php

namespace App\Exports;

use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;

/**
 * Xuất doanh thu theo từng ngày trong khoảng đang chọn ở trang Thống kê —
 * cùng cách tính với AdminThongKeController (chỉ tính đơn chưa hủy).
 */
class ThongKeExport implements FromCollection, ShouldAutoSize, WithHeadings
{
    public function __construct(
        private readonly Carbon $tuNgay,
        private readonly Carbon $denNgay,
    ) {}

    public function headings(): array
    {
        return [
            'Ngày',
            'Doanh thu (đ)',
        ];
    }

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
        $tong = 0.0;

        for ($ngay = $this->tuNgay->copy()->startOfDay(); $ngay->lessThanOrEqualTo($this->denNgay); $ngay->addDay()) {
            $doanhThu = (float) ($theoNgayRows[$ngay->format('Y-m-d')] ?? 0);
            $tong += $doanhThu;
            $rows[] = [$ngay->format('d/m/Y'), $doanhThu];
        }

        $rows[] = ['Tổng cộng', $tong];

        return collect($rows);
    }
}
