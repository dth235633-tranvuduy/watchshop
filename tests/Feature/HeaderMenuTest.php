<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HeaderMenuTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_sees_login_and_register_actions(): void
    {
        $this->get(route('frontend.home'))
            ->assertOk()
            ->assertSee('Đăng nhập')
            ->assertSee('Đăng ký')
            ->assertDontSee('Bạn đang đăng nhập với quyền')
            ->assertDontSee('Vào trang quản trị');
    }

    public function test_customer_sees_member_menu_without_admin_links(): void
    {
        $user = User::factory()->create(['is_active' => true, 'name' => 'Khách Hàng A']);

        $this->actingAs($user)
            ->get(route('frontend.home'))
            ->assertOk()
            ->assertSee('Khách Hàng A')
            ->assertSee('Thành viên')
            ->assertSee('Đơn hàng của tôi')
            ->assertDontSee('Bạn đang đăng nhập với quyền')
            ->assertDontSee('Vào trang quản trị');
    }

    public function test_admin_sees_admin_strip_and_admin_menu(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true, 'name' => 'Quản Trị Viên']);

        $this->actingAs($admin)
            ->get(route('frontend.home'))
            ->assertOk()
            ->assertSee('Bạn đang đăng nhập với quyền')
            ->assertSee('Quản trị viên')
            ->assertSee('Vào trang quản trị')
            ->assertSee('Quản lý đổi trả')
            ->assertSee('Quản lý kho hàng');
    }
}
