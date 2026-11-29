<?php

namespace Tests\Feature;

use App\Models\DonHang;
use App\Models\HangSanXuat;
use App\Models\LoaiSanPham;
use App\Models\SanPham;
use App\Models\TinhTrang;
use App\Models\User;
use App\Models\Voucher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Luồng xác nhận thanh toán chuyển khoản 2 phía: khách báo đã chuyển khoản,
 * admin đối soát rồi xác nhận (hoặc báo chưa nhận được tiền).
 */
class BankPaymentConfirmationTest extends TestCase
{
    use RefreshDatabase;

    private function createProduct(): SanPham
    {
        $category = LoaiSanPham::create(['tenloai' => 'Đồng hồ nam', 'tenloai_slug' => 'dong-ho-nam']);
        $brand = HangSanXuat::create(['tenhang' => 'Watch Brand', 'tenhang_slug' => 'watch-brand']);

        return SanPham::create([
            'loaisanpham_id' => $category->id,
            'hangsanxuat_id' => $brand->id,
            'tensanpham' => 'Bank Confirmation Watch',
            'tensanpham_slug' => 'bank-confirmation-watch',
            'soluong' => 5,
            'dongia' => 1000000,
        ]);
    }

    private function placeBankOrder(User $user, SanPham $product, ?Voucher $voucher = null): DonHang
    {
        $session = ['cart' => [
            $product->id => [
                'product_id' => $product->id,
                'name' => $product->tensanpham,
                'price' => 1000000,
                'qty' => 1,
            ],
        ]];

        if ($voucher) {
            $session['voucher'] = [
                'id' => $voucher->id,
                'code' => $voucher->code,
                'discount' => 100000,
            ];
        }

        $this->actingAs($user)
            ->withSession($session)
            ->post('/user/dat-hang', [
                'tennguoinhan' => 'Test Customer',
                'dienthoaigiaohang' => '0900000000',
                'diachigiaohang' => 'Test address',
                'phuongthucthanhtoan' => 'bank',
            ])
            ->assertRedirect(route('user.dathangthanhcong'));

        return DonHang::latest('id')->firstOrFail();
    }

    public function test_admin_confirms_reported_transfer_and_order_becomes_paid(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $user = User::factory()->create(['is_active' => true]);
        $order = $this->placeBankOrder($user, $this->createProduct());
        $order->update(['cho_xac_nhan_thanh_toan' => true]);

        $this->actingAs($admin)
            ->post(route('admin.donhang.xacnhanthanhtoan', $order->id), ['hanh_dong' => 'xac_nhan'])
            ->assertRedirect()
            ->assertSessionHas('success');

        $order->refresh();
        $this->assertTrue($order->da_thanh_toan);
        $this->assertFalse($order->cho_xac_nhan_thanh_toan);
        $this->assertDatabaseHas('donhang_lichsu', [
            'donhang_id' => $order->id,
            'ten_trang_thai' => 'Đã thanh toán',
            'user_id' => $admin->id,
        ]);
    }

    public function test_voucher_usage_is_counted_at_placement_not_at_confirmation(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $user = User::factory()->create(['is_active' => true]);
        $voucher = Voucher::create([
            'code' => 'BANK10',
            'loai_giam' => 'giatri',
            'giatrigiam' => 100000,
            'dieukien_toithieu' => 0,
            'trangthai' => true,
            'doi_tuong' => 'tat_ca',
        ]);
        $order = $this->placeBankOrder($user, $this->createProduct(), $voucher);

        // Lượt dùng voucher được tính ngay khi đơn được tạo, để giới hạn
        // tổng lượt dùng của mã có hiệu lực ngay cả khi tiền chưa về.
        $this->assertSame(1, $voucher->refresh()->daludung);

        // Khách báo chuyển khoản: lượt dùng không đổi.
        $this->actingAs($user)->post(route('user.donhang.thanhtoan', $order->id));
        $this->assertSame(1, $voucher->refresh()->daludung);

        // Admin xác nhận đã nhận tiền: lượt dùng KHÔNG được cộng lần nữa.
        $this->actingAs($admin)
            ->post(route('admin.donhang.xacnhanthanhtoan', $order->id), ['hanh_dong' => 'xac_nhan'])
            ->assertSessionHas('success');
        $this->assertSame(1, $voucher->refresh()->daludung);
    }

