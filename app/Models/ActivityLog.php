<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Throwable;

#[Fillable(['user_id', 'action', 'description', 'route_name', 'method', 'url', 'ip_address', 'user_agent'])]
class ActivityLog extends Model
{
    /**
     * Nhãn hiển thị cho từng mục quản trị, dùng khi dịch nhật ký ra chữ.
     *
     * @var array<string, string>
     */
    private const NHAN_MODULE = [
        'sanpham' => 'sản phẩm',
        'loaisanpham' => 'loại sản phẩm',
        'hangsanxuat' => 'hãng sản xuất',
        'chatlieuday' => 'chất liệu dây',
        'phongcach' => 'phong cách',
        'donhang' => 'đơn hàng',
        'nhacungcap' => 'nhà cung cấp',
        'voucher' => 'voucher',
        'banner' => 'banner',
        'tinhtrang' => 'tình trạng đơn hàng',
        'danhgia' => 'đánh giá',
        'doitra' => 'yêu cầu đổi trả',
        'tuyendung' => 'đơn ứng tuyển',
        'nguoidung' => 'tài khoản',
    ];

    /**
     * Quan hệ: bản ghi nhật ký thuộc về một người dùng.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Ghi một bản ghi nhật ký hoạt động cho người dùng (hành động, tên route, URL, địa chỉ IP và trình duyệt).
     */
    public static function record(
        ?User $user,
        string $action,
        ?string $description = null,
        ?string $routeName = null,
        string $method = 'GET',
        string $url = '',
        ?string $ipAddress = null,
        ?string $userAgent = null,
    ): self {
        return self::create([
            'user_id' => $user?->id,
            'action' => $action,
            'description' => $description,
            'route_name' => $routeName,
            'method' => $method,
            'url' => $url,
            'ip_address' => $ipAddress,
            'user_agent' => $userAgent,
        ]);
    }

    /**
     * Nhãn hành động ngắn gọn bằng tiếng Việt (Xem, Thêm mới, Cập nhật, Xóa, Đăng nhập...)
     * để hiện thành huy hiệu trên trang lịch sử.
     */
    public function nhanHanhDong(): string
    {
        $route = (string) ($this->route_name ?? '');

        if (str_ends_with($route, '.xuat')) {
            return 'Xuất Excel';
        }

        if (str_ends_with($route, '.xoa') || str_ends_with($route, '.destroy')) {
            return 'Xóa';
        }

        if ($route === 'admin.xacnhanxoa') {
            return 'Xóa';
        }

        if (str_ends_with($route, '.huy')) {
            return 'Hủy';
        }

        if (str_contains($route, 'nhap.xacnhan') || str_contains($route, 'xac-nhan-nhap')) {
            return 'Nhập dữ liệu';
        }

        if (str_ends_with($route, '.trangthai') || str_ends_with($route, '.capnhat')) {
            return 'Cập nhật';
        }

        return match ($this->action) {
            'login' => 'Đăng nhập',
            'register' => 'Đăng ký',
            'logout' => 'Đăng xuất',
            'view' => 'Xem',
            'create' => 'Thêm mới',
            'update' => 'Cập nhật',
            'delete' => 'Xóa',
            default => 'Hoạt động',
        };
    }

    /**
     * Dịch bản ghi nhật ký thành một câu tiếng Việt dễ đọc (ai đã làm gì, với đối tượng nào),
     * thay cho đường dẫn kỹ thuật kiểu "POST admin/sanpham/sua/5".
     */
    public function moTaBangChu(): string
    {
        $description = trim((string) ($this->description ?? ''));

        // Bản ghi viết tay (đăng nhập, đăng ký...) đã là chữ sẵn thì giữ nguyên.
        if ($description !== '' && ! preg_match('/^(GET|POST|PUT|PATCH|DELETE|HEAD)\s/i', $description)) {
            return $description;
        }

        return $this->dichTuRoute() ?? $this->moTaDuPhong();
    }

