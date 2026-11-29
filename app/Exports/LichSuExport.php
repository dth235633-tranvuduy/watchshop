<?php

namespace App\Exports;

use App\Models\ActivityLog;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;

class LichSuExport implements FromQuery, ShouldAutoSize, WithHeadings
{
    public function headings(): array
    {
        return [
            'STT',
            'Thời gian',
            'Người thực hiện',
            'Hành động',
            'Chi tiết',
            'Phương thức',
            'Đường dẫn',
            'Địa chỉ IP',
        ];
    }

    public function query(): Builder
    {
        return ActivityLog::query()->with('user')->latest('id');
    }

    public function map($row): array
    {
        static $stt = 0;
        $stt++;

        return [
            $stt,
            $row->created_at?->format('d/m/Y H:i:s') ?? '-',
            $row->user?->name ?? 'Khách / Hệ thống',
            $row->action,
            $row->description ?? '',
            $row->method,
            $row->url,
            $row->ip_address ?? '',
        ];
    }
}
