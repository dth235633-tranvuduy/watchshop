<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Voucher extends Model
{
    /** Các nhóm người dùng mà admin có thể chọn khi phát hành mã. */
    public const DOI_TUONG = [
        'tat_ca' => 'Tất cả mọi người',
        'khach_hang' => 'Khách hàng (có tài khoản)',
        'nhan_vien' => 'Nhân viên',
        'khach_vang_lai' => 'Khách vãng lai (chưa đăng nhập)',
    ];

    protected $fillable = ['code', 'loai_giam', 'giatrigiam', 'dieukien_toithieu', 'ngay_batdau', 'ngay_ketthuc', 'soluong', 'daludung', 'trangthai', 'doi_tuong'];

    protected function casts(): array
    {
        return [
            'giatrigiam' => 'decimal:2',
            'dieukien_toithieu' => 'decimal:2',
            'ngay_batdau' => 'datetime',
            'ngay_ketthuc' => 'datetime',
            'trangthai' => 'boolean',
        ];
    }

    /**
     * Kiểm tra mã còn dùng được hay không theo trạng thái bật/tắt, thời hạn, mức đơn tối thiểu và giới hạn tổng lượt dùng (daludung < soluong).
     */
    public function isUsable(float $subtotal): bool
    {
        $now = now();

        return $this->trangthai
            && $subtotal >= (float) $this->dieukien_toithieu
            && (! $this->ngay_batdau || $now->greaterThanOrEqualTo($this->ngay_batdau))
            && (! $this->ngay_ketthuc || $now->lessThanOrEqualTo($this->ngay_ketthuc))
            && ($this->soluong === null || $this->daludung < $this->soluong);
    }

    /**
     * Trả về lý do bằng tiếng Việt khiến mã không dùng được, hoặc null nếu mã dùng được.
     */
    public function unavailableReason(float $subtotal): ?string
    {
        $now = now(config('app.timezone'));

        if (! $this->trangthai) {
            return 'Mã giảm giá đang được tắt.';
        }
        if ($subtotal < (float) $this->dieukien_toithieu) {
            return 'Đơn hàng chưa đạt giá trị tối thiểu để dùng mã này.';
        }
        if ($this->ngay_batdau && $now->lessThan($this->ngay_batdau)) {
            return 'Mã giảm giá chưa bắt đầu hiệu lực.';
        }
        if ($this->ngay_ketthuc && $now->greaterThan($this->ngay_ketthuc)) {
            return 'Mã giảm giá đã hết hạn.';
        }
        if ($this->soluong !== null && $this->daludung >= $this->soluong) {
            return 'Mã giảm giá đã hết lượt sử dụng.';
        }

        return null;
    }

    /**
     * Nhóm của người đang thao tác: khách vãng lai là trạng thái chưa
     * đăng nhập, không phải một role trong cơ sở dữ liệu.
     */
    public static function nhomCua(?User $user): string
    {
        if (! $user) {
            return 'khach_vang_lai';
        }

        return match ($user->role) {
            'admin' => 'admin',
            'staff' => 'nhan_vien',
            default => 'khach_hang',
        };
    }

    /**
     * Tài khoản này đã dùng mã trong một đơn chưa hủy hay chưa
     * (mỗi tài khoản chỉ được dùng mỗi mã một lần).
     */
    public function daDungBoi(User $user): bool
    {
        return DonHang::query()
            ->where('user_id', $user->id)
            ->where('voucher_id', $this->id)
            ->whereHas('TinhTrang', fn ($query) => $query->where('tinhtrang', '!=', 'Đã hủy'))
            ->exists();
    }

    /**
     * Lý do người này không được áp mã (sai đối tượng, là admin,
     * hoặc đã dùng mã rồi); null nghĩa là được áp.
     */
    public function lyDoKhongApDungCho(?User $user): ?string
    {
        if ($user && $user->role === 'admin') {
            return 'Tài khoản quản trị không được áp dụng mã giảm giá. Vui lòng dùng tài khoản khách hàng để mua hàng.';
        }

        $doiTuong = $this->doi_tuong ?: 'tat_ca';

        if ($doiTuong !== 'tat_ca' && $doiTuong !== self::nhomCua($user)) {
            return match ($doiTuong) {
                'khach_hang' => 'Mã này chỉ dành cho khách hàng có tài khoản. Vui lòng đăng nhập để sử dụng.',
                'nhan_vien' => 'Mã này chỉ dành cho nhân viên của cửa hàng.',
                'khach_vang_lai' => 'Mã này chỉ dành cho khách chưa đăng nhập. Vui lòng đăng xuất để sử dụng.',
                default => 'Mã này không áp dụng cho tài khoản của bạn.',
            };
        }

        if ($user && $this->daDungBoi($user)) {
            return 'Bạn đã sử dụng mã này rồi — mỗi tài khoản chỉ được dùng mỗi mã 1 lần.';
        }

        return null;
    }

    /**
     * Tính số tiền được giảm cho một tổng tiền hàng theo loại mã (số tiền cố định hoặc phần trăm, có mức giảm tối đa).
     */
    public function discountFor(float $subtotal): float
    {
        if ($this->loai_giam === 'phantram') {
            return min($subtotal, $subtotal * (float) $this->giatrigiam / 100);
        }

        return min($subtotal, (float) $this->giatrigiam);
    }
}
