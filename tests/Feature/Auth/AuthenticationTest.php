<?php

namespace Tests\Feature\Auth;

use App\Models\Staff;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_ログイン画面が開ける(): void
    {
        $this->get('/login')->assertOk();
    }

    public function test_スタッフコードとパスワードでログインできる(): void
    {
        $staff = Staff::factory()->create();

        $this->post('/login', [
            'staff_code' => $staff->staff_code,
            'password' => 'password',
        ])->assertRedirect(route('dashboard', absolute: false));

        $this->assertAuthenticatedAs($staff);
    }

    public function test_パスワードが違うとログインできない(): void
    {
        $staff = Staff::factory()->create();

        $this->post('/login', [
            'staff_code' => $staff->staff_code,
            'password' => 'wrong-password',
        ]);

        $this->assertGuest();
    }

    public function test_無効にしたスタッフはログインできない(): void
    {
        $staff = Staff::factory()->inactive()->create();

        $this->post('/login', [
            'staff_code' => $staff->staff_code,
            'password' => 'password',
        ])->assertSessionHasErrors('staff_code');

        $this->assertGuest();
    }

    public function test_ログイン中に無効にされたスタッフは次の操作でログアウトされる(): void
    {
        $staff = Staff::factory()->create();
        $this->actingAs($staff)->get(route('dashboard'))->assertOk();

        $staff->update(['is_active' => false]);

        $this->get(route('dashboard'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_ログアウトできる(): void
    {
        $this->actingAs(Staff::factory()->create())
            ->post('/logout')
            ->assertRedirect('/');

        $this->assertGuest();
    }

    public function test_使わない認証の画面はない(): void
    {
        // 誰でもアカウントを作れてしまう /register など、Breeze の初期ルートは消してある
        foreach (['/register', '/forgot-password', '/reset-password/token', '/verify-email', '/confirm-password'] as $url) {
            $this->get($url)->assertNotFound();
        }
        $this->post('/register', ['name' => 'x', 'email' => 'x@example.com', 'password' => 'password', 'password_confirmation' => 'password'])
            ->assertNotFound();
        $this->assertGuest();
    }
}
