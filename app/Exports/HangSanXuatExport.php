<?php

namespace App\Exports;

use App\Models\HangSanXuat;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;

class HangSanXuatExport implements FromQuery, ShouldAutoSize, WithHeadings
{
    /**
     * Tiêu đề các cột của file Excel thương hiệu.
     */
    public function headings(): array
    {
        return [
            'STT',
            'Tên hãng',
            'Tên hãng không dấu',
        ];
    }

    /**
     * Truy vấn dữ liệu thương hiệu để xuất ra file Excel.
     */
    public function query(): Builder
    {
        return HangSanXuat::query()->orderBy('tenhang');
    }

    /**
     * Ánh xạ một bản ghi thương hiệu thành một hàng trong file Excel.
     */
    public function map($row): array
    {
        static $stt = 0;
        $stt++;

        return [
            $stt,
            $row->tenhang,
            $row->tenhang_slug ?? '-',
        ];
    }
}
