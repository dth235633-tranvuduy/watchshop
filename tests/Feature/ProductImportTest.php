<?php

namespace Tests\Feature;

use App\Models\HangSanXuat;
use App\Models\LoaiSanPham;
use App\Models\NhaCungCap;
use App\Models\SanPham;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx as XlsxWriter;
use Tests\TestCase;

class ProductImportTest extends TestCase
{
    use RefreshDatabase;

    private function taoFileXlsx(array $rows, string $prefix): string
    {
        $spreadsheet = new Spreadsheet;
        $spreadsheet->getActiveSheet()->fromArray($rows);
        $path = tempnam(sys_get_temp_dir(), $prefix);
        (new XlsxWriter($spreadsheet))->save($path);
        $spreadsheet->disconnectWorksheets();

        return $path;
    }

    private function uploadedFile(string $path, string $name): UploadedFile
    {
        return new UploadedFile($path, $name, 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);
    }

    public function test_admin_can_import_products_from_xlsx_and_create_stock_receipt(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $loai = LoaiSanPham::create(['tenloai' => 'Đồng hồ nam', 'tenloai_slug' => 'dong-ho-nam']);
        $hang = HangSanXuat::create(['tenhang' => 'Rolex', 'tenhang_slug' => 'rolex']);

        $path = $this->taoFileXlsx([
            ['Tên sản phẩm', 'Loại sản phẩm', 'Hãng sản xuất', 'Số lượng', 'Đơn giá', 'Giảm giá (%)', 'Đánh giá'],
            ['Rolex Submariner', 'Đồng hồ nam', 'Rolex', 5, 25000000, 10, 4.5],
        ], 'san-pham-');

        try {
            // Bước 1: tải file lên — chỉ chuyển sang màn hình xem trước, CHƯA lưu gì.
            $response = $this->actingAs($admin)->post('/admin/sanpham/nhap', [
                'file' => $this->uploadedFile($path, 'san-pham.xlsx'),
            ]);

            $response->assertRedirect(route('admin.sanpham.nhap.xemtruoc'));
            $this->assertDatabaseCount('sanpham', 0);

            $this->get(route('admin.sanpham.nhap.xemtruoc'))
                ->assertOk()
                ->assertSee('Rolex Submariner');

            // Bước 2: sửa số lượng ngay trên màn hình xem trước (5 -> 7) rồi mới xác nhận nhập.
            $rows = session('nhap_excel_sanpham');
            $rows[0]['soluong'] = 7;

            $this->post(route('admin.sanpham.nhap.xacnhan'), ['rows' => $rows])
                ->assertRedirect(route('admin.sanpham.danhsach'));
        } finally {
            @unlink($path);
        }

        $this->assertDatabaseHas('sanpham', [
            'tensanpham' => 'Rolex Submariner',
            'loaisanpham_id' => $loai->id,
            'hangsanxuat_id' => $hang->id,
            'soluong' => 7,
            'giamgia' => 10,
            'hinhanh' => null,
        ]);
        $this->assertDatabaseHas('nhacungcap', ['tennhacungcap' => 'Nhà cung cấp nhập Excel']);
        $this->assertDatabaseCount('phieunhap', 1);
        $this->assertDatabaseCount('chitietphieunhap', 1);
    }

    public function test_admin_can_import_products_from_xlsx(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        LoaiSanPham::create(['tenloai' => 'Đồng hồ nữ', 'tenloai_slug' => 'dong-ho-nu']);
        HangSanXuat::create(['tenhang' => 'Casio', 'tenhang_slug' => 'casio']);

        $path = $this->taoFileXlsx([
            ['Tên sản phẩm', 'Loại sản phẩm', 'Hãng sản xuất', 'Số lượng', 'Đơn giá'],
            ['Casio Sheen', 'Đồng hồ nữ', 'Casio', 3, 4500000],
        ], 'san-pham-');

        try {
            $this->actingAs($admin)->post('/admin/sanpham/nhap', [
                'file' => $this->uploadedFile($path, 'san-pham.xlsx'),
            ])->assertRedirect(route('admin.sanpham.nhap.xemtruoc'));

            $this->post(route('admin.sanpham.nhap.xacnhan'), ['rows' => session('nhap_excel_sanpham')])
                ->assertRedirect(route('admin.sanpham.danhsach'));

            $this->assertDatabaseHas('sanpham', [
                'tensanpham' => 'Casio Sheen',
                'soluong' => 3,
            ]);
        } finally {
            @unlink($path);
        }
    }

