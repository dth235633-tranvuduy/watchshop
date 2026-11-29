<?php

namespace App\Exports;

use App\Models\YeuCauDoiTra;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;

class DoiTraExport implements FromQuery, ShouldAutoSize, WithHeadings
{
    /**
     * Tiêu đề các cột của file Excel yêu cầu đổi/trả.
     */
    public function headings(): array
    {
        return [
            'STT',
            'Mã yêu cầu',
            'Mã đơn hàng',
            'Khách hàng',
            'Loại yêu cầu',
            'Lý do',
            'Trạng thái',
            'Ngày gửi yêu cầu',
        ];
    }

    /**
     * Truy vấn dữ liệu yêu cầu đổi/trả để xuất ra file Excel.
     */
    public function query(): Builder
    {
        return YeuCauDoiTra::query()->with(['DonHang', 'User'])->latest('id');
    }

    /**
     * Ánh xạ một bản ghi yêu cầu đổi/trả thành một hàng trong file Excel.
     */
    public function map($row): array
    {
        static $stt = 0;
        $stt++;

        return [
            $stt,
            $row->id,
            '#'.$row->donhang_id,
            $row->User?->name ?? '-',
            YeuCauDoiTra::LOAI[$row->loai] ?? $row->loai,
            $row->lydo,
            YeuCauDoiTra::TRANG_THAI[$row->trangthai] ?? $row->trangthai,
            $row->created_at?->format('d/m/Y H:i') ?? '-',
        ];
    }
}
