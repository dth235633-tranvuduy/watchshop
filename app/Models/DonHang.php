<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

class DonHang extends Model
{
    /**
     * Luồng trạng thái giao hàng của một đơn, theo thứ tự tiến triển.
     * Thanh toán được theo dõi riêng ở cột da_thanh_toan.
     *
     * @var array<int, string>
     */
    public const LUONG_TRANG_THAI = ['Chờ xác nhận', 'Đã xác nhận', 'Đang giao', 'Đã giao', 'Đã hủy'];

    protected $table = 'donhang';

    protected $fillable = ['user_id', 'voucher_id', 'tinhtrang_id', 'da_thanh_toan', 'cho_xac_nhan_thanh_toan', 'tennguoinhan', 'dienthoaigiaohang', 'diachigiaohang', 'ghichu', 'lydo_huy', 'phuongthucthanhtoan', 'tiengiam', 'tongtien'];

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
            'da_thanh_toan' => 'boolean',
            'cho_xac_nhan_thanh_toan' => 'boolean',
            'tiengiam' => 'decimal:2',
            'tongtien' => 'decimal:2',
        ];
    }

    public function User(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function TinhTrang(): BelongsTo
    {
        return $this->belongsTo(TinhTrang::class, 'tinhtrang_id');
    }

    public function Voucher(): BelongsTo
    {
        return $this->belongsTo(Voucher::class, 'voucher_id');
    }

    public function DonHang_ChiTiet(): HasMany
    {
        return $this->hasMany(DonHang_ChiTiet::class, 'donhang_id');
    }

    public function LichSu(): HasMany
    {
        return $this->hasMany(DonHangLichSu::class, 'donhang_id')
            ->orderBy('created_at')
            ->orderBy('id');
    }

    /**
     * Bảng lịch sử chỉ tồn tại sau khi chạy migration tạo bảng donhang_lichsu.
     * Kiểm tra này giúp web không lỗi khi code mới được deploy trước migration.
     */
    public static function coBangLichSu(): bool
    {
        return Schema::hasTable('donhang_lichsu');
    }

    /**
     * Cột chờ xác nhận thanh toán chỉ tồn tại sau khi chạy migration tương ứng.
     * Kiểm tra này giúp web không lỗi khi code mới được deploy trước migration.
     */
    public static function coCotChoXacNhanThanhToan(): bool
    {
        return Schema::hasColumn('donhang', 'cho_xac_nhan_thanh_toan');
    }

    /**
     * Nhãn trạng thái thanh toán gộp 3 nấc để hiển thị thống nhất mọi nơi:
     * đã thanh toán / chờ shop xác nhận (khách đã báo chuyển khoản) / chưa thanh toán.
     */
    public function nhanThanhToan(): string
    {
        if ($this->da_thanh_toan) {
            return 'Đã thanh toán';
        }

        if ($this->cho_xac_nhan_thanh_toan) {
            return 'Chờ xác nhận thanh toán';
        }

        return 'Chưa thanh toán';
    }

    /**
     * Lịch sử trạng thái của đơn, hoặc danh sách rỗng khi chưa có bảng lịch sử.
     */
    public function lichSuTrangThai(): Collection
    {
        if (! self::coBangLichSu()) {
            return collect();
        }

        return $this->LichSu;
    }

    /**
     * Ghi lại một mốc lịch sử cho trạng thái hiện tại của đơn hàng.
     * Trả về null (và không ghi gì) khi bảng lịch sử chưa được tạo.
     * $tenTrangThai cho phép ghi một sự kiện không đổi trạng thái giao hàng,
     * ví dụ mốc "Đã thanh toán".
     */
    public function ghiLichSu(?int $userId = null, ?string $ghiChu = null, ?string $tenTrangThai = null): ?DonHangLichSu
    {
        if (! self::coBangLichSu()) {
            return null;
        }

        if ($tenTrangThai === null && $this->tinhtrang_id) {
            $tenTrangThai = TinhTrang::whereKey($this->tinhtrang_id)->value('tinhtrang');
        }

        return $this->LichSu()->create([
            'tinhtrang_id' => $this->tinhtrang_id,
            'ten_trang_thai' => $tenTrangThai ?? 'Không rõ',
            'user_id' => $userId,
            'ghichu' => $ghiChu,
        ]);
    }

    public function YeuCauDoiTra(): HasMany
    {
        return $this->hasMany(YeuCauDoiTra::class, 'donhang_id')->latest();
    }

    /**
     * Các yêu cầu đổi/trả của đơn, hoặc danh sách rỗng khi chưa có bảng yeucaudoitra.
     */
    public function danhSachDoiTra(): Collection
    {
        if (! YeuCauDoiTra::coBang()) {
            return collect();
        }

        return $this->YeuCauDoiTra;
    }

    /** Thời điểm đơn được giao thành công, suy từ lịch sử trạng thái. */
    public function thoiDiemGiaoHang(): ?Carbon
    {
        if (self::coBangLichSu()) {
            $mocGiao = $this->LichSu
                ->where('ten_trang_thai', 'Đã giao')
                ->last();

            if ($mocGiao) {
                return $mocGiao->created_at;
            }
        }

        return $this->TinhTrang?->tinhtrang === 'Đã giao' ? $this->updated_at : null;
    }

    /** Đơn còn trong hạn gửi yêu cầu đổi/trả hay không (7 ngày kể từ khi giao). */
    public function conHanDoiTra(): bool
    {
        $thoiDiemGiao = $this->thoiDiemGiaoHang();

        return $thoiDiemGiao !== null
            && now()->lessThanOrEqualTo($thoiDiemGiao->copy()->addDays(YeuCauDoiTra::SO_NGAY_DUOC_DOI_TRA)->endOfDay());
    }

    /** Số lượng của một sản phẩm đã nằm trong các yêu cầu đổi/trả còn hiệu lực. */
    public function soLuongDaYeuCauDoiTra(int $sanphamId): int
    {
        if (! YeuCauDoiTra::coBang()) {
            return 0;
        }

        return (int) YeuCauDoiTraChiTiet::query()
            ->whereHas('YeuCauDoiTra', function ($query): void {
                $query->where('donhang_id', $this->id)
                    ->whereIn('trangthai', YeuCauDoiTra::TRANG_THAI_CON_HIEU_LUC);
            })
            ->where('sanpham_id', $sanphamId)
            ->sum('soluong');
    }
}
