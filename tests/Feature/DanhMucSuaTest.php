<?php

namespace Tests\Feature;

use App\Models\ChatLieuDay;
use App\Models\PhongCach;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DanhMucSuaTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Trang Phong cách theo mẫu Loại máy: danh sách có nút sửa viền vàng dẫn
     * tới trang sửa riêng; lưu xong quay về danh sách, tên và slug đều đổi.
     */
    public function test_phong_cach_has_dedicated_edit_page_in_loai_may_style(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $phongCach = PhongCach::create(['tenphongcach' => 'Sang trọng', 'tenphongcach_slug' => 'sang-trong']);

        $this->actingAs($admin)
            ->get(route('admin.phongcach.index'))
            ->assertOk()
            ->assertSee('table-vip')
            ->assertSee(route('admin.phongcach.sua', $phongCach))
            ->assertSee('fa-pen');

        $this->actingAs($admin)
            ->get(route('admin.phongcach.sua', $phongCach))
            ->assertOk()
            ->assertSee('Sang trọng');

        $this->actingAs($admin)
            ->put(route('admin.phongcach.update', $phongCach), ['tenphongcach' => 'Sang trọng cao cấp'])
            ->assertRedirect(route('admin.phongcach.index'));

        $phongCach->refresh();
        $this->assertSame('Sang trọng cao cấp', $phongCach->tenphongcach);
        $this->assertSame('sang-trong-cao-cap', $phongCach->tenphongcach_slug);
    }

    /**
     * Tương tự cho Chất liệu dây (tên cột trong CSDL là tenchatlieu).
     */
    public function test_chat_lieu_day_has_dedicated_edit_page_in_loai_may_style(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $chatLieu = ChatLieuDay::create(['tenchatlieu' => 'Dây da', 'tenchatlieu_slug' => 'day-da']);

        $this->actingAs($admin)
            ->get(route('admin.chatlieuday.index'))
            ->assertOk()
            ->assertSee('table-vip')
            ->assertSee(route('admin.chatlieuday.sua', $chatLieu))
            ->assertSee('fa-pen');

        $this->actingAs($admin)
            ->get(route('admin.chatlieuday.sua', $chatLieu))
            ->assertOk()
            ->assertSee('Dây da');

        $this->actingAs($admin)
            ->put(route('admin.chatlieuday.update', $chatLieu), ['tenchatlieu' => 'Dây da cá sấu'])
            ->assertRedirect(route('admin.chatlieuday.index'));

        $chatLieu->refresh();
        $this->assertSame('Dây da cá sấu', $chatLieu->tenchatlieu);
        $this->assertSame('day-da-ca-sau', $chatLieu->tenchatlieu_slug);
    }
}
