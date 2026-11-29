<?php

namespace App\Exports;

use App\Models\ChatLieuDay;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;

class ChatLieuDayExport implements FromQuery, ShouldAutoSize, WithHeadings
{
    /**
     * Tiêu đề các cột của file Excel chất liệu dây.
     */
    public function headings(): array
    {
        return [
            'STT',
            'Tên chất liệu dây',
            'Tên chất liệu dây không dấu',
        ];
    }

    /**
     * Truy vấn dữ liệu chất liệu dây để xuất ra file Excel.
     */
    public function query(): Builder
    {
        return ChatLieuDay::query()->orderBy('tenchatlieu');
    }

    /**
     * Ánh xạ một bản ghi chất liệu dây thành một hàng trong file Excel.
     */
    public function map($row): array
    {
        static $stt = 0;
        $stt++;

        return [
            $stt,
            $row->tenchatlieu,
            $row->tenchatlieu_slug ?? '-',
        ];
    }
}
