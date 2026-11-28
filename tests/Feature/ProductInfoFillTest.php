<?php

namespace Tests\Feature;

use App\Models\HangSanXuat;
use App\Models\LoaiSanPham;
use App\Models\SanPham;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class ProductInfoFillTest extends TestCase
{
    use RefreshDatabase;

    private function createProduct(string $brandName, string $name, array $overrides = []): SanPham
    {
        $category = LoaiSanPham::firstOrCreate(
            ['tenloai_slug' => 'quartz-may-pin-dien-tu'],
            ['tenloai' => 'Quartz (Máy pin - Điện tử)']
        );
        $brand = HangSanXuat::firstOrCreate(
            ['tenhang_slug' => Str::slug($brandName)],
            ['tenhang' => $brandName]
        );

        return SanPham::create(array_merge([
            'loaisanpham_id' => $category->id,
            'hangsanxuat_id' => $brand->id,
            'tensanpham' => $name,
            'tensanpham_slug' => Str::slug($name).'-'.uniqid(),
            'soluong' => 5,
            'dongia' => 1000000,
            'giamgia' => 10,
        ], $overrides));
    }

    public function test_command_fills_specs_by_product_line(): void
    {
        $product = $this->createProduct('Longines', 'Đồng hồ nam Longines Hydroconquest L3.769.3.98.7 (L37693987)');

        $this->artisan('watchshop:fill-product-info')->assertSuccessful();

        $product->refresh();
        $this->assertSame('300 mét (30 ATM)', $product->dochieunuoc);
        $this->assertSame('Kính Sapphire chống phản chiếu', $product->matkinh);
        $this->assertSame('Thép không gỉ 316L', $product->chatlieuday);
        $this->assertNotEmpty($product->motasanpham);
        $this->assertStringContainsString('HydroConquest', $product->motasanpham);
    }

    public function test_command_falls_back_to_brand_then_defaults(): void
    {
        $mido = $this->createProduct('Mido', 'Đồng hồ nam Mido Baroncelli M8600');
        $unknown = $this->createProduct('Hãng Lạ', 'Đồng hồ XYZ 123');

        $this->artisan('watchshop:fill-product-info')->assertSuccessful();

        $this->assertSame('100 mét (10 ATM)', $mido->refresh()->dochieunuoc);
        $unknown->refresh();
        $this->assertSame('Kính khoáng cứng', $unknown->matkinh);
        $this->assertNotEmpty($unknown->motasanpham);
    }

    public function test_command_does_not_overwrite_existing_info_without_force(): void
    {
        $product = $this->createProduct('Longines', 'Đồng hồ nam Longines Hydroconquest L3.769.3.98.7', [
            'matkinh' => 'Kính tự nhập tay',
        ]);

        $this->artisan('watchshop:fill-product-info')->assertSuccessful();
        $this->assertSame('Kính tự nhập tay', $product->refresh()->matkinh);
        // Các trường còn trống vẫn được điền.
        $this->assertSame('300 mét (30 ATM)', $product->dochieunuoc);

        $this->artisan('watchshop:fill-product-info --force')->assertSuccessful();
        $this->assertSame('Kính Sapphire chống phản chiếu', $product->refresh()->matkinh);
    }

    public function test_detail_page_shows_specs_and_highlights(): void
    {
        $product = $this->createProduct('Longines', 'Đồng hồ nam Longines Hydroconquest L3.769.3.98.7 (L37693987)');
        $this->artisan('watchshop:fill-product-info')->assertSuccessful();

        $this->get(route('frontend.sanpham.chitiet', [
            'tenloai_slug' => 'quartz-may-pin-dien-tu',
            'tensanpham_slug' => $product->tensanpham_slug,
        ]))
            ->assertOk()
            ->assertSee('Thông số kỹ thuật')
            ->assertSee('300 mét (30 ATM)')
            ->assertSee('Thể thao sang trọng')
            ->assertSee('Đổi trả dễ dàng trong 7 ngày');
    }
}
