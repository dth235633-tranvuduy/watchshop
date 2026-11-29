<?php

namespace App\Exports;

use App\Models\TinhTrang;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;

class TinhTrangExport implements FromQuery, ShouldAutoSize, WithHeadings
{
    public function headings(): array
    {
        return [
            'STT',
            'Tên tình trạng',
        ];
    }

    public function query(): Builder
    {
        return TinhTrang::query()->orderBy('id');
    }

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
