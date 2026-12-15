<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\MasterDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_root_redirects_guests_to_login_and_authenticated_users_to_dashboard(): void
    {
        $this->seed(MasterDataSeeder::class);

        $this->get('/')->assertRedirect(route('login'));

        $yoga = User::where('email', 'yoga@umbulan.local')->firstOrFail();

        $this->actingAs($yoga)
            ->get('/')
            ->assertRedirect(route('dashboard'));
    }
}
