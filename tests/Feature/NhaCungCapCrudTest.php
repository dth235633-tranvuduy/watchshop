<?php

namespace Tests\Feature;

use App\Models\NhaCungCap;
use App\Models\PhieuNhap;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Nhà cung cấp có đủ thêm/sửa/xóa đồng bộ với các module dữ liệu gốc khác:
 * chỉ admin thao tác được, tên không trùng, và xóa đi qua endpoint
 * nhập lại mật khẩu (chặn khi đã có phiếu nhập).
 */
class NhaCungCapCrudTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin', 'is_active' => true]);
    }

    public function test_admin_can_create_and_edit_supplier(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->get(route('admin.nhacungcap.them'))->assertOk();
        $this->actingAs($admin)
            ->post(route('admin.nhacungcap.postthem'), [
                'tennhacungcap' => 'Công ty Đồng Hồ ABC',
                'sodienthoai' => '0901234567',
                'email' => 'abc@example.com',
                'diachi' => 'Quận 1, TP.HCM',
            ])
            ->assertRedirect(route('admin.nhacungcap.danhsach'));
        $supplier = NhaCungCap::where('tennhacungcap', 'Công ty Đồng Hồ ABC')->firstOrFail();

        $this->actingAs($admin)->get(route('admin.nhacungcap.sua', $supplier->id))->assertOk();
        $this->actingAs($admin)
            ->post(route('admin.nhacungcap.postsua', $supplier->id), [
                'tennhacungcap' => 'Công ty Đồng Hồ XYZ',
                'sodienthoai' => '0912345678',
                'email' => 'xyz@example.com',
                'diachi' => 'Long Xuyên, An Giang',
            ])
            ->assertRedirect(route('admin.nhacungcap.danhsach'));

        $this->assertDatabaseHas('nhacungcap', [
            'id' => $supplier->id,
            'tennhacungcap' => 'Công ty Đồng Hồ XYZ',
            'sodienthoai' => '0912345678',
        ]);
    }

    public function test_supplier_name_must_be_unique(): void
    {
        $admin = $this->admin();
        NhaCungCap::create(['tennhacungcap' => 'NCC Trùng Tên']);
        $other = NhaCungCap::create(['tennhacungcap' => 'NCC Khác']);

        $this->actingAs($admin)
            ->post(route('admin.nhacungcap.postthem'), ['tennhacungcap' => 'NCC Trùng Tên'])
            ->assertSessionHasErrors('tennhacungcap');

        $this->actingAs($admin)
            ->post(route('admin.nhacungcap.postsua', $other->id), ['tennhacungcap' => 'NCC Trùng Tên'])
            ->assertSessionHasErrors('tennhacungcap');

        // Thêm nhanh từ trang kho cũng không tạo được tên trùng.
        $this->actingAs($admin)
            ->post(route('admin.kho.nhacungcap.luu'), ['tennhacungcap' => 'NCC Trùng Tên'])
            ->assertSessionHasErrors('tennhacungcap');
        $this->assertSame(2, NhaCungCap::count());
    }

    public function test_staff_cannot_create_or_edit_supplier(): void
    {
        $staff = User::factory()->create(['role' => 'staff', 'is_active' => true]);
        $supplier = NhaCungCap::create(['tennhacungcap' => 'NCC Gốc']);

        $this->actingAs($staff)->get(route('admin.nhacungcap.them'))->assertRedirect(route('frontend.home'));
        $this->actingAs($staff)->get(route('admin.nhacungcap.sua', $supplier->id))->assertRedirect(route('frontend.home'));
        $this->actingAs($staff)
            ->post(route('admin.nhacungcap.postthem'), ['tennhacungcap' => 'NCC Lén'])
            ->assertRedirect(route('frontend.home'));
        $this->actingAs($staff)
            ->post(route('admin.nhacungcap.postsua', $supplier->id), ['tennhacungcap' => 'Tên Bị Đổi'])
            ->assertRedirect(route('frontend.home'));

        $this->assertDatabaseMissing('nhacungcap', ['tennhacungcap' => 'NCC Lén']);
        $this->assertSame('NCC Gốc', $supplier->fresh()->tennhacungcap);

        // Danh sách vẫn xem được; nút thêm/sửa/xóa vẫn hiện nhưng bị khóa, không bấm được.
        $this->actingAs($staff)
            ->get(route('admin.nhacungcap.danhsach'))
            ->assertOk()
            ->assertSee('Thêm mới')
            ->assertSee('disabled')
            ->assertDontSee('data-xoa-loai')
            ->assertDontSee(route('admin.nhacungcap.them'));
    }

    public function test_admin_deletes_unused_supplier_via_password_endpoint(): void
    {
        $admin = $this->admin();
        $supplier = NhaCungCap::create(['tennhacungcap' => 'NCC Sẽ Xóa']);

        $this->actingAs($admin)
            ->post(route('admin.xacnhanxoa'), [
                'loai' => 'nhacungcap',
                'id' => $supplier->id,
                'password' => 'password',
            ])
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('nhacungcap', ['id' => $supplier->id]);
    }

    public function test_admin_cannot_delete_supplier_with_receipts(): void
    {
        $admin = $this->admin();
        $supplier = NhaCungCap::create(['tennhacungcap' => 'NCC Đã Nhập Hàng']);
        PhieuNhap::create([
            'nhacungcap_id' => $supplier->id,
            'user_id' => $admin->id,
            'ma_phieu' => 'PN-NCC-001',
            'ngaynhap' => now(),
            'tongtien' => 500000,
        ]);

        $this->actingAs($admin)
            ->post(route('admin.xacnhanxoa'), [
                'loai' => 'nhacungcap',
                'id' => $supplier->id,
                'password' => 'password',
            ])
            ->assertSessionHas('error');

        $this->assertDatabaseHas('nhacungcap', ['id' => $supplier->id]);
    }
}
