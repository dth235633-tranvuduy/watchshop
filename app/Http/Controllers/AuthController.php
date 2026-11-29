<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\User;
use Exception;
use GuzzleHttp\Client;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;

class AuthController extends Controller
{
    /**
     * Trang đăng nhập bằng email hoặc số điện thoại.
     */
    public function showLogin()
    {
        return view('auth.login');
    }

    /**
     * Xử lý đăng nhập bằng email hoặc số điện thoại; chuyển hướng theo vai trò (admin/nhân viên vào khu vực quản trị, khách hàng về trang chủ).
     */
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

    /**
     * Trang đăng ký tài khoản.
     */
    public function showRegister()
    {
        return view('auth.register');
    }

    /**
     * Xử lý đăng ký: email và số điện thoại phải duy nhất, số điện thoại đúng định dạng 10 số bắt đầu bằng 0; tài khoản mới luôn là khách hàng và được đăng nhập ngay.
     */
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

    /**
     * Chuyển hướng sang Google để đăng nhập bằng tài khoản Google (OAuth qua Socialite).
     */
    public function getGoogleLogin()
    {
        return Socialite::driver('google')->redirect();
    }

    /**
     * Nhận kết quả từ Google: tìm tài khoản theo google_id hoặc email (tự liên kết nếu trùng email), tạo tài khoản mới nếu chưa có, chặn tài khoản bị khóa, rồi chuyển hướng theo vai trò.
     */
    public function getGoogleCallback(Request $request)
    {
        try {
            $googleUser = Socialite::driver('google')
                ->setHttpClient(new Client(['verify' => false]))
                ->stateless()
                ->user();
        } catch (Exception $e) {
            // Ghi lại lỗi thật vào storage/logs/laravel.log để tra cứu,
            // người dùng chỉ thấy thông báo chung.
            report($e);

            return redirect()->route('login')->with('warning', 'Lỗi xác thực Google. Xin vui lòng thử lại!');
        }

        // Ưu tiên khớp theo google_id, sau đó mới tới email
        $user = User::where('google_id', $googleUser->id)->first()
            ?? User::where('email', $googleUser->email)->first();

        if ($user) {
            // Gắn google_id cho tài khoản có sẵn để lần sau khớp trực tiếp
            if (! $user->google_id) {
                $user->update(['google_id' => $googleUser->id]);
            }
        } else {
            // Chưa có tài khoản thì tạo mới (mật khẩu ngẫu nhiên — khách
            // đăng nhập bằng Google là chính, hoặc đặt lại qua email)
            $user = User::create([
                'name' => $googleUser->name,
                'email' => $googleUser->email,
                'google_id' => $googleUser->id,
                'password' => Hash::make(Str::random(24)),
                'role' => 'user',
                'is_active' => true,
            ]);
        }

        if (! $user->is_active) {
            return redirect()->route('login')->with('warning', 'Tài khoản của bạn đang bị vô hiệu hóa.');
        }

        Auth::login($user, true);
        $request->session()->regenerate();

        ActivityLog::record($user, 'login_google', 'Đăng nhập bằng Google', 'google.callback', $request->method(), $request->fullUrl(), $request->ip(), $request->userAgent());

        $homeRoute = in_array($user->role, ['admin', 'staff'], true) ? 'admin.home' : 'user.home';

        return redirect()->intended(route($homeRoute));
    }

    /**
     * Trang quên mật khẩu (nhập email để nhận liên kết đặt lại mật khẩu).
     */
    public function showForgotPassword()
    {
        return view('auth.forgot-password');
    }

    /**
     * Gửi email chứa liên kết đặt lại mật khẩu tới địa chỉ khách đã nhập.
     */
    public function postForgotPassword(Request $request)
    {
        $request->validate([
            'email' => ['required', 'email'],
        ]);

        $status = Password::sendResetLink($request->only('email'));

        return $status === Password::RESET_LINK_SENT
            ? back()->with('status', 'Đã gởi liên kết khôi phục mật khẩu vào email của bạn. Vui lòng kiểm tra hộp thư (kể cả mục Spam).')
            : back()->withInput($request->only('email'))->withErrors(['email' => __($status)]);
    }

    /**
     * Trang đặt lại mật khẩu từ liên kết trong email.
     */
    public function showResetPassword(Request $request, string $token)
    {
        return view('auth.reset-password', [
            'token' => $token,
            'email' => $request->query('email'),
        ]);
    }

    /**
     * Xử lý đặt lại mật khẩu bằng token trong email, sau đó chuyển về trang đăng nhập.
     */
    public function postResetPassword(Request $request)
    {
        $request->validate([
            'token' => ['required'],
            'email' => ['required', 'email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password) {
                $user->forceFill([
                    'password' => Hash::make($password),
                    'remember_token' => Str::random(60),
                ])->save();
            }
        );

        return $status === Password::PASSWORD_RESET
            ? redirect()->route('login')->with('status', 'Đặt lại mật khẩu thành công. Vui lòng đăng nhập bằng mật khẩu mới.')
            : back()->withInput($request->only('email'))->withErrors(['email' => __($status)]);
    }

    /**
     * Đăng xuất khỏi tài khoản hiện tại.
     */
    public function logout(Request $request)
    {
        ActivityLog::record($request->user(), 'logout', 'Đăng xuất', 'logout', $request->method(), $request->fullUrl(), $request->ip(), $request->userAgent());

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('frontend.home');
    }
}
