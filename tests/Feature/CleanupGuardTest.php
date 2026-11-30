<?php

namespace Tests\Feature;

use App\Models\DonHang;
use App\Models\DonUngTuyen;
use App\Models\HangSanXuat;
use App\Models\LoaiSanPham;
use App\Models\NhaCungCap;
use App\Models\PhieuNhap;
use App\Models\SanPham;
use App\Models\TinhTrang;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Đợt dọn dẹp sau rà soát lần hai: form ứng tuyển công khai hoạt động thật
 * (trước đây action="#"), và các nút xóa ở khu vực quản trị chặn dữ liệu
 * đang được dùng thay vì gây lỗi 500.
 */
class CleanupGuardTest extends TestCase
{
    use RefreshDatabase;

    private function createProduct(): SanPham
    {
        $category = LoaiSanPham::create(['tenloai' => 'Đồng hồ nam', 'tenloai_slug' => 'dong-ho-nam']);
        $brand = HangSanXuat::create(['tenhang' => 'Watch Brand', 'tenhang_slug' => 'watch-brand']);

        return SanPham::create([
            'loaisanpham_id' => $category->id,
            'hangsanxuat_id' => $brand->id,
            'tensanpham' => 'Guard Watch',
            'tensanpham_slug' => 'guard-watch',
            'soluong' => 5,
            'dongia' => 1000000,
        ]);
    }

    public function test_public_job_application_is_stored_for_admin_review(): void
    {
        $this->post(route('frontend.tuyendung.nopdon'), [
            'hoten' => 'Nguyễn Văn Ứng Viên',
            'email' => 'ungvien@example.com',
            'dienthoai' => '0901234567',
            'vitri' => 'Nhân viên tư vấn bán hàng',
            'ghichu' => 'Có 2 năm kinh nghiệm bán lẻ.',
        ])->assertSessionHas('success');

        $this->assertDatabaseHas('donungtuyen', [
            'hoten' => 'Nguyễn Văn Ứng Viên',
            'email' => 'ungvien@example.com',
            'sodienthoai' => '0901234567',
            'vitri' => 'Nhân viên tư vấn bán hàng',
            'ghichu' => 'Có 2 năm kinh nghiệm bán lẻ.',
            'trangthai' => 'cho_duyet',
        ]);
    }

    public function test_public_job_application_accepts_cv_upload(): void
    {
        Storage::fake('private');

        $this->post(route('frontend.tuyendung.nopdon'), [
            'hoten' => 'Trần Thị Hồ Sơ',
            'email' => 'hoso@example.com',
            'dienthoai' => '0901234568',
            'vitri' => 'Nhân viên kho vận chuyển',
            'cv' => UploadedFile::fake()->create('cv.pdf', 200, 'application/pdf'),
        ])->assertSessionHas('success');

        $don = DonUngTuyen::firstOrFail();
        $this->assertNotNull($don->cv_path);
        Storage::disk('private')->assertExists($don->cv_path);
    }

    public function test_public_job_application_validates_input(): void
    {
        $this->post(route('frontend.tuyendung.nopdon'), [
            'hoten' => '',
            'email' => 'khong-phai-email',
            'dienthoai' => '',
            'vitri' => 'Vị trí không tồn tại',
        ])->assertSessionHasErrors(['hoten', 'email', 'dienthoai', 'vitri']);

        $this->assertSame(0, DonUngTuyen::count());
    }

    public function test_admin_cannot_delete_product_that_appears_in_an_order(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $user = User::factory()->create(['is_active' => true]);
        $product = $this->createProduct();

        $this->actingAs($user)
            ->withSession(['cart' => [$product->id => [
                'product_id' => $product->id,
                'name' => $product->tensanpham,
                'price' => 1000000,
                'qty' => 1,
            ]]])
            ->post('/user/dat-hang', [
                'tennguoinhan' => 'Test Customer',
                'dienthoaigiaohang' => '0900000000',
                'diachigiaohang' => 'Test address',
                'phuongthucthanhtoan' => 'cod',
            ]);
        $this->assertSame(1, DonHang::count());

        $this->actingAs($admin)
            ->post(route('admin.xacnhanxoa'), ['loai' => 'sanpham', 'id' => $product->id, 'password' => 'password'])
            ->assertSessionHas('error');
        $this->assertDatabaseHas('sanpham', ['id' => $product->id]);
    }

    public function test_admin_can_delete_unused_product(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $product = $this->createProduct();

        $this->actingAs($admin)
            ->post(route('admin.xacnhanxoa'), ['loai' => 'sanpham', 'id' => $product->id, 'password' => 'password'])
            ->assertSessionHas('success');
        $this->assertSoftDeleted('sanpham', ['id' => $product->id]);
    }

    public function test_admin_cannot_delete_category_or_brand_in_use(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $product = $this->createProduct();

        $this->actingAs($admin)
            ->post(route('admin.xacnhanxoa'), ['loai' => 'loaisanpham', 'id' => $product->loaisanpham_id, 'password' => 'password'])
            ->assertSessionHas('error');
        $this->actingAs($admin)
            ->post(route('admin.xacnhanxoa'), ['loai' => 'hangsanxuat', 'id' => $product->hangsanxuat_id, 'password' => 'password'])
            ->assertSessionHas('error');

        $this->assertDatabaseHas('loaisanpham', ['id' => $product->loaisanpham_id]);
        $this->assertDatabaseHas('hangsanxuat', ['id' => $product->hangsanxuat_id]);
    }

    public function test_admin_cannot_delete_status_used_by_an_order(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $status = TinhTrang::create(['tinhtrang' => 'Chờ xác nhận']);
        DonHang::create([
            'tinhtrang_id' => $status->id,
            'tongtien' => 100000,
            'tennguoinhan' => 'Khách',
            'dienthoaigiaohang' => '0900000000',
            'diachigiaohang' => 'Địa chỉ',
            'phuongthucthanhtoan' => 'cod',
        ]);

        $this->actingAs($admin)
            ->post(route('admin.xacnhanxoa'), ['loai' => 'tinhtrang', 'id' => $status->id, 'password' => 'password'])
            ->assertSessionHas('error');
        $this->assertDatabaseHas('tinhtrang', ['id' => $status->id]);
    }

    public function test_admin_cannot_delete_account_that_created_stock_receipts(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $staff = User::factory()->create(['role' => 'staff', 'is_active' => true]);
        $supplier = NhaCungCap::create(['tennhacungcap' => 'NCC Kiểm Tra']);
        PhieuNhap::create([
            'nhacungcap_id' => $supplier->id,
            'user_id' => $staff->id,
            'ma_phieu' => 'PN-TEST-001',
            'ngaynhap' => now(),
            'tongtien' => 500000,
        ]);

        $this->actingAs($admin)
            ->post(route('admin.xacnhanxoa'), ['loai' => 'nguoidung', 'id' => $staff->id, 'password' => 'password'])
            ->assertSessionHas('error');
        $this->assertDatabaseHas('users', ['id' => $staff->id]);
    }
}
