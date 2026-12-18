<?php

namespace Tests\Feature;

use App\Models\Station;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_root_redirects_guests_to_login_and_authenticated_users_to_dashboard(): void
    {
        $this->get('/')->assertRedirect(route('login'));

        $yoga = User::factory()->create([
            'nip' => 'EMP-2024001',
            'station_id' => Station::value('id'),
        ]);

        $this->actingAs($yoga)
            ->get('/')
            ->assertRedirect(route('dashboard'));
    }
}
