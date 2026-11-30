<?php

use App\Http\Controllers\AdminActivityLogController;
use App\Http\Controllers\AdminBannerController;
use App\Http\Controllers\AdminDoiTraController;
use App\Http\Controllers\AdminInventoryController;
use App\Http\Controllers\AdminReviewController;
use App\Http\Controllers\AdminThongKeController;
use App\Http\Controllers\AdminVoucherController;
use App\Http\Controllers\AdminXacNhanXoaController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ChatLieuDayController;
use App\Http\Controllers\DonHangController;
use App\Http\Controllers\HangSanXuatController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\KhachHangController;
use App\Http\Controllers\LoaiSanPhamController;
use App\Http\Controllers\NhaCungCapController;
use App\Http\Controllers\PhongCachController;
use App\Http\Controllers\QuanTriVienController;
use App\Http\Controllers\SanPhamController;
use App\Http\Controllers\TinhTrangController;
use App\Http\Controllers\TraCuuController;
use App\Http\Controllers\TuyenDungController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
*/

// Đăng ký các route xác thực mặc định (Login, Register, Password...)
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.submit');
Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
Route::post('/register', [AuthController::class, 'register'])->name('register.submit');
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

// Google OAuth
Route::get('/login/google', [AuthController::class, 'getGoogleLogin'])->name('google.login');
Route::get('/login/google/callback', [AuthController::class, 'getGoogleCallback'])->name('google.callback');

// Quên mật khẩu qua email
Route::get('/forgot-password', [AuthController::class, 'showForgotPassword'])->name('password.request');
Route::post('/forgot-password', [AuthController::class, 'postForgotPassword'])->name('password.email');
Route::get('/reset-password/{token}', [AuthController::class, 'showResetPassword'])->name('password.reset');
Route::post('/reset-password', [AuthController::class, 'postResetPassword'])->name('password.update');

// ============================================================================
// NHÓM 1: ROUTES KHÁCH HÀNG (Frontend) - Không cần đăng nhập
// ============================================================================
Route::name('frontend.')->group(function () {
    Route::get('/', [HomeController::class, 'getHome'])->name('home');
    Route::get('/home', [HomeController::class, 'getHome'])->name('home');

    Route::get('/san-pham', [HomeController::class, 'getSanPham'])->name('sanpham');
    Route::get('/san-pham/{tenloai_slug}', [HomeController::class, 'getSanPham'])->name('sanpham.phanloai');
    Route::get('/san-pham/{tenloai_slug}/{tensanpham_slug}', [HomeController::class, 'getSanPham_ChiTiet'])->name('sanpham.chitiet');
    Route::get('/hinh-anh/{path}', [HomeController::class, 'getHinhAnh'])->where('path', '.*')->name('hinhanh');

    Route::get('/gio-hang', [HomeController::class, 'getGioHang'])->name('giohang');
    Route::get('/gio-hang/them/{tensanpham_slug}', [HomeController::class, 'getGioHang_Them'])->name('giohang.them');
    Route::get('/gio-hang/xoa/{row_id}', [HomeController::class, 'getGioHang_Xoa'])->name('giohang.xoa');
    Route::get('/gio-hang/giam/{row_id}', [HomeController::class, 'getGioHang_Giam'])->name('giohang.giam');
    Route::get('/gio-hang/tang/{row_id}', [HomeController::class, 'getGioHang_Tang'])->name('giohang.tang');

    Route::get('/tuyen-dung', [HomeController::class, 'getTuyenDung'])->name('tuyendung');
    Route::post('/tuyen-dung', [TuyenDungController::class, 'postNopDon'])->name('tuyendung.nopdon');
    Route::get('/lien-he', [HomeController::class, 'getLienHe'])->name('lienhe');

    Route::get('/chinh-sach', [HomeController::class, 'getChinhSach'])->name('chinhsach');
    Route::get('/tra-cuu-don-hang', [TraCuuController::class, 'getDonHang'])->name('tracuu.donhang');
    Route::post('/tra-cuu-don-hang', [TraCuuController::class, 'postDonHang'])->name('tracuu.donhang');
    Route::get('/tra-cuu-bao-hanh', [TraCuuController::class, 'getBaoHanh'])->name('tracuu.baohanh');
    Route::post('/tra-cuu-bao-hanh', [TraCuuController::class, 'postBaoHanh'])->name('tracuu.baohanh');
    Route::post('/dang-ky-hang-ve/{sanpham}', [HomeController::class, 'postDangKyHangVe'])->name('hangve.dangky');
});