    /**
     * Dịch từ tên route + phương thức + mã đối tượng trong URL thành câu tiếng Việt.
     */
    private function dichTuRoute(): ?string
    {
        $route = (string) ($this->route_name ?? '');
        if ($route === '') {
            return null;
        }

        $id = $this->idTuUrl();
        $ma = $id !== null ? '#'.$id : '';

        // Các route đặc thù dịch nguyên câu.
        $dacThu = match ($route) {
            'admin.home' => 'Xem trang tổng quan (Dashboard)',
            'admin.dashboard.capnhat' => 'Tự động cập nhật số liệu Dashboard',
            'admin.thongke' => 'Xem thống kê doanh thu',
            'admin.thongke.xuat' => 'Xuất Excel thống kê doanh thu',
            'admin.xacnhanxoa' => 'Xóa dữ liệu (đã nhập lại mật khẩu xác nhận)',
            'admin.lichsu.danhsach' => 'Xem lịch sử hoạt động',
            'admin.lichsu.xuat' => 'Xuất Excel lịch sử hoạt động',
            'admin.lichsu.xoa' => 'Xóa một bản ghi lịch sử hoạt động',
            'admin.lichsu.xoahet' => 'Xóa toàn bộ lịch sử hoạt động',
            'admin.kho.danhsach' => 'Xem trang kho hàng',
            'admin.kho.them' => 'Mở trang tạo phiếu nhập kho',
            'admin.kho.luu' => 'Tạo phiếu nhập kho',
            'admin.kho.nhacungcap.luu' => 'Thêm mới nhà cung cấp (từ trang kho)',
            'admin.kho.nhap-excel' => 'Tải lên file Excel nhập kho',
            'admin.kho.nhap-excel-preview' => 'Xem trước dữ liệu nhập kho bằng Excel',
            'admin.kho.xac-nhan-nhap' => 'Xác nhận nhập kho từ file Excel',
            'admin.kho.huy-nhap-excel' => 'Hủy phiên nhập kho bằng Excel',
            'admin.kho.xuat' => 'Xuất Excel phiếu nhập kho',
            'user.dangxuat' => 'Đăng xuất',
            'user.home' => 'Xem trang tài khoản',
            'user.dathang' => 'Đặt hàng (tiến hành thanh toán)',
            'user.dathangthanhcong' => 'Xem trang đặt hàng thành công',
            'user.donhang' => 'Xem danh sách đơn hàng của mình',
            'user.donhang.huy' => 'Hủy đơn hàng '.$ma,
            'user.donhang.thanhtoan' => 'Báo đã chuyển khoản cho đơn hàng '.$ma,
            'user.donhang.doitra' => 'Gửi yêu cầu đổi/trả hàng cho đơn hàng '.$ma,
            'user.donhang.doitra.huy' => 'Hủy yêu cầu đổi/trả '.$ma,
            'user.voucher.apdung' => 'Áp dụng mã giảm giá khi đặt hàng',
            'user.danhgia.luu' => 'Gửi đánh giá sản phẩm',
            default => null,
        };
        if ($dacThu !== null) {
            return trim($dacThu);
        }

        if ($route === 'user.hoso') {
            return $this->method === 'GET' ? 'Xem hồ sơ cá nhân' : 'Cập nhật hồ sơ cá nhân';
        }

        if ($route === 'user.doimatkhau') {
            return $this->method === 'GET' ? 'Mở trang đổi mật khẩu' : 'Đổi mật khẩu';
        }

        // Route quản trị dạng admin.<mục>.<thao tác>: dịch theo mục + thao tác.
        $parts = explode('.', $route);
        if (($parts[0] ?? '') !== 'admin' || count($parts) < 3) {
            return null;
        }

        $module = $parts[1];
        $nhanModule = self::NHAN_MODULE[$module] ?? null;
        if ($nhanModule === null) {
            return null;
        }

        $thaoTac = implode('.', array_slice($parts, 2));
        $ten = $this->tenDoiTuong($module, $id);

        $cau = match ($thaoTac) {
            'danhsach', 'index' => 'Xem danh sách '.$nhanModule,
            'them' => 'Mở trang thêm '.$nhanModule,
            'postthem', 'store' => 'Thêm mới '.$nhanModule.' '.$ten,
            'luu' => ($id !== null ? 'Cập nhật ' : 'Thêm mới ').$nhanModule.' '.$ten,
            'sua' => 'Mở trang sửa '.$nhanModule.' '.$ten,
            'postsua', 'update' => 'Cập nhật '.$nhanModule.' '.$ten,
            'capnhat' => $module === 'danhgia'
                ? 'Đổi trạng thái hiển thị của đánh giá '.$ma
                : 'Cập nhật '.$nhanModule.' '.$ten,
            'xoa', 'destroy' => 'Xóa '.$nhanModule.' '.$ten,
            'xuat' => 'Xuất Excel danh sách '.$nhanModule,
            'nhap' => $this->method === 'GET'
                ? 'Mở trang nhập Excel '.$nhanModule
                : 'Tải lên file Excel nhập '.$nhanModule,
            'nhap.xemtruoc' => 'Xem trước dữ liệu nhập Excel '.$nhanModule,
            'nhap.xacnhan' => 'Xác nhận nhập Excel '.$nhanModule,
            'nhap.huy' => 'Hủy phiên nhập Excel '.$nhanModule,
            'trangthai' => match ($module) {
                'donhang' => 'Đổi trạng thái đơn hàng '.$ma,
                'doitra' => 'Đổi trạng thái yêu cầu đổi trả '.$ma,
                'banner' => 'Bật/tắt hiển thị banner '.$ten,
                'nguoidung' => 'Kích hoạt/khóa tài khoản '.$ten,
                default => 'Đổi trạng thái '.$nhanModule.' '.$ten,
            },
            'chitiet' => 'Xem chi tiết '.$nhanModule.' '.$ten,
            'in' => 'In hóa đơn đơn hàng '.$ma,
            'xacnhanthanh' => 'Xác nhận thanh toán cho đơn hàng '.$ma,
            'cv' => 'Tải CV của đơn ứng tuyển '.$ten,
            default => null,
        };

        if ($cau !== null) {
            return trim(preg_replace('/\s+/', ' ', $cau));
        }

        return match ($this->method) {
            'GET', 'HEAD' => 'Xem '.$nhanModule,
            'POST' => 'Thao tác với '.$nhanModule,
            'PUT', 'PATCH' => 'Cập nhật '.$nhanModule.' '.$ten,
            'DELETE' => 'Xóa '.$nhanModule.' '.$ten,
            default => null,
        };
    }

