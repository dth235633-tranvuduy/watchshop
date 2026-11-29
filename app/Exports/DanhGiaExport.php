<?php

namespace App\Exports;

use App\Models\DanhGia;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;

class DanhGiaExport implements FromQuery, ShouldAutoSize, WithHeadings
{
    /**
     * Tiêu đề các cột của file Excel đánh giá.
     */
    public function headings(): array
    {
        return [
            'STT',
            'Sản phẩm',
            'Khách hàng',
            'Số sao',
            'Nội dung đánh giá',
            'Trạng thái',
            'Phản hồi của shop',
            'Ngày đánh giá',
        ];
    }

    /**
     * Truy vấn dữ liệu đánh giá để xuất ra file Excel.
     */
    public function query(): Builder
    {
        return DanhGia::query()->with(['SanPham', 'User'])->latest('id');
    }

    /**
     * Ánh xạ một bản ghi đánh giá thành một hàng trong file Excel.
     */
    public function map($row): array
    {
        static $stt = 0;
        $stt++;

        return [
            $stt,
            $row->SanPham?->tensanpham ?? '-',
            $row->User?->name ?? '-',
            (int) $row->sosao,
            $row->binhluan,
            match ($row->trangthai) {
                'hien_thi' => 'Đang hiển thị',
                'an' => 'Đã ẩn',
                'cho_duyet' => 'Chờ duyệt',
                default => (string) $row->trangthai,
            },
            $row->phanhoi_admin ?? '',
            $row->created_at?->format('d/m/Y H:i') ?? '-',
        ];
    }
}
