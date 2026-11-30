<?php

namespace App\Services;

use App\Mail\HangVeEmail;
use App\Models\DangKyHangVe;
use App\Models\PhieuNhap;
use App\Models\SanPham;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use RuntimeException;
use Throwable;

class StockReceiptService
{
    /**
     * Hệ số tính giá bán từ đơn giá nhập: cộng 10% VAT và 5% phí dịch vụ.
     */
    public const HE_SO_GIA_BAN = 1.15;

    /**
     * Giá bán cho khách, suy ra từ đơn giá nhập và làm tròn đến nghìn đồng.
     */
    public static function giaBanTuGiaNhap(float $giaNhap): float
    {
        return round($giaNhap * self::HE_SO_GIA_BAN / 1000) * 1000;
    }

    /**
     * Tách một số tiền bán thành 3 phần theo đúng công thức định giá của shop
     * (giá bán = giá nhập × 1,15): tiền nhập (vốn), thuế VAT 10% và doanh thu
     * thực 5% của shop. Suy ngược từ tiền bán nên áp dụng được cho mọi đơn
     * hàng. Phần doanh thu tính bằng hiệu số để ba phần cộng lại luôn khớp
     * đúng tiền bán, không lệch vì làm tròn.
     *
     * @return array{tien_nhap: float, thue_vat: float, doanh_thu: float}
     */
    public static function tachTienBan(float $tienBan): array
    {
        $tienNhap = $tienBan / self::HE_SO_GIA_BAN;
        $thueVat = $tienBan * 10 / 115;

        return [
            'tien_nhap' => $tienNhap,
            'thue_vat' => $thueVat,
            'doanh_thu' => $tienBan - $tienNhap - $thueVat,
        ];
    }

    /**
     * Tạo một phiếu nhập kho hoàn chỉnh trong một transaction: lưu phiếu và
     * các dòng chi tiết, cộng tồn kho, tính lại giá bán theo giá nhập
     * (× 1,15) nếu $capNhatGiaBan bật, và sau khi giao dịch thành công thì
     * gửi email thông báo cho khách đã đăng ký chờ hàng về.
     *
     * @param  array<int, array{sanpham_id: int, soluong: int, dongianhap: float}>  $items
     */
    public function receive(
        int $supplierId,
        array $items,
        ?string $receivedAt = null,
        ?string $note = null,
        bool $capNhatGiaBan = true,
    ): PhieuNhap {
        $thongBaoHangVe = [];

        $receipt = DB::transaction(function () use ($supplierId, $items, $receivedAt, $note, $capNhatGiaBan, &$thongBaoHangVe): PhieuNhap {
            $receipt = PhieuNhap::create([
                'nhacungcap_id' => $supplierId,
                'user_id' => Auth::id(),
                'ma_phieu' => 'PN-'.now()->format('YmdHis').'-'.strtoupper(substr(bin2hex(random_bytes(3)), 0, 6)),
                'ngaynhap' => $receivedAt ?: now(),
                'ghichu' => $note,
                'tongtien' => 0,
            ]);

            $total = 0;

            foreach ($items as $item) {
                $product = SanPham::whereKey($item['sanpham_id'])->lockForUpdate()->first();

                if (! $product) {
                    throw new RuntimeException("Sản phẩm ID {$item['sanpham_id']} không tồn tại.");
                }

                $hetHangTruocKhiNhap = (int) $product->soluong <= 0;

                $product->increment('soluong', $item['soluong']);

                if ($hetHangTruocKhiNhap && (int) $item['soluong'] > 0) {
                    if (DangKyHangVe::coBang()) {
                        $lienHesChoHang = DangKyHangVe::query()
                            ->where('sanpham_id', $product->id)
                            ->where('da_co_hang', false)
                            ->pluck('lien_he')
                            ->all();

                        if ($lienHesChoHang !== []) {
                            $thongBaoHangVe[] = ['sanpham_id' => $product->id, 'lien_hes' => $lienHesChoHang];
                        }
                    }

                    DangKyHangVe::danhDauCoHang($product->id);
                }

                if ($capNhatGiaBan && $item['dongianhap'] > 0) {
                    $product->update(['dongia' => self::giaBanTuGiaNhap($item['dongianhap'])]);
                }

                $receipt->ChiTiet()->create([
                    'sanpham_id' => $item['sanpham_id'],
                    'tensanpham_snapshot' => $product->tensanpham,
                    'soluong' => $item['soluong'],
                    'dongianhap' => $item['dongianhap'],
                ]);

                $total += $item['soluong'] * $item['dongianhap'];
            }

            $receipt->update(['tongtien' => $total]);

            return $receipt;
        });

        $this->guiEmailThongBaoHangVe($thongBaoHangVe);

        return $receipt;
    }

    /**
     * Gửi email cho khách đã đăng ký chờ hàng bằng email khi sản phẩm được
     * nhập lại từ trạng thái hết hàng. Khách để lại số điện thoại thì shop
     * liên hệ thủ công theo danh sách ở trang Kho. Lỗi gởi mail không được
     * làm hỏng phiếu nhập.
     *
     * @param  array<int, array{sanpham_id: int, lien_hes: array<int, string>}>  $thongBaoHangVe
     */
    private function guiEmailThongBaoHangVe(array $thongBaoHangVe): void
    {
        foreach ($thongBaoHangVe as $thongBao) {
            $product = SanPham::with('LoaiSanPham')->find($thongBao['sanpham_id']);

            if (! $product) {
                continue;
            }

            foreach (array_unique($thongBao['lien_hes']) as $lienHe) {
                if (! filter_var($lienHe, FILTER_VALIDATE_EMAIL)) {
                    continue;
                }

                try {
                    Mail::to($lienHe)->send(new HangVeEmail($product));
                } catch (Throwable $e) {
                    report($e);
                }
            }
        }
    }
}
