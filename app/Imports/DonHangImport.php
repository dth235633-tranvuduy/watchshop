<?php

namespace App\Imports;

use App\Models\DonHang;
use App\Models\SanPham;
use App\Models\TinhTrang;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\ToArray;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

/**
 * Đọc file Excel đơn hàng thành danh sách dòng để XEM TRƯỚC và CHỈNH SỬA
 * trước khi nhập thật. Mỗi dòng trong file là MỘT đơn hàng với MỘT sản phẩm
 * (đơn bán lẻ/bán ngoài kênh web). Việc lưu vào CSDL chỉ diễn ra ở bước
 * xác nhận (DonHangController::postNhapXacNhan) thông qua phương thức luu().
 *
 * Đơn nhập từ Excel được xử lý giống đơn khách đặt trên web: trừ tồn kho,
 * ghi lịch sử đơn hàng, giá bán lấy theo cột Đơn giá — để trống thì tự lấy
 * giá đang bán trên web (đã trừ % giảm giá của sản phẩm).
 */
class DonHangImport implements ToArray, WithHeadingRow
{
    /** @var array<int, array<string, mixed>> */
    public array $rows = [];

    /**
     * Đọc toàn bộ các dòng của file Excel đơn hàng (mỗi dòng là một đơn với một sản phẩm), gắn số dòng và đánh dấu lỗi từng dòng (thiếu dữ liệu, sản phẩm không tồn tại, không đủ tồn kho) để hiển thị ở trang xem trước — chưa lưu vào cơ sở dữ liệu.
     */
    public function array(array $rows): void
    {
        foreach ($rows as $index => $row) {
            $tenNguoiNhan = trim((string) ($row['tennguoinhan'] ?? $row['ten_nguoi_nhan'] ?? $row['hoten'] ?? $row['ho_ten'] ?? $row['tenkhachhang'] ?? $row['ten_khach_hang'] ?? $row['khachhang'] ?? $row['name'] ?? $row['customer'] ?? ''));
            $dienThoai = trim((string) ($row['dienthoaigiaohang'] ?? $row['dien_thoai_giao_hang'] ?? $row['sodienthoai'] ?? $row['so_dien_thoai'] ?? $row['sdt_giao_hang'] ?? $row['sdt'] ?? $row['phone'] ?? ''));
            $diaChi = trim((string) ($row['diachigiaohang'] ?? $row['dia_chi_giao_hang'] ?? $row['diachi'] ?? $row['dia_chi'] ?? $row['address'] ?? ''));
            $tenSanPham = trim((string) ($row['tensanpham'] ?? $row['ten_san_pham'] ?? $row['sanpham'] ?? $row['product_name'] ?? ''));
            $soLuong = (int) $this->parseNumber($row['soluong'] ?? $row['so_luong'] ?? $row['quantity'] ?? $row['qty'] ?? 0);
            $donGia = $this->parseNumber($row['dongia'] ?? $row['don_gia'] ?? $row['dongiaban'] ?? $row['don_gia_ban'] ?? $row['price'] ?? 0);
            $thanhToanRaw = mb_strtolower(trim((string) ($row['phuongthucthanhtoan'] ?? $row['phuong_thuc_thanh_toan'] ?? $row['thanhtoan'] ?? $row['thanh_toan'] ?? $row['payment'] ?? '')));
            $tinhTrang = trim((string) ($row['tinhtrang'] ?? $row['tinh_trang'] ?? $row['trangthai'] ?? $row['trang_thai'] ?? $row['status'] ?? ''));

            $sanPham = $tenSanPham !== '' ? SanPham::where('tensanpham', $tenSanPham)->first() : null;

            $loi = null;
            if ($tenNguoiNhan === '') {
                $loi = 'Thiếu tên người nhận.';
            } elseif ($dienThoai === '') {
                $loi = 'Thiếu số điện thoại giao hàng.';
            } elseif ($diaChi === '') {
                $loi = 'Thiếu địa chỉ giao hàng.';
            } elseif ($tenSanPham === '') {
                $loi = 'Thiếu tên sản phẩm.';
            } elseif (! $sanPham) {
                $loi = "Sản phẩm \"{$tenSanPham}\" chưa tồn tại trong hệ thống.";
            } elseif ($soLuong < 1) {
                $loi = 'Số lượng phải lớn hơn 0.';
            } elseif ($sanPham->soluong < $soLuong) {
                $loi = "Tồn kho của \"{$tenSanPham}\" chỉ còn {$sanPham->soluong}.";
            } elseif ($tinhTrang !== '' && ! TinhTrang::where('tinhtrang', $tinhTrang)->exists()) {
                $loi = "Không tìm thấy tình trạng \"{$tinhTrang}\".";
            }

            $this->rows[] = [
                'tennguoinhan' => $tenNguoiNhan,
                'dienthoaigiaohang' => $dienThoai,
                'diachigiaohang' => $diaChi,
                'tensanpham' => $tenSanPham,
                'soluong' => max(0, $soLuong),
                'dongia' => max(0, $donGia),
                'phuongthucthanhtoan' => str_contains($thanhToanRaw, 'bank') || str_contains($thanhToanRaw, 'khoan') ? 'bank' : 'cod',
                'tinhtrang' => $tinhTrang,
                'ghichu' => trim((string) ($row['ghichu'] ?? $row['ghi_chu'] ?? $row['note'] ?? '')),
                '_dong' => $index + 2,
                '_loi' => $loi,
            ];
        }
    }

