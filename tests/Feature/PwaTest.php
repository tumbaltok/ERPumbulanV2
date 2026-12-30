<?php

namespace Tests\Feature;

use App\Models\Station;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PwaTest extends TestCase
{
    use RefreshDatabase;

    public function test_pwa_manifest_service_worker_offline_page_and_icons_are_valid(): void
    {
        $manifestPath = public_path('manifest.webmanifest');
        $swPath = public_path('sw.js');
        $offlinePath = public_path('offline.html');

        $this->assertFileExists($manifestPath);
        $this->assertFileExists($swPath);
        $this->assertFileExists($offlinePath);

        $manifest = json_decode((string) file_get_contents($manifestPath), true);
        $this->assertIsArray($manifest);
        $this->assertSame('ERP Umbulan', $manifest['short_name'] ?? null);
        $this->assertSame('standalone', $manifest['display'] ?? null);
        $this->assertSame('/?source=pwa', $manifest['start_url'] ?? null);

        $icons = $manifest['icons'] ?? [];
        $this->assertGreaterThanOrEqual(3, count($icons));

        foreach ($icons as $icon) {
            $relative = ltrim((string) ($icon['src'] ?? ''), '/');
            $fullIconPath = public_path($relative);
            $this->assertFileExists($fullIconPath);

            $size = getimagesize($fullIconPath);
            $this->assertIsArray($size);
            $this->assertSame($icon['sizes'], "{$size[0]}x{$size[1]}");
        }

        $appleTouch = public_path('images/icons/apple-touch-icon.png');
        $this->assertFileExists($appleTouch);
        $appleSize = getimagesize($appleTouch);
        $this->assertSame('180x180', "{$appleSize[0]}x{$appleSize[1]}");

        $swContent = (string) file_get_contents($swPath);
        $this->assertStringContainsString("request.method !== 'GET'", $swContent);
        $this->assertStringContainsString('/offline.html', $swContent);
        $this->assertStringNotContainsString('request.destination', $swContent);
    }

    public function test_guest_and_authenticated_pages_include_pwa_meta_tags_and_service_worker_script(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('manifest.webmanifest', false)
            ->assertSee('apple-touch-icon.png', false)
            ->assertSee('name="theme-color" content="#0369a1"', false)
            ->assertSee('sw.js', false);

        $station = Station::value('id');
        $user = User::factory()->create([
            'nik' => 'PWA-2026001',
            'station_id' => $station,
        ]);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('manifest.webmanifest', false)
            ->assertSee('apple-touch-icon.png', false)
            ->assertSee('sw.js', false);

        $pendingUser = User::factory()->pendingSecuritySetup()->create([
            'nik' => 'PWA-2026002',
            'station_id' => $station,
        ]);

        $this->actingAs($pendingUser)
            ->get(route('security.pin.show'))
            ->assertOk()
            ->assertSee('manifest.webmanifest', false)
            ->assertSee('sw.js', false);
    }
}
