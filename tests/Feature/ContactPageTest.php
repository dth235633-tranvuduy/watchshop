<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContactPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_contact_page_shows_owner_channels_instead_of_dead_form(): void
    {
        config([
            'contact.zalo' => '0909 123 456',
            'contact.facebook' => 'https://facebook.com/watchshop',
            'contact.email' => 'chu@watchshop.vn',
        ]);

        $this->get(route('frontend.lienhe'))
            ->assertOk()
            ->assertSee('https://zalo.me/0909123456')
            ->assertSee('https://facebook.com/watchshop')
            ->assertSee('chu@watchshop.vn')
            ->assertDontSee('Gửi tin nhắn cho chúng tôi');
    }

    public function test_header_has_luxury_logo_and_favicon(): void
    {
        $this->get(route('frontend.home'))
            ->assertOk()
            ->assertSee('ws-logo-mark')
            ->assertSee('favicon.svg')
            ->assertSee('WATCH');
    }

    public function test_footer_shows_all_owner_social_channels(): void
    {
        $this->get(route('frontend.lienhe'))
            ->assertOk()
            ->assertSee('https://www.instagram.com/_vujuy')
            ->assertSee('https://www.tiktok.com/@duduycutes1tg')
            ->assertSee('https://zalo.me/0867797713')
            ->assertDontSee('Đăng ký nhận tin');
    }

    public function test_contact_page_without_zalo_and_facebook_still_shows_email(): void
    {
        config([
            'contact.zalo' => '',
            'contact.facebook' => '',
            'contact.email' => 'tvduy21112005@gmail.com',
        ]);

        $this->get(route('frontend.lienhe'))
            ->assertOk()
            ->assertSee('tvduy21112005@gmail.com')
            ->assertSee('Đang cập nhật số Zalo')
            ->assertDontSee('zalo.me');
    }
}
