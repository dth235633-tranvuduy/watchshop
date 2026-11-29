<?php

namespace App\Imports;

use App\Models\HangSanXuat;
use App\Models\LoaiSanPham;
use App\Models\SanPham;
use App\Services\StockReceiptService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Concerns\ToArray;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

/**
 * Đọc file Excel sản phẩm thành danh sách dòng để XEM TRƯỚC và CHỈNH SỬA
 * trước khi nhập thật. Việc lưu vào CSDL chỉ diễn ra ở bước xác nhận
 * (SanPhamController::postNhapXacNhan) thông qua phương thức luu().
 *
 * Loại máy và thương hiệu được ghi bằng TÊN (hoặc ID): khi xác nhận nhập,
 * hệ thống tự tìm — chưa có thì tạo mới — giống hệt cách nhập trực tiếp trước đây.
 */
class SanPhamImport implements ToArray, WithHeadingRow
{
    /** @var array<int, array<string, mixed>> */
    public array $rows = [];

    public function __construct(private readonly StockReceiptService $stockReceipts) {}

    public function array(array $rows): void
    {
        $daThay = [];

        foreach ($rows as $index => $row) {
            $name = trim((string) ($row['tensanpham'] ?? $row['ten_san_pham'] ?? $row['name'] ?? $row['product_name'] ?? ''));
            $loai = trim((string) ($row['loaisanpham'] ?? $row['loai_san_pham'] ?? $row['loaimay'] ?? $row['loai_may'] ?? $row['loai'] ?? $row['category'] ?? $row['machine_type'] ?? ''));
            $hang = trim((string) ($row['hangsanxuat'] ?? $row['hang_san_xuat'] ?? $row['thuonghieu'] ?? $row['thuong_hieu'] ?? $row['hang'] ?? $row['brand'] ?? ''));

            $loi = null;
            if ($name === '') {
                $loi = 'Thiếu tên sản phẩm.';
            } elseif (isset($daThay[mb_strtolower($name)])) {
                $loi = 'Trùng với một dòng khác trong file.';
            } elseif (SanPham::where('tensanpham', $name)->exists()) {
                $loi = 'Đã tồn tại trong hệ thống.';
            } elseif ($loai === '') {
                $loi = 'Thiếu loại máy.';
            } elseif ($hang === '') {
                $loi = 'Thiếu thương hiệu.';
            }

            if ($name !== '') {
                $daThay[mb_strtolower($name)] = true;
            }

            $this->rows[] = [
                'tensanpham' => $name,
                'loaisanpham' => $loai,
                'hangsanxuat' => $hang,
                'dongia' => max(0, $this->parseNumber($row['dongia'] ?? $row['don_gia'] ?? $row['price'] ?? 0)),
                'soluong' => max(0, (int) $this->parseNumber($row['soluong'] ?? $row['so_luong'] ?? $row['quantity'] ?? $row['qty'] ?? 0)),
                'giamgia' => max(0, min(100, (int) $this->parseNumber($row['giamgia'] ?? $row['giam_gia'] ?? $row['discount'] ?? 0))),
                'danhgia' => max(0, min(5, $this->parseNumber($row['danhgia'] ?? $row['danh_gia'] ?? $row['rating'] ?? 0))),
                'chatlieuday' => $this->stringValue($row['chatlieuday'] ?? $row['chat_lieu_day'] ?? $row['strap'] ?? null) ?? '',
                'matkinh' => $this->stringValue($row['matkinh'] ?? $row['mat_kinh'] ?? $row['glass'] ?? null) ?? '',
                'dochieunuoc' => $this->stringValue($row['dochieunuoc'] ?? $row['do_chiu_nuoc'] ?? $row['water_resistance'] ?? null) ?? '',
                'motasanpham' => $this->stringValue($row['motasanpham'] ?? $row['mo_ta'] ?? $row['description'] ?? null) ?? '',
                '_dong' => $index + 2,
                '_loi' => $loi,
            ];
        }
    }

