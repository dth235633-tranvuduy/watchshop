<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Schema;

class YeuCauDoiTra extends Model
{
    /** Số ngày được gửi yêu cầu đổi/trả kể từ khi đơn được giao. */
    public const SO_NGAY_DUOC_DOI_TRA = 7;

    /** Các trạng thái của một yêu cầu đổi/trả, kèm nhãn hiển thị. */
    public const TRANG_THAI = [
        'cho_duyet' => 'Chờ duyệt',
        'da_duyet' => 'Đã duyệt — chờ nhận hàng',
        'tu_choi' => 'Bị từ chối',
        'hoan_tat' => 'Hoàn tất',
        'da_huy' => 'Khách đã hủy',
    ];

    /** Các loại yêu cầu, kèm nhãn hiển thị. */
    public const LOAI = [
        'tra' => 'Trả hàng — hoàn tiền',
        'doi' => 'Đổi sản phẩm khác',
    ];

    /** Trạng thái còn hiệu lực: chiếm số lượng được đổi/trả của đơn. */
    public const TRANG_THAI_CON_HIEU_LUC = ['cho_duyet', 'da_duyet', 'hoan_tat'];

    protected $table = 'yeucaudoitra';

    protected $fillable = [
        'donhang_id',
        'user_id',
        'loai',
        'lydo',
        'sdt_hoan_tien',
        'ngan_hang',
        'so_tai_khoan',
        'ten_chu_tai_khoan',
        'ghichu_hoan_tien',
        'trangthai',
        'ghichu_admin',
        'da_hoan_kho',
    ];

    protected function casts(): array
    {
        return [
            'da_hoan_kho' => 'boolean',
        ];
    }

    /**
     * Bảng yêu cầu đổi/trả chỉ tồn tại sau khi chạy migration tương ứng.
     * Kiểm tra này giúp web không lỗi khi code mới được deploy trước migration.
     */
    public static function coBang(): bool
    {
        return Schema::hasTable('yeucaudoitra');
    }

    /**
     * Quan hệ: yêu cầu đổi/trả thuộc về một đơn hàng.
     */
    public function DonHang(): BelongsTo
    {
        return $this->belongsTo(DonHang::class, 'donhang_id');
    }

    /**
     * Quan hệ: yêu cầu đổi/trả thuộc về một người dùng.
     */
    public function User(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Quan hệ: yêu cầu đổi/trả có nhiều dòng yêu cầu đổi/trả.
     */
    public function ChiTiet(): HasMany
    {
        return $this->hasMany(YeuCauDoiTraChiTiet::class, 'yeucaudoitra_id');
    }

    /**
     * Nhãn tiếng Việt của trạng thái yêu cầu đổi/trả.
     */
    public function tenTrangThai(): string
    {
        return self::TRANG_THAI[$this->trangthai] ?? $this->trangthai;
    }

    /**
     * Nhãn tiếng Việt của loại yêu cầu (đổi hàng hoặc trả hàng).
     */
    public function tenLoai(): string
    {
        return self::LOAI[$this->loai] ?? $this->loai;
    }

    /** Tổng tiền của các sản phẩm trong yêu cầu, theo giá lúc mua. */
    public function tongTien(): float
    {
        return (float) $this->ChiTiet->sum(fn (YeuCauDoiTraChiTiet $ct) => $ct->soluong * (float) $ct->dongia);
    }
}
