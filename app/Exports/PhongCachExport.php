<?php

namespace App\Exports;

use App\Models\PhongCach;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;

class PhongCachExport implements FromQuery, ShouldAutoSize, WithHeadings
{
    /**
     * Tiêu đề các cột của file Excel phong cách.
     */
    public function headings(): array
    {
        return [
            'STT',
            'Tên phong cách',
            'Tên phong cách không dấu',
        ];
    }

    /**
     * Truy vấn dữ liệu phong cách để xuất ra file Excel.
     */
    public function query(): Builder
    {
        return PhongCach::query()->orderBy('tenphongcach');
    }

    /**
     * Ánh xạ một bản ghi phong cách thành một hàng trong file Excel.
     */
    public function map($row): array
    {
        static $stt = 0;
        $stt++;

        return [
            $stt,
            $row->tenphongcach,
            $row->tenphongcach_slug ?? '-',
        ];
    }
}
