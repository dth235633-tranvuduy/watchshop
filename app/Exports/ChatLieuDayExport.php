<?php

namespace App\Exports;

use App\Models\ChatLieuDay;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;

class ChatLieuDayExport implements FromQuery, ShouldAutoSize, WithHeadings
{
    public function headings(): array
    {
        return [
            'STT',
            'Tên chất liệu dây',
            'Tên chất liệu dây không dấu',
        ];
    }

    public function query(): Builder
    {
        return ChatLieuDay::query()->orderBy('tenchatlieu');
    }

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
