<?php

namespace Tests\Feature;

use App\Models\DonHang;
use App\Models\DonHang_ChiTiet;
use App\Models\HangSanXuat;
use App\Models\LoaiSanPham;
use App\Models\SanPham;
use App\Models\TinhTrang;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ThongKeDoanhThuTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Trang Thống kê tách tiền bán theo công thức giá bán = giá nhập × 1,15:
     * bán 1.150.000đ → tiền nhập 1.000.000đ, VAT 100.000đ, doanh thu thực
     * (phần 5% của shop) 50.000đ. Đơn đã hủy không được tính.
     */
    public function test_stats_page_splits_sales_into_cost_vat_and_net_revenue(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $daGiao = TinhTrang::create(['tinhtrang' => 'Đã giao']);
        $daHuy = TinhTrang::create(['tinhtrang' => 'Đã hủy']);

        $loai = LoaiSanPham::create(['tenloai' => 'Đồng hồ nam', 'tenloai_slug' => 'dong-ho-nam']);
        $hang = HangSanXuat::create(['tenhang' => 'Hãng Thống Kê', 'tenhang_slug' => 'hang-thong-ke']);
        $sanPham = SanPham::create([
            'loaisanpham_id' => $loai->id,
            'hangsanxuat_id' => $hang->id,
            'tensanpham' => 'Đồng Hồ Thống Kê',
            'tensanpham_slug' => 'dong-ho-thong-ke',
            'dongia' => 1150000,
            'soluong' => 5,
        ]);

        $donTinh = DonHang::create([
            'tinhtrang_id' => $daGiao->id,
            'tennguoinhan' => 'Khách Thống Kê',
            'dienthoaigiaohang' => '0900000000',
            'diachigiaohang' => 'Địa chỉ test',
            'phuongthucthanhtoan' => 'cod',
            'da_thanh_toan' => true,
            'tongtien' => 1150000,
        ]);
        DonHang_ChiTiet::create([
            'donhang_id' => $donTinh->id,
            'sanpham_id' => $sanPham->id,
            'tensanpham_snapshot' => $sanPham->tensanpham,
            'soluongban' => 1,
            'dongiaban' => 1150000,
        ]);

        $donHuy = DonHang::create([
            'tinhtrang_id' => $daHuy->id,
            'tennguoinhan' => 'Khách Hủy',
            'dienthoaigiaohang' => '0900000001',
            'diachigiaohang' => 'Địa chỉ test',
            'phuongthucthanhtoan' => 'cod',
            'tongtien' => 999000000,
        ]);
        DonHang_ChiTiet::create([
            'donhang_id' => $donHuy->id,
            'sanpham_id' => $sanPham->id,
            'tensanpham_snapshot' => $sanPham->tensanpham,
            'soluongban' => 1,
            'dongiaban' => 999000000,
        ]);

        $response = $this->actingAs($admin)->get(route('admin.thongke'));

        $response->assertOk();
        $response->assertSee('Doanh thu thực (5%)');
        $response->assertSee('Phân tách doanh thu');
        $response->assertSee('1.150.000');
        $response->assertSee('1.000.000');
        $response->assertSee('100.000');
        $response->assertSee('50.000');
        $response->assertDontSee('999.000.000');
    }
}
