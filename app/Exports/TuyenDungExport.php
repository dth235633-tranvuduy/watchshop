<?php

namespace App\Exports;

use App\Models\DonUngTuyen;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;

class TuyenDungExport implements FromQuery, ShouldAutoSize, WithHeadings
{
    public function headings(): array
    {
        return [
            'STT',
            'Họ và tên',
            'Email',
            'Số điện thoại',
            'Vị trí ứng tuyển',
            'Trạng thái',
            'Ngày ứng tuyển',
        ];
    }

    public function query(): Builder
    {
        return DonUngTuyen::query()->latest('id');
    }

    public function map($row): array
    {
        static $stt = 0;
        $stt++;

        return [
            $stt,
            $row->hoten,
            $row->email,
            $row->sodienthoai,
            $row->vitri,
            match ($row->trangthai) {
                'cho_duyet' => 'Chờ duyệt',
                'da_duyet' => 'Đã duyệt',
                'tu_choi' => 'Từ chối',
                default => (string) $row->trangthai,
            },
            $row->created_at?->format('d/m/Y H:i') ?? '-',
        ];
    }
}
