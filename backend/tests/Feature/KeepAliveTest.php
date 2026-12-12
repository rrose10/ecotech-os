<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KeepAliveTest extends TestCase
{
    use RefreshDatabase;

    public function test_logged_in_page_gets_a_fresh_form_token(): void
    {
        $user = User::factory()->create(['role' => 'employee']);

        $this->actingAs($user)
            ->getJson('/keep-alive')
            ->assertOk()
            ->assertJsonStructure(['token']);
    }

    public function test_guests_are_not_served_a_token(): void
    {
        $this->getJson('/keep-alive')->assertUnauthorized();
    }

    public function test_sessions_last_a_full_day_so_a_night_shift_page_does_not_expire(): void
    {
        $this->assertGreaterThanOrEqual(1440, config('session.lifetime'));
    }
}
