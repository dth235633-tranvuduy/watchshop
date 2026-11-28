<?php

namespace Tests\Feature;

use App\Models\DanhGia;
use App\Models\HangSanXuat;
use App\Models\LoaiSanPham;
use App\Models\SanPham;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class HomePageTest extends TestCase
{
    use RefreshDatabase;

    private function createProduct(string $name): SanPham
    {
        $category = LoaiSanPham::firstOrCreate(
            ['tenloai_slug' => 'quartz-may-pin-dien-tu'],
            ['tenloai' => 'Quartz (Máy pin - Điện tử)']
        );
        $brand = HangSanXuat::firstOrCreate(
            ['tenhang_slug' => 'longines'],
            ['tenhang' => 'Longines']
        );

        return SanPham::create([
            'loaisanpham_id' => $category->id,
            'hangsanxuat_id' => $brand->id,
            'tensanpham' => $name,
            'tensanpham_slug' => Str::slug($name),
            'soluong' => 5,
            'dongia' => 1000000,
            'giamgia' => 0,
            'hinhanh' => 'sp/demo.jpg',
        ]);
    }

    public function test_home_shows_commitment_plaques_guide_and_real_stats(): void
    {
        $this->createProduct('Đồng hồ nam Longines Hydroconquest');
        $this->createProduct('Đồng hồ nam Longines Master');

        $this->get(route('frontend.home'))
            ->assertOk()
            ->assertSee('Cam Kết Vàng Của WatchShop')
            ->assertSee('Đền')
            ->assertSee('Cẩm Nang Chọn Mua')
            ->assertSee('data-count="2"', false)
            ->assertDontSee('Khách Hàng Nói Về WatchShop');
    }

    public function test_home_shows_only_visible_real_reviews_as_testimonials(): void
    {
        $user = User::factory()->create(['is_active' => true, 'name' => 'Nguyễn Văn A']);
        $product = $this->createProduct('Đồng hồ nam Longines Hydroconquest');

        DanhGia::create([
            'sanpham_id' => $product->id,
            'user_id' => $user->id,
            'sosao' => 5,
            'binhluan' => 'Đồng hồ rất đẹp, đóng gói sang trọng, giao hàng nhanh.',
            'trangthai' => 'hien_thi',
        ]);
        DanhGia::create([
            'sanpham_id' => $product->id,
            'user_id' => $user->id,
            'sosao' => 5,
            'binhluan' => 'Đánh giá này đang bị ẩn không được hiện.',
            'trangthai' => 'an',
        ]);

        $this->get(route('frontend.home'))
            ->assertOk()
            ->assertSee('Khách Hàng Nói Về WatchShop')
            ->assertSee('Đồng hồ rất đẹp, đóng gói sang trọng')
            ->assertSee('Nguyễn Văn A')
            ->assertDontSee('Đánh giá này đang bị ẩn');
    }
}