    public function test_import_skips_duplicate_product_names(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        LoaiSanPham::create(['tenloai' => 'Đồng hồ nam', 'tenloai_slug' => 'dong-ho-nam']);
        HangSanXuat::create(['tenhang' => 'Rolex', 'tenhang_slug' => 'rolex']);

        $path = $this->taoFileXlsx([
            ['Tên sản phẩm', 'Loại sản phẩm', 'Hãng sản xuất', 'Số lượng', 'Đơn giá'],
            ['Rolex Submariner', 'Đồng hồ nam', 'Rolex', 5, 25000000],
            ['Rolex Submariner', 'Đồng hồ nam', 'Rolex', 8, 26000000],
        ], 'san-pham-');

        try {
            $this->actingAs($admin)->post('/admin/sanpham/nhap', [
                'file' => $this->uploadedFile($path, 'san-pham.xlsx'),
            ])->assertRedirect(route('admin.sanpham.nhap.xemtruoc'));

            // Dòng thứ hai trong file bị đánh dấu trùng ngay từ bước xem trước.
            $rows = session('nhap_excel_sanpham');
            $this->assertNotNull($rows[1]['_loi']);

            $this->post(route('admin.sanpham.nhap.xacnhan'), ['rows' => $rows])
                ->assertSessionHas('success');
        } finally {
            @unlink($path);
        }

        $this->assertDatabaseCount('sanpham', 1);
    }

    public function test_admin_can_import_categories_and_brands(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $loaiFile = $this->taoFileXlsx([
            ['Tên loại'],
            ['Đồng hồ thể thao'],
        ], 'loai-');

        $hangFile = $this->taoFileXlsx([
            ['Tên hãng'],
            ['Seiko'],
        ], 'hang-');

        try {
            $this->actingAs($admin)->post('/admin/loaisanpham/nhap', [
                'file' => $this->uploadedFile($loaiFile, 'loai.xlsx'),
            ])->assertRedirect(route('admin.loaisanpham.nhap.xemtruoc'));

            $this->assertDatabaseCount('loaisanpham', 0);

            $this->post(route('admin.loaisanpham.nhap.xacnhan'), ['rows' => session('nhap_excel_loaisanpham')])
                ->assertRedirect(route('admin.loaisanpham.danhsach'));

            $this->actingAs($admin)->post('/admin/hangsanxuat/nhap', [
                'file' => $this->uploadedFile($hangFile, 'hang.xlsx'),
            ])->assertRedirect(route('admin.hangsanxuat.nhap.xemtruoc'));

            $this->post(route('admin.hangsanxuat.nhap.xacnhan'), ['rows' => session('nhap_excel_hangsanxuat')])
                ->assertRedirect(route('admin.hangsanxuat.danhsach'));
        } finally {
            @unlink($loaiFile);
            @unlink($hangFile);
        }

        $this->assertDatabaseHas('loaisanpham', ['tenloai' => 'Đồng hồ thể thao', 'tenloai_slug' => 'dong-ho-the-thao']);
        $this->assertDatabaseHas('hangsanxuat', ['tenhang' => 'Seiko', 'tenhang_slug' => 'seiko']);
    }

    public function test_inventory_receipt_uses_shared_stock_logic(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $loai = LoaiSanPham::create(['tenloai' => 'Đồng hồ nam', 'tenloai_slug' => 'dong-ho-nam']);
        $hang = HangSanXuat::create(['tenhang' => 'Rolex', 'tenhang_slug' => 'rolex']);
        $supplier = NhaCungCap::create(['tennhacungcap' => 'Nhà cung cấp A', 'trangthai' => true]);
        $product = SanPham::create([
            'loaisanpham_id' => $loai->id,
            'hangsanxuat_id' => $hang->id,
            'tensanpham' => 'Rolex Test',
            'tensanpham_slug' => 'rolex-test',
            'soluong' => 2,
            'dongia' => 1000000,
        ]);

        $response = $this->actingAs($admin)->post('/admin/kho/nhap', [
            'nhacungcap_id' => $supplier->id,
            'ngaynhap' => now()->format('Y-m-d\TH:i'),
            'ghichu' => 'Test nhập kho',
            'sanpham_id' => [$product->id],
            'soluong' => [3],
            'dongianhap' => [900000],
        ]);

        $response->assertRedirect(route('admin.kho.danhsach'));
        $this->assertDatabaseHas('sanpham', ['id' => $product->id, 'soluong' => 5]);
        $this->assertDatabaseCount('phieunhap', 1);
        $this->assertDatabaseHas('chitietphieunhap', [
            'sanpham_id' => $product->id,
            'soluong' => 3,
            'dongianhap' => 900000,
        ]);
    }
}
