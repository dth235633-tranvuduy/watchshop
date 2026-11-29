<?php

namespace App\Exports;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;

class NguoiDungExport implements FromQuery, ShouldAutoSize, WithHeadings
{
    /**
     * Tiêu đề các cột của file Excel tài khoản người dùng.
     */
    public function headings(): array
    {
        return [
            'STT',
            'Họ và tên',
            'Email',
            'Số điện thoại',
            'Vai trò',
            'Trạng thái',
            'Ngày đăng ký',
        ];
    }

    /**
     * Truy vấn dữ liệu tài khoản người dùng để xuất ra file Excel.
     */
    public function query(): Builder
    {
        return User::query()->orderBy('name');
    }

    /**
     * Ánh xạ một bản ghi tài khoản người dùng thành một hàng trong file Excel.
     */
    public function map($row): array
    {
        static $stt = 0;
        $stt++;

        return [
            $stt,
            $row->name,
            $row->email,
            $row->phone ?? '-',
            match ($row->role) {
                'admin' => 'Quản trị viên',
                'staff' => 'Nhân viên',
                default => 'Khách hàng',
            },
            $row->is_active ? 'Đang hoạt động' : 'Đã khóa',
            $row->created_at?->format('d/m/Y H:i') ?? '-',
        ];
    }
}
