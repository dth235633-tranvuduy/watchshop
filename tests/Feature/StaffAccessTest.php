<?php

namespace Tests\Feature;

use App\Models\Banner;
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
use Tests\TestCase;

class StaffAccessTest extends TestCase
{
    use RefreshDatabase;

    private function nhanVien(): User
    {
        return User::factory()->create(['role' => 'staff', 'is_active' => true, 'name' => 'Nhân Viên A']);
    }

    public function test_staff_can_open_operational_admin_pages(): void
    {
        $staff = $this->nhanVien();

        $this->actingAs($staff)->get(route('admin.home'))->assertOk();
        $this->actingAs($staff)->get(route('admin.donhang.danhsach'))->assertOk();
        $this->actingAs($staff)->get(route('admin.kho.danhsach'))->assertOk();
        $this->actingAs($staff)->get(route('admin.doitra.danhsach'))->assertOk();
        $this->actingAs($staff)->get(route('admin.sanpham.danhsach'))->assertOk();
        $this->actingAs($staff)->get(route('admin.nguoidung.danhsach'))->assertOk();
        $this->actingAs($staff)->get(route('admin.voucher.danhsach'))->assertOk();
        $this->actingAs($staff)->get(route('admin.banner.danhsach'))->assertOk();
        $this->actingAs($staff)->get(route('admin.lichsu.danhsach'))->assertOk();
        $this->actingAs($staff)->get(route('admin.tuyendung.danhsach'))->assertOk();
    }

    public function test_staff_dashboard_hides_revenue(): void
    {
        $staff = $this->nhanVien();

        $this->actingAs($staff)
            ->get(route('admin.home'))
            ->assertOk()
            ->assertSee('Tổng quan nhân viên')
            ->assertDontSee('Tổng doanh thu')
            ->assertDontSee('Doanh thu theo tháng');
    }

    public function test_staff_is_blocked_from_admin_only_pages(): void
    {
        $staff = $this->nhanVien();

        // Chỉ còn thống kê doanh thu là trang riêng của admin.
        $this->actingAs($staff)
            ->get(route('admin.thongke'))
            ->assertRedirect(route('frontend.home'));
    }

    public function test_staff_can_view_but_not_modify_newly_opened_pages(): void
    {
        $staff = $this->nhanVien();
        $customer = User::factory()->create(['role' => 'user', 'is_active' => true]);
        $banner = Banner::create(['tieu_de' => 'Banner Gốc', 'hinh_anh' => 'banner.jpg', 'trang_thai' => true]);
        $application = DonUngTuyen::create([
            'hoten' => 'Ứng Viên A',
            'email' => 'ungvien@example.com',
            'sodienthoai' => '0900000000',
            'vitri' => 'Nhân viên bán hàng',
            'trangthai' => 'cho_duyet',
        ]);

        // Xem được nhưng mọi thao tác thêm/sửa đều bị chặn ở máy chủ.
        $this->actingAs($staff)
            ->post(route('admin.voucher.luu'), ['code' => 'LEN10', 'loai_giam' => 'phantram', 'giatrigiam' => 10])
            ->assertRedirect(route('frontend.home'));
        $this->assertDatabaseCount('vouchers', 0);

        $soBannerTruoc = Banner::count();
        $this->actingAs($staff)
            ->post(route('admin.banner.luu'), ['tieu_de' => 'Banner Lén'])
            ->assertRedirect(route('frontend.home'));
        $this->assertSame($soBannerTruoc, Banner::count());

        $this->actingAs($staff)
            ->patch(route('admin.banner.trangthai', $banner))
            ->assertRedirect(route('frontend.home'));
        $this->assertTrue($banner->fresh()->trang_thai);

        $this->actingAs($staff)
            ->patch(route('admin.tuyendung.capnhat', $application->id), ['trangthai' => 'da_duyet'])
            ->assertRedirect(route('frontend.home'));
        $this->assertSame('cho_duyet', $application->fresh()->trangthai);

        $this->actingAs($staff)
            ->post(route('admin.nguoidung.postthem'), [
                'name' => 'Tài Khoản Lén',
                'email' => 'len@watchshop.local',
                'role' => 'user',
                'is_active' => 1,
                'password' => 'secret123',
                'password_confirmation' => 'secret123',
            ])
            ->assertRedirect(route('frontend.home'));
        $this->assertDatabaseMissing('users', ['email' => 'len@watchshop.local']);

        $this->actingAs($staff)
            ->patch(route('admin.nguoidung.trangthai', $customer->id), ['is_active' => 0])
            ->assertRedirect(route('frontend.home'));
        $this->assertTrue($customer->fresh()->is_active);

        // Trang tài khoản: nút thêm/sửa/xóa vẫn hiện nhưng bị khóa.
        $this->actingAs($staff)
            ->get(route('admin.nguoidung.danhsach'))
            ->assertOk()
            ->assertSee('Thêm mới')
            ->assertSee('disabled')
            ->assertDontSee('data-xoa-loai')
            ->assertDontSee(route('admin.nguoidung.them'));
    }

