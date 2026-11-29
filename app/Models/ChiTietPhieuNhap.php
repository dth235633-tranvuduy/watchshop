<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ChiTietPhieuNhap extends Model
{
    protected $table = 'chitietphieunhap';

    protected $fillable = ['phieunhap_id', 'sanpham_id', 'tensanpham_snapshot', 'soluong', 'dongianhap'];

    protected function casts(): array
    {
        return ['dongianhap' => 'decimal:2'];
    }

    /**
     * Quan hệ: dòng phiếu nhập thuộc về một phiếu nhập.
     */
    public function PhieuNhap(): BelongsTo
    {
        return $this->belongsTo(PhieuNhap::class, 'phieunhap_id');
    }

    /**
     * Quan hệ: dòng phiếu nhập thuộc về một sản phẩm.
     */
    public function SanPham(): BelongsTo
    {
        return $this->belongsTo(SanPham::class, 'sanpham_id');
    }
}
