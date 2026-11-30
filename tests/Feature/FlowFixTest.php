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
 * Các luồng đã sửa sau đợt rà soát toàn site: admin đổi trạng thái đơn phải
 * đi kèm hoàn/trừ kho, đơn COD giao xong được ghi nhận đã thanh toán, lượt
 * dùng voucher tính khi đặt hàng và trả lại khi hủy, tổng tiền đơn luôn
 * theo giá hiện tại, và chỉ xóa được đơn đã hủy.
 */
class FlowFixTest extends TestCase
{
    use RefreshDatabase;

    private function createProduct(int $stock = 5, float $price = 1000000): SanPham
    {
        $category = LoaiSanPham::create(['tenloai' => 'Đồng hồ nam', 'tenloai_slug' => 'dong-ho-nam']);
        $brand = HangSanXuat::create(['tenhang' => 'Watch Brand', 'tenhang_slug' => 'watch-brand']);

        return SanPham::create([
            'loaisanpham_id' => $category->id,
            'hangsanxuat_id' => $brand->id,
            'tensanpham' => 'Flow Fix Watch',
            'tensanpham_slug' => 'flow-fix-watch',
            'soluong' => $stock,
            'dongia' => $price,
        ]);
    }

    private function statusId(string $name): int
    {
        return TinhTrang::firstOrCreate(['tinhtrang' => $name])->id;
    }

    private function placeOrder(User $user, SanPham $product, string $method = 'cod', int $qty = 2, ?Voucher $voucher = null, ?float $cartPrice = null): DonHang
    {
        $session = ['cart' => [
            $product->id => [
                'product_id' => $product->id,
                'name' => $product->tensanpham,
                'price' => $cartPrice ?? (float) $product->dongia,
                'qty' => $qty,
            ],
        ]];

        if ($voucher) {
            $session['voucher'] = [
                'id' => $voucher->id,
                'code' => $voucher->code,
                'discount' => $voucher->discountFor((float) $product->dongia * $qty),
            ];
        }

        $this->actingAs($user)
            ->withSession($session)
            ->post('/user/dat-hang', [
                'tennguoinhan' => 'Test Customer',
                'dienthoaigiaohang' => '0900000000',
                'diachigiaohang' => 'Test address',
                'phuongthucthanhtoan' => $method,
            ])
            ->assertRedirect(route('user.dathangthanhcong'));

        return DonHang::latest('id')->firstOrFail();
    }

    public function test_admin_cancelling_order_restores_stock_and_voucher_usage(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $user = User::factory()->create(['is_active' => true]);
        $product = $this->createProduct(stock: 5);
        $voucher = Voucher::create([
            'code' => 'FLOWFIX10',
            'loai_giam' => 'giatri',
            'giatrigiam' => 100000,
            'dieukien_toithieu' => 0,
            'trangthai' => true,
            'doi_tuong' => 'tat_ca',
        ]);
        $order = $this->placeOrder($user, $product, 'cod', 2, $voucher);

        $this->assertSame(3, $product->refresh()->soluong);
        $this->assertSame(1, $voucher->refresh()->daludung);

        $this->actingAs($admin)
            ->patch(route('admin.donhang.trangthai', $order->id), ['tinhtrang_id' => $this->statusId('Đã hủy')])
            ->assertSessionHas('success');

        $this->assertSame(5, $product->refresh()->soluong);
        $this->assertSame(0, $voucher->refresh()->daludung);
        $this->assertSame('Đã hủy', $order->refresh()->TinhTrang->tinhtrang);
    }

    public function test_admin_reopening_cancelled_order_decrements_stock_again(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $user = User::factory()->create(['is_active' => true]);
        $product = $this->createProduct(stock: 5);
        $order = $this->placeOrder($user, $product, 'cod', 2);

        $this->actingAs($admin)
            ->patch(route('admin.donhang.trangthai', $order->id), ['tinhtrang_id' => $this->statusId('Đã hủy')]);
        $this->assertSame(5, $product->refresh()->soluong);

        $this->actingAs($admin)
            ->patch(route('admin.donhang.trangthai', $order->id), ['tinhtrang_id' => $this->statusId('Chờ xác nhận')])
            ->assertSessionHas('success');

        $this->assertSame(3, $product->refresh()->soluong);
        $this->assertSame('Chờ xác nhận', $order->refresh()->TinhTrang->tinhtrang);
    }

    public function test_admin_cannot_reopen_cancelled_order_without_enough_stock(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $user = User::factory()->create(['is_active' => true]);
        $product = $this->createProduct(stock: 5);
        $order = $this->placeOrder($user, $product, 'cod', 2);

        $this->actingAs($admin)
            ->patch(route('admin.donhang.trangthai', $order->id), ['tinhtrang_id' => $this->statusId('Đã hủy')]);

        // Trong lúc đơn đang hủy, kho đã được bán gần hết cho khách khác.
        $product->update(['soluong' => 1]);

        $this->actingAs($admin)
            ->patch(route('admin.donhang.trangthai', $order->id), ['tinhtrang_id' => $this->statusId('Chờ xác nhận')])
            ->assertSessionHas('error');

        $this->assertSame('Đã hủy', $order->refresh()->TinhTrang->tinhtrang);
        $this->assertSame(1, $product->refresh()->soluong);
    }

