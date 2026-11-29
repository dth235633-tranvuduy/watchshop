<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class YeuCauDoiTraChiTiet extends Model
{
    protected $table = 'yeucaudoitra_chitiet';

    protected $fillable = [
        'yeucaudoitra_id',
        'sanpham_id',
        'tensanpham_snapshot',
        'soluong',
        'dongia',
    ];

    protected function casts(): array
    {
        return [
            'dongia' => 'decimal:2',
        ];
    }

    /**
     * Quan hệ: dòng yêu cầu đổi/trả thuộc về một yêu cầu đổi/trả.
     */
    public function YeuCauDoiTra(): BelongsTo
    {
        return $this->belongsTo(YeuCauDoiTra::class, 'yeucaudoitra_id');
    }

    /**
     * Quan hệ: dòng yêu cầu đổi/trả thuộc về một sản phẩm.
     */
    public function SanPham(): BelongsTo
    {
        return $this->belongsTo(SanPham::class, 'sanpham_id');
    }
}