    public function test_staff_cannot_create_stock_receipts(): void
    {
        $staff = $this->nhanVien();
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $supplier = NhaCungCap::create(['tennhacungcap' => 'NCC Phiếu Nhập', 'trangthai' => true]);
        $category = LoaiSanPham::create(['tenloai' => 'Đồng hồ cơ', 'tenloai_slug' => 'dong-ho-co']);
        $brand = HangSanXuat::create(['tenhang' => 'Brand D', 'tenhang_slug' => 'brand-d']);
        $product = SanPham::create([
            'loaisanpham_id' => $category->id,
            'hangsanxuat_id' => $brand->id,
            'tensanpham' => 'Receipt Guard Watch',
            'tensanpham_slug' => 'receipt-guard-watch',
            'soluong' => 0,
            'dongia' => 0,
        ]);

        // Nhân viên không mở được form tạo phiếu và gửi thẳng dữ liệu cũng bị chặn.
        $this->actingAs($staff)->get(route('admin.kho.them'))->assertRedirect(route('frontend.home'));
        $this->actingAs($staff)
            ->post(route('admin.kho.luu'), [
                'nhacungcap_id' => $supplier->id,
                'items' => [['sanpham_id' => $product->id, 'soluong' => 1, 'dongianhap' => 100000]],
            ])
            ->assertRedirect(route('frontend.home'));
        $this->assertSame(0, PhieuNhap::count());
        $this->assertSame(0, $product->fresh()->soluong);

        // Trang kho vẫn hiện nút Tạo phiếu nhập cho nhân viên nhưng ở trạng thái khóa.
        $this->actingAs($staff)
            ->get(route('admin.kho.danhsach'))
            ->assertOk()
            ->assertSee('Tạo phiếu nhập')
            ->assertSee('disabled')
            ->assertDontSee(route('admin.kho.them'));

        $this->actingAs($admin)
            ->get(route('admin.kho.danhsach'))
            ->assertOk()
            ->assertSee(route('admin.kho.them'));
    }

    public function test_admin_can_open_revenue_statistics(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

        $this->actingAs($admin)
            ->get(route('admin.thongke'))
            ->assertOk()
            ->assertSee('Thống kê doanh thu');
    }

    public function test_admin_area_uses_new_logo_and_favicon(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

        $this->actingAs($admin)
            ->get(route('admin.home'))
            ->assertOk()
            ->assertSee('ws-logo-mark')
            ->assertSee('favicon.svg')
            ->assertSee('WATCH');
    }

    public function test_admin_can_create_staff_account(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

        $this->actingAs($admin)
            ->post(route('admin.nguoidung.postthem'), [
                'name' => 'Nhân Viên Mới',
                'email' => 'nhanvien@watchshop.local',
                'role' => 'staff',
                'is_active' => 1,
                'password' => 'secret123',
                'password_confirmation' => 'secret123',
            ])
            ->assertRedirect(route('admin.nguoidung.danhsach'));

        $this->assertDatabaseHas('users', [
            'email' => 'nhanvien@watchshop.local',
            'role' => 'staff',
        ]);
    }

