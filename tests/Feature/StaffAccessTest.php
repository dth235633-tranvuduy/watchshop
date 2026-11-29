<?php

namespace Tests\Feature;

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

        foreach (['admin.nguoidung.danhsach', 'admin.voucher.danhsach', 'admin.banner.danhsach', 'admin.lichsu.danhsach', 'admin.thongke'] as $routeName) {
            $this->actingAs($staff)
                ->get(route($routeName))
                ->assertRedirect(route('frontend.home'));
        }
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
