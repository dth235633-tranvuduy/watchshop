<?php

namespace Tests\Feature;

use App\Models\HangSanXuat;
use App\Models\LoaiSanPham;
use App\Models\SanPham;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoundPricesTest extends TestCase
{
    use RefreshDatabase;

    public function test_round_prices_command_rounds_to_nearest_thousand(): void
    {
        $category = LoaiSanPham::create(['tenloai' => 'Đồng hồ nam', 'tenloai_slug' => 'dong-ho-nam']);
        $brand = HangSanXuat::create(['tenhang' => 'Watch Brand', 'tenhang_slug' => 'watch-brand']);

        $le = SanPham::create([
            'loaisanpham_id' => $category->id,
            'hangsanxuat_id' => $brand->id,
            'tensanpham' => 'Odd Price Watch',
            'tensanpham_slug' => 'odd-price-watch',
            'soluong' => 5,
            'dongia' => 900311,
        ]);

        $chan = SanPham::create([
            'loaisanpham_id' => $category->id,
            'hangsanxuat_id' => $brand->id,
            'tensanpham' => 'Round Price Watch',
            'tensanpham_slug' => 'round-price-watch',
            'soluong' => 5,
            'dongia' => 1500000,
        ]);

        $this->artisan('watchshop:round-prices')->assertSuccessful();

        $this->assertSame(900000.0, (float) $le->fresh()->dongia);
        $this->assertSame(1500000.0, (float) $chan->fresh()->dongia);
    }
}