    public function test_admin_cannot_cancel_a_paid_order(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $user = User::factory()->create(['is_active' => true]);
        $product = $this->createProduct(stock: 5);
        $order = $this->placeOrder($user, $product, 'bank', 2);
        $order->update(['da_thanh_toan' => true]);

        $this->actingAs($admin)
            ->patch(route('admin.donhang.trangthai', $order->id), ['tinhtrang_id' => $this->statusId('Đã hủy')])
            ->assertSessionHas('error');

        $this->assertSame('Chờ xác nhận', $order->refresh()->TinhTrang->tinhtrang);
        $this->assertSame(3, $product->refresh()->soluong);
    }

    public function test_cod_order_becomes_paid_when_delivered(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $user = User::factory()->create(['is_active' => true]);
        $order = $this->placeOrder($user, $this->createProduct(), 'cod', 1);

        $this->assertFalse($order->da_thanh_toan);

        $this->actingAs($admin)
            ->patch(route('admin.donhang.trangthai', $order->id), ['tinhtrang_id' => $this->statusId('Đã giao')])
            ->assertSessionHas('success');

        $this->assertTrue($order->refresh()->da_thanh_toan);
        $this->assertDatabaseHas('donhang_lichsu', [
            'donhang_id' => $order->id,
            'ten_trang_thai' => 'Đã thanh toán',
        ]);
    }

    public function test_voucher_global_cap_is_enforced_and_released_when_order_is_cancelled(): void
    {
        $userA = User::factory()->create(['is_active' => true]);
        $userB = User::factory()->create(['is_active' => true]);
        $product = $this->createProduct(stock: 10);
        $voucher = Voucher::create([
            'code' => 'ONLYONE',
            'loai_giam' => 'giatri',
            'giatrigiam' => 50000,
            'dieukien_toithieu' => 0,
            'soluong' => 1,
            'trangthai' => true,
            'doi_tuong' => 'tat_ca',
        ]);

        $order = $this->placeOrder($userA, $product, 'cod', 1, $voucher);
        $this->assertSame(1, $voucher->refresh()->daludung);

        // Mã đã hết lượt: khách thứ hai không áp được nữa.
        $cart = ['cart' => [$product->id => [
            'product_id' => $product->id,
            'name' => $product->tensanpham,
            'price' => (float) $product->dongia,
            'qty' => 1,
        ]]];
        $this->actingAs($userB)
            ->withSession($cart)
            ->post(route('user.voucher.apdung'), ['code' => 'ONLYONE'])
            ->assertSessionHas('error');
        $this->assertNull(session('voucher'));

        // Khách đầu hủy đơn: lượt dùng được trả lại, khách thứ hai áp được.
        $this->actingAs($userA)
            ->patch(route('user.donhang.huy', $order->id), ['lydo_huy' => 'Đổi ý'])
            ->assertSessionHas('success');
        $this->assertSame(0, $voucher->refresh()->daludung);

        $this->actingAs($userB)
            ->withSession($cart)
            ->post(route('user.voucher.apdung'), ['code' => 'ONLYONE']);
        $this->assertSame('ONLYONE', session('voucher.code'));
    }

    public function test_admin_can_only_delete_cancelled_orders(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $user = User::factory()->create(['is_active' => true]);
        $order = $this->placeOrder($user, $this->createProduct(), 'cod', 1);

        $this->actingAs($admin)
            ->post(route('admin.xacnhanxoa'), ['loai' => 'donhang', 'id' => $order->id, 'password' => 'password'])
            ->assertSessionHas('error');
        $this->assertDatabaseHas('donhang', ['id' => $order->id]);

        $this->actingAs($admin)
            ->patch(route('admin.donhang.trangthai', $order->id), ['tinhtrang_id' => $this->statusId('Đã hủy')]);

        $this->actingAs($admin)
            ->post(route('admin.xacnhanxoa'), ['loai' => 'donhang', 'id' => $order->id, 'password' => 'password'])
            ->assertSessionHas('success');
        $this->assertDatabaseMissing('donhang', ['id' => $order->id]);
    }

    public function test_checkout_charges_current_price_not_stale_cart_price(): void
    {
        $user = User::factory()->create(['is_active' => true]);
        $product = $this->createProduct(stock: 5, price: 1000000);

        // Giá trong giỏ là giá cũ 800.000; giá hiện tại của sản phẩm là 1.000.000.
        $order = $this->placeOrder($user, $product, 'cod', 1, null, 800000);

        $this->assertSame(1000000.0, (float) $order->tongtien);
        $this->assertSame(1000000.0, (float) $order->DonHang_ChiTiet->first()->dongiaban);
    }

    public function test_checkout_error_names_the_product_when_stock_is_insufficient(): void
    {
        $user = User::factory()->create(['is_active' => true]);
        $product = $this->createProduct(stock: 1);

        $this->actingAs($user)
            ->withSession(['cart' => [$product->id => [
                'product_id' => $product->id,
                'name' => $product->tensanpham,
                'price' => (float) $product->dongia,
                'qty' => 5,
            ]]])
            ->post('/user/dat-hang', [
                'tennguoinhan' => 'Test Customer',
                'dienthoaigiaohang' => '0900000000',
                'diachigiaohang' => 'Test address',
                'phuongthucthanhtoan' => 'cod',
            ])
            ->assertSessionHas('error', fn (string $message): bool => str_contains($message, 'Flow Fix Watch'));

        $this->assertSame(0, DonHang::count());
        $this->assertSame(1, $product->refresh()->soluong);
    }
}
