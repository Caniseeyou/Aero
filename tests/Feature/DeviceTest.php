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

        // Search pakai format lokal 08...
        $this->actingAs($user)->get('/devices?search=0812345')
            ->assertOk()
            ->assertSee('Perangkat Alpha')
            ->assertDontSee('Backup Marketing');

        // Filter status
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

        // Nama duplikat ditolak
        $this->actingAs($user)->from('/devices')->post('/devices', [
            'name' => 'CS Cabang',
        ])->assertSessionHasErrors('name');

        // Nomor duplikat format beda (awalan 8) ditolak
        $this->actingAs($user)->from('/devices')->post('/devices', [
            'name' => 'CS Lain',
            'phone_number' => '81909450956',
        ])->assertSessionHasErrors('phone_number');

        // Nomor terlalu pendek ditolak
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

        // Saat belum ada device connected, header menampilkan WhatsApp Terputus
        // Dan saat status scan_required, tombol manual Refresh QR / Scan Ulang tidak ditampilkan
        $this->actingAs($user)->get('/devices')
            ->assertOk()
            ->assertSee('WhatsApp Terputus')
            ->assertDontSee('Scan Ulang')
            ->assertDontSee('Refresh QR');

        // Refresh QR memperbarui token
        $this->actingAs($user)->post("/devices/{$device->id}/refresh-qr")
            ->assertRedirect(route('devices.index'));
        $this->assertNotSame('old-qr-token', $device->fresh()->qr_code);

        // Check status saat belum connected -> info
        $this->actingAs($user)->post("/devices/{$device->id}/check-status")
            ->assertRedirect(route('devices.index'))
            ->assertSessionHas('info');

        // Connect perangkat
        $this->actingAs($user)->post("/devices/{$device->id}/connect", [
            'phone_number' => '81222333444',
        ])->assertRedirect(route('devices.index'))
            ->assertSessionHas('success');

        $device->refresh();
        $this->assertSame('connected', $device->status);
        $this->assertSame('6281222333444', $device->phone_number);
        $this->assertNull($device->qr_code);
        $this->assertNotNull($device->last_active_at);

        // Update perangkat saat connected tidak boleh mengosongkan nomor
        $this->actingAs($user)->from('/devices')->put("/devices/{$device->id}", [
            'name' => 'Operasional Baru',
            'phone_number' => '',
        ])->assertSessionHasErrors('phone_number');

        // Update nama + nomor valid
        $this->actingAs($user)->put("/devices/{$device->id}", [
            'name' => 'Operasional Baru',
            'phone_number' => '+6281222333444',
        ])->assertRedirect(route('devices.index'));
        $this->assertSame('Operasional Baru', $device->fresh()->name);

        // Check status saat connected -> success
        $this->actingAs($user)->post("/devices/{$device->id}/check-status")
            ->assertRedirect(route('devices.index'))
            ->assertSessionHas('success');

        // Disconnect
        $this->actingAs($user)->post("/devices/{$device->id}/disconnect")
            ->assertRedirect(route('devices.index'))
            ->assertSessionHas('success');

        $device->refresh();
        $this->assertSame('disconnected', $device->status);
        $this->assertNotEmpty($device->qr_code);

        // Saat status disconnected, tombol Scan Ulang tampil untuk memulai ulang sesi QR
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
}
