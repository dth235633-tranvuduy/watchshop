<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PhoneLoginTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(array $overrides = []): User
    {
        return User::factory()->create(array_merge([
            'role' => 'user',
            'email' => 'khach@watchshop.local',
            'phone' => '0909123456',
            'password' => 'password',
            'is_active' => true,
        ], $overrides));
    }

    public function test_user_can_log_in_with_phone_number(): void
    {
        $user = $this->makeUser();

        $this->post('/login', [
            'login' => '0909123456',
            'password' => 'password',
        ])->assertRedirect(route('user.home'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_user_can_log_in_with_phone_number_with_spaces(): void
    {
        $this->makeUser();

        $this->post('/login', [
            'login' => '0909 123 456',
            'password' => 'password',
        ])->assertRedirect(route('user.home'));

        $this->assertAuthenticated();
    }

    public function test_user_can_still_log_in_with_email(): void
    {
        $user = $this->makeUser();

        $this->post('/login', [
            'login' => 'khach@watchshop.local',
            'password' => 'password',
        ])->assertRedirect(route('user.home'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_wrong_password_with_phone_is_rejected(): void
    {
        $this->makeUser();

        $this->post('/login', [
            'login' => '0909123456',
            'password' => 'sai-mat-khau',
        ])->assertSessionHasErrors('login');

        $this->assertGuest();
    }

    public function test_registration_requires_unique_valid_phone(): void
    {
        $this->makeUser();

        // Trùng số với tài khoản đã có
        $this->post('/register', [
            'name' => 'Người Mới',
            'email' => 'moi@watchshop.local',
            'phone' => '0909123456',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'privacy' => '1',
        ])->assertSessionHasErrors('phone');

        // Số không đúng định dạng
        $this->post('/register', [
            'name' => 'Người Mới',
            'email' => 'moi@watchshop.local',
            'phone' => '12345',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'privacy' => '1',
        ])->assertSessionHasErrors('phone');
    }

    public function test_registration_with_phone_then_login_by_phone(): void
    {
        $this->post('/register', [
            'name' => 'Khách Mới',
            'email' => 'khachmoi@watchshop.local',
            'phone' => '0912345678',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'privacy' => '1',
        ])->assertRedirect(route('user.home'));

        $this->assertDatabaseHas('users', [
            'email' => 'khachmoi@watchshop.local',
            'phone' => '0912345678',
        ]);

        auth()->logout();

        $this->post('/login', [
            'login' => '0912345678',
            'password' => 'password123',
        ])->assertRedirect(route('user.home'));

        $this->assertAuthenticated();
    }

    public function test_login_page_has_no_fake_social_buttons(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('Email hoặc số điện thoại')
            ->assertDontSee('hoặc tiếp tục với')
            ->assertDontSee('aria-label="Google"', false)
            ->assertDontSee('aria-label="Facebook"', false);
    }
}
