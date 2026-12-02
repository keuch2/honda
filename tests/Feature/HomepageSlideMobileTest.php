<?php

namespace Tests\Feature;

use App\Models\HomepageSlide;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class HomepageSlideMobileTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        HomepageSlide::query()->delete(); // la migración original siembra slides legacy
    }

    public function test_admin_can_create_slide_with_mobile_image(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('admin.homepage.store'), [
                'imagen' => UploadedFile::fake()->image('desktop.jpg', 1920, 600),
                'imagen_mobile' => UploadedFile::fake()->image('mobile.jpg', 1080, 1350),
                'orden' => 0,
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.homepage.index'));

        $slide = HomepageSlide::firstOrFail();
        $this->assertNotNull($slide->imagen_mobile);
        Storage::disk('public')->assertExists($slide->imagen_mobile);
    }

    public function test_mobile_image_is_optional(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('admin.homepage.store'), [
                'imagen' => UploadedFile::fake()->image('desktop.jpg', 1920, 600),
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.homepage.index'));

        $this->assertNull(HomepageSlide::firstOrFail()->imagen_mobile);
    }

    public function test_admin_can_remove_mobile_image(): void
    {
        $slide = HomepageSlide::create([
            'imagen' => 'homepage/desktop.jpg',
            'imagen_mobile' => 'homepage/mobile.jpg',
            'is_active' => true,
        ]);

        $this->actingAs(User::factory()->create())
            ->put(route('admin.homepage.update', $slide), [
                'quitar_imagen_mobile' => '1',
                'orden' => 0,
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.homepage.index'));

        $this->assertNull($slide->fresh()->imagen_mobile);
        $this->assertSame('homepage/desktop.jpg', $slide->fresh()->imagen);
    }

    public function test_homepage_serves_mobile_source_only_when_uploaded(): void
    {
        HomepageSlide::create(['imagen' => 'homepage/con-mobile.jpg', 'imagen_mobile' => 'homepage/version-mobile.jpg', 'orden' => 0, 'is_active' => true]);
        HomepageSlide::create(['imagen' => 'homepage/solo-desktop.jpg', 'orden' => 1, 'is_active' => true]);

        $html = $this->get('/')->assertOk()->getContent();

        $this->assertMatchesRegularExpression('#<source media="\(max-width: 768px\)" srcset="[^"]*homepage/version-mobile\.jpg">#', $html);
        $this->assertSame(1, substr_count($html, '<source media="(max-width: 768px)"'));
        $this->assertSame(1, substr_count($html, 'has-mobile'));
        $this->assertStringContainsString('solo-desktop.jpg', $html);
    }
}