// ============================================================================
// NHÓM 2: ROUTES NGƯỜI DÙNG (User) - Cần đăng nhập
// ============================================================================
Route::prefix('user')->name('user.')->middleware(['auth', 'active', 'activity'])->group(function () {
    Route::get('/', [KhachHangController::class, 'getHome'])->name('home');
    Route::get('/home', [KhachHangController::class, 'getHome'])->name('home');

    Route::get('/ho-so', [KhachHangController::class, 'getHoSo'])->name('hoso');
    Route::post('/ho-so', [KhachHangController::class, 'postHoSo'])->name('hoso');

    Route::get('/doi-mat-khau', [KhachHangController::class, 'getDoiMatKhau'])->name('doimatkhau');
    Route::post('/doi-mat-khau', [KhachHangController::class, 'postDoiMatKhau'])->name('doimatkhau');

    Route::get('/don-hang', [KhachHangController::class, 'getDonHang'])->name('donhang');
    Route::post('/don-hang/{id}/thanh-toan', [KhachHangController::class, 'postThanhToan'])->name('donhang.thanhtoan');
    Route::patch('/don-hang/{id}/huy', [KhachHangController::class, 'postHuyDon'])->name('donhang.huy');
    Route::post('/don-hang/{id}/doi-tra', [KhachHangController::class, 'postDoiTra'])->name('donhang.doitra');
    Route::patch('/don-hang/{id}/doi-tra/{yeuCauId}/huy', [KhachHangController::class, 'patchHuyYeuCauDoiTra'])->name('donhang.doitra.huy');
    Route::post('/danh-gia/{sanphamId}', [KhachHangController::class, 'postDanhGia'])->name('danhgia.luu');

    Route::post('/dang-xuat', [KhachHangController::class, 'postDangXuat'])->name('dangxuat');
});

// Đặt hàng: mở cho cả khách vãng lai (không bắt đăng nhập), giữ nguyên tiền tố + tên route user.*
Route::prefix('user')->name('user.')->middleware(['active'])->group(function () {
    Route::get('/dat-hang', [KhachHangController::class, 'getDatHang'])->name('dathang');
    Route::post('/dat-hang', [KhachHangController::class, 'postDatHang'])->name('dathang');
    Route::get('/dat-hang-thanh-cong', [KhachHangController::class, 'getDatHangThanhCong'])->name('dathangthanhcong');
    Route::post('/ap-dung-voucher', [KhachHangController::class, 'postApDungVoucher'])->name('voucher.apdung');
});

// Route alias hỗ trợ trang đăng nhập user
Route::get('/user/dang-nhap', [AuthController::class, 'showLogin'])->name('user.dangnhap');