    public function test_staff_is_redirected_to_work_area_after_login(): void
    {
        $staff = User::factory()->create([
            'role' => 'staff',
            'email' => 'nv@watchshop.local',
            'password' => 'password',
            'is_active' => true,
        ]);

        $this->post('/login', [
            'email' => $staff->email,
            'password' => 'password',
        ])->assertRedirect(route('admin.home'));

        $this->assertAuthenticatedAs($staff);
    }

    public function test_staff_cannot_create_or_edit_master_data(): void
    {
        $staff = $this->nhanVien();
        $category = LoaiSanPham::create(['tenloai' => 'Đồng hồ nam', 'tenloai_slug' => 'dong-ho-nam']);
        $brand = HangSanXuat::create(['tenhang' => 'Watch Brand', 'tenhang_slug' => 'watch-brand']);
        $product = SanPham::create([
            'loaisanpham_id' => $category->id,
            'hangsanxuat_id' => $brand->id,
            'tensanpham' => 'Staff Guard Watch',
            'tensanpham_slug' => 'staff-guard-watch',
            'soluong' => 5,
            'dongia' => 1000000,
        ]);

        // Mở trang thêm/sửa dữ liệu gốc cũng bị chặn, không chỉ lúc gửi dữ liệu.
        $this->actingAs($staff)->get(route('admin.sanpham.them'))->assertRedirect(route('frontend.home'));
        $this->actingAs($staff)->get(route('admin.sanpham.sua', $product->id))->assertRedirect(route('frontend.home'));
        $this->actingAs($staff)->get(route('admin.loaisanpham.them'))->assertRedirect(route('frontend.home'));

        $this->actingAs($staff)
            ->post(route('admin.loaisanpham.postthem'), ['tenloai' => 'Loại Lén Thêm'])
            ->assertRedirect(route('frontend.home'));
        $this->assertDatabaseMissing('loaisanpham', ['tenloai' => 'Loại Lén Thêm']);

        $this->actingAs($staff)
            ->post(route('admin.chatlieuday.store'), ['tenchatlieu' => 'Dây Lén Thêm'])
            ->assertRedirect(route('frontend.home'));
        $this->assertDatabaseMissing('chatlieuday', ['tenchatlieu' => 'Dây Lén Thêm']);

        // Thêm nhanh nhà cung cấp từ trang kho cũng là dữ liệu gốc.
        $this->actingAs($staff)
            ->post(route('admin.kho.nhacungcap.luu'), ['tennhacungcap' => 'NCC Lén Thêm'])
            ->assertRedirect(route('frontend.home'));
        $this->assertDatabaseMissing('nhacungcap', ['tennhacungcap' => 'NCC Lén Thêm']);
    }

    public function test_staff_cannot_delete_anything_via_password_endpoint(): void
    {
        $staff = $this->nhanVien();
        $category = LoaiSanPham::create(['tenloai' => 'Đồng hồ nữ', 'tenloai_slug' => 'dong-ho-nu']);
        $brand = HangSanXuat::create(['tenhang' => 'Brand B', 'tenhang_slug' => 'brand-b']);
        $product = SanPham::create([
            'loaisanpham_id' => $category->id,
            'hangsanxuat_id' => $brand->id,
            'tensanpham' => 'Khong The Xoa',
            'tensanpham_slug' => 'khong-the-xoa',
            'soluong' => 3,
            'dongia' => 500000,
        ]);

        // Dù nhân viên nhập đúng mật khẩu của chính mình cũng không tới được endpoint xóa.
        $this->actingAs($staff)
            ->post(route('admin.xacnhanxoa'), ['loai' => 'sanpham', 'id' => $product->id, 'password' => 'password'])
            ->assertRedirect(route('frontend.home'));
        $this->assertDatabaseHas('sanpham', ['id' => $product->id, 'deleted_at' => null]);
    }

