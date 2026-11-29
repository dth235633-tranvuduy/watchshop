<?php

namespace App\Imports;

use App\Models\LoaiSanPham;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Concerns\ToArray;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

/**
 * Đọc file Excel loại máy thành danh sách dòng để XEM TRƯỚC và CHỈNH SỬA
 * trước khi nhập thật. Việc lưu vào CSDL chỉ diễn ra ở bước xác nhận
 * (LoaiSanPhamController::postNhapXacNhan) thông qua phương thức luu().
 */
class LoaiSanPhamImport implements ToArray, WithHeadingRow
{
    /** @var array<int, array{tenloai: string, _dong: int, _loi: ?string}> */
    public array $rows = [];

    /**
     * Đọc toàn bộ các dòng của file Excel loại sản phẩm, gắn số dòng và đánh dấu lỗi từng dòng (thiếu dữ liệu, trùng lặp) để hiển thị ở trang xem trước — chưa lưu vào cơ sở dữ liệu.
     */
    public function array(array $rows): void
    {
        $daThay = [];

        foreach ($rows as $index => $row) {
            $name = trim((string) ($row['tenloai'] ?? $row['ten_loai'] ?? $row['tenloaimay'] ?? $row['ten_loai_may'] ?? $row['tenloaisanpham'] ?? $row['ten_loai_san_pham'] ?? $row['name'] ?? $row['category'] ?? $row['machine_type'] ?? ''));

            $loi = null;
            if ($name === '') {
                $loi = 'Thiếu tên loại máy.';
            } elseif (isset($daThay[Str::slug($name)])) {
                $loi = 'Trùng với một dòng khác trong file.';
            } elseif (LoaiSanPham::where('tenloai_slug', Str::slug($name))->orWhere('tenloai', $name)->exists()) {
                $loi = 'Đã tồn tại trong hệ thống.';
            }

            if ($name !== '') {
                $daThay[Str::slug($name)] = true;
            }

            $this->rows[] = ['tenloai' => $name, '_dong' => $index + 2, '_loi' => $loi];
        }
    }

    /** Lưu một dòng đã qua xem trước/chỉnh sửa. Trả về false nếu thiếu tên hoặc bị trùng. */
    public function luu(array $dong): bool
    {
        $name = trim((string) ($dong['tenloai'] ?? ''));

        if ($name === '') {
            return false;
        }

        $slug = Str::slug($name);

        if (LoaiSanPham::where('tenloai_slug', $slug)->orWhere('tenloai', $name)->exists()) {
            return false;
        }

        LoaiSanPham::create(['tenloai' => $name, 'tenloai_slug' => $slug]);

        return true;
    }
}