    /**
     * Tên hiển thị của đối tượng bị tác động (tên sản phẩm, mã voucher, tên tài khoản...)
     * tra theo mã lấy từ URL; không tra được thì để trống hoặc dùng mã số.
     */
    private function tenDoiTuong(string $module, ?int $id): string
    {
        if ($id === null) {
            return '';
        }

        if (in_array($module, ['donhang', 'doitra', 'danhgia'], true)) {
            return '#'.$id;
        }

        try {
            $ten = match ($module) {
                'sanpham' => SanPham::withTrashed()->find($id)?->tensanpham,
                'loaisanpham' => LoaiSanPham::find($id)?->tenloai,
                'hangsanxuat' => HangSanXuat::find($id)?->tenhang,
                'chatlieuday' => ChatLieuDay::find($id)?->tenchatlieu,
                'phongcach' => PhongCach::find($id)?->tenphongcach,
                'nhacungcap' => NhaCungCap::find($id)?->tennhacungcap,
                'voucher' => Voucher::find($id)?->code,
                'banner' => Banner::find($id)?->tieu_de,
                'tinhtrang' => TinhTrang::find($id)?->tinhtrang,
                'nguoidung' => User::find($id)?->name,
                'tuyendung' => DonUngTuyen::find($id)?->hoten,
                default => null,
            };
        } catch (Throwable) {
            $ten = null;
        }

        if ($ten === null || $ten === '') {
            return '#'.$id;
        }

        return $module === 'tuyendung' ? 'của '.$ten : '"'.$ten.'"';
    }

    /**
     * Lấy mã đối tượng (số đầu tiên) trong đường dẫn đã lưu của bản ghi.
     */
    private function idTuUrl(): ?int
    {
        $path = (string) (parse_url((string) ($this->url ?? ''), PHP_URL_PATH) ?? '');
        foreach (explode('/', $path) as $segment) {
            if (is_numeric($segment)) {
                return (int) $segment;
            }
        }

        return null;
    }

    /**
     * Câu dự phòng khi không nhận diện được route: động từ theo phương thức + các đoạn chữ trong đường dẫn.
     */
    private function moTaDuPhong(): string
    {
        $dongTu = match ($this->method) {
            'POST' => 'Thực hiện thao tác tại',
            'PUT', 'PATCH' => 'Cập nhật tại',
            'DELETE' => 'Xóa tại',
            default => 'Xem trang',
        };

        $path = (string) (parse_url((string) ($this->url ?? ''), PHP_URL_PATH) ?? '');
        $doan = array_values(array_filter(
            explode('/', $path),
            fn (string $segment): bool => $segment !== '' && ! is_numeric($segment) && ! in_array($segment, ['admin', 'user'], true)
        ));

        return $doan === [] ? $dongTu.' quản trị' : $dongTu.' '.implode(' / ', $doan);
    }
}