// ============================================================================
// NHÓM 3: ROUTES QUẢN TRỊ (Admin) - Cần đăng nhập
// ============================================================================
Route::prefix('admin')->name('admin.')->middleware(['auth', 'active', 'role:admin,staff', 'activity'])->group(function () {

    Route::get('/', [QuanTriVienController::class, 'getHome'])->name('home');
    Route::get('/home', [QuanTriVienController::class, 'getHome'])->name('home');
    Route::get('/dashboard/cap-nhat', [QuanTriVienController::class, 'getDuLieuCapNhat'])->name('dashboard.capnhat');

    // --- Kho hàng & nhập hàng ---
    Route::get('/kho', [AdminInventoryController::class, 'index'])->name('kho.danhsach');
    Route::get('/kho/nhap', [AdminInventoryController::class, 'create'])->name('kho.them')->middleware('role:admin');
    Route::post('/kho/nhap', [AdminInventoryController::class, 'store'])->name('kho.luu')->middleware('role:admin');
    Route::post('/kho/nha-cung-cap', [AdminInventoryController::class, 'storeSupplier'])->name('kho.nhacungcap.luu')->middleware('role:admin');
    Route::post('/kho/nhap-excel', [AdminInventoryController::class, 'postNhapExcel'])->name('kho.nhap-excel')->middleware('role:admin');
    Route::get('/kho/nhap-excel/xem-truoc', [AdminInventoryController::class, 'getNhapExcelPreview'])->name('kho.nhap-excel-preview')->middleware('role:admin');
    Route::post('/kho/xac-nhan-nhap', [AdminInventoryController::class, 'postXacNhanNhap'])->name('kho.xac-nhan-nhap')->middleware('role:admin');
    Route::get('/kho/huy-nhap-excel', [AdminInventoryController::class, 'huyNhapExcel'])->name('kho.huy-nhap-excel')->middleware('role:admin');
    Route::get('/kho/xuat', [AdminInventoryController::class, 'getXuat'])->name('kho.xuat');

    // --- Nhà cung cấp ---
    Route::get('/nhacungcap', [NhaCungCapController::class, 'getDanhSach'])->name('nhacungcap.danhsach');
    Route::get('/nhacungcap/them', [NhaCungCapController::class, 'getThem'])->name('nhacungcap.them')->middleware('role:admin');
    Route::post('/nhacungcap/them', [NhaCungCapController::class, 'postThem'])->name('nhacungcap.postthem')->middleware('role:admin');
    Route::get('/nhacungcap/sua/{id}', [NhaCungCapController::class, 'getSua'])->name('nhacungcap.sua')->middleware('role:admin');
    Route::post('/nhacungcap/sua/{id}', [NhaCungCapController::class, 'postSua'])->name('nhacungcap.postsua')->middleware('role:admin');
    Route::post('/nhacungcap/nhap', [NhaCungCapController::class, 'postNhap'])->name('nhacungcap.nhap')->middleware('role:admin');
    Route::get('/nhacungcap/nhap/xem-truoc', [NhaCungCapController::class, 'getNhapXemTruoc'])->name('nhacungcap.nhap.xemtruoc')->middleware('role:admin');
    Route::post('/nhacungcap/nhap/xac-nhan', [NhaCungCapController::class, 'postNhapXacNhan'])->name('nhacungcap.nhap.xacnhan')->middleware('role:admin');
    Route::get('/nhacungcap/nhap/huy', [NhaCungCapController::class, 'getNhapHuy'])->name('nhacungcap.nhap.huy');
    Route::get('/nhacungcap/xuat', [NhaCungCapController::class, 'getXuat'])->name('nhacungcap.xuat');

    // --- Đánh giá sản phẩm ---
    Route::get('/danh-gia', [AdminReviewController::class, 'index'])->name('danhgia.danhsach');
    Route::get('/danh-gia/xuat', [AdminReviewController::class, 'getXuat'])->name('danhgia.xuat');
    Route::patch('/danh-gia/{danhGia}', [AdminReviewController::class, 'update'])->name('danhgia.capnhat');

    // --- Yêu cầu đổi/trả ---
    Route::get('/doi-tra', [AdminDoiTraController::class, 'getDanhSach'])->name('doitra.danhsach');
    Route::get('/doi-tra/xuat', [AdminDoiTraController::class, 'getXuat'])->name('doitra.xuat');
    Route::get('/doi-tra/{id}', [AdminDoiTraController::class, 'getChiTiet'])->name('doitra.chitiet');
    Route::patch('/doi-tra/{id}/trang-thai', [AdminDoiTraController::class, 'updateTrangThai'])->name('doitra.trangthai');

    // --- LoaiSanPham ---
    Route::get('/loaisanpham', [LoaiSanPhamController::class, 'getDanhSach'])->name('loaisanpham.danhsach');
    Route::get('/loaisanpham/them', [LoaiSanPhamController::class, 'getThem'])->name('loaisanpham.them')->middleware('role:admin');
    Route::post('/loaisanpham/them', [LoaiSanPhamController::class, 'postThem'])->name('loaisanpham.postthem')->middleware('role:admin');
    Route::get('/loaisanpham/sua/{id}', [LoaiSanPhamController::class, 'getSua'])->name('loaisanpham.sua')->middleware('role:admin');
    Route::post('/loaisanpham/sua/{id}', [LoaiSanPhamController::class, 'postSua'])->name('loaisanpham.postsua')->middleware('role:admin');
    Route::post('/loaisanpham/nhap', [LoaiSanPhamController::class, 'postNhap'])->name('loaisanpham.nhap')->middleware('role:admin');
    Route::get('/loaisanpham/nhap/xem-truoc', [LoaiSanPhamController::class, 'getNhapXemTruoc'])->name('loaisanpham.nhap.xemtruoc')->middleware('role:admin');
    Route::post('/loaisanpham/nhap/xac-nhan', [LoaiSanPhamController::class, 'postNhapXacNhan'])->name('loaisanpham.nhap.xacnhan')->middleware('role:admin');
    Route::get('/loaisanpham/nhap/huy', [LoaiSanPhamController::class, 'getNhapHuy'])->name('loaisanpham.nhap.huy');
    Route::get('/loaisanpham/xuat', [LoaiSanPhamController::class, 'getXuat'])->name('loaisanpham.xuat');

    Route::get('/chatlieuday', [ChatLieuDayController::class, 'index'])->name('chatlieuday.index');
    Route::post('/chatlieuday', [ChatLieuDayController::class, 'store'])->name('chatlieuday.store')->middleware('role:admin');
    Route::get('/chatlieuday/{chatlieuday}/sua', [ChatLieuDayController::class, 'edit'])->name('chatlieuday.sua')->middleware('role:admin');
    Route::put('/chatlieuday/{chatlieuday}', [ChatLieuDayController::class, 'update'])->name('chatlieuday.update')->middleware('role:admin');
    Route::post('/chatlieuday/nhap', [ChatLieuDayController::class, 'postNhap'])->name('chatlieuday.nhap')->middleware('role:admin');
    Route::get('/chatlieuday/nhap/xem-truoc', [ChatLieuDayController::class, 'getNhapXemTruoc'])->name('chatlieuday.nhap.xemtruoc')->middleware('role:admin');
    Route::post('/chatlieuday/nhap/xac-nhan', [ChatLieuDayController::class, 'postNhapXacNhan'])->name('chatlieuday.nhap.xacnhan')->middleware('role:admin');
    Route::get('/chatlieuday/nhap/huy', [ChatLieuDayController::class, 'getNhapHuy'])->name('chatlieuday.nhap.huy');
    Route::get('/chatlieuday/xuat', [ChatLieuDayController::class, 'getXuat'])->name('chatlieuday.xuat');

    Route::get('/phongcach', [PhongCachController::class, 'index'])->name('phongcach.index');
    Route::post('/phongcach', [PhongCachController::class, 'store'])->name('phongcach.store')->middleware('role:admin');
    Route::get('/phongcach/{phongcach}/sua', [PhongCachController::class, 'edit'])->name('phongcach.sua')->middleware('role:admin');
    Route::put('/phongcach/{phongcach}', [PhongCachController::class, 'update'])->name('phongcach.update')->middleware('role:admin');
    Route::post('/phongcach/nhap', [PhongCachController::class, 'postNhap'])->name('phongcach.nhap')->middleware('role:admin');
    Route::get('/phongcach/nhap/xem-truoc', [PhongCachController::class, 'getNhapXemTruoc'])->name('phongcach.nhap.xemtruoc')->middleware('role:admin');
    Route::post('/phongcach/nhap/xac-nhan', [PhongCachController::class, 'postNhapXacNhan'])->name('phongcach.nhap.xacnhan')->middleware('role:admin');
    Route::get('/phongcach/nhap/huy', [PhongCachController::class, 'getNhapHuy'])->name('phongcach.nhap.huy');
    Route::get('/phongcach/xuat', [PhongCachController::class, 'getXuat'])->name('phongcach.xuat');

    // --- HangSanXuat ---
    Route::get('/hangsanxuat', [HangSanXuatController::class, 'getDanhSach'])->name('hangsanxuat.danhsach');
    Route::get('/hangsanxuat/them', [HangSanXuatController::class, 'getThem'])->name('hangsanxuat.them')->middleware('role:admin');
    Route::post('/hangsanxuat/them', [HangSanXuatController::class, 'postThem'])->name('hangsanxuat.postthem')->middleware('role:admin');
    Route::get('/hangsanxuat/sua/{id}', [HangSanXuatController::class, 'getSua'])->name('hangsanxuat.sua')->middleware('role:admin');
    Route::post('/hangsanxuat/sua/{id}', [HangSanXuatController::class, 'postSua'])->name('hangsanxuat.postsua')->middleware('role:admin');
    Route::post('/hangsanxuat/nhap', [HangSanXuatController::class, 'postNhap'])->name('hangsanxuat.nhap')->middleware('role:admin');
    Route::get('/hangsanxuat/nhap/xem-truoc', [HangSanXuatController::class, 'getNhapXemTruoc'])->name('hangsanxuat.nhap.xemtruoc')->middleware('role:admin');
    Route::post('/hangsanxuat/nhap/xac-nhan', [HangSanXuatController::class, 'postNhapXacNhan'])->name('hangsanxuat.nhap.xacnhan')->middleware('role:admin');
    Route::get('/hangsanxuat/nhap/huy', [HangSanXuatController::class, 'getNhapHuy'])->name('hangsanxuat.nhap.huy');
    Route::get('/hangsanxuat/xuat', [HangSanXuatController::class, 'getXuat'])->name('hangsanxuat.xuat');

    // --- SanPham ---
    Route::get('/sanpham', [SanPhamController::class, 'getDanhSach'])->name('sanpham.danhsach');
    Route::get('/sanpham/xuat', [SanPhamController::class, 'getXuat'])->name('sanpham.xuat');
    Route::get('/sanpham/them', [SanPhamController::class, 'getThem'])->name('sanpham.them')->middleware('role:admin');
    Route::post('/sanpham/them', [SanPhamController::class, 'postThem'])->name('sanpham.postthem')->middleware('role:admin');
    Route::get('/sanpham/sua/{id}', [SanPhamController::class, 'getSua'])->name('sanpham.sua')->middleware('role:admin');
    Route::post('/sanpham/sua/{id}', [SanPhamController::class, 'postSua'])->name('sanpham.postsua')->middleware('role:admin');

    // --- TinhTrang ---
    Route::get('/tinhtrang', [TinhTrangController::class, 'getDanhSach'])->name('tinhtrang.danhsach');
    Route::get('/tinhtrang/xuat', [TinhTrangController::class, 'getXuat'])->name('tinhtrang.xuat');
    Route::get('/tinhtrang/them', [TinhTrangController::class, 'getThem'])->name('tinhtrang.them')->middleware('role:admin');
    Route::post('/tinhtrang/them', [TinhTrangController::class, 'postThem'])->name('tinhtrang.postthem')->middleware('role:admin');
    Route::get('/tinhtrang/sua/{id}', [TinhTrangController::class, 'getSua'])->name('tinhtrang.sua')->middleware('role:admin');
    Route::post('/tinhtrang/sua/{id}', [TinhTrangController::class, 'postSua'])->name('tinhtrang.postsua')->middleware('role:admin');

    // --- DonHang ---
    Route::get('/donhang', [DonHangController::class, 'getDanhSach'])->name('donhang.danhsach');
    Route::get('/donhang/xuat-excel', [DonHangController::class, 'exportExcel'])->name('donhang.xuat');
    Route::post('/donhang/nhap', [DonHangController::class, 'postNhap'])->name('donhang.nhap');
    Route::get('/donhang/nhap/xem-truoc', [DonHangController::class, 'getNhapXemTruoc'])->name('donhang.nhap.xemtruoc');
    Route::post('/donhang/nhap/xac-nhan', [DonHangController::class, 'postNhapXacNhan'])->name('donhang.nhap.xacnhan');
    Route::get('/donhang/nhap/huy', [DonHangController::class, 'getNhapHuy'])->name('donhang.nhap.huy');
    Route::get('/donhang/{id}/in', [DonHangController::class, 'getIn'])->name('donhang.in');
    Route::get('/donhang/sua/{id}', [DonHangController::class, 'getSua'])->name('donhang.sua');
    Route::post('/donhang/sua/{id}', [DonHangController::class, 'postSua'])->name('donhang.postsua')->middleware('role:admin');
    Route::patch('/donhang/{id}/trang-thai', [DonHangController::class, 'updateStatus'])->name('donhang.trangthai');
    Route::post('/donhang/{id}/xac-nhan-thanh-toan', [DonHangController::class, 'postXacNhanThanhToan'])->name('donhang.xacnhanthanhtoan');

    // --- Nhân viên được xem + xuất (không thêm/sửa/xóa): voucher, banner, nhật ký, tuyển dụng, tài khoản ---
    Route::get('/voucher', [AdminVoucherController::class, 'index'])->name('voucher.danhsach');
    Route::get('/voucher/xuat', [AdminVoucherController::class, 'getXuat'])->name('voucher.xuat');
    Route::get('/banner', [AdminBannerController::class, 'index'])->name('banner.danhsach');
    Route::get('/lich-su', [AdminActivityLogController::class, 'index'])->name('lichsu.danhsach');
    Route::get('/lich-su/xuat', [AdminActivityLogController::class, 'getXuat'])->name('lichsu.xuat');
    Route::get('/tuyendung', [TuyenDungController::class, 'getDanhSach'])->name('tuyendung.danhsach');
    Route::get('/tuyendung/xuat', [TuyenDungController::class, 'getXuat'])->name('tuyendung.xuat');
    Route::get('/tuyendung/{id}/cv', [TuyenDungController::class, 'getCv'])->name('tuyendung.cv');
    Route::get('/nguoidung', [UserController::class, 'getDanhSach'])->name('nguoidung.danhsach');
    Route::get('/nguoidung/xuat', [UserController::class, 'getXuat'])->name('nguoidung.xuat');

    // --- Chỉ Admin: thêm/sửa/xóa các mục trên + thống kê doanh thu + xóa có mật khẩu ---
    Route::middleware('role:admin')->group(function () {
        // --- Mã giảm giá ---
        Route::get('/voucher/them', [AdminVoucherController::class, 'create'])->name('voucher.them');
        Route::post('/voucher', [AdminVoucherController::class, 'store'])->name('voucher.luu');
        Route::get('/voucher/{voucher}/sua', [AdminVoucherController::class, 'edit'])->name('voucher.sua');
        Route::put('/voucher/{voucher}', [AdminVoucherController::class, 'update'])->name('voucher.capnhat');

        // --- Banner trang chủ ---
        Route::get('/banner/them', [AdminBannerController::class, 'create'])->name('banner.them');
        Route::post('/banner', [AdminBannerController::class, 'store'])->name('banner.luu');
        Route::get('/banner/{banner}/sua', [AdminBannerController::class, 'edit'])->name('banner.sua');
        Route::put('/banner/{banner}', [AdminBannerController::class, 'update'])->name('banner.capnhat');
        Route::patch('/banner/{banner}/trang-thai', [AdminBannerController::class, 'toggle'])->name('banner.trangthai');

        // --- TuyenDung (Job applications) ---
        Route::patch('/tuyendung/{id}', [TuyenDungController::class, 'postCapNhat'])->name('tuyendung.capnhat');

        // --- NguoiDung (User) ---
        Route::get('/nguoidung/them', [UserController::class, 'getThem'])->name('nguoidung.them');
        Route::post('/nguoidung/them', [UserController::class, 'postThem'])->name('nguoidung.postthem');
        Route::get('/nguoidung/sua/{id}', [UserController::class, 'getSua'])->name('nguoidung.sua');
        Route::post('/nguoidung/sua/{id}', [UserController::class, 'postSua'])->name('nguoidung.postsua');
        Route::patch('/nguoidung/{id}/trang-thai', [UserController::class, 'postTrangThai'])->name('nguoidung.trangthai');

        Route::get('/thong-ke', [AdminThongKeController::class, 'index'])->name('thongke');

        // --- Xóa dữ liệu: bắt buộc nhập lại mật khẩu admin ---
        Route::post('/xac-nhan-xoa', [AdminXacNhanXoaController::class, 'postXacNhan'])->name('xacnhanxoa');
        Route::get('/thong-ke/xuat', [AdminThongKeController::class, 'getXuat'])->name('thongke.xuat');
    });
});
