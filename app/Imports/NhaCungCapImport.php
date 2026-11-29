<?php

namespace App\Imports;

use App\Models\NhaCungCap;
use Maatwebsite\Excel\Concerns\ToArray;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

/**
 * Đọc file Excel nhà cung cấp thành danh sách dòng để XEM TRƯỚC và CHỈNH SỬA
 * trước khi nhập thật. Việc lưu vào CSDL chỉ diễn ra ở bước xác nhận
 * (NhaCungCapController::postNhapXacNhan) thông qua phương thức luu().
 */
class NhaCungCapImport implements ToArray, WithHeadingRow
{
    /** @var array<int, array{tennhacungcap: string, email: string, sodienthoai: string, diachi: string, _dong: int, _loi: ?string}> */
    public array $rows = [];

    /**
     * Đọc toàn bộ các dòng của file Excel nhà cung cấp, gắn số dòng và đánh dấu lỗi từng dòng (thiếu dữ liệu, trùng lặp) để hiển thị ở trang xem trước — chưa lưu vào cơ sở dữ liệu.
     */
    public function array(array $rows): void
    {
        $daThay = [];

        foreach ($rows as $index => $row) {
            $name = trim((string) ($row['tennhacungcap'] ?? $row['ten nha cung cap'] ?? $row['ten_nha_cung_cap'] ?? $row['nha cung cap'] ?? $row['name'] ?? ''));

            $loi = null;
            if ($name === '') {
                $loi = 'Thiếu tên nhà cung cấp.';
            } elseif (isset($daThay[mb_strtolower($name)])) {
                $loi = 'Trùng với một dòng khác trong file.';
            } elseif (NhaCungCap::where('tennhacungcap', $name)->exists()) {
                $loi = 'Đã tồn tại trong hệ thống.';
            }

            if ($name !== '') {
                $daThay[mb_strtolower($name)] = true;
            }

            $this->rows[] = [
                'tennhacungcap' => $name,
                'email' => trim((string) ($row['email'] ?? '')),
                'sodienthoai' => trim((string) ($row['sodienthoai'] ?? $row['so dien thoai'] ?? $row['so_dien_thoai'] ?? '')),
                'diachi' => trim((string) ($row['diachi'] ?? $row['dia chi'] ?? $row['dia_chi'] ?? '')),
                '_dong' => $index + 2,
                '_loi' => $loi,
            ];
        }
    }

    /** Lưu một dòng đã qua xem trước/chỉnh sửa. Trả về false nếu thiếu tên hoặc bị trùng. */
    public function luu(array $dong): bool
    {
        $name = trim((string) ($dong['tennhacungcap'] ?? ''));

        if ($name === '') {
            return false;
        }

        if (NhaCungCap::where('tennhacungcap', $name)->exists()) {
            return false;
        }

        NhaCungCap::create([
            'tennhacungcap' => $name,
            'email' => trim((string) ($dong['email'] ?? '')) ?: null,
            'sodienthoai' => trim((string) ($dong['sodienthoai'] ?? '')) ?: null,
            'diachi' => trim((string) ($dong['diachi'] ?? '')) ?: null,
            'trangthai' => true,
        ]);

        return true;
    }
}
