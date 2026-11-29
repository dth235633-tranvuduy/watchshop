<?php

namespace Tests\Feature;

use App\Exports\SanPhamExport;
use App\Models\HangSanXuat;
use App\Models\LoaiSanPham;
use App\Models\NhaCungCap;
use App\Models\SanPham;
use App\Models\User;
use App\Services\StockReceiptService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Logic "mọi biến động tồn kho đều qua Kho hàng": trang Sản phẩm chỉ còn
 * xuất Excel (kèm nhà cung cấp của phiếu nhập gần nhất), không còn nhập
 * Excel; form thêm/sửa sản phẩm không còn ô số lượng — tồn kho chỉ thay
 * đổi qua phiếu nhập, đơn hàng và đổi/trả.
 */
class SanPhamKhoLogicTest extends TestCase
{
    use RefreshDatabase;

    private function taoDanhMuc(): array
    {
        $loai = LoaiSanPham::create(['tenloai' => 'Đồng hồ nam', 'tenloai_slug' => 'dong-ho-nam']);
        $hang = HangSanXuat::create(['tenhang' => 'Rolex', 'tenhang_slug' => 'rolex']);

        return [$loai, $hang];
    }

    public function test_product_import_routes_no_longer_exist_and_list_page_only_exports(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->post('/admin/sanpham/nhap', [])->assertNotFound();
        $this->actingAs($admin)->get('/admin/sanpham/nhap')->assertNotFound();

        $this->get('/admin/sanpham')
            ->assertOk()
            ->assertSee('Xuất Excel')
            ->assertDontSee('Nhập file Excel');
    }

    public function test_new_product_starts_with_zero_stock_even_if_stock_is_submitted(): void
    {
        Storage::fake('private');
        $admin = User::factory()->create(['role' => 'admin']);
        [$loai, $hang] = $this->taoDanhMuc();

        $this->actingAs($admin)->post('/admin/sanpham/them', [
            'loaisanpham_id' => $loai->id,
            'hangsanxuat_id' => $hang->id,
            'tensanpham' => 'Sản phẩm bắt đầu từ kho 0',
            'soluong' => 99,
            'dongia' => 5000000,
            'hinhanh' => UploadedFile::fake()->image('dong-ho.jpg'),
            'giamgia' => 0,
            'danhgia' => 5,
        ])->assertRedirect(route('admin.sanpham.danhsach'));

        $this->assertDatabaseHas('sanpham', [
            'tensanpham' => 'Sản phẩm bắt đầu từ kho 0',
            'soluong' => 0,
            'dongia' => 5000000,
        ]);
    }

    public function test_product_update_changes_price_but_never_stock(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        [$loai, $hang] = $this->taoDanhMuc();
        $product = SanPham::create([
            'loaisanpham_id' => $loai->id,
            'hangsanxuat_id' => $hang->id,
            'tensanpham' => 'Sản phẩm giữ tồn kho',
            'tensanpham_slug' => 'san-pham-giu-ton-kho',
            'soluong' => 7,
            'dongia' => 1000000,
        ]);

        $this->actingAs($admin)->post("/admin/sanpham/sua/{$product->id}", [
            'loaisanpham_id' => $loai->id,
            'hangsanxuat_id' => $hang->id,
            'tensanpham' => 'Sản phẩm giữ tồn kho',
            'soluong' => 1,
            'dongia' => 2000000,
            'giamgia' => 0,
            'danhgia' => 5,
        ])->assertRedirect(route('admin.sanpham.danhsach'));

        $product->refresh();
        $this->assertSame(7, (int) $product->soluong);
        $this->assertSame(2000000, (int) $product->dongia);
    }

    public function test_receipt_form_offers_low_stock_products_for_one_click_add(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        [$loai, $hang] = $this->taoDanhMuc();
        $low = SanPham::create([
            'loaisanpham_id' => $loai->id,
            'hangsanxuat_id' => $hang->id,
            'tensanpham' => 'Sắp hết hàng',
            'tensanpham_slug' => 'sap-het-hang',
            'soluong' => 2,
            'dongia' => 1000000,
        ]);
        $enough = SanPham::create([
            'loaisanpham_id' => $loai->id,
            'hangsanxuat_id' => $hang->id,
            'tensanpham' => 'Còn nhiều hàng',
            'tensanpham_slug' => 'con-nhieu-hang',
            'soluong' => 9,
            'dongia' => 1000000,
        ]);

        $response = $this->actingAs($admin)->get(route('admin.kho.them'));

        $response->assertOk()
            ->assertSee('Sản phẩm sắp hết hàng (tồn dưới 3)')
            ->assertSee('data-product-id="'.$low->id.'"', false)
            ->assertDontSee('data-product-id="'.$enough->id.'"', false);
    }

    public function test_product_export_includes_supplier_of_latest_receipt(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        [$loai, $hang] = $this->taoDanhMuc();
        $supplierA = NhaCungCap::create(['tennhacungcap' => 'Nhà cung cấp A', 'trangthai' => true]);
        $supplierB = NhaCungCap::create(['tennhacungcap' => 'Nhà cung cấp B', 'trangthai' => true]);
        $product = SanPham::create([
            'loaisanpham_id' => $loai->id,
            'hangsanxuat_id' => $hang->id,
            'tensanpham' => 'Sản phẩm có hai phiếu nhập',
            'tensanpham_slug' => 'san-pham-co-hai-phieu-nhap',
            'soluong' => 0,
            'dongia' => 0,
        ]);
        $noReceipt = SanPham::create([
            'loaisanpham_id' => $loai->id,
            'hangsanxuat_id' => $hang->id,
            'tensanpham' => 'Sản phẩm chưa nhập lần nào',
            'tensanpham_slug' => 'san-pham-chua-nhap-lan-nao',
            'soluong' => 0,
            'dongia' => 0,
        ]);

        $service = app(StockReceiptService::class);
        $this->actingAs($admin);
        $service->receive($supplierA->id, [['sanpham_id' => $product->id, 'soluong' => 2, 'dongianhap' => 1000000]]);
        $service->receive($supplierB->id, [['sanpham_id' => $product->id, 'soluong' => 3, 'dongianhap' => 1200000]]);

        $export = new SanPhamExport;

        // Cột thứ 5 (index 4) là Nhà cung cấp: lấy phiếu nhập gần nhất (B).
        $this->assertSame('Nhà cung cấp B', $export->map($product->fresh())[4]);
        $this->assertSame('-', $export->map($noReceipt)[4]);
        $this->assertContains('Nhà cung cấp', $export->headings());
    }
}