    /** Lưu một dòng đã qua xem trước/chỉnh sửa. Trả về false nếu thiếu dữ liệu bắt buộc hoặc trùng tên. */
    public function luu(array $dong): bool
    {
        $name = trim((string) ($dong['tensanpham'] ?? ''));

        if ($name === '' || SanPham::where('tensanpham', $name)->exists()) {
            return false;
        }

        $loai = $this->findOrCreateCategory(trim((string) ($dong['loaisanpham'] ?? '')));
        $hang = $this->findOrCreateBrand(trim((string) ($dong['hangsanxuat'] ?? '')));

        if (! $loai || ! $hang) {
            return false;
        }

        $quantity = max(0, (int) $this->parseNumber($dong['soluong'] ?? 0));
        $price = max(0, $this->parseNumber($dong['dongia'] ?? 0));
        $discount = max(0, min(100, (int) $this->parseNumber($dong['giamgia'] ?? 0)));
        $rating = max(0, min(5, $this->parseNumber($dong['danhgia'] ?? 0)));

        DB::transaction(function () use ($name, $loai, $hang, $quantity, $price, $discount, $rating, $dong): void {
            $product = new SanPham([
                'loaisanpham_id' => $loai->id,
                'hangsanxuat_id' => $hang->id,
                'tensanpham' => $name,
                'tensanpham_slug' => Str::slug($name),
                'soluong' => 0,
                'dongia' => $price,
                'giamgia' => $discount,
                'danhgia' => $rating,
                'motasanpham' => $this->stringValue($dong['motasanpham'] ?? null),
                'chatlieuday' => $this->stringValue($dong['chatlieuday'] ?? null),
                'matkinh' => $this->stringValue($dong['matkinh'] ?? null),
                'dochieunuoc' => $this->stringValue($dong['dochieunuoc'] ?? null),
                'hinhanh' => null,
            ]);
            $product->save();

            if ($quantity > 0) {
                // File Excel ở trang Sản phẩm: cột Đơn giá là giá bán, sản phẩm
                // đã được tạo với giá đó nên phiếu nhập kèm theo không tính lại giá.
                $this->stockReceipts->receive(
                    $this->stockReceipts->defaultExcelSupplier()->id,
                    [['sanpham_id' => $product->id, 'soluong' => $quantity, 'dongianhap' => $price]],
                    now()->toDateTimeString(),
                    'Nhập sản phẩm từ file Excel',
                    false,
                );
            }
        });

        return true;
    }

    private function findOrCreateCategory(string $value): ?LoaiSanPham
    {
        if ($value === '') {
            return null;
        }

        $byId = ctype_digit($value) ? LoaiSanPham::find((int) $value) : null;

        if ($byId) {
            return $byId;
        }

        $slug = Str::slug($value);

        return LoaiSanPham::where('tenloai_slug', $slug)->orWhere('tenloai', $value)->first()
            ?? LoaiSanPham::create(['tenloai' => $value, 'tenloai_slug' => $slug]);
    }

    private function findOrCreateBrand(string $value): ?HangSanXuat
    {
        if ($value === '') {
            return null;
        }

        $byId = ctype_digit($value) ? HangSanXuat::find((int) $value) : null;

        if ($byId) {
            return $byId;
        }

        $slug = Str::slug($value);

        return HangSanXuat::where('tenhang_slug', $slug)->orWhere('tenhang', $value)->first()
            ?? HangSanXuat::create(['tenhang' => $value, 'tenhang_slug' => $slug, 'hinhanh' => null]);
    }

    private function stringValue(mixed $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }

    private function parseNumber(mixed $value): float
    {
        if (is_int($value) || is_float($value)) {
            return (float) $value;
        }

        $value = trim((string) $value);
        $value = str_replace(["\u{00A0}", ' ', '₫', 'đ'], '', $value);
        $value = preg_replace('/[^0-9,.]/u', '', $value) ?? '';

        if ($value === '') {
            return 0;
        }

        $lastDot = strrpos($value, '.');
        $lastComma = strrpos($value, ',');

        if ($lastDot !== false && $lastComma !== false) {
            $value = $lastDot > $lastComma
                ? str_replace(',', '', $value)
                : str_replace('.', '', str_replace(',', '.', $value));
        } elseif ($lastComma !== false) {
            $value = substr_count($value, ',') === 1 && strlen($value) - $lastComma - 1 <= 2
                ? str_replace(',', '.', $value)
                : str_replace(',', '', $value);
        } elseif (substr_count($value, '.') > 1) {
            $value = str_replace('.', '', $value);
        } elseif ($lastDot !== false && strlen($value) - $lastDot - 1 === 3) {
            $value = str_replace('.', '', $value);
        }

        return is_numeric($value) ? (float) $value : 0;
    }
}
