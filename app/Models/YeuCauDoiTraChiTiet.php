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

    public function YeuCauDoiTra(): BelongsTo
    {
        return $this->belongsTo(YeuCauDoiTra::class, 'yeucaudoitra_id');
    }

    public function SanPham(): BelongsTo
    {
        return $this->belongsTo(SanPham::class, 'sanpham_id');
    }
}