    public function test_admin_rejects_report_and_customer_can_report_again(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $user = User::factory()->create(['is_active' => true]);
        $order = $this->placeBankOrder($user, $this->createProduct());
        $order->update(['cho_xac_nhan_thanh_toan' => true]);

        $this->actingAs($admin)
            ->post(route('admin.donhang.xacnhanthanhtoan', $order->id), ['hanh_dong' => 'tu_choi'])
            ->assertRedirect()
            ->assertSessionHas('success');

        $order->refresh();
        $this->assertFalse($order->da_thanh_toan);
        $this->assertFalse($order->cho_xac_nhan_thanh_toan);

        $this->actingAs($user)
            ->post(route('user.donhang.thanhtoan', $order->id))
            ->assertSessionHas('success');
        $this->assertTrue($order->refresh()->cho_xac_nhan_thanh_toan);
    }

    public function test_customer_cannot_report_transfer_for_cod_order(): void
    {
        $user = User::factory()->create(['is_active' => true]);
        $product = $this->createProduct();

        $this->actingAs($user)
            ->withSession(['cart' => [
                $product->id => [
                    'product_id' => $product->id,
                    'name' => $product->tensanpham,
                    'price' => 1000000,
                    'qty' => 1,
                ],
            ]])
            ->post('/user/dat-hang', [
                'tennguoinhan' => 'Test Customer',
                'dienthoaigiaohang' => '0900000000',
                'diachigiaohang' => 'Test address',
                'phuongthucthanhtoan' => 'cod',
            ])
            ->assertRedirect(route('user.dathangthanhcong'));
        $order = DonHang::latest('id')->firstOrFail();

        $this->actingAs($user)
            ->post(route('user.donhang.thanhtoan', $order->id))
            ->assertSessionHas('error');
        $this->assertFalse($order->refresh()->cho_xac_nhan_thanh_toan);
    }

    public function test_admin_cannot_confirm_payment_for_cancelled_order(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $user = User::factory()->create(['is_active' => true]);
        $order = $this->placeBankOrder($user, $this->createProduct());
        $cancelled = TinhTrang::firstOrCreate(['tinhtrang' => 'Đã hủy']);
        $order->update(['tinhtrang_id' => $cancelled->id, 'cho_xac_nhan_thanh_toan' => true]);

        $this->actingAs($admin)
            ->post(route('admin.donhang.xacnhanthanhtoan', $order->id), ['hanh_dong' => 'xac_nhan'])
            ->assertSessionHas('error');
        $this->assertFalse($order->refresh()->da_thanh_toan);
    }

    public function test_guest_lookup_shows_vietqr_for_unpaid_bank_order(): void
    {
        config([
            'payment.bank.bank_id' => 'MB',
            'payment.bank.account_no' => '123456789',
            'payment.bank.account_name' => 'WATCH SHOP',
            'payment.bank.template' => 'compact2',
        ]);

        $product = $this->createProduct();

        $this->withSession(['cart' => [
            $product->id => [
                'product_id' => $product->id,
                'name' => $product->tensanpham,
                'price' => 1000000,
                'qty' => 1,
            ],
        ]])->post('/user/dat-hang', [
            'tennguoinhan' => 'Guest Customer',
            'dienthoaigiaohang' => '0909123456',
            'diachigiaohang' => 'Guest address',
            'phuongthucthanhtoan' => 'bank',
        ])->assertRedirect(route('user.dathangthanhcong'));
        $order = DonHang::latest('id')->firstOrFail();

        $this->post('/tra-cuu-don-hang', [
            'ma_don' => $order->id,
            'dienthoai' => '0909123456',
        ])
            ->assertOk()
            ->assertSee('img.vietqr.io')
            ->assertSee('Thanh toan don hang #'.$order->id)
            ->assertSee('Chưa thanh toán');
    }

