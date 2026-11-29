<?php

namespace App\Imports;

use App\Models\ChatLieuDay;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Concerns\ToArray;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

/**
 * Đọc file Excel chất liệu dây thành danh sách dòng để XEM TRƯỚC và CHỈNH SỬA
 * trước khi nhập thật. Việc lưu vào CSDL chỉ diễn ra ở bước xác nhận
 * (ChatLieuDayController::postNhapXacNhan) thông qua phương thức luu().
 */
class ChatLieuDayImport implements ToArray, WithHeadingRow
{
    /** @var array<int, array{tenchatlieu: string, _dong: int, _loi: ?string}> */
    public array $rows = [];

    /**
     * Đọc toàn bộ các dòng của file Excel chất liệu dây, gắn số dòng và đánh dấu lỗi từng dòng (thiếu dữ liệu, trùng lặp) để hiển thị ở trang xem trước — chưa lưu vào cơ sở dữ liệu.
     */
    public function array(array $rows): void
    {
        $daThay = [];

        foreach ($rows as $index => $row) {
            $name = trim((string) ($row['tenchatlieuday'] ?? $row['ten_chat_lieu_day'] ?? $row['tenchatlieu'] ?? $row['ten_chat_lieu'] ?? $row['chatlieuday'] ?? $row['chat_lieu_day'] ?? $row['chatlieu'] ?? $row['name'] ?? $row['material'] ?? $row['strap_material'] ?? ''));

            $loi = null;
            if ($name === '') {
                $loi = 'Thiếu tên chất liệu dây.';
            } elseif (isset($daThay[Str::slug($name)])) {
                $loi = 'Trùng với một dòng khác trong file.';
            } elseif (ChatLieuDay::where('tenchatlieu_slug', Str::slug($name))->orWhere('tenchatlieu', $name)->exists()) {
                $loi = 'Đã tồn tại trong hệ thống.';
            }

            if ($name !== '') {
                $daThay[Str::slug($name)] = true;
            }

            $this->rows[] = ['tenchatlieu' => $name, '_dong' => $index + 2, '_loi' => $loi];
        }
    }

    /** Lưu một dòng đã qua xem trước/chỉnh sửa. Trả về false nếu thiếu tên hoặc bị trùng. */
    public function luu(array $dong): bool
    {
        $name = trim((string) ($dong['tenchatlieu'] ?? ''));

        if ($name === '') {
            return false;
        }

        $slug = Str::slug($name);

        if (ChatLieuDay::where('tenchatlieu_slug', $slug)->orWhere('tenchatlieu', $name)->exists()) {
            return false;
        }

        ChatLieuDay::create(['tenchatlieu' => $name, 'tenchatlieu_slug' => $slug]);

        return true;
    }
}
