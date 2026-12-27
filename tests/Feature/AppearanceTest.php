<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AppearanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_settings_are_public_so_the_login_screen_can_be_themed(): void
    {
        $this->getJson('/api/v1/settings')->assertOk()
            ->assertJson(['theme' => 'emerald', 'logo_url' => null])
            ->assertJsonCount(count(config('themes.presets')), 'presets');
    }

    public function test_only_an_administrator_can_change_appearance(): void
    {
        $this->putJson('/api/v1/settings/theme', ['theme' => 'ocean'])->assertUnauthorized();
        $this->cashier();
        $this->putJson('/api/v1/settings/theme', ['theme' => 'ocean'])->assertForbidden();
        $this->postJson('/api/v1/settings/logo', [])->assertForbidden();
        $this->deleteJson('/api/v1/settings/logo')->assertForbidden();
    }

    public function test_admin_picks_a_preset_and_uploads_a_logo(): void
    {
        Storage::fake('uploads');
        $this->admin();

        $this->putJson('/api/v1/settings/theme', ['theme' => 'neon'])->assertUnprocessable();
        $this->putJson('/api/v1/settings/theme', ['theme' => 'ocean'])->assertOk();
        $this->postJson('/api/v1/settings/logo', ['logo' => UploadedFile::fake()->create('x.svg', 2, 'image/svg+xml')])->assertUnprocessable();
        $this->postJson('/api/v1/settings/logo', ['logo' => UploadedFile::fake()->image('logo.png', 120, 120)])->assertOk();
        $this->getJson('/api/v1/settings')->assertJson(['theme' => 'ocean']);
        $this->assertCount(1, Storage::disk('uploads')->files('branding'));
        $this->deleteJson('/api/v1/settings/logo')->assertOk()->assertJson(['logo_url' => null]);
        $this->assertCount(0, Storage::disk('uploads')->files('branding'));
    }
}
