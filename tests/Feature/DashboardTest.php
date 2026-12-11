<?php

namespace Tests\Feature;

use App\Models\Broadcast;
use App\Models\Contact;
use App\Models\Device;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login_from_dashboard(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_authenticated_user_without_email_verification_can_access_dashboard(): void
    {
        $user = User::factory()->unverified()->create();

        $this->actingAs($user)
            ->get('/dashboard')
            ->assertOk();
    }

    public function test_verified_user_can_view_dashboard_with_accurate_stats(): void
    {
        $user = User::factory()->create();

        Contact::create(['user_id' => $user->id, 'name' => 'Galih', 'phone_number' => '6281234567890']);
        Contact::create(['user_id' => $user->id, 'name' => 'Siti', 'phone_number' => '6289876543210']);

        $device = Device::create([
            'user_id' => $user->id,
            'name' => 'CS Kantor',
            'session_id' => 'sess-dashboard-1',
            'status' => 'connected',
        ]);

        Broadcast::create([
            'user_id' => $user->id,
            'device_id' => $device->id,
            'name' => 'Promo Akhir Pekan',
            'message' => 'Halo {nama}',
            'delay_seconds' => 60,
            'status' => 'completed',
            'total_recipients' => 2,
            'sent_count' => 2,
            'failed_count' => 0,
        ]);

        $response = $this->actingAs($user)->get('/dashboard');

        $response->assertOk();
        $response->assertSee('Promo Akhir Pekan');
        $response->assertViewHas('totalContacts', 2);
        $response->assertViewHas('totalBroadcasts', 1);
        $response->assertViewHas('totalMessagesSent', 2);
    }
}
