<?php

namespace Tests\Feature;

use App\Exports\LichSuExport;
use App\Models\ActivityLog;
use App\Models\HangSanXuat;
use App\Models\LoaiSanPham;
use App\Models\SanPham;
use App\Models\User;
use App\Models\Voucher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Trang Lịch sử hoạt động hiển thị bằng chữ tiếng Việt (ai đã làm gì, với
 * đối tượng nào) thay cho đường dẫn kỹ thuật; endpoint tự làm mới Dashboard
 * không còn bị ghi vào nhật ký.
 */
class ActivityLogDisplayTest extends TestCase
{
    use RefreshDatabase;

    private function createAdmin(): User
    {
        return User::factory()->create([
            'name' => 'Quản trị viên',
            'email' => 'admin-log@example.com',
            'role' => 'admin',
            'is_active' => true,
        ]);
    }

    public function test_manual_descriptions_are_kept_as_words(): void
    {
        $log = ActivityLog::record(null, 'login', 'Đăng nhập thành công', 'login.submit', 'POST', 'http://localhost/login');

        $this->assertSame('Đăng nhập thành công', $log->moTaBangChu());
        $this->assertSame('Đăng nhập', $log->nhanHanhDong());
    }

    public function test_technical_rows_are_translated_into_words(): void
    {
        $category = LoaiSanPham::create(['tenloai' => 'Đồng hồ nam', 'tenloai_slug' => 'dong-ho-nam']);
        $brand = HangSanXuat::create(['tenhang' => 'Watch Brand', 'tenhang_slug' => 'watch-brand']);
        $product = SanPham::create([
            'loaisanpham_id' => $category->id,
            'hangsanxuat_id' => $brand->id,
            'tensanpham' => 'Đồng Hồ Mẫu',
            'tensanpham_slug' => 'dong-ho-mau',
            'soluong' => 5,
            'dongia' => 1000000,
        ]);
        $voucher = Voucher::create([
            'code' => 'GIAM10',
            'loai_giam' => 'phan_tram',
            'giatrigiam' => 10,
            'soluong' => 100,
        ]);

        $statusChange = ActivityLog::record(null, 'update', 'PATCH admin/donhang/trangthai/7', 'admin.donhang.trangthai', 'PATCH', 'http://localhost/admin/donhang/trangthai/7');
        $this->assertSame('Đổi trạng thái đơn hàng #7', $statusChange->moTaBangChu());

        $productEdit = ActivityLog::record(null, 'update', 'POST admin/sanpham/postsua/'.$product->id, 'admin.sanpham.postsua', 'POST', 'http://localhost/admin/sanpham/postsua/'.$product->id);
        $this->assertSame('Cập nhật sản phẩm "Đồng Hồ Mẫu"', $productEdit->moTaBangChu());

        $categoryCreate = ActivityLog::record(null, 'create', 'POST admin/loaisanpham/postthem', 'admin.loaisanpham.postthem', 'POST', 'http://localhost/admin/loaisanpham/postthem');
        $this->assertSame('Thêm mới loại sản phẩm', $categoryCreate->moTaBangChu());
        $this->assertSame('Thêm mới', $categoryCreate->nhanHanhDong());

        $voucherDelete = ActivityLog::record(null, 'view', 'GET admin/voucher/xoa/'.$voucher->id, 'admin.voucher.xoa', 'GET', 'http://localhost/admin/voucher/xoa/'.$voucher->id);
        $this->assertSame('Xóa voucher "GIAM10"', $voucherDelete->moTaBangChu());
        $this->assertSame('Xóa', $voucherDelete->nhanHanhDong());

        $export = ActivityLog::record(null, 'view', 'GET admin/sanpham/xuat', 'admin.sanpham.xuat', 'GET', 'http://localhost/admin/sanpham/xuat');
        $this->assertSame('Xuất Excel danh sách sản phẩm', $export->moTaBangChu());
        $this->assertSame('Xuất Excel', $export->nhanHanhDong());

        $polling = ActivityLog::record(null, 'view', 'GET admin/dashboard/cap-nhat', 'admin.dashboard.capnhat', 'GET', 'http://localhost/admin/dashboard/cap-nhat');
        $this->assertSame('Tự động cập nhật số liệu Dashboard', $polling->moTaBangChu());
    }

    public function test_history_page_shows_words_not_technical_paths(): void
    {
        $admin = $this->createAdmin();
        ActivityLog::record($admin, 'update', 'PATCH admin/donhang/trangthai/7', 'admin.donhang.trangthai', 'PATCH', 'http://localhost/admin/donhang/trangthai/7', '127.0.0.1');

        $response = $this->actingAs($admin)->get('/admin/lich-su');
        $response->assertOk();
        $response->assertSee('Đổi trạng thái đơn hàng #7');
        $response->assertSee('Cập nhật');
        $response->assertDontSee('PATCH admin');
        $response->assertDontSee('admin/donhang/trangthai');
    }

    public function test_dashboard_polling_is_no_longer_logged(): void
    {
        $admin = $this->createAdmin();

        $this->actingAs($admin)->get(route('admin.dashboard.capnhat'))->assertOk();

        $this->assertSame(0, ActivityLog::where('route_name', 'admin.dashboard.capnhat')->count());
    }

    public function test_excel_export_uses_words_without_urls(): void
    {
        $log = ActivityLog::record(null, 'update', 'PATCH admin/donhang/trangthai/7', 'admin.donhang.trangthai', 'PATCH', 'http://localhost/admin/donhang/trangthai/7', '127.0.0.1');

        $export = new LichSuExport;
        $this->assertCount(6, $export->headings());

        $row = $export->map($log);
        $this->assertContains('Đổi trạng thái đơn hàng #7', $row);
        $this->assertNotContains('http://localhost/admin/donhang/trangthai/7', $row);
    }
}
