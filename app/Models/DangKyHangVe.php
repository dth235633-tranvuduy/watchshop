<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Schema;

class DangKyHangVe extends Model
{
    protected $table = 'dangky_hangve';

    protected $fillable = ['sanpham_id', 'lien_he', 'da_co_hang'];

    protected function casts(): array
    {
        return [
            'da_co_hang' => 'boolean',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    /**
     * Quan hệ: đăng ký thông báo hàng về thuộc về một sản phẩm.
     */
    public function SanPham(): BelongsTo
    {
        return $this->belongsTo(SanPham::class, 'sanpham_id');
    }

    /**
     * Bảng chỉ tồn tại sau khi chạy migration tương ứng; các trang công khai
     * phải degrade gracefully nếu migration chưa được chạy.
     */
    public static function coBang(): bool
    {
        return Schema::hasTable('dangky_hangve');
    }

    /**
     * Đánh dấu mọi đăng ký đang chờ của sản phẩm là đã có hàng.
     */
    public static function danhDauCoHang(int $sanphamId): void
    {
        if (! self::coBang()) {
            return;
        }

        self::query()
            ->where('sanpham_id', $sanphamId)
            ->where('da_co_hang', false)
            ->update(['da_co_hang' => true]);
    }
}
