<?php

namespace Tests\Feature;

use App\Models\DonHang;
use App\Models\DonHang_ChiTiet;
use App\Models\HangSanXuat;
use App\Models\LoaiSanPham;
use App\Models\SanPham;
use App\Models\TinhTrang;
use App\Models\User;
use App\Models\YeuCauDoiTra;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DoiTraTest extends TestCase
{
    use RefreshDatabase;

    private function createProduct(int $stock = 5): SanPham
    {
        $category = LoaiSanPham::create(['tenloai' => 'Đồng hồ nam', 'tenloai_slug' => 'dong-ho-nam']);
        $brand = HangSanXuat::create(['tenhang' => 'Watch Brand', 'tenhang_slug' => 'watch-brand']);

        return SanPham::create([
            'loaisanpham_id' => $category->id,
            'hangsanxuat_id' => $brand->id,
            'tensanpham' => 'Return Watch',
            'tensanpham_slug' => 'return-watch',
            'soluong' => $stock,
            'dongia' => 1000000,
        ]);
    }

    private function createOrder(User $user, SanPham $product, string $statusName, int $quantity = 2): DonHang
    {
        $status = TinhTrang::firstOrCreate(['tinhtrang' => $statusName]);

        $order = new DonHang;
        $order->user_id = $user->id;
        $order->tinhtrang_id = $status->id;
        $order->tennguoinhan = 'Test Customer';
        $order->dienthoaigiaohang = '0900000000';
        $order->diachigiaohang = 'Test address';
        $order->phuongthucthanhtoan = 'cod';
        $order->tongtien = 2000000;
        $order->save();

        $detail = new DonHang_ChiTiet;
        $detail->donhang_id = $order->id;
        $detail->sanpham_id = $product->id;
        $detail->tensanpham_snapshot = $product->tensanpham;
        $detail->soluongban = $quantity;
        $detail->dongiaban = 1000000;
        $detail->save();

        return $order;
    }

    private function createRequest(User $user, DonHang $order, int $quantity = 1): YeuCauDoiTra
    {
        $response = $this->actingAs($user)->post(route('user.donhang.doitra', $order->id), [
            'loai' => 'tra',
            'lydo' => 'Sản phẩm bị lỗi mặt kính',
            'soluong' => [$order->DonHang_ChiTiet->first()->id => $quantity],
            'sdt_hoan_tien' => '0901234567',
            'ngan_hang' => 'Vietcombank',
            'so_tai_khoan' => '0123456789',
            'ten_chu_tai_khoan' => 'TRAN VU DUY',
            'ghichu_hoan_tien' => 'Hoàn vào buổi sáng giúp em',
        ]);
        $response->assertSessionHas('success');

        return YeuCauDoiTra::firstOrFail();
    }

    public function test_delivered_order_shows_return_button_and_customer_can_send_request(): void
    {
        $user = User::factory()->create(['is_active' => true]);
        $product = $this->createProduct();
        $order = $this->createOrder($user, $product, 'Đã giao');

        $this->actingAs($user)
            ->get(route('user.donhang'))
            ->assertOk()
            ->assertSee('Đổi / Trả')
            ->assertSee('Yêu cầu đổi / trả — đơn #'.$order->id);

        $yeuCau = $this->createRequest($user, $order);

        $this->assertSame('cho_duyet', $yeuCau->trangthai);
        $this->assertSame('tra', $yeuCau->loai);
        $this->assertSame(1, $yeuCau->ChiTiet->first()->soluong);
        $this->assertDatabaseHas('donhang_lichsu', [
            'donhang_id' => $order->id,
            'ten_trang_thai' => 'Đã giao',
        ]);
    }

    public function test_customer_cannot_request_return_for_undelivered_order(): void
    {
        $user = User::factory()->create(['is_active' => true]);
        $product = $this->createProduct();
        $order = $this->createOrder($user, $product, 'Đang giao');

        $this->actingAs($user)
            ->post(route('user.donhang.doitra', $order->id), [
                'loai' => 'tra',
                'lydo' => 'Muốn trả',
                'soluong' => [$order->DonHang_ChiTiet->first()->id => 1],
                'sdt_hoan_tien' => '0901234567',
                'ngan_hang' => 'Vietcombank',
                'so_tai_khoan' => '0123456789',
                'ten_chu_tai_khoan' => 'TRAN VU DUY',
            ])
            ->assertSessionHas('error');

        $this->assertDatabaseCount('yeucaudoitra', 0);
    }

    public function test_customer_cannot_request_return_after_seven_days(): void
    {
        $user = User::factory()->create(['is_active' => true]);
        $product = $this->createProduct();
        $order = $this->createOrder($user, $product, 'Đã giao');
        $order->forceFill(['updated_at' => now()->subDays(10)])->save();

        $this->actingAs($user)
            ->post(route('user.donhang.doitra', $order->id), [
                'loai' => 'tra',
                'lydo' => 'Muốn trả',
                'soluong' => [$order->DonHang_ChiTiet->first()->id => 1],
                'sdt_hoan_tien' => '0901234567',
                'ngan_hang' => 'Vietcombank',
                'so_tai_khoan' => '0123456789',
                'ten_chu_tai_khoan' => 'TRAN VU DUY',
            ])
            ->assertSessionHas('error');

        $this->assertDatabaseCount('yeucaudoitra', 0);
    }

    public function test_quantities_across_requests_cannot_exceed_purchased_quantity(): void
    {
        $user = User::factory()->create(['is_active' => true]);
        $product = $this->createProduct();
        $order = $this->createOrder($user, $product, 'Đã giao', 2);
        $detailId = $order->DonHang_ChiTiet->first()->id;

        $this->createRequest($user, $order, 2);

        $this->actingAs($user)
            ->post(route('user.donhang.doitra', $order->id), [
                'loai' => 'doi',
                'lydo' => 'Muốn đổi thêm',
                'soluong' => [$detailId => 1],
            ])
            ->assertSessionHas('error');

        $this->assertDatabaseCount('yeucaudoitra', 1);
    }

    public function test_customer_can_cancel_a_pending_request(): void
    {
        $user = User::factory()->create(['is_active' => true]);
        $product = $this->createProduct();
        $order = $this->createOrder($user, $product, 'Đã giao');
        $yeuCau = $this->createRequest($user, $order);

        $this->actingAs($user)
            ->patch(route('user.donhang.doitra.huy', [$order->id, $yeuCau->id]))
            ->assertSessionHas('success');

        $this->assertSame('da_huy', $yeuCau->refresh()->trangthai);
    }

    public function test_request_status_is_visible_in_the_order_list(): void
    {
        $user = User::factory()->create(['is_active' => true]);
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $product = $this->createProduct();
        $order = $this->createOrder($user, $product, 'Đã giao');
        $yeuCau = $this->createRequest($user, $order, 2);

        $this->actingAs($user)
            ->get(route('user.donhang'))
            ->assertOk()
            ->assertSee('Trả hàng: Chờ duyệt')
            ->assertSee('Đang xử lý đổi/trả');

        $this->actingAs($admin)
            ->patch(route('admin.doitra.trangthai', $yeuCau->id), ['trangthai' => 'da_duyet'])
            ->assertSessionHas('success');

        $this->actingAs($user)
            ->get(route('user.donhang'))
            ->assertOk()
            ->assertSee('Trả hàng: Đã duyệt — chờ nhận hàng');
    }

    public function test_customer_can_request_again_after_cancelling_a_request(): void
    {
        $user = User::factory()->create(['is_active' => true]);
        $product = $this->createProduct();
        $order = $this->createOrder($user, $product, 'Đã giao', 1);
        $yeuCau = $this->createRequest($user, $order, 1);

        // Đã yêu cầu hết số lượng nên nút Đổi / Trả tạm ẩn.
        $this->actingAs($user)
            ->get(route('user.donhang'))
            ->assertOk()
            ->assertDontSee('id="doiTra'.$order->id.'"', false);

        $this->actingAs($user)
            ->patch(route('user.donhang.doitra.huy', [$order->id, $yeuCau->id]))
            ->assertSessionHas('success');

        // Hủy xong thì số lượng được trả lại: gửi yêu cầu mới được ngay.
        $this->actingAs($user)
            ->get(route('user.donhang'))
            ->assertOk()
            ->assertSee('id="doiTra'.$order->id.'"', false);

        $this->createRequest($user, $order, 1);
        $this->assertDatabaseCount('yeucaudoitra', 2);
        $this->assertSame('cho_duyet', YeuCauDoiTra::latest('id')->first()->trangthai);
    }

    public function test_admin_approval_then_completion_restores_stock_once(): void
    {
        $user = User::factory()->create(['is_active' => true]);
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $product = $this->createProduct(3);
        $order = $this->createOrder($user, $product, 'Đã giao');
        $yeuCau = $this->createRequest($user, $order, 2);

        // Chưa duyệt thì không hoàn tất được.
        $this->actingAs($admin)
            ->patch(route('admin.doitra.trangthai', $yeuCau->id), ['trangthai' => 'hoan_tat'])
            ->assertSessionHas('error');
        $this->assertSame(3, $product->refresh()->soluong);

        $this->actingAs($admin)
            ->patch(route('admin.doitra.trangthai', $yeuCau->id), ['trangthai' => 'da_duyet'])
            ->assertSessionHas('success');
        $this->assertSame('da_duyet', $yeuCau->refresh()->trangthai);

        $this->actingAs($admin)
            ->patch(route('admin.doitra.trangthai', $yeuCau->id), ['trangthai' => 'hoan_tat'])
            ->assertSessionHas('success');

        $yeuCau->refresh();
        $this->assertSame('hoan_tat', $yeuCau->trangthai);
        $this->assertTrue($yeuCau->da_hoan_kho);
        $this->assertSame(5, $product->refresh()->soluong);

        // Hoàn tất lần nữa bị chặn, tồn kho không cộng trùng.
        $this->actingAs($admin)
            ->patch(route('admin.doitra.trangthai', $yeuCau->id), ['trangthai' => 'hoan_tat'])
            ->assertSessionHas('error');
        $this->assertSame(5, $product->refresh()->soluong);
    }

    public function test_admin_rejection_requires_a_reason(): void
    {
        $user = User::factory()->create(['is_active' => true]);
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $product = $this->createProduct();
        $order = $this->createOrder($user, $product, 'Đã giao');
        $yeuCau = $this->createRequest($user, $order);

        $this->actingAs($admin)
            ->patch(route('admin.doitra.trangthai', $yeuCau->id), ['trangthai' => 'tu_choi'])
            ->assertSessionHas('error');
        $this->assertSame('cho_duyet', $yeuCau->refresh()->trangthai);

        $this->actingAs($admin)
            ->patch(route('admin.doitra.trangthai', $yeuCau->id), [
                'trangthai' => 'tu_choi',
                'ghichu_admin' => 'Sản phẩm đã qua sử dụng, không đủ điều kiện đổi trả.',
            ])
            ->assertSessionHas('success');
        $this->assertSame('tu_choi', $yeuCau->refresh()->trangthai);
    }

    public function test_return_request_requires_refund_bank_info(): void
    {
        $user = User::factory()->create(['is_active' => true]);
        $product = $this->createProduct();
        $order = $this->createOrder($user, $product, 'Đã giao');

        $this->actingAs($user)
            ->post(route('user.donhang.doitra', $order->id), [
                'loai' => 'tra',
                'lydo' => 'Sản phẩm bị lỗi',
                'soluong' => [$order->DonHang_ChiTiet->first()->id => 1],
            ])
            ->assertSessionHasErrors(['sdt_hoan_tien', 'ngan_hang', 'so_tai_khoan', 'ten_chu_tai_khoan']);

        $this->assertDatabaseCount('yeucaudoitra', 0);
    }

    public function test_exchange_request_does_not_require_refund_bank_info(): void
    {
        $user = User::factory()->create(['is_active' => true]);
        $product = $this->createProduct();
        $order = $this->createOrder($user, $product, 'Đã giao');

        $this->actingAs($user)
            ->post(route('user.donhang.doitra', $order->id), [
                'loai' => 'doi',
                'lydo' => 'Muốn đổi mẫu khác',
                'soluong' => [$order->DonHang_ChiTiet->first()->id => 1],
            ])
            ->assertSessionHas('success');

        $yeuCau = YeuCauDoiTra::firstOrFail();
        $this->assertSame('doi', $yeuCau->loai);
        $this->assertNull($yeuCau->so_tai_khoan);
    }

    public function test_refund_info_is_stored_and_shown_to_admin_and_customer(): void
    {
        $user = User::factory()->create(['is_active' => true]);
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $product = $this->createProduct();
        $order = $this->createOrder($user, $product, 'Đã giao');
        $yeuCau = $this->createRequest($user, $order);

        $this->assertSame('0123456789', $yeuCau->so_tai_khoan);
        $this->assertSame('Vietcombank', $yeuCau->ngan_hang);

        $this->actingAs($admin)
            ->get(route('admin.doitra.chitiet', $yeuCau->id))
            ->assertOk()
            ->assertSee('0123456789')
            ->assertSee('TRAN VU DUY')
            ->assertSee('2–5 ngày làm việc');

        $this->actingAs($user)
            ->get(route('user.donhang'))
            ->assertOk()
            ->assertSee('Hoàn tiền về')
            ->assertSee('0123456789');
    }

    public function test_admin_pages_are_visible_to_admin_only(): void
    {
        $user = User::factory()->create(['is_active' => true]);
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $product = $this->createProduct();
        $order = $this->createOrder($user, $product, 'Đã giao');
        $yeuCau = $this->createRequest($user, $order);

        $this->actingAs($admin)
            ->get(route('admin.doitra.danhsach'))
            ->assertOk()
            ->assertSee('Yêu cầu đổi / trả hàng');

        $this->actingAs($admin)
            ->get(route('admin.doitra.chitiet', $yeuCau->id))
            ->assertOk()
            ->assertSee('Sản phẩm bị lỗi mặt kính');

        $this->actingAs($user)
            ->get(route('admin.doitra.danhsach'))
            ->assertRedirect();
    }
}
