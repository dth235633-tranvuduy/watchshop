<?php

namespace App\Imports;

use App\Models\HangSanXuat;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Concerns\ToArray;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

/**
 * Đọc file Excel thương hiệu thành danh sách dòng để XEM TRƯỚC và CHỈNH SỬA
 * trước khi nhập thật. Việc lưu vào CSDL chỉ diễn ra ở bước xác nhận
 * (HangSanXuatController::postNhapXacNhan) thông qua phương thức luu().
 */
class HangSanXuatImport implements ToArray, WithHeadingRow
{
    /** @var array<int, array{tenhang: string, hinhanh: string, _dong: int, _loi: ?string}> */
    public array $rows = [];

    /**
     * Đọc toàn bộ các dòng của file Excel thương hiệu, gắn số dòng và đánh dấu lỗi từng dòng (thiếu dữ liệu, trùng lặp) để hiển thị ở trang xem trước — chưa lưu vào cơ sở dữ liệu.
     */
    public function array(array $rows): void
    {
        $daThay = [];

        foreach ($rows as $index => $row) {
            $name = trim((string) ($row['tenhang'] ?? $row['ten_hang'] ?? $row['ten_hang_san_xuat'] ?? $row['hangsanxuat'] ?? $row['hang_san_xuat'] ?? $row['name'] ?? $row['brand'] ?? ''));
            $image = trim((string) ($row['hinhanh'] ?? $row['hinh_anh'] ?? $row['image'] ?? ''));

            $loi = null;
            if ($name === '') {
                $loi = 'Thiếu tên thương hiệu.';
            } elseif (isset($daThay[Str::slug($name)])) {
                $loi = 'Trùng với một dòng khác trong file.';
            } elseif (HangSanXuat::where('tenhang_slug', Str::slug($name))->orWhere('tenhang', $name)->exists()) {
                $loi = 'Đã tồn tại trong hệ thống.';
            }

            if ($name !== '') {
                $daThay[Str::slug($name)] = true;
            }

            $this->rows[] = ['tenhang' => $name, 'hinhanh' => $image, '_dong' => $index + 2, '_loi' => $loi];
        }
    }

    /** Lưu một dòng đã qua xem trước/chỉnh sửa. Trả về false nếu thiếu tên hoặc bị trùng. */
    public function luu(array $dong): bool
    {
        $name = trim((string) ($dong['tenhang'] ?? ''));
        $image = trim((string) ($dong['hinhanh'] ?? ''));

        if ($name === '') {
            return false;
        }

        $slug = Str::slug($name);

        if (HangSanXuat::where('tenhang_slug', $slug)->orWhere('tenhang', $name)->exists()) {
            return false;
        }

        HangSanXuat::create([
            'tenhang' => $name,
            'tenhang_slug' => $slug,
            'hinhanh' => $image !== '' ? $image : null,
        ]);

        return true;
    }
}
