<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class SanPham extends Model
{
    use SoftDeletes;

    protected $table = 'sanpham';

    protected $fillable = [
        'loaisanpham_id',
        'hangsanxuat_id',
        'tensanpham',
        'tensanpham_slug',
        'soluong',
        'dongia',
        'giamgia',
        'danhgia',
        'hinhanh',
        'motasanpham',
        'chatlieuday',
        'phongcach',
        'matkinh',
        'dochieunuoc',
    ];

    protected function casts(): array
    {
        return [
            'dongia' => 'decimal:2',
            'giamgia' => 'integer',
            'danhgia' => 'decimal:1',
        ];
    }

    /**
     * Quan hệ: sản phẩm thuộc về một loại sản phẩm.
     */
    public function LoaiSanPham(): BelongsTo
    {
        return $this->belongsTo(LoaiSanPham::class, 'loaisanpham_id');
    }

    /**
     * Quan hệ: sản phẩm thuộc về một thương hiệu.
     */
    public function HangSanXuat(): BelongsTo
    {
        return $this->belongsTo(HangSanXuat::class, 'hangsanxuat_id');
    }

    /**
     * Quan hệ: sản phẩm có nhiều dòng chi tiết đơn hàng.
     */
    public function DonHang_ChiTiet(): HasMany
    {
        return $this->hasMany(DonHang_ChiTiet::class, 'sanpham_id');
    }
}
