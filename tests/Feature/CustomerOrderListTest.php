<?php

namespace Tests\Feature;

use App\Models\HangSanXuat;
use App\Models\LoaiSanPham;
use App\Models\SanPham;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerOrderListTest extends TestCase
{
    use RefreshDatabase;

    public function test_member_sees_placed_bank_order_in_order_list(): void
    {
        config([
            'payment.bank.bank_id' => 'MB',
            'payment.bank.account_no' => '0867797713',
            'payment.bank.account_name' => 'TRAN VU DUY',
            'payment.bank.template' => 'compact2',
        ]);

        $user = User::factory()->create(['is_active' => true]);
        $category = LoaiSanPham::create(['tenloai' => 'Đồng hồ nam', 'tenloai_slug' => 'dong-ho-nam']);
        $brand = HangSanXuat::create(['tenhang' => 'Watch Brand', 'tenhang_slug' => 'watch-brand']);
        $product = SanPham::create([
            'loaisanpham_id' => $category->id,
            'hangsanxuat_id' => $brand->id,
            'tensanpham' => 'Repro Watch',
            'tensanpham_slug' => 'repro-watch',
            'dongia' => 1700000,
            'soluong' => 5,
        ]);

        $this->actingAs($user)
            ->withSession(['cart' => [
                $product->id => [
                    'product_id' => $product->id,
                    'name' => $product->tensanpham,
                    'price' => 1700000,
                    'qty' => 1,
                ],
            ]])
            ->post('/user/dat-hang', [
                'tennguoinhan' => 'Repro Customer',
                'dienthoaigiaohang' => '0909123456',
                'diachigiaohang' => 'Repro address',
                'phuongthucthanhtoan' => 'bank',
            ])
            ->assertRedirect(route('user.dathangthanhcong'));

        $this->actingAs($user)
            ->get(route('user.donhang'))
            ->assertOk()
            ->assertSee('Repro Watch')
            ->assertDontSee('Bạn chưa có đơn hàng nào');
    }
}