    /** Lưu một dòng đã qua xem trước/chỉnh sửa thành một đơn hàng thật. Trả về false nếu dòng không hợp lệ. */
    public function luu(array $dong): bool
    {
        $tenNguoiNhan = trim((string) ($dong['tennguoinhan'] ?? ''));
        $dienThoai = trim((string) ($dong['dienthoaigiaohang'] ?? ''));
        $diaChi = trim((string) ($dong['diachigiaohang'] ?? ''));
        $tenSanPham = trim((string) ($dong['tensanpham'] ?? ''));
        $soLuong = (int) $this->parseNumber($dong['soluong'] ?? 0);
        $donGia = $this->parseNumber($dong['dongia'] ?? 0);
        $tinhTrang = trim((string) ($dong['tinhtrang'] ?? ''));

        if ($tenNguoiNhan === '' || $dienThoai === '' || $diaChi === '' || $tenSanPham === '' || $soLuong < 1) {
            return false;
        }

        $sanPham = SanPham::where('tensanpham', $tenSanPham)->first();

        if (! $sanPham || $sanPham->soluong < $soLuong) {
            return false;
        }

        $trangThai = $tinhTrang !== ''
            ? TinhTrang::where('tinhtrang', $tinhTrang)->first()
            : TinhTrang::firstOrCreate(['tinhtrang' => 'Chờ xác nhận']);

        if (! $trangThai) {
            return false;
        }

        // Để trống đơn giá thì lấy giá đang bán trên web (đã trừ % giảm giá),
        // giống hệt cách tính giá của một đơn đặt trên web.
        $donGiaBan = $donGia > 0
            ? $donGia
            : round((float) $sanPham->dongia * (100 - (int) $sanPham->giamgia) / 100, 2);

        $phuongThuc = ($dong['phuongthucthanhtoan'] ?? 'cod') === 'bank' ? 'bank' : 'cod';

        DB::transaction(function () use ($dong, $trangThai, $tenNguoiNhan, $dienThoai, $diaChi, $sanPham, $soLuong, $donGiaBan, $phuongThuc): void {
            $donHang = DonHang::create([
                'user_id' => null,
                'voucher_id' => null,
                'tinhtrang_id' => $trangThai->id,
                'da_thanh_toan' => $trangThai->tinhtrang === 'Đã giao',
                'cho_xac_nhan_thanh_toan' => false,
                'tennguoinhan' => $tenNguoiNhan,
                'dienthoaigiaohang' => $dienThoai,
                'diachigiaohang' => $diaChi,
                'ghichu' => trim((string) ($dong['ghichu'] ?? '')) ?: null,
                'phuongthucthanhtoan' => $phuongThuc,
                'tiengiam' => 0,
                'tongtien' => $soLuong * $donGiaBan,
            ]);

            $donHang->DonHang_ChiTiet()->create([
                'sanpham_id' => $sanPham->id,
                'tensanpham_snapshot' => $sanPham->tensanpham,
                'soluongban' => $soLuong,
                'dongiaban' => $donGiaBan,
            ]);

            $sanPham->decrement('soluong', $soLuong);

            $donHang->ghiLichSu(Auth::id(), 'Đơn hàng được nhập từ file Excel.');
        });

        return true;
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
