<?php

namespace Tests\Feature;

use App\Models\HangSanXuat;
use App\Models\LoaiSanPham;
use App\Models\NhaCungCap;
use App\Models\SanPham;
use App\Models\TinhTrang;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx as XlsxWriter;
use Tests\TestCase;

/**
 * Phủ sóng Excel: mọi module quản trị đều xuất được file .xlsx, và các form
 * nhập Excel đều đi qua bước xem trước — sửa được — rồi mới lưu thật.
 */
class ExcelCoverageTest extends TestCase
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

    public function test_all_admin_export_endpoints_download_xlsx(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $routes = [
            'admin.nguoidung.xuat',
            'admin.voucher.xuat',
            'admin.danhgia.xuat',
            'admin.doitra.xuat',
            'admin.tuyendung.xuat',
            'admin.tinhtrang.xuat',
            'admin.lichsu.xuat',
            'admin.thongke.xuat',
            'admin.chatlieuday.xuat',
            'admin.phongcach.xuat',
            'admin.donhang.xuat',
        ];

        foreach ($routes as $routeName) {
            $response = $this->actingAs($admin)->get(route($routeName));

            $response->assertOk();
            $this->assertStringContainsString('.xlsx', (string) $response->headers->get('content-disposition'), "Route {$routeName} không trả file .xlsx");
        }
    }

    public function test_staff_cannot_use_admin_only_exports_but_can_use_shared_ones(): void
    {
        $staff = User::factory()->create(['role' => 'staff']);

        // Trang chỉ dành cho admin: nhân viên bị RoleMiddleware chuyển về trang chủ cửa hàng.
        $this->actingAs($staff)->get(route('admin.nguoidung.xuat'))->assertRedirect('/');
        $this->actingAs($staff)->get(route('admin.voucher.xuat'))->assertRedirect('/');
        $this->actingAs($staff)->get(route('admin.thongke.xuat'))->assertRedirect('/');
        $this->actingAs($staff)->get(route('admin.tuyendung.xuat'))->assertRedirect('/');
        $this->actingAs($staff)->get(route('admin.lichsu.xuat'))->assertRedirect('/');

        $this->actingAs($staff)->get(route('admin.danhgia.xuat'))->assertOk();
        $this->actingAs($staff)->get(route('admin.doitra.xuat'))->assertOk();
        $this->actingAs($staff)->get(route('admin.tinhtrang.xuat'))->assertOk();
        $this->actingAs($staff)->get(route('admin.chatlieuday.xuat'))->assertOk();
        $this->actingAs($staff)->get(route('admin.phongcach.xuat'))->assertOk();
    }

    public function test_chatlieuday_import_previews_then_saves_edited_rows(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $path = $this->taoFileXlsx([
            ['Tên chất liệu dây'],
            ['Dây da cá sấu'],
            ['Dây da cá sấu'],
            [''],
        ], 'chatlieu-');

        try {
            $this->actingAs($admin)->post('/admin/chatlieuday/nhap', [
                'file' => $this->uploadedFile($path, 'chat-lieu.xlsx'),
            ])->assertRedirect(route('admin.chatlieuday.nhap.xemtruoc'));

            // Chưa xác nhận thì chưa có gì trong CSDL.
            $this->assertDatabaseCount('chatlieuday', 0);

            $this->get(route('admin.chatlieuday.nhap.xemtruoc'))
                ->assertOk()
                ->assertSee('Dây da cá sấu');

            // Sửa dòng bị trùng thành một chất liệu khác, bỏ dòng trống, rồi xác nhận.
            $rows = session('nhap_excel_chatlieuday');
            $this->assertNotNull($rows[1]['_loi']);
            $rows[1]['tenchatlieu'] = 'Dây thép không gỉ';
            unset($rows[2]);

            $this->post(route('admin.chatlieuday.nhap.xacnhan'), ['rows' => $rows])
                ->assertRedirect(route('admin.chatlieuday.index'));
        } finally {
            @unlink($path);
        }

        $this->assertDatabaseHas('chatlieuday', ['tenchatlieu' => 'Dây da cá sấu']);
        $this->assertDatabaseHas('chatlieuday', ['tenchatlieu' => 'Dây thép không gỉ']);
        $this->assertDatabaseCount('chatlieuday', 2);
    }

    public function test_order_import_previews_then_creates_order_and_deducts_stock(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $loai = LoaiSanPham::create(['tenloai' => 'Đồng hồ nam', 'tenloai_slug' => 'dong-ho-nam']);
        $hang = HangSanXuat::create(['tenhang' => 'Rolex', 'tenhang_slug' => 'rolex']);
        $product = SanPham::create([
            'loaisanpham_id' => $loai->id,
            'hangsanxuat_id' => $hang->id,
            'tensanpham' => 'Rolex Import Test',
            'tensanpham_slug' => 'rolex-import-test',
            'soluong' => 10,
            'dongia' => 1000000,
            'giamgia' => 10,
        ]);
        TinhTrang::create(['tinhtrang' => 'Chờ xác nhận']);

        $path = $this->taoFileXlsx([
            ['Tên người nhận', 'SĐT giao hàng', 'Địa chỉ giao hàng', 'Tên sản phẩm', 'Số lượng', 'Đơn giá', 'Thanh toán', 'Tình trạng'],
            ['Nguyễn Văn A', '0901234567', '123 Lê Lợi, Quận 1', 'Rolex Import Test', 2, 0, 'cod', ''],
            ['Trần Thị B', '0907654321', '45 Hai Bà Trưng, Quận 3', 'Đồng hồ không tồn tại', 1, 0, 'cod', ''],
        ], 'donhang-');

        try {
            $this->actingAs($admin)->post('/admin/donhang/nhap', [
                'file' => $this->uploadedFile($path, 'don-hang.xlsx'),
            ])->assertRedirect(route('admin.donhang.nhap.xemtruoc'));

            $this->assertDatabaseCount('donhang', 0);

            $rows = session('nhap_excel_donhang');
            $this->assertNull($rows[0]['_loi']);
            $this->assertNotNull($rows[1]['_loi']);

            $this->post(route('admin.donhang.nhap.xacnhan'), ['rows' => $rows])
                ->assertRedirect(route('admin.donhang.danhsach'));
        } finally {
            @unlink($path);
        }

        // Đơn giá để trống -> tự lấy giá web đã giảm 10%: 1.000.000 x 90% = 900.000; tổng tiền 2 x 900.000.
        $this->assertDatabaseHas('donhang', [
            'tennguoinhan' => 'Nguyễn Văn A',
            'dienthoaigiaohang' => '0901234567',
            'tongtien' => 1800000,
            'phuongthucthanhtoan' => 'cod',
            'user_id' => null,
        ]);
        $this->assertDatabaseHas('donhang_chitiet', [
            'sanpham_id' => $product->id,
            'soluongban' => 2,
            'dongiaban' => 900000,
        ]);
        $this->assertDatabaseCount('donhang', 1);
        $this->assertDatabaseHas('sanpham', ['id' => $product->id, 'soluong' => 8]);
    }

    public function test_kho_excel_confirm_uses_edited_quantities_and_prices(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $loai = LoaiSanPham::create(['tenloai' => 'Đồng hồ nam', 'tenloai_slug' => 'dong-ho-nam']);
        $hang = HangSanXuat::create(['tenhang' => 'Rolex', 'tenhang_slug' => 'rolex']);
        $supplier = NhaCungCap::create(['tennhacungcap' => 'Nhà cung cấp A', 'trangthai' => true]);
        $product = SanPham::create([
            'loaisanpham_id' => $loai->id,
            'hangsanxuat_id' => $hang->id,
            'tensanpham' => 'Rolex Kho Test',
            'tensanpham_slug' => 'rolex-kho-test',
            'soluong' => 0,
            'dongia' => 1000000,
        ]);

        $path = $this->taoFileXlsx([
            ['Tên sản phẩm', 'Số lượng', 'Đơn giá'],
            ['Rolex Kho Test', 2, 1000000],
        ], 'kho-');

        try {
            $this->actingAs($admin)->post('/admin/kho/nhap-excel', [
                'nhacungcap_id' => $supplier->id,
                'ngaynhap' => now()->format('Y-m-d\TH:i'),
                'file' => $this->uploadedFile($path, 'nhap-kho.xlsx'),
            ])->assertRedirect(route('admin.kho.nhap-excel-preview'));

            $this->get(route('admin.kho.nhap-excel-preview'))
                ->assertOk()
                ->assertSee('Rolex Kho Test');

            // Ở màn hình xem trước, admin sửa số lượng 2 -> 9 và giá nhập 1.000.000 -> 2.000.000.
            $this->post(route('admin.kho.xac-nhan-nhap'), [
                'items' => [
                    ['sanpham_id' => $product->id, 'soluong' => 9, 'dongianhap' => 2000000],
                ],
            ])->assertRedirect(route('admin.kho.danhsach'));
        } finally {
            @unlink($path);
        }

        $this->assertDatabaseHas('sanpham', ['id' => $product->id, 'soluong' => 9]);
        $this->assertDatabaseHas('chitietphieunhap', [
            'sanpham_id' => $product->id,
            'soluong' => 9,
            'dongianhap' => 2000000,
        ]);
        // Giá bán tính lại theo giá nhập đã sửa: 2.000.000 x 1.15 = 2.300.000.
        $this->assertDatabaseHas('sanpham', ['id' => $product->id, 'dongia' => 2300000]);
    }
}
