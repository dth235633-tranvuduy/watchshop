<?php

namespace App\Http\Controllers;

use App\Exports\NguoiDungExport;
use App\Models\PhieuNhap;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class UserController extends Controller
{
    /**
     * Trang danh sách tài khoản người dùng ở khu vực quản trị.
     */
    public function getDanhSach()
    {
        $users = User::all();

        return view('admin.user.danhsach', compact('users'));
    }

    /**
     * Trang thêm mới tài khoản người dùng.
     */
    public function getThem()
    {
        return view('admin.user.them');
    }

    /**
     * Xử lý thêm mới tài khoản người dùng.
     */
    public function postThem(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users',
            'phone' => 'nullable|string|regex:/^0\d{9}$/|unique:users,phone',
            'role' => 'required|in:admin,staff,user',
            'is_active' => ['required', 'boolean'],
            'password' => 'required|string|min:6|confirmed',
        ], [
            'phone.regex' => 'Số điện thoại phải gồm 10 chữ số và bắt đầu bằng số 0.',
            'phone.unique' => 'Số điện thoại này đã thuộc về tài khoản khác.',
        ]);

        User::create([
            'name' => $request->name,
            'email' => $request->email,
            'phone' => $request->phone,
            'role' => $request->role,
            'is_active' => $request->boolean('is_active'),
            'password' => Hash::make($request->password),
        ]);

        return redirect()->route('admin.nguoidung.danhsach')->with('success', 'Thêm tài khoản thành công.');
    }

    /**
     * Trang chỉnh sửa tài khoản người dùng.
     */
    public function getSua(int $id)
    {
        $user = User::findOrFail($id);

        return view('admin.user.sua', compact('user'));
    }

    /**
     * Xử lý cập nhật tài khoản người dùng.
     */
    public function postSua(Request $request, int $id)
    {
        $user = User::findOrFail($id);

        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email,'.$id,
            'phone' => 'nullable|string|regex:/^0\d{9}$/|unique:users,phone,'.$id,
            'role' => 'required|in:admin,staff,user',
            'is_active' => ['required', 'boolean'],
            'doimatkhau' => ['nullable', 'boolean'],
            'current_password' => [Rule::requiredIf($request->boolean('doimatkhau')), 'nullable', 'string'],
            'password' => [
                Rule::requiredIf($request->boolean('doimatkhau')),
                'nullable',
                'string',
                'min:6',
                'confirmed',
            ],
        ]);

        if ($request->boolean('doimatkhau')
            && ! Hash::check((string) $request->current_password, $request->user()->password)) {
            return back()->withInput()->withErrors([
                'current_password' => 'Mật khẩu quản trị hiện tại không chính xác.',
            ]);
        }

        $user->name = $request->name;
        $user->email = $request->email;
        $user->phone = $request->phone;
        $user->role = $request->role;
        $user->is_active = $request->boolean('is_active');

        // Chỉ mã hóa và cập nhật mật khẩu khi admin thực sự nhập mật khẩu mới
        if ($request->boolean('doimatkhau') && $request->filled('password')) {
            $user->password = Hash::make($request->password);
        }

        $user->save();

        return redirect()->route('admin.nguoidung.danhsach')->with('success', 'Cập nhật tài khoản thành công.');
    }

    /**
     * Xóa tài khoản — chặn tự xóa chính mình và chặn tài khoản đã đứng tên phiếu nhập kho.
     */
    public function getXoa(int $id)
    {
        $user = User::findOrFail($id);

        if ($user->id === Auth::id()) {
            return back()->with('error', 'Không thể xóa tài khoản đang đăng nhập.');
        }

        // Tài khoản đã đứng tên phiếu nhập kho thì không xóa được (phiếu
        // nhập cần giữ người tạo để đối chiếu) — hãy khóa tài khoản thay thế.
        if (PhieuNhap::where('user_id', $id)->exists()) {
            return back()->with('error', 'Không thể xóa tài khoản đã tạo phiếu nhập kho. Hãy khóa tài khoản này thay vì xóa.');
        }

        $user->delete();

        return redirect()->route('admin.nguoidung.danhsach')->with('success', 'Xóa tài khoản thành công.');
    }

    /**
     * Khóa hoặc mở khóa một tài khoản người dùng.
     */
    public function postTrangThai(Request $request, int $id)
    {
        $user = User::findOrFail($id);

        if ($user->id === Auth::id()) {
            return back()->with('error', 'Không thể vô hiệu hóa tài khoản đang đăng nhập.');
        }

        $validated = $request->validate([
            'is_active' => ['required', 'boolean'],
        ]);

        $user->update(['is_active' => $validated['is_active']]);

        return back()->with(
            'success',
            $user->is_active ? 'Đã kích hoạt tài khoản.' : 'Đã vô hiệu hóa tài khoản.',
        );
    }

    /**
     * Xuất danh sách tài khoản người dùng ra file Excel.
     */
    public function getXuat(): BinaryFileResponse
    {
        return Excel::download(new NguoiDungExport, 'danh-sach-tai-khoan.xlsx');
    }
}
