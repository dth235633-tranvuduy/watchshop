<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Banner;
use App\Models\ChatLieuDay;
use App\Models\PhongCach;
use App\Models\Voucher;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AdminXacNhanXoaController extends Controller
{
    /**
     * Xóa một mục dữ liệu sau khi admin nhập lại đúng mật khẩu của chính mình.
     *
     * Mọi nút Xóa trong khu vực quản trị đều gửi về đây (kèm loại + id).
     * Mật khẩu sai thì không xóa gì cả; mật khẩu đúng thì chuyển đúng
     * phương thức xóa gốc của module đó thực thi (giữ nguyên các chặn
     * khóa ngoại và thông báo của từng module).
     */
    public function postXacNhan(Request $request): RedirectResponse
    {
        $duLieu = $request->validate([
            'loai' => ['required', 'string'],
            'id' => ['nullable', 'integer'],
            'password' => ['required', 'string'],
        ]);

        if (! Hash::check($duLieu['password'], $request->user()->password)) {
            return back()->with('error', 'Mật khẩu không đúng — chưa xóa gì cả. Vui lòng nhập lại mật khẩu quản trị viên.');
        }

        $id = (int) ($duLieu['id'] ?? 0);

        return match ($duLieu['loai']) {
            'sanpham' => app()->call(SanPhamController::class.'@getXoa', ['id' => $id]),
            'loaisanpham' => app()->call(LoaiSanPhamController::class.'@getXoa', ['id' => $id]),
            'hangsanxuat' => app()->call(HangSanXuatController::class.'@getXoa', ['id' => $id]),
            'tinhtrang' => app()->call(TinhTrangController::class.'@getXoa', ['id' => $id]),
            'donhang' => app()->call(DonHangController::class.'@getXoa', ['id' => $id]),
            'nguoidung' => app()->call(UserController::class.'@getXoa', ['id' => $id]),
            'nhacungcap' => app()->call(NhaCungCapController::class.'@getXoa', ['id' => $id]),
            'chatlieuday' => app()->call(ChatLieuDayController::class.'@destroy', ['chatlieuday' => ChatLieuDay::findOrFail($id)]),
            'phongcach' => app()->call(PhongCachController::class.'@destroy', ['phongcach' => PhongCach::findOrFail($id)]),
            'voucher' => app()->call(AdminVoucherController::class.'@destroy', ['voucher' => Voucher::findOrFail($id)]),
            'banner' => app()->call(AdminBannerController::class.'@destroy', ['banner' => Banner::findOrFail($id)]),
            'lichsu' => app()->call(AdminActivityLogController::class.'@destroy', ['activityLog' => ActivityLog::findOrFail($id)]),
            'lichsuhet' => app()->call(AdminActivityLogController::class.'@clear'),
            default => back()->with('error', 'Loại dữ liệu cần xóa không hợp lệ.'),
        };
    }
}