    public function test_staff_can_still_process_orders_but_not_edit_order_info(): void
    {
        $staff = $this->nhanVien();
        $choXacNhan = TinhTrang::create(['tinhtrang' => 'Chờ xác nhận']);
        $daXacNhan = TinhTrang::create(['tinhtrang' => 'Đã xác nhận']);
        $order = DonHang::create([
            'tinhtrang_id' => $choXacNhan->id,
            'tongtien' => 100000,
            'tennguoinhan' => 'Khách A',
            'dienthoaigiaohang' => '0900000000',
            'diachigiaohang' => 'Địa chỉ A',
            'phuongthucthanhtoan' => 'cod',
        ]);

        // Nghiệp vụ hằng ngày vẫn làm bình thường: mở trang xử lý và đổi trạng thái đơn.
        $this->actingAs($staff)->get(route('admin.donhang.sua', $order->id))->assertOk();
        $this->actingAs($staff)
            ->patch(route('admin.donhang.trangthai', $order->id), ['tinhtrang_id' => $daXacNhan->id])
            ->assertSessionHas('success');
        $this->assertSame($daXacNhan->id, $order->fresh()->tinhtrang_id);

        // Nhưng sửa thông tin người nhận thì bị chặn.
        $this->actingAs($staff)
            ->post(route('admin.donhang.postsua', $order->id), [
                'tennguoinhan' => 'Tên Bị Đổi Lén',
                'dienthoaigiaohang' => '0911111111',
                'diachigiaohang' => 'Địa chỉ khác',
            ])
            ->assertRedirect(route('frontend.home'));
        $this->assertSame('Khách A', $order->fresh()->tennguoinhan);
    }

    public function test_staff_sees_disabled_create_edit_delete_buttons_on_product_list(): void
    {
        $staff = $this->nhanVien();
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $category = LoaiSanPham::create(['tenloai' => 'Đồng hồ đôi', 'tenloai_slug' => 'dong-ho-doi']);
        $brand = HangSanXuat::create(['tenhang' => 'Brand C', 'tenhang_slug' => 'brand-c']);
        SanPham::create([
            'loaisanpham_id' => $category->id,
            'hangsanxuat_id' => $brand->id,
            'tensanpham' => 'Nut Bam Watch',
            'tensanpham_slug' => 'nut-bam-watch',
            'soluong' => 2,
            'dongia' => 700000,
        ]);

        $this->actingAs($staff)
            ->get(route('admin.sanpham.danhsach'))
            ->assertOk()
            ->assertSee('Thêm mới')
            ->assertSee('disabled')
            ->assertDontSee('data-xoa-loai')
            ->assertDontSee('data-xoa-ten')
            ->assertDontSee(route('admin.sanpham.them'))
            ->assertDontSee(route('admin.sanpham.sua', SanPham::first()->id));

        // Trang loại máy cũng vậy: nút xóa của nhân viên là bản sao y hệt của admin nhưng bị khóa,
        // không được lọt mảnh thuộc tính data-xoa-* ra giao diện.
        $this->actingAs($staff)
            ->get(route('admin.loaisanpham.danhsach'))
            ->assertOk()
            ->assertSee('disabled')
            ->assertDontSee('data-xoa-loai')
            ->assertDontSee('data-xoa-ten');

        $this->actingAs($admin)
            ->get(route('admin.sanpham.danhsach'))
            ->assertOk()
            ->assertSee('data-xoa-loai="sanpham"', false)
            ->assertSee(route('admin.sanpham.them'));
    }

    public function test_staff_sees_staff_strip_on_storefront(): void
    {
        $staff = $this->nhanVien();

        $this->actingAs($staff)
            ->get(route('frontend.home'))
            ->assertOk()
            ->assertSee('Bạn đang đăng nhập với quyền')
            ->assertSee('Nhân viên')
            ->assertSee('Vào khu vực làm việc');
    }
}
