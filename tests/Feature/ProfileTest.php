<?php

namespace Tests\Feature;

use App\Models\Staff;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_プロフィール画面はパスワードの変更だけができる(): void
    {
        $staff = Staff::factory()->create();

        $this->actingAs($staff)
            ->get('/profile')
            ->assertOk()
            ->assertSee($staff->staff_code)
            ->assertSee('name="current_password"', false)
            ->assertDontSee('name="email"', false);
    }

    public function test_プロフィールから名前やメールを変えたりアカウントを消したりはできない(): void
    {
        $staff = Staff::factory()->create();

        $this->actingAs($staff)->patch('/profile', ['name' => '別名', 'email' => 'other@example.com'])->assertStatus(405);
        $this->actingAs($staff)->delete('/profile', ['password' => 'password'])->assertStatus(405);

        $this->assertModelExists($staff);
        $this->assertNotSame('別名', $staff->fresh()->name);
    }
}
