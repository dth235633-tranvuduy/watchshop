<?php

namespace Tests\Feature;

use App\Mail\HangVeEmail;
use App\Models\HangSanXuat;
use App\Models\LoaiSanPham;
use App\Models\NhaCungCap;
use App\Models\SanPham;
use App\Models\User;
use App\Services\StockReceiptService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class BackInStockTest extends TestCase
{
    use RefreshDatabase;

    private function taoSanPham(int $soluong): SanPham
    {
        $category = LoaiSanPham::create(['tenloai' => 'Đồng hồ nam', 'tenloai_slug' => 'dong-ho-nam']);
        $brand = HangSanXuat::create(['tenhang' => 'Watch Brand', 'tenhang_slug' => 'watch-brand']);

        return SanPham::create([
            'loaisanpham_id' => $category->id,
            'hangsanxuat_id' => $brand->id,
            'tensanpham' => 'Rare Watch',
            'tensanpham_slug' => 'rare-watch',
            'soluong' => $soluong,
            'dongia' => 5000000,
        ]);
    }

    public function test_guest_can_subscribe_for_out_of_stock_product(): void
    {
        $product = $this->taoSanPham(0);

        $this->post(route('frontend.hangve.dangky', $product->id), [
            'lien_he' => 'khach@example.com',
        ])->assertSessionHas('success');

        $this->assertDatabaseHas('dangky_hangve', [
            'sanpham_id' => $product->id,
            'lien_he' => 'khach@example.com',
            'da_co_hang' => false,
        ]);
    }

    public function test_cannot_subscribe_when_product_is_in_stock(): void
    {
        $product = $this->taoSanPham(3);

        $this->post(route('frontend.hangve.dangky', $product->id), [
            'lien_he' => 'khach@example.com',
        ])->assertSessionHas('error');

        $this->assertDatabaseMissing('dangky_hangve', ['sanpham_id' => $product->id]);
    }

    public function test_restock_marks_waiting_subscriptions_as_available(): void
    {
        $product = $this->taoSanPham(0);

        $this->post(route('frontend.hangve.dangky', $product->id), [
            'lien_he' => '0909123456',
        ]);

        $supplier = NhaCungCap::create(['tennhacungcap' => 'NCC Test', 'trangthai' => true]);

        $this->actingAs(User::factory()->create(['role' => 'staff', 'is_active' => true]));

        app(StockReceiptService::class)->receive($supplier->id, [
            ['sanpham_id' => $product->id, 'soluong' => 2, 'dongianhap' => 4000000],
        ]);

        $this->assertDatabaseHas('dangky_hangve', [
            'sanpham_id' => $product->id,
            'lien_he' => '0909123456',
            'da_co_hang' => true,
        ]);
        $this->assertSame(2, $product->fresh()->soluong);
    }

    public function test_restock_sends_email_only_to_email_subscribers(): void
    {
        Mail::fake();

        $product = $this->taoSanPham(0);

        $this->post(route('frontend.hangve.dangky', $product->id), [
            'lien_he' => 'khach@example.com',
        ]);
        $this->post(route('frontend.hangve.dangky', $product->id), [
            'lien_he' => '0909123456',
        ]);

        $supplier = NhaCungCap::create(['tennhacungcap' => 'NCC Test', 'trangthai' => true]);

        $this->actingAs(User::factory()->create(['role' => 'staff', 'is_active' => true]));

        app(StockReceiptService::class)->receive($supplier->id, [
            ['sanpham_id' => $product->id, 'soluong' => 2, 'dongianhap' => 4000000],
        ]);

        Mail::assertSent(HangVeEmail::class, fn ($mail) => $mail->hasTo('khach@example.com'));
        Mail::assertSentCount(1);
    }
}
