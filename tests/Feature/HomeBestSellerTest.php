<?php

namespace Tests\Feature;

use App\Models\DonHang;
use App\Models\DonHang_ChiTiet;
use App\Models\HangSanXuat;
use App\Models\LoaiSanPham;
use App\Models\SanPham;
use App\Models\TinhTrang;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Mục "Sản phẩm bán chạy" ở trang chủ: xếp hạng theo tổng số lượng đã bán
 * trong các đơn chưa bị hủy, hiển thị số lượng "Đã bán" trên thẻ sản phẩm
 * và ẩn hoàn toàn khi chưa có dữ liệu bán hàng.
 */
class HomeBestSellerTest extends TestCase
{
    use RefreshDatabase;

    private function createProduct(string $name, string $slug): SanPham
    {
        $category = LoaiSanPham::firstOrCreate(['tenloai_slug' => 'dong-ho-nam'], ['tenloai' => 'Đồng hồ nam']);
        $brand = HangSanXuat::firstOrCreate(['tenhang_slug' => 'watch-brand'], ['tenhang' => 'Watch Brand']);

        return SanPham::create([
            'loaisanpham_id' => $category->id,
            'hangsanxuat_id' => $brand->id,
            'tensanpham' => $name,
            'tensanpham_slug' => $slug,
            'soluong' => 20,
            'dongia' => 1000000,
            'hinhanh' => 'san-pham/'.$slug.'.jpg',
        ]);
    }

    private function recordSale(SanPham $product, int $qty, string $status = 'Đã giao'): void
    {
        $order = DonHang::create([
            'tinhtrang_id' => TinhTrang::firstOrCreate(['tinhtrang' => $status])->id,
            'tongtien' => $qty * 1000000,
            'tennguoinhan' => 'Khách kiểm tra',
            'dienthoaigiaohang' => '0900000000',
            'diachigiaohang' => 'Địa chỉ kiểm tra',
            'phuongthucthanhtoan' => 'cod',
        ]);

        DonHang_ChiTiet::create([
            'donhang_id' => $order->id,
            'sanpham_id' => $product->id,
            'tensanpham_snapshot' => $product->tensanpham,
            'soluongban' => $qty,
            'dongiaban' => 1000000,
        ]);
    }

    public function test_homepage_shows_best_sellers_ranked_by_units_sold(): void
    {
        $chayNhat = $this->createProduct('Đồng Hồ Bán Chạy Nhất', 'dong-ho-ban-chay-nhat');
        $chayVua = $this->createProduct('Đồng Hồ Bán Vừa', 'dong-ho-ban-vua');

        $this->recordSale($chayNhat, 3);
        $this->recordSale($chayNhat, 2, 'Chờ xác nhận');
        $this->recordSale($chayVua, 4);

        $response = $this->get('/');
        $response->assertOk();
        $response->assertSee('Sản Phẩm Bán Chạy');
        $response->assertSee('Đã bán 5');
        $response->assertSee('Đã bán 4');
        $response->assertSeeInOrder(['Đồng Hồ Bán Chạy Nhất', 'Đồng Hồ Bán Vừa']);
    }

    public function test_cancelled_orders_do_not_count_towards_best_sellers(): void
    {
        $biHuy = $this->createProduct('Đồng Hồ Chỉ Có Đơn Hủy', 'dong-ho-chi-co-don-huy');
        $this->recordSale($biHuy, 10, 'Đã hủy');

        $response = $this->get('/');
        $response->assertOk();
        $response->assertDontSee('Đã bán 10');
        $response->assertDontSee('Sản Phẩm Bán Chạy');
    }

    public function test_best_seller_section_is_hidden_when_there_are_no_sales(): void
    {
        $this->createProduct('Đồng Hồ Chưa Ai Mua', 'dong-ho-chua-ai-mua');

        $this->get('/')
            ->assertOk()
            ->assertDontSee('Sản Phẩm Bán Chạy');
    }
}
