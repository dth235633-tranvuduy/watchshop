<?php

namespace Tests\Feature;

use App\Models\DonHang;
use App\Models\HangSanXuat;
use App\Models\LoaiSanPham;
use App\Models\SanPham;
use App\Models\User;
use App\Models\Voucher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VoucherAudienceTest extends TestCase
{
    use RefreshDatabase;

    private function taoVoucher(string $code, string $doiTuong): Voucher
    {
        return Voucher::create([
            'code' => $code,
            'loai_giam' => 'giatri',
            'giatrigiam' => 100000,
            'dieukien_toithieu' => 0,
            'trangthai' => true,
            'doi_tuong' => $doiTuong,
        ]);
    }

    private function taoSanPhamVaGio(): array
    {
        $category = LoaiSanPham::create(['tenloai' => 'Đồng hồ nam', 'tenloai_slug' => 'dong-ho-nam']);
        $brand = HangSanXuat::create(['tenhang' => 'Watch Brand', 'tenhang_slug' => 'watch-brand']);
        $product = SanPham::create([
            'loaisanpham_id' => $category->id,
            'hangsanxuat_id' => $brand->id,
            'tensanpham' => 'Voucher Watch',
            'tensanpham_slug' => 'voucher-watch',
            'soluong' => 10,
            'dongia' => 2000000,
        ]);

        return [$product, ['cart' => [
            $product->id => [
                'product_id' => $product->id,
                'name' => $product->tensanpham,
                'price' => 2000000,
                'qty' => 1,
            ],
        ]]];
    }

    private function apMa(string $code)
    {
        return $this->post(route('user.voucher.apdung'), ['code' => $code]);
    }

    public function test_cart_page_has_voucher_form_and_applying_from_cart_shows_discount(): void
    {
        $this->taoVoucher('GIAM100', 'tat_ca');
        [, $gio] = $this->taoSanPhamVaGio();
        $user = User::factory()->create(['role' => 'user', 'is_active' => true]);

        // Trang giỏ hàng có sẵn ô nhập mã giảm giá (trước đây ô này chỉ có ở trang thanh toán).
        $this->actingAs($user)->withSession($gio)
            ->get(route('frontend.giohang'))
            ->assertOk()
            ->assertSee('Nhập mã giảm giá')
            ->assertSee(route('user.voucher.apdung'), false);

        // Áp dụng ngay tại giỏ rồi quay lại giỏ: thấy số tiền được giảm.
        $this->actingAs($user)->withSession($gio)
            ->post(route('user.voucher.apdung'), ['code' => 'GIAM100'])
            ->assertRedirect();

        $this->actingAs($user)
            ->get(route('frontend.giohang'))
            ->assertOk()
            ->assertSee('100.000');
    }

    public function test_customer_cannot_apply_staff_voucher(): void
    {
        $this->taoVoucher('STAFFONLY', 'nhan_vien');
        [, $gio] = $this->taoSanPhamVaGio();
        $user = User::factory()->create(['role' => 'user', 'is_active' => true]);

        $this->actingAs($user)->withSession($gio);
        $this->apMa('STAFFONLY')->assertSessionHas('error');

        $this->assertNull(session('voucher'));
    }

    public function test_staff_can_apply_staff_voucher_but_not_customer_voucher(): void
    {
        $this->taoVoucher('STAFFONLY', 'nhan_vien');
        $this->taoVoucher('MEMBERONLY', 'khach_hang');
        [, $gio] = $this->taoSanPhamVaGio();
        $staff = User::factory()->create(['role' => 'staff', 'is_active' => true]);

        $this->actingAs($staff)->withSession($gio);
        $this->apMa('STAFFONLY')->assertSessionHas('success');
        $this->assertSame('STAFFONLY', session('voucher.code'));

        $this->apMa('MEMBERONLY')->assertSessionHas('error');
    }

    public function test_admin_cannot_apply_any_voucher(): void
    {
        $this->taoVoucher('ALLFREE', 'tat_ca');
        [, $gio] = $this->taoSanPhamVaGio();
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

        $this->actingAs($admin)->withSession($gio);
        $this->apMa('ALLFREE')
            ->assertSessionHas('error')
            ->assertSessionHas('error', fn ($message) => str_contains($message, 'quản trị'));
    }

    public function test_guest_can_apply_all_and_guest_vouchers_but_not_member_voucher(): void
    {
        $this->taoVoucher('ALLFREE', 'tat_ca');
        $this->taoVoucher('GUESTONLY', 'khach_vang_lai');
        $this->taoVoucher('MEMBERONLY', 'khach_hang');
        [, $gio] = $this->taoSanPhamVaGio();

        $this->withSession($gio);
        $this->apMa('ALLFREE')->assertSessionHas('success');
        $this->apMa('GUESTONLY')->assertSessionHas('success');
        $this->apMa('MEMBERONLY')->assertSessionHas('error');
    }

    public function test_member_cannot_apply_guest_voucher(): void
    {
        $this->taoVoucher('GUESTONLY', 'khach_vang_lai');
        [, $gio] = $this->taoSanPhamVaGio();
        $user = User::factory()->create(['role' => 'user', 'is_active' => true]);

        $this->actingAs($user)->withSession($gio);
        $this->apMa('GUESTONLY')->assertSessionHas('error');
    }

    public function test_each_account_can_use_a_voucher_only_once(): void
    {
        $this->taoVoucher('ALLFREE', 'tat_ca');
        [$product, $gio] = $this->taoSanPhamVaGio();
        $user = User::factory()->create(['role' => 'user', 'is_active' => true]);

        $this->actingAs($user)->withSession($gio);
        $this->apMa('ALLFREE')->assertSessionHas('success');

        $this->post('/user/dat-hang', [
            'tennguoinhan' => 'Khách Hàng',
            'dienthoaigiaohang' => '0909123456',
            'diachigiaohang' => '123 Đường ABC',
            'phuongthucthanhtoan' => 'cod',
        ])->assertRedirect(route('user.dathangthanhcong'));

        $this->assertNotNull(DonHang::first()?->voucher_id);

        // Đặt đơn mới: áp lại mã cũ phải bị chặn vì đã dùng rồi.
        $this->withSession(['cart' => [
            $product->id => [
                'product_id' => $product->id,
                'name' => $product->tensanpham,
                'price' => 2000000,
                'qty' => 1,
            ],
        ]]);
        $this->apMa('ALLFREE')
            ->assertSessionHas('error')
            ->assertSessionHas('error', fn ($message) => str_contains($message, 'đã sử dụng mã này'));
    }

    public function test_checkout_drops_voucher_when_audience_no_longer_matches(): void
    {
        $this->taoVoucher('GUESTONLY', 'khach_vang_lai');
        [, $gio] = $this->taoSanPhamVaGio();

        // Áp mã dành cho khách vãng lai khi chưa đăng nhập...
        $this->withSession($gio);
        $this->apMa('GUESTONLY')->assertSessionHas('success');

        // ...rồi đăng nhập bằng tài khoản khách hàng và đặt hàng: mã phải bị gỡ.
        $user = User::factory()->create(['role' => 'user', 'is_active' => true]);
        $this->actingAs($user);

        $this->post('/user/dat-hang', [
            'tennguoinhan' => 'Khách Hàng',
            'dienthoaigiaohang' => '0909123456',
            'diachigiaohang' => '123 Đường ABC',
            'phuongthucthanhtoan' => 'cod',
        ])->assertRedirect(route('user.dathangthanhcong'))
            ->assertSessionHas('warning');

        $order = DonHang::firstOrFail();
        $this->assertNull($order->voucher_id);
        $this->assertSame(0.0, (float) $order->tiengiam);
    }
}
