<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\DonHang;
use App\Models\DonHang_ChiTiet;
use App\Models\HangSanXuat;
use App\Models\LoaiSanPham;
use App\Models\SanPham;
use App\Models\TinhTrang;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardLiveTest extends TestCase
{
    use RefreshDatabase;

    private function taoDonHang(float $tienBan): DonHang
    {
        $trangThai = TinhTrang::firstOrCreate(['tinhtrang' => 'Đã xác nhận']);
        $loai = LoaiSanPham::create(['tenloai' => 'Đồng hồ nam', 'tenloai_slug' => 'dong-ho-nam']);
        $hang = HangSanXuat::create(['tenhang' => 'Hãng Dashboard', 'tenhang_slug' => 'hang-dashboard']);
        $sanPham = SanPham::create([
            'loaisanpham_id' => $loai->id,
            'hangsanxuat_id' => $hang->id,
            'tensanpham' => 'Đồng Hồ Dashboard',
            'tensanpham_slug' => 'dong-ho-dashboard',
            'dongia' => $tienBan,
            'soluong' => 5,
        ]);

        $donHang = DonHang::create([
            'tinhtrang_id' => $trangThai->id,
            'tennguoinhan' => 'Khách Dashboard',
            'dienthoaigiaohang' => '0900000000',
            'diachigiaohang' => 'Địa chỉ test',
            'phuongthucthanhtoan' => 'cod',
            'tongtien' => $tienBan,
        ]);
        DonHang_ChiTiet::create([
            'donhang_id' => $donHang->id,
            'sanpham_id' => $sanPham->id,
            'tensanpham_snapshot' => $sanPham->tensanpham,
            'soluongban' => 1,
            'dongiaban' => $tienBan,
        ]);

        return $donHang;
    }

    /**
     * Endpoint JSON cho dashboard tự cập nhật: admin nhận đủ số liệu gồm
     * doanh thu và biểu đồ; các số đếm khớp với dữ liệu thật vừa tạo.
     */
    public function test_admin_data_endpoint_returns_live_stats_with_revenue(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->taoDonHang(1150000);

        $response = $this->actingAs($admin)->getJson(route('admin.dashboard.capnhat'));

        $response->assertOk();
        $response->assertJsonStructure([
            'cap_nhat_luc',
            'stats' => ['donhang', 'donhang_moi', 'khachhang_moi', 'ungvien', 'doanhthu'],
            'chart' => ['labels', 'values'],
            'daily_chart',
            'hoat_dong',
            'donhang_moi_nhat',
            'sap_het_hang',
            'trang_thai_don',
            'top_san_pham',
        ]);
        $this->assertEquals(1150000, $response->json('stats.doanhthu'));
        $this->assertSame(1, $response->json('stats.donhang_moi'));
    }

    /**
     * Nhân viên không được nhận số liệu doanh thu qua endpoint này, đúng như
     * giao diện dashboard của nhân viên không hiển thị doanh thu.
     */
    public function test_staff_data_endpoint_hides_revenue(): void
    {
        $staff = User::factory()->create(['role' => 'staff']);
        $this->taoDonHang(1150000);

        $response = $this->actingAs($staff)->getJson(route('admin.dashboard.capnhat'));

        $response->assertOk();
        $data = $response->json();
        $this->assertArrayNotHasKey('doanhthu', $data['stats']);
        $this->assertArrayNotHasKey('chart', $data);
        $this->assertArrayNotHasKey('hoat_dong', $data);
        $this->assertSame(1, $data['stats']['donhang_moi']);
    }

    /**
     * Trang dashboard hiện nhãn "Trực tiếp" và doanh thu dạng gọn kèm số đầy đủ.
     */
    public function test_dashboard_page_shows_live_indicator_and_compact_revenue(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->taoDonHang(66649121);

        $this->actingAs($admin)
            ->get(route('admin.home'))
            ->assertOk()
            ->assertSee('liveTime')
            ->assertSee('66,6tr đ')
            ->assertSee('66.649.121 đ')
            ->assertSee('id="kpiUngVien"', false);
    }

    public function test_dashboard_timeline_shows_activity_in_plain_words(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        ActivityLog::record($admin, 'view', 'GET admin/banner', 'admin.banner.danhsach', 'GET', 'http://localhost/admin/banner');

        $this->actingAs($admin)
            ->get(route('admin.home'))
            ->assertOk()
            ->assertSee('Xem danh sách banner')
            ->assertDontSee('GET admin/banner');
    }
}
