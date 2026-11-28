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

class GuestCheckoutTest extends TestCase
{
    use RefreshDatabase;

    private function taoSanPham(int $soluong = 5): SanPham
    {
        $category = LoaiSanPham::create(['tenloai' => 'Đồng hồ nam', 'tenloai_slug' => 'dong-ho-nam']);
        $brand = HangSanXuat::create(['tenhang' => 'Watch Brand', 'tenhang_slug' => 'watch-brand']);

        return SanPham::create([
            'loaisanpham_id' => $category->id,
            'hangsanxuat_id' => $brand->id,
            'tensanpham' => 'Guest Watch',
            'tensanpham_slug' => 'guest-watch',
            'soluong' => $soluong,
            'dongia' => 2000000,
        ]);
    }

    private function gioHang(SanPham $product): array
    {
        return ['cart' => [
            $product->id => [
                'product_id' => $product->id,
                'name' => $product->tensanpham,
                'price' => 2000000,
                'qty' => 1,
            ],
        ]];
    }

    public function test_guest_can_open_checkout_page_without_login(): void
    {
        $product = $this->taoSanPham();

        $this->withSession($this->gioHang($product))
            ->get('/user/dat-hang')
            ->assertOk()
            ->assertSee('không cần tài khoản');
    }

    public function test_guest_can_place_order_and_order_has_no_user(): void
    {
        $product = $this->taoSanPham();

        $this->withSession($this->gioHang($product))
            ->post('/user/dat-hang', [
                'tennguoinhan' => 'Khách Vãng Lai',
                'dienthoaigiaohang' => '0909123456',
                'diachigiaohang' => '123 Đường ABC, Quận 1',
                'phuongthucthanhtoan' => 'cod',
            ])
            ->assertRedirect(route('user.dathangthanhcong'));

        $this->assertDatabaseHas('donhang', [
            'user_id' => null,
            'tennguoinhan' => 'Khách Vãng Lai',
            'dienthoaigiaohang' => '0909123456',
        ]);
        $this->assertSame(4, $product->fresh()->soluong);
    }

    public function test_guest_can_look_up_order_by_code_and_phone(): void
    {
        $product = $this->taoSanPham();

        $this->withSession($this->gioHang($product))
            ->post('/user/dat-hang', [
                'tennguoinhan' => 'Khách Vãng Lai',
                'dienthoaigiaohang' => '0909123456',
                'diachigiaohang' => '123 Đường ABC, Quận 1',
                'phuongthucthanhtoan' => 'cod',
            ]);

        $order = DonHang::firstOrFail();

        $this->post('/tra-cuu-don-hang', [
            'ma_don' => $order->id,
            'dienthoai' => '0909123456',
        ])
            ->assertOk()
            ->assertSee('Guest Watch')
            ->assertSee('Chờ xác nhận');

        $this->post('/tra-cuu-don-hang', [
            'ma_don' => $order->id,
            'dienthoai' => '0999999999',
        ])
            ->assertOk()
            ->assertSee('Không tìm thấy đơn hàng');
    }

    public function test_warranty_lookup_by_phone_shows_delivered_products(): void
    {
        $product = $this->taoSanPham();
        $status = TinhTrang::create(['tinhtrang' => 'Đã giao']);

        $order = DonHang::create([
            'user_id' => null,
            'tinhtrang_id' => $status->id,
            'da_thanh_toan' => true,
            'tennguoinhan' => 'Khách Vãng Lai',
            'dienthoaigiaohang' => '0909123456',
            'diachigiaohang' => '123 Đường ABC, Quận 1',
            'phuongthucthanhtoan' => 'cod',
            'tongtien' => 2000000,
        ]);

        DonHang_ChiTiet::create([
            'donhang_id' => $order->id,
            'sanpham_id' => $product->id,
            'tensanpham_snapshot' => 'Guest Watch',
            'soluongban' => 1,
            'dongiaban' => 2000000,
        ]);

        $this->post('/tra-cuu-bao-hanh', ['dienthoai' => '0909123456'])
            ->assertOk()
            ->assertSee('Guest Watch')
            ->assertSee('Còn bảo hành');

        $this->post('/tra-cuu-bao-hanh', ['dienthoai' => '0911111111'])
            ->assertOk()
            ->assertSee('Không tìm thấy sản phẩm đã giao');
    }
}
