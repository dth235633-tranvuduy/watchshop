<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $request->validate([
            'password' => ['required', 'string'],
        ]);

        // Một ô nhập duy nhất: email hoặc số điện thoại (chấp cả field
        // "email" cũ để tương thích form đã lưu trong bộ nhớ đệm — lỗi
        // được gắn vào đúng field mà form đã gửi lên).
        $errorKey = $request->has('login') ? 'login' : 'email';
        $identifier = trim((string) ($request->input('login') ?? $request->input('email') ?? ''));

        if ($identifier === '') {
            return back()->withErrors([$errorKey => 'Vui lòng nhập email hoặc số điện thoại.']);
        }

        $field = filter_var($identifier, FILTER_VALIDATE_EMAIL) ? 'email' : 'phone';

        if ($field === 'phone') {
            $identifier = preg_replace('/[\s.]+/', '', $identifier);
        }

        if (! Auth::attempt([$field => $identifier, 'password' => $request->input('password')], $request->boolean('remember'))) {
            return back()->withInput($request->only($errorKey))
                ->withErrors([$errorKey => 'Thông tin đăng nhập hoặc mật khẩu không chính xác.']);
        }

        if (! Auth::user()->is_active) {
            Auth::logout();

            return back()->withInput($request->only($errorKey))
                ->withErrors([$errorKey => 'Tài khoản của bạn đang bị vô hiệu hóa.']);
        }

        $request->session()->regenerate();

        ActivityLog::record(Auth::user(), 'login', 'Đăng nhập thành công', 'login.submit', $request->method(), $request->fullUrl(), $request->ip(), $request->userAgent());

        $homeRoute = in_array(Auth::user()->role, ['admin', 'staff'], true) ? 'admin.home' : 'user.home';

        return redirect()->intended(route($homeRoute));
    }

    public function showRegister()
    {
        return view('auth.register');
    }

    public function register(Request $request)
    {
        $request->merge([
            'phone' => preg_replace('/[\s.]+/', '', (string) $request->input('phone')),
        ]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['required', 'string', 'regex:/^0\d{9}$/', 'unique:users,phone'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'privacy' => ['accepted'],
        ], [
            'privacy.accepted' => 'Bạn cần đồng ý với Chính sách bảo mật để tiếp tục.',
            'phone.regex' => 'Số điện thoại phải gồm 10 chữ số và bắt đầu bằng số 0.',
            'phone.unique' => 'Số điện thoại này đã được dùng để đăng ký tài khoản khác.',
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'],
            'password' => Hash::make($validated['password']),
            'role' => 'user',
        ]);

        Auth::login($user);
        $request->session()->regenerate();

        ActivityLog::record($user, 'register', 'Tạo tài khoản mới', 'register.submit', $request->method(), $request->fullUrl(), $request->ip(), $request->userAgent());

        return redirect()->route('user.home');
    }

    public function logout(Request $request)
    {
        ActivityLog::record($request->user(), 'logout', 'Đăng xuất', 'logout', $request->method(), $request->fullUrl(), $request->ip(), $request->userAgent());

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('frontend.home');
    }
}
