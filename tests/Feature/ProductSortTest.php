<?php

namespace Tests\Feature;

use App\Models\HangSanXuat;
use App\Models\LoaiSanPham;
use App\Models\SanPham;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductSortTest extends TestCase
{
    use RefreshDatabase;

    private function taoBaSanPham(): void
    {
        $category = LoaiSanPham::create(['tenloai' => 'Đồng hồ nam', 'tenloai_slug' => 'dong-ho-nam']);
        $brand = HangSanXuat::create(['tenhang' => 'Watch Brand', 'tenhang_slug' => 'watch-brand']);

        $products = [
            ['tensanpham' => 'Watch Dat Nhat', 'tensanpham_slug' => 'watch-dat-nhat', 'dongia' => 9000000],
            ['tensanpham' => 'Watch Re Nhat', 'tensanpham_slug' => 'watch-re-nhat', 'dongia' => 1000000],
            ['tensanpham' => 'Watch Tam Trung', 'tensanpham_slug' => 'watch-tam-trung', 'dongia' => 5000000],
        ];

        foreach ($products as $product) {
            SanPham::create($product + [
                'loaisanpham_id' => $category->id,
                'hangsanxuat_id' => $brand->id,
                'soluong' => 5,
            ]);
        }
    }

    public function test_sort_by_price_ascending(): void
    {
        $this->taoBaSanPham();

        $this->get(route('frontend.sanpham', ['sapxep' => 'gia_thap']))
            ->assertOk()
            ->assertSeeInOrder(['Watch Re Nhat', 'Watch Tam Trung', 'Watch Dat Nhat']);
    }

    public function test_sort_by_price_descending(): void
    {
        $this->taoBaSanPham();

        $this->get(route('frontend.sanpham', ['sapxep' => 'gia_cao']))
            ->assertOk()
            ->assertSeeInOrder(['Watch Dat Nhat', 'Watch Tam Trung', 'Watch Re Nhat']);
    }

    public function test_invalid_sort_value_falls_back_to_default_listing(): void
    {
        $this->taoBaSanPham();

        $this->get(route('frontend.sanpham', ['sapxep' => 'gia_khong_ton_tai']))
            ->assertOk()
            ->assertSee('Watch Re Nhat');
    }
}
