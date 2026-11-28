<?php

namespace Tests\Feature;

use App\Mail\DatHangThanhCongEmail;
use App\Models\CustomResetPasswordNotification;
use App\Models\HangSanXuat;
use App\Models\LoaiSanPham;
use App\Models\SanPham;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as GoogleUser;
use Mockery;
use Tests\TestCase;

class GoogleVaEmailTest extends TestCase
{
    use RefreshDatabase;

    private function mockGoogleUser(array $data): void
    {
        $googleUser = new GoogleUser;
        $googleUser->id = $data['id'];
        $googleUser->name = $data['name'];
        $googleUser->email = $data['email'];

        $provider = Mockery::mock('Laravel\Socialite\Contracts\Provider');
        $provider->shouldReceive('setHttpClient')->andReturn($provider);
        $provider->shouldReceive('stateless')->andReturn($provider);
        $provider->shouldReceive('user')->andReturn($googleUser);

        Socialite::shouldReceive('driver')->with('google')->andReturn($provider);
    }

    public function test_google_callback_creates_account_and_logs_in(): void
    {
        $this->mockGoogleUser([
            'id' => 'google-123',
            'name' => 'Khách Google',
            'email' => 'khach.google@example.com',
        ]);

        $this->get('/login/google/callback')
            ->assertRedirect(route('user.home'));

        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', [
            'email' => 'khach.google@example.com',
            'google_id' => 'google-123',
            'role' => 'user',
        ]);
    }

    public function test_google_callback_logs_in_existing_user_and_links_google_id(): void
    {
        $user = User::factory()->create([
            'email' => 'da.co@example.com',
            'google_id' => null,
            'role' => 'user',
            'is_active' => true,
        ]);

        $this->mockGoogleUser([
            'id' => 'google-999',
            'name' => $user->name,
            'email' => 'da.co@example.com',
        ]);

        $this->get('/login/google/callback')
            ->assertRedirect(route('user.home'));

        $this->assertAuthenticatedAs($user);
        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'google_id' => 'google-999',
        ]);
    }

    public function test_google_callback_rejects_inactive_user(): void
    {
        User::factory()->create([
            'email' => 'bi.khoa@example.com',
            'google_id' => 'google-555',
            'is_active' => false,
        ]);

        $this->mockGoogleUser([
            'id' => 'google-555',
            'name' => 'Bị Khóa',
            'email' => 'bi.khoa@example.com',
        ]);

        $this->get('/login/google/callback')
            ->assertRedirect(route('login'))
            ->assertSessionHas('warning');

        $this->assertGuest();
    }

    public function test_password_reset_flow_by_email(): void
    {
        Notification::fake();

        $user = User::factory()->create([
            'email' => 'quen.mk@example.com',
            'password' => 'mat-khau-cu',
            'is_active' => true,
        ]);

        // 1. Yêu cầu khôi phục → email tiếng Việt được gởi
        $this->post('/forgot-password', ['email' => 'quen.mk@example.com'])
            ->assertSessionHas('status');

        Notification::assertSentTo($user, CustomResetPasswordNotification::class);

        // 2. Mở trang đặt lại mật khẩu bằng token
        $token = Password::broker()->createToken($user);

        $this->get('/reset-password/'.$token.'?email=quen.mk@example.com')
            ->assertOk()
            ->assertSee('Đặt lại mật khẩu');

        // 3. Đặt mật khẩu mới và đăng nhập bằng mật khẩu mới
        $this->post('/reset-password', [
            'token' => $token,
            'email' => 'quen.mk@example.com',
            'password' => 'mat-khau-moi-123',
            'password_confirmation' => 'mat-khau-moi-123',
        ])->assertRedirect(route('login'));

        auth()->logout();

        $this->post('/login', [
            'login' => 'quen.mk@example.com',
            'password' => 'mat-khau-moi-123',
        ])->assertRedirect(route('user.home'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_member_order_sends_confirmation_email_but_guest_order_does_not(): void
    {
        Mail::fake();

        $category = LoaiSanPham::create(['tenloai' => 'Đồng hồ nam', 'tenloai_slug' => 'dong-ho-nam']);
        $brand = HangSanXuat::create(['tenhang' => 'Watch Brand', 'tenhang_slug' => 'watch-brand']);
        $product = SanPham::create([
            'loaisanpham_id' => $category->id,
            'hangsanxuat_id' => $brand->id,
            'tensanpham' => 'Mail Watch',
            'tensanpham_slug' => 'mail-watch',
            'soluong' => 5,
            'dongia' => 2000000,
        ]);

        $cart = ['cart' => [
            $product->id => [
                'product_id' => $product->id,
                'name' => $product->tensanpham,
                'price' => 2000000,
                'qty' => 1,
            ],
        ]];

        $checkout = [
            'tennguoinhan' => 'Người Mua',
            'dienthoaigiaohang' => '0909123456',
            'diachigiaohang' => '123 Đường ABC, Quận 1',
            'phuongthucthanhtoan' => 'cod',
        ];

        // Khách vãng lai: không có email để gởi
        $this->withSession($cart)
            ->post('/user/dat-hang', $checkout)
            ->assertRedirect(route('user.dathangthanhcong'));

        Mail::assertNothingSent();

        // Thành viên: nhận email xác nhận đơn hàng
        $member = User::factory()->create(['role' => 'user', 'is_active' => true]);

        $this->actingAs($member)
            ->withSession($cart)
            ->post('/user/dat-hang', $checkout)
            ->assertRedirect(route('user.dathangthanhcong'));

        Mail::assertSent(DatHangThanhCongEmail::class, function ($mail) use ($member) {
            return $mail->hasTo($member->email);
        });
    }
}
