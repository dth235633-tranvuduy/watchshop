<?php

namespace App\Exports;

use App\Models\LoaiSanPham;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;

class LoaiSanPhamExport implements FromQuery, ShouldAutoSize, WithHeadings
{
    /**
     * Tiêu đề các cột của file Excel loại sản phẩm.
     */
    public function headings(): array
    {
        return [
            'STT',
            'Tên loại máy',
            'Tên loại máy không dấu',
        ];
    }

    /**
     * Truy vấn dữ liệu loại sản phẩm để xuất ra file Excel.
     */
    public function query(): Builder
    {
        return LoaiSanPham::query()->orderBy('tenloai');
    }

    /**
     * Ánh xạ một bản ghi loại sản phẩm thành một hàng trong file Excel.
     */
    public function map($row): array
    {
        static $stt = 0;
        $stt++;

        return [
            $stt,
            $row->tenloai,
            $row->tenloai_slug ?? '-',
        ];
    }
}
