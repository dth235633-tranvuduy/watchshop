<?php

namespace App\Exports;

use App\Models\TinhTrang;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;

class TinhTrangExport implements FromQuery, ShouldAutoSize, WithHeadings
{
    /**
     * Tiêu đề các cột của file Excel tình trạng đơn hàng.
     */
    public function headings(): array
    {
        return [
            'STT',
            'Tên tình trạng',
        ];
    }

    /**
     * Truy vấn dữ liệu tình trạng đơn hàng để xuất ra file Excel.
     */
    public function query(): Builder
    {
        return TinhTrang::query()->orderBy('id');
    }

    /**
     * Ánh xạ một bản ghi tình trạng đơn hàng thành một hàng trong file Excel.
     */
    public function map($row): array
    {
        static $stt = 0;
        $stt++;

        return [
            $stt,
            $row->tinhtrang,
        ];
    }
}
