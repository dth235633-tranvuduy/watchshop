<?php

namespace App\Imports;

use App\Models\PhongCach;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Concerns\ToArray;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

/**
 * Đọc file Excel phong cách thành danh sách dòng để XEM TRƯỚC và CHỈNH SỬA
 * trước khi nhập thật. Việc lưu vào CSDL chỉ diễn ra ở bước xác nhận
 * (PhongCachController::postNhapXacNhan) thông qua phương thức luu().
 */
class PhongCachImport implements ToArray, WithHeadingRow
{
    /** @var array<int, array{tenphongcach: string, _dong: int, _loi: ?string}> */
    public array $rows = [];

    /**
     * Đọc toàn bộ các dòng của file Excel phong cách, gắn số dòng và đánh dấu lỗi từng dòng (thiếu dữ liệu, trùng lặp) để hiển thị ở trang xem trước — chưa lưu vào cơ sở dữ liệu.
     */
    public function array(array $rows): void
    {
        $daThay = [];

        foreach ($rows as $index => $row) {
            $name = trim((string) ($row['tenphongcach'] ?? $row['ten_phong_cach'] ?? $row['phongcach'] ?? $row['phong_cach'] ?? $row['name'] ?? $row['style'] ?? ''));

            $loi = null;
            if ($name === '') {
                $loi = 'Thiếu tên phong cách.';
            } elseif (isset($daThay[Str::slug($name)])) {
                $loi = 'Trùng với một dòng khác trong file.';
            } elseif (PhongCach::where('tenphongcach_slug', Str::slug($name))->orWhere('tenphongcach', $name)->exists()) {
                $loi = 'Đã tồn tại trong hệ thống.';
            }

            if ($name !== '') {
                $daThay[Str::slug($name)] = true;
            }

            $this->rows[] = ['tenphongcach' => $name, '_dong' => $index + 2, '_loi' => $loi];
        }
    }

    /** Lưu một dòng đã qua xem trước/chỉnh sửa. Trả về false nếu thiếu tên hoặc bị trùng. */
    public function luu(array $dong): bool
    {
        $name = trim((string) ($dong['tenphongcach'] ?? ''));

        if ($name === '') {
            return false;
        }

        $slug = Str::slug($name);

        if (PhongCach::where('tenphongcach_slug', $slug)->orWhere('tenphongcach', $name)->exists()) {
            return false;
        }

        PhongCach::create(['tenphongcach' => $name, 'tenphongcach_slug' => $slug]);

        return true;
    }
}
