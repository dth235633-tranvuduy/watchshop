<?php

namespace Tests\Feature;

use App\Models\ChatLieuDay;
use App\Models\HangSanXuat;
use App\Models\LoaiSanPham;
use App\Models\SanPham;
use App\Models\User;
use App\Models\Voucher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Xóa dữ liệu ở khu vực quản trị bắt buộc admin nhập lại mật khẩu của
 * chính mình qua endpoint admin.xacnhanxoa; các đường xóa trực tiếp cũ
 * đã bị gỡ bỏ hoàn toàn.
 */
class DeletePasswordTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin', 'is_active' => true]);
    }

    private function createProduct(): SanPham
    {
        $category = LoaiSanPham::create(['tenloai' => 'Đồng hồ nam', 'tenloai_slug' => 'dong-ho-nam']);
        $brand = HangSanXuat::create(['tenhang' => 'Watch Brand', 'tenhang_slug' => 'watch-brand']);

        return SanPham::create([
            'loaisanpham_id' => $category->id,
            'hangsanxuat_id' => $brand->id,
            'tensanpham' => 'Delete Guard Watch',
            'tensanpham_slug' => 'delete-guard-watch',
            'soluong' => 5,
            'dongia' => 1000000,
        ]);
    }

    public function test_wrong_password_deletes_nothing(): void
    {
        $admin = $this->admin();
        $product = $this->createProduct();

        $this->actingAs($admin)
            ->from(route('admin.sanpham.danhsach'))
            ->post(route('admin.xacnhanxoa'), [
                'loai' => 'sanpham',
                'id' => $product->id,
                'password' => 'mat-khau-sai',
            ])
            ->assertSessionHas('error');

        $this->assertDatabaseHas('sanpham', ['id' => $product->id, 'deleted_at' => null]);
    }

    public function test_correct_password_deletes_the_product(): void
    {
        $admin = $this->admin();
        $product = $this->createProduct();

        $this->actingAs($admin)
            ->post(route('admin.xacnhanxoa'), [
                'loai' => 'sanpham',
                'id' => $product->id,
                'password' => 'password',
            ])
            ->assertSessionHas('success');

        $this->assertSoftDeleted('sanpham', ['id' => $product->id]);
    }

    public function test_missing_password_is_rejected(): void
    {
        $admin = $this->admin();
        $product = $this->createProduct();

        $this->actingAs($admin)
            ->post(route('admin.xacnhanxoa'), [
                'loai' => 'sanpham',
                'id' => $product->id,
            ])
            ->assertSessionHasErrors('password');

        $this->assertDatabaseHas('sanpham', ['id' => $product->id, 'deleted_at' => null]);
    }

    public function test_password_endpoint_also_handles_model_bound_modules(): void
    {
        $admin = $this->admin();
        $material = ChatLieuDay::create(['tenchatlieu' => 'Dây da cá sấu', 'tenchatlieu_slug' => 'day-da-ca-sau']);
        $voucher = Voucher::create([
            'code' => 'XOA10',
            'loai_giam' => 'giatri',
            'giatrigiam' => 10000,
            'dieukien_toithieu' => 0,
            'trangthai' => true,
        ]);

        $this->actingAs($admin)
            ->post(route('admin.xacnhanxoa'), [
                'loai' => 'chatlieuday',
                'id' => $material->id,
                'password' => 'password',
            ])
            ->assertSessionHas('success');
        $this->assertDatabaseMissing('chatlieuday', ['id' => $material->id]);

        $this->actingAs($admin)
            ->post(route('admin.xacnhanxoa'), [
                'loai' => 'voucher',
                'id' => $voucher->id,
                'password' => 'password',
            ])
            ->assertSessionHas('success');
        $this->assertDatabaseMissing('vouchers', ['id' => $voucher->id]);
    }

    public function test_unknown_type_is_rejected_even_with_correct_password(): void
    {
        $admin = $this->admin();
        $product = $this->createProduct();

        $this->actingAs($admin)
            ->from(route('admin.sanpham.danhsach'))
            ->post(route('admin.xacnhanxoa'), [
                'loai' => 'thu-la',
                'id' => $product->id,
                'password' => 'password',
            ])
            ->assertSessionHas('error');

        $this->assertDatabaseHas('sanpham', ['id' => $product->id, 'deleted_at' => null]);
    }

    public function test_old_direct_delete_urls_no_longer_exist(): void
    {
        $admin = $this->admin();
        $product = $this->createProduct();

        $this->actingAs($admin)
            ->get('/admin/sanpham/xoa/'.$product->id)
            ->assertNotFound();

        $this->assertDatabaseHas('sanpham', ['id' => $product->id, 'deleted_at' => null]);
    }
}
