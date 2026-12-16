<?php

namespace Tests\Feature;

use App\Models\Broadcast;
use App\Models\Device;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DeviceTest extends TestCase
{
    use RefreshDatabase;

    public function test_devices_index_search_filter_and_stats(): void
    {
        $user = User::factory()->create();

        Device::create([
            'user_id' => $user->id,
            'name' => 'Perangkat Alpha',
            'phone_number' => '6281234567890',
            'session_id' => 'aero_alpha_01',
            'status' => 'connected',
            'last_active_at' => now(),
        ]);

        Device::create([
            'user_id' => $user->id,
            'name' => 'Backup Marketing',
            'phone_number' => '6285711112222',
            'session_id' => 'aero_backup_02',
            'status' => 'scan_required',
            'qr_code' => 'qr-token-2',
        ]);

        $response = $this->actingAs($user)->get('/devices');
        $response->assertOk()
            ->assertViewHas('totalDevices', 2)
            ->assertViewHas('connectedCount', 1)
            ->assertViewHas('pendingCount', 1)
            ->assertSee('WhatsApp Terhubung');

        $this->actingAs($user)->get('/devices?search=0812345')
            ->assertOk()
            ->assertSee('Perangkat Alpha')
            ->assertDontSee('Backup Marketing');

        $this->actingAs($user)->get('/devices?status=scan_required')
            ->assertOk()
            ->assertSee('Backup Marketing')
            ->assertDontSee('Perangkat Alpha');
    }

    public function test_user_can_create_device_with_validation_and_phone_normalization(): void
    {
        Http::fake(fn () => throw new ConnectionException('WAHA offline in test'));

        $user = User::factory()->create();

        $this->actingAs($user)->post('/devices', [
            'name' => 'CS Cabang',
            'phone_number' => '0819-0945-0956',
        ])->assertRedirect(route('devices.index'));

        $device = Device::where('name', 'CS Cabang')->firstOrFail();
        $this->assertSame('6281909450956', $device->phone_number);
        $this->assertSame('scan_required', $device->status);
        $this->assertNotEmpty($device->session_id);
        $this->assertNotEmpty($device->qr_code);

        $this->actingAs($user)->from('/devices')->post('/devices', [
            'name' => 'CS Cabang',
        ])->assertSessionHasErrors('name');

        $this->actingAs($user)->from('/devices')->post('/devices', [
            'name' => 'CS Lain',
            'phone_number' => '81909450956',
        ])->assertSessionHasErrors('phone_number');

        $this->actingAs($user)->from('/devices')->post('/devices', [
            'name' => 'CS Pendek',
            'phone_number' => '123',
        ])->assertSessionHasErrors('phone_number');
    }

    public function test_device_lifecycle_connect_check_status_refresh_qr_disconnect_and_update(): void
    {
        config(['services.whatsapp.waha.core_only' => true]);

        Http::fake([
            '*/api/sessions' => Http::response(['name' => 'default', 'status' => 'SCAN_QR_CODE'], 201),
            '*/api/sessions/*/start' => Http::response(['name' => 'default', 'status' => 'SCAN_QR_CODE'], 200),
            '*/api/*/auth/qr*' => Http::response('fake-png-bytes', 200, ['Content-Type' => 'image/png']),
            '*/api/sessions/default' => Http::sequence()
                ->push(['name' => 'default', 'status' => 'SCAN_QR_CODE'], 200)
                ->push(['name' => 'default', 'status' => 'SCAN_QR_CODE'], 200)
                ->push(['name' => 'default', 'status' => 'WORKING', 'me' => ['id' => '6281222333444@c.us']], 200)
                ->push(['name' => 'default', 'status' => 'WORKING', 'me' => ['id' => '6281222333444@c.us']], 200),
            '*/api/sessions/*/logout' => Http::response(['status' => 'STOPPED'], 200),
            '*/api/sessions/*/stop' => Http::response(['status' => 'STOPPED'], 200),
        ]);

        $user = User::factory()->create();

        $device = Device::create([
            'user_id' => $user->id,
            'name' => 'Operasional',
            'session_id' => 'aero_ops_01',
            'status' => 'scan_required',
            'qr_code' => 'old-qr-token',
        ]);

        $this->actingAs($user)->get('/devices')
            ->assertOk()
            ->assertSee('WhatsApp Terputus')
            ->assertDontSee('Scan Ulang')
            ->assertDontSee('Refresh QR');

        $this->actingAs($user)->post("/devices/{$device->id}/refresh-qr")
            ->assertRedirect(route('devices.index'));
        $this->assertNotSame('old-qr-token', $device->fresh()->qr_code);

        $this->actingAs($user)->post("/devices/{$device->id}/check-status")
            ->assertRedirect(route('devices.index'))
            ->assertSessionHas('info');

        $this->actingAs($user)->post("/devices/{$device->id}/connect", [
            'phone_number' => '81222333444',
        ])->assertRedirect(route('devices.index'))
            ->assertSessionHas('success');

        $device->refresh();
        $this->assertSame('connected', $device->status);
        $this->assertSame('6281222333444', $device->phone_number);
        $this->assertNull($device->qr_code);
        $this->assertNotNull($device->last_active_at);

        $this->actingAs($user)->from('/devices')->put("/devices/{$device->id}", [
            'name' => 'Operasional Baru',
            'phone_number' => '',
        ])->assertSessionHasErrors('phone_number');

        $this->actingAs($user)->put("/devices/{$device->id}", [
            'name' => 'Operasional Baru',
            'phone_number' => '+6281222333444',
        ])->assertRedirect(route('devices.index'));
        $this->assertSame('Operasional Baru', $device->fresh()->name);

        $this->actingAs($user)->post("/devices/{$device->id}/check-status")
            ->assertRedirect(route('devices.index'))
            ->assertSessionHas('success');

        $this->actingAs($user)->post("/devices/{$device->id}/disconnect")
            ->assertRedirect(route('devices.index'))
            ->assertSessionHas('success');

        $device->refresh();
        $this->assertSame('disconnected', $device->status);
        $this->assertNotEmpty($device->qr_code);

        $this->actingAs($user)->get('/devices')
            ->assertOk()
            ->assertSee('Scan Ulang');
    }

    public function test_deleting_device_cleans_up_related_broadcast_attachment_files(): void
    {
        Http::fake([
            '*/api/sessions/*/logout' => Http::response([], 200),
            '*/api/sessions/*/stop' => Http::response([], 200),
        ]);
        Storage::fake('public');
        $user = User::factory()->create();

        $device = Device::create([
            'user_id' => $user->id,
            'name' => 'Perangkat Hapus',
            'phone_number' => '6281300001111',
            'session_id' => 'aero_del_01',
            'status' => 'connected',
        ]);

        Storage::disk('public')->put('broadcasts/sample.pdf', 'dummy');

        $broadcast = Broadcast::create([
            'user_id' => $user->id,
            'device_id' => $device->id,
            'name' => 'Campaign Terkait',
            'message' => 'Halo',
            'attachment_path' => 'broadcasts/sample.pdf',
            'delay_seconds' => 60,
            'status' => 'completed',
        ]);

        $broadcast->attachments()->create([
            'file_path' => 'broadcasts/sample.pdf',
            'file_name' => 'sample.pdf',
            'mime_type' => 'application/pdf',
            'file_size' => 5,
        ]);

        $this->actingAs($user)->delete("/devices/{$device->id}")
            ->assertRedirect(route('devices.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('devices', ['id' => $device->id]);
        $this->assertDatabaseMissing('broadcasts', ['id' => $broadcast->id]);
        Storage::disk('public')->assertMissing('broadcasts/sample.pdf');
    }

    public function test_connected_device_cannot_change_phone_number_to_different_number_via_update(): void
    {
        $user = User::factory()->create();

        $device = Device::create([
            'user_id' => $user->id,
            'name' => 'CS Aktif',
            'phone_number' => '6281111111111',
            'session_id' => 'aero_aktif_01',
            'status' => 'connected',
        ]);

        $this->actingAs($user)
            ->from('/devices')
            ->put("/devices/{$device->id}", [
                'name' => 'CS Aktif',
                'phone_number' => '089999999999',
            ])
            ->assertSessionHasErrors('phone_number');

        $this->assertSame('6281111111111', $device->fresh()->phone_number);
    }

    public function test_core_single_session_conflict_does_not_leak_other_users_device_name(): void
    {
        config(['services.whatsapp.waha.core_only' => true]);

        $alice = User::factory()->create(['name' => 'Alice']);
        $bob = User::factory()->create(['name' => 'Bob']);

        Device::create([
            'user_id' => $alice->id,
            'name' => 'Perangkat Rahasia Alice',
            'phone_number' => '6281111111111',
            'session_id' => 'aero_alice_core',
            'status' => 'connected',
        ]);

        $this->actingAs($bob)->post('/devices', [
            'name' => 'Perangkat Bob',
        ])->assertRedirect(route('devices.index'))
            ->assertSessionHas('info', function (string $msg) {
                return str_contains($msg, 'perangkat pengguna lain')
                    && !str_contains($msg, 'Perangkat Rahasia Alice');
            });
    }
}
