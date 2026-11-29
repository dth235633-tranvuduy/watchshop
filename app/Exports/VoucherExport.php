<?php

namespace App\Exports;

use App\Models\Voucher;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;

class VoucherExport implements FromQuery, ShouldAutoSize, WithHeadings
{
    /**
     * Tiêu đề các cột của file Excel voucher.
     */
    public function headings(): array
    {
        return [
            'STT',
            'Mã giảm giá',
            'Loại giảm',
            'Giá trị giảm',
            'Đơn tối thiểu (đ)',
            'Đối tượng áp dụng',
            'Số lượng',
            'Đã sử dụng',
            'Ngày bắt đầu',
            'Ngày kết thúc',
            'Trạng thái',
        ];
    }

    /**
     * Truy vấn dữ liệu voucher để xuất ra file Excel.
     */
    public function query(): Builder
    {
        return Voucher::query()->latest('id');
    }

    /**
     * Ánh xạ một bản ghi voucher thành một hàng trong file Excel.
     */
    public function map($row): array
    {
        static $stt = 0;
        $stt++;

        return [
            $stt,
            $row->code,
            $row->loai_giam === 'phantram' ? 'Phần trăm' : 'Số tiền',
            $row->loai_giam === 'phantram'
                ? rtrim(rtrim(number_format((float) $row->giatrigiam, 2, '.', ''), '0'), '.').'%'
                : (float) $row->giatrigiam,
            (float) $row->dieukien_toithieu,
            Voucher::DOI_TUONG[$row->doi_tuong ?? 'tat_ca'] ?? 'Tất cả mọi người',
            $row->soluong ?: 'Không giới hạn',
            (int) $row->daludung,
            $row->ngay_batdau?->format('d/m/Y H:i') ?? '-',
            $row->ngay_ketthuc?->format('d/m/Y H:i') ?? 'Không giới hạn',
            $row->trangthai ? 'Đang bật' : 'Đã tắt',
        ];
    }
}