    private function cauHinhNganHang(): void
    {
        config([
            'payment.bank.bank_id' => 'MB',
            'payment.bank.account_no' => '0867797713',
            'payment.bank.account_name' => 'TRAN VU DUY',
            'payment.bank.template' => 'compact2',
        ]);
    }

    public function test_payment_screen_shows_countdown_qr_and_report_button_for_member(): void
    {
        $this->cauHinhNganHang();

        $user = User::factory()->create(['is_active' => true]);
        $order = $this->placeBankOrder($user, $this->createProduct());

        $this->actingAs($user)
            ->get(route('user.dathangthanhcong'))
            ->assertOk()
            ->assertSee('pay-countdown')
            ->assertSee('img.vietqr.io')
            ->assertSee('pay-report-form')
            ->assertSee('Thanh toán sau');

        // Báo đã chuyển khoản ngay tại màn hình thanh toán, quay lại thì
        // màn hình chuyển sang trạng thái chờ shop xác nhận.
        $this->actingAs($user)
            ->post(route('user.donhang.thanhtoan', $order->id))
            ->assertRedirect();

        $this->actingAs($user)
            ->get(route('user.dathangthanhcong'))
            ->assertOk()
            ->assertSee('Chờ xác nhận thanh toán')
            ->assertDontSee('pay-report-form');
    }

    public function test_payment_screen_generates_qr_from_default_bank_config(): void
    {
        // Không set config payment.bank: dùng sẵn thông tin tài khoản mặc
        // định của shop trong config/payment.php thì QR vẫn phải tự sinh.
        $user = User::factory()->create(['is_active' => true]);
        $this->placeBankOrder($user, $this->createProduct());

        $this->actingAs($user)
            ->get(route('user.dathangthanhcong'))
            ->assertOk()
            ->assertSee('img.vietqr.io')
            ->assertSee('0867797713');
    }

    public function test_payment_screen_for_guest_shows_qr_without_report_button(): void
    {
        $this->cauHinhNganHang();

        $product = $this->createProduct();

        $this->withSession(['cart' => [
            $product->id => [
                'product_id' => $product->id,
                'name' => $product->tensanpham,
                'price' => 1000000,
                'qty' => 1,
            ],
        ]])->post('/user/dat-hang', [
            'tennguoinhan' => 'Guest Customer',
            'dienthoaigiaohang' => '0909123456',
            'diachigiaohang' => 'Guest address',
            'phuongthucthanhtoan' => 'bank',
        ])->assertRedirect(route('user.dathangthanhcong'));

        $this->get(route('user.dathangthanhcong'))
            ->assertOk()
            ->assertSee('pay-countdown')
            ->assertSee('img.vietqr.io')
            ->assertDontSee('pay-report-form');
    }

    public function test_cod_success_page_has_no_payment_countdown(): void
    {
        $user = User::factory()->create(['is_active' => true]);
        $product = $this->createProduct();

        $this->actingAs($user)
            ->withSession(['cart' => [
                $product->id => [
                    'product_id' => $product->id,
                    'name' => $product->tensanpham,
                    'price' => 1000000,
                    'qty' => 1,
                ],
            ]])
            ->post('/user/dat-hang', [
                'tennguoinhan' => 'COD Customer',
                'dienthoaigiaohang' => '0900000000',
                'diachigiaohang' => 'COD address',
                'phuongthucthanhtoan' => 'cod',
            ])
            ->assertRedirect(route('user.dathangthanhcong'));

        $this->actingAs($user)
            ->get(route('user.dathangthanhcong'))
            ->assertOk()
            ->assertSee('Đặt hàng thành công')
            ->assertDontSee('pay-countdown');
    }
}
