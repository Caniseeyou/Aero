<?php

namespace Tests\Feature;

use App\Jobs\ProcessBroadcastJob;
use App\Models\Broadcast;
use App\Models\BroadcastLog;
use App\Models\Contact;
use App\Models\Device;
use App\Models\Group;
use App\Models\User;
use App\Services\WhatsApp\WhatsAppGatewayInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class WahaIntegrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_waha_device_qr_sync_and_auto_connect_extracts_whatsapp_number(): void
    {
        config(['services.whatsapp.waha.core_only' => true]);
        $user = User::factory()->create();

        Http::fake([
            '*/api/sessions' => Http::response(['name' => 'default', 'status' => 'SCAN_QR_CODE'], 201),
            '*/api/sessions/default' => Http::sequence()
                ->push(['name' => 'default', 'status' => 'SCAN_QR_CODE'], 200)
                ->push(['name' => 'default', 'status' => 'WORKING', 'me' => ['id' => '6281199887766@c.us']], 200),
            '*/api/*/auth/qr*' => Http::response('png-qr-binary', 200, ['Content-Type' => 'image/png']),
        ]);

        $this->actingAs($user)->post('/devices', ['name' => 'WAHA Kantor'])
            ->assertRedirect(route('devices.index'))
            ->assertSessionHas('success');

        $device = Device::where('name', 'WAHA Kantor')->firstOrFail();
        $this->assertSame('scan_required', $device->status);
        $this->assertStringStartsWith('data:image/png;base64,', (string) $device->qr_code);

        $this->actingAs($user)->post("/devices/{$device->id}/check-status")
            ->assertRedirect(route('devices.index'))
            ->assertSessionHas('success');

        $device->refresh();
        $this->assertSame('connected', $device->status);
        $this->assertSame('6281199887766', $device->phone_number);
        $this->assertNull($device->qr_code);

        Http::assertSent(fn (Request $req) => $req->hasHeader('X-Api-Key'));
    }

    public function test_contact_verify_wa_and_auto_check_on_store_uses_waha_check_exists(): void
    {
        $user = User::factory()->create();

        Device::create([
            'user_id' => $user->id,
            'name' => 'WAHA Aktif',
            'phone_number' => '6281100001111',
            'session_id' => 'aero_waha_aktif',
            'status' => 'connected',
        ]);

        Http::fake([
            '*/api/contacts/check-exists*6281299990000*' => Http::response([
                'numberExists' => false,
                'chatId' => null,
            ], 200),
            '*/api/contacts/check-exists*6281288887777*' => Http::response([
                'numberExists' => true,
                'chatId' => '6281288887777@c.us',
            ], 200),
        ]);

        $this->actingAs($user)->post('/contacts', [
            'name' => 'Nomor Mati',
            'phone_number' => '081299990000',
        ])->assertRedirect(route('contacts.index'));

        $dead = Contact::where('name', 'Nomor Mati')->firstOrFail();
        $this->assertFalse((bool) $dead->is_valid_wa);

        $live = Contact::create([
            'user_id' => $user->id,
            'name' => 'Nomor Aktif',
            'phone_number' => '6281288887777',
            'is_valid_wa' => false,
        ]);

        $this->actingAs($user)->post("/contacts/{$live->id}/verify-wa")
            ->assertRedirect(route('contacts.index'))
            ->assertSessionHas('success', 'Nomor Nomor Aktif (+6281288887777) terdaftar di WhatsApp.');

        $this->assertTrue((bool) $live->fresh()->is_valid_wa);

        $nameless = Contact::create([
            'user_id' => $user->id,
            'name' => null,
            'phone_number' => '6281288887777',
            'is_valid_wa' => false,
        ]);

        $this->actingAs($user)->post("/contacts/{$nameless->id}/verify-wa")
            ->assertRedirect(route('contacts.index'))
            ->assertSessionHas('success', 'Nomor +6281288887777 terdaftar di WhatsApp.');
    }

    public function test_verify_wa_requires_connected_device(): void
    {
        $user = User::factory()->create();
        $contact = Contact::create([
            'user_id' => $user->id,
            'name' => 'Tanpa Device',
            'phone_number' => '6281200001234',
        ]);

        $this->actingAs($user)->from('/contacts')->post("/contacts/{$contact->id}/verify-wa")
            ->assertSessionHasErrors('wa_verify');
    }

    public function test_process_broadcast_job_sends_media_and_personalized_text_via_waha_and_records_logs(): void
    {
        Storage::fake('public');

        $device = Device::create([
            'name' => 'WAHA Pengirim',
            'phone_number' => '6281100002222',
            'session_id' => 'aero_sender_01',
            'status' => 'connected',
        ]);

        $group = Group::create(['name' => 'Pelanggan']);
        $c1 = Contact::create(['name' => 'Budi', 'phone_number' => '6281211110001', 'group_id' => $group->id]);
        $c2 = Contact::create(['name' => 'Siti', 'phone_number' => '6281211110002', 'group_id' => $group->id]);

        Storage::disk('public')->put('broadcasts/banner.png', 'fake-image-content');

        $broadcast = Broadcast::create([
            'device_id' => $device->id,
            'group_id' => $group->id,
            'name' => 'Promo WAHA',
            'message' => 'Halo {nama}, cek promo!',
            'attachment_path' => 'broadcasts/banner.png',
            'delay_seconds' => 60,
            'status' => 'pending',
            'total_recipients' => 2,
        ]);
        $broadcast->groups()->attach([$group->id]);
        $broadcast->attachments()->create([
            'file_path' => 'broadcasts/banner.png',
            'file_name' => 'banner.png',
            'mime_type' => 'image/png',
            'file_size' => 18,
        ]);

        Http::fake([
            '*/api/sendImage' => Http::response(['id' => ['_serialized' => 'true_msg_img']], 200),
            '*/api/sendText' => Http::sequence()
                ->push(['id' => ['_serialized' => 'true_msg_1']], 200)
                ->push(['message' => 'Number not on WhatsApp'], 400),
        ]);

        $job = new ProcessBroadcastJob($broadcast->id, sleepBetweenMessages: false);
        $job->handle(app(WhatsAppGatewayInterface::class));

        $broadcast->refresh();
        $this->assertSame('completed', $broadcast->status);
        $this->assertSame(1, $broadcast->sent_count);
        $this->assertSame(1, $broadcast->failed_count);

        $this->assertDatabaseHas('broadcast_logs', [
            'broadcast_id' => $broadcast->id,
            'contact_id' => $c1->id,
            'phone_number' => '6281211110001',
            'status' => 'sent',
        ]);

        $this->assertDatabaseHas('broadcast_logs', [
            'broadcast_id' => $broadcast->id,
            'contact_id' => $c2->id,
            'phone_number' => '6281211110002',
            'status' => 'failed',
            'error_message' => 'Number not on WhatsApp',
        ]);

        $this->assertSame(2, BroadcastLog::where('broadcast_id', $broadcast->id)->count());

        Http::assertSent(function (Request $req) {
            return str_ends_with($req->url(), '/api/sendText')
                && ($req['chatId'] ?? null) === '6281211110001@c.us'
                && ($req['text'] ?? null) === 'Halo Budi, cek promo!';
        });

        Http::assertSent(function (Request $req) {
            return str_ends_with($req->url(), '/api/sendImage')
                && ($req['file']['data'] ?? null) === base64_encode('fake-image-content')
                && !str_starts_with((string) ($req['file']['data'] ?? ''), 'data:');
        });
    }

    public function test_live_status_endpoint_refreshes_qr_and_auto_detects_connected_session(): void
    {
        config(['services.whatsapp.waha.core_only' => true]);
        $user = User::factory()->create();

        $device = Device::create([
            'user_id' => $user->id,
            'name' => 'Live QR Device',
            'session_id' => 'aero_live_qr',
            'status' => 'scan_required',
            'qr_code' => 'initial-token',
        ]);

        Http::fake([
            '*/api/sessions/default' => Http::sequence()
                ->push(['name' => 'default', 'status' => 'SCAN_QR_CODE'], 200)
                ->push(['name' => 'default', 'status' => 'WORKING', 'me' => ['id' => '6281277778888@c.us']], 200),
            '*/api/*/auth/qr*' => Http::response('fresh-png-bytes', 200, ['Content-Type' => 'image/png']),
        ]);

        $this->actingAs($user)
            ->getJson("/devices/{$device->id}/live-status")
            ->assertOk()
            ->assertJson([
                'ok' => true,
                'waha_offline' => false,
                'status' => 'scan_required',
            ])
            ->assertJsonPath('qr_src', 'data:image/png;base64,' . base64_encode('fresh-png-bytes'));

        $this->actingAs($user)
            ->getJson("/devices/{$device->id}/live-status")
            ->assertOk()
            ->assertJson([
                'ok' => true,
                'waha_offline' => false,
                'status' => 'connected',
                'phone_number' => '6281277778888',
            ]);

        $this->assertSame('connected', $device->fresh()->status);
    }

    public function test_adding_second_device_without_phone_in_waha_core_does_not_clone_first_device_number_or_disconnect_it(): void
    {
        config(['services.whatsapp.waha.core_only' => true]);
        $user = User::factory()->create();

        $first = Device::create([
            'user_id' => $user->id,
            'name' => 'CS Utama',
            'phone_number' => '6285927001324',
            'session_id' => 'aero_cs_01',
            'status' => 'connected',
            'last_active_at' => now(),
        ]);

        Http::fake([
            '*/api/sessions' => Http::response(['message' => 'Session already exists'], 422),
            '*/api/sessions/default' => Http::response(['name' => 'default', 'status' => 'WORKING', 'me' => ['id' => '6285927001324@c.us']], 200),
            '*/api/sessions/*/logout' => Http::response(['status' => 'STOPPED'], 200),
        ]);

        $this->actingAs($user)->post('/devices', ['name' => 'Marketing Baru'])
            ->assertRedirect(route('devices.index'))
            ->assertSessionHas('info');

        $second = Device::where('name', 'Marketing Baru')->firstOrFail();
        $this->assertNull($second->phone_number);
        $this->assertSame('disconnected', $second->status);

        $this->actingAs($user)->post("/devices/{$second->id}/refresh-qr")
            ->assertRedirect(route('devices.index'))
            ->assertSessionHas('info');

        $this->actingAs($user)->post("/devices/{$second->id}/check-status")
            ->assertRedirect(route('devices.index'))
            ->assertSessionHas('info');

        $this->actingAs($user)->getJson("/devices/{$second->id}/live-status")
            ->assertOk()
            ->assertJson([
                'ok' => true,
                'status' => 'disconnected',
                'phone_number' => null,
            ]);

        $this->assertNull($second->fresh()->phone_number);
        $this->assertSame('disconnected', $second->fresh()->status);

        $this->actingAs($user)->delete("/devices/{$second->id}")
            ->assertRedirect(route('devices.index'));

        Http::assertNothingSent();
        $this->assertSame('connected', $first->fresh()->status);
    }

    public function test_waha_plus_multi_session_rejects_cloning_duplicate_phone_number_from_gateway(): void
    {
        config(['services.whatsapp.waha.core_only' => false]);
        $user = User::factory()->create();

        Device::create([
            'user_id' => $user->id,
            'name' => 'CS Pertama',
            'phone_number' => '6285927001324',
            'session_id' => 'aero_cs_first',
            'status' => 'connected',
        ]);

        Http::fake([
            '*/api/sessions' => Http::response(['status' => 'WORKING'], 201),
            '*/api/sessions/*' => Http::response(['status' => 'WORKING', 'me' => ['id' => '6285927001324@c.us']], 200),
        ]);

        $this->actingAs($user)->post('/devices', ['name' => 'CS Kembar'])
            ->assertRedirect(route('devices.index'))
            ->assertSessionHas('info');

        $second = Device::where('name', 'CS Kembar')->firstOrFail();
        $this->assertNull($second->phone_number);
        $this->assertSame('disconnected', $second->status);
    }

    public function test_connect_button_blocks_unscanned_session_phone_mismatch_and_core_owner_conflict(): void
    {
        config(['services.whatsapp.waha.core_only' => true]);
        $user = User::factory()->create();

        $owner = Device::create([
            'user_id' => $user->id,
            'name' => 'Owner',
            'phone_number' => '6281111111111',
            'session_id' => 'aero_owner',
            'status' => 'scan_required',
        ]);

        Http::fake([
            '*/api/sessions/default' => Http::sequence()
                ->push(['name' => 'default', 'status' => 'SCAN_QR_CODE'], 200)
                ->push(['name' => 'default', 'status' => 'WORKING', 'me' => ['id' => '6281111111111@c.us']], 200)
                ->push(['name' => 'default', 'status' => 'WORKING', 'me' => ['id' => '6281111111111@c.us']], 200),
            '*/api/*/auth/qr*' => Http::response('qr-bytes', 200, ['Content-Type' => 'image/png']),
        ]);

        $this->actingAs($user)
            ->from('/devices')
            ->post("/devices/{$owner->id}/connect", ['phone_number' => '081111111111'])
            ->assertSessionHasErrors('phone_number');
        $this->assertSame('scan_required', $owner->fresh()->status);

        $this->actingAs($user)
            ->from('/devices')
            ->post("/devices/{$owner->id}/connect", ['phone_number' => '085999999999'])
            ->assertSessionHasErrors('phone_number');
        $this->assertSame('scan_required', $owner->fresh()->status);

        $this->actingAs($user)
            ->post("/devices/{$owner->id}/connect", ['phone_number' => '081111111111'])
            ->assertRedirect(route('devices.index'))
            ->assertSessionHas('success');
        $this->assertSame('connected', $owner->fresh()->status);

        $cs = Device::create([
            'user_id' => $user->id,
            'name' => 'CS',
            'session_id' => 'aero_cs',
            'status' => 'disconnected',
        ]);

        $this->actingAs($user)
            ->from('/devices')
            ->post("/devices/{$cs->id}/connect", ['phone_number' => '085999999999'])
            ->assertSessionHasErrors('phone_number');

        $this->assertSame('disconnected', $cs->fresh()->status);
        $this->assertNull($cs->fresh()->phone_number);
    }

    public function test_multi_session_mode_allows_multiple_devices_with_distinct_numbers_concurrently(): void
    {
        config(['services.whatsapp.waha.core_only' => false]);
        $user = User::factory()->create();

        $owner = Device::create([
            'user_id' => $user->id,
            'name' => 'Owner',
            'phone_number' => '6281111111111',
            'session_id' => 'aero_owner_multi',
            'status' => 'connected',
            'last_active_at' => now(),
        ]);

        Http::fake([
            '*/api/sessions' => Http::response(['status' => 'SCAN_QR_CODE'], 201),
            '*/api/sessions/aero_cs_*' => Http::sequence()
                ->push(['status' => 'SCAN_QR_CODE'], 200)
                ->push(['status' => 'WORKING', 'me' => ['id' => '6285927001324@c.us']], 200),
            '*/api/*/auth/qr*' => Http::response('cs-qr-png', 200, ['Content-Type' => 'image/png']),
        ]);

        $this->actingAs($user)->post('/devices', ['name' => 'CS'])
            ->assertRedirect(route('devices.index'))
            ->assertSessionHas('success');

        $cs = Device::where('name', 'CS')->firstOrFail();
        $this->assertSame('scan_required', $cs->status);
        $this->assertNull($cs->phone_number);
        $this->assertStringStartsWith('aero_cs_', $cs->session_id);

        $this->actingAs($user)->getJson("/devices/{$cs->id}/live-status")
            ->assertOk()
            ->assertJson([
                'ok' => true,
                'status' => 'connected',
                'phone_number' => '6285927001324',
            ]);

        $this->assertSame('connected', $owner->fresh()->status);
        $this->assertSame('connected', $cs->fresh()->status);
    }

    public function test_multi_session_duplicate_phone_disconnects_waha_and_refresh_qr_resets_session_to_scan_required(): void
    {
        config(['services.whatsapp.waha.core_only' => false]);
        $user = User::factory()->create();

        Device::create([
            'user_id' => $user->id,
            'name' => 'CS Pertama',
            'phone_number' => '6281912341234',
            'session_id' => 'aero_cs_first',
            'status' => 'connected',
        ]);

        $owner = Device::create([
            'user_id' => $user->id,
            'name' => 'Owner Kedua',
            'phone_number' => null,
            'session_id' => 'aero_owner_kedua',
            'status' => 'scan_required',
            'qr_code' => 'old-qr',
        ]);

        $getSessionCalls = 0;
        Http::fake(function (Request $req) use (&$getSessionCalls) {
            $url = $req->url();

            if ($req->method() === 'DELETE' && str_ends_with($url, '/api/sessions/aero_owner_kedua')) {
                return Http::response(['status' => 'DELETED'], 200);
            }
            if ($req->method() === 'GET' && str_ends_with($url, '/api/sessions/aero_owner_kedua')) {
                $getSessionCalls++;
                return $getSessionCalls === 1
                    ? Http::response(['status' => 'WORKING', 'me' => ['id' => '6281912341234@c.us']], 200)
                    : Http::response(['status' => 'SCAN_QR_CODE'], 200);
            }
            if (str_contains($url, '/logout') || str_contains($url, '/stop')) {
                return Http::response(['status' => 'STOPPED'], 200);
            }
            if ($req->method() === 'POST' && str_ends_with($url, '/api/sessions')) {
                return Http::response(['name' => 'aero_owner_kedua', 'status' => 'SCAN_QR_CODE'], 201);
            }
            if (str_contains($url, '/auth/qr')) {
                return Http::response('fresh-qr-after-reset', 200, ['Content-Type' => 'image/png']);
            }

            return Http::response([], 200);
        });

        $this->actingAs($user)->post("/devices/{$owner->id}/check-status")
            ->assertRedirect(route('devices.index'))
            ->assertSessionHas('info');

        $this->assertSame('disconnected', $owner->fresh()->status);
        $this->assertNull($owner->fresh()->phone_number);

        Http::assertSent(fn (Request $req) => $req->method() === 'POST' && str_ends_with($req->url(), '/api/sessions/aero_owner_kedua/logout'));
        Http::assertSent(fn (Request $req) => $req->method() === 'DELETE' && str_ends_with($req->url(), '/api/sessions/aero_owner_kedua'));

        $this->actingAs($user)->post("/devices/{$owner->id}/refresh-qr")
            ->assertRedirect(route('devices.index'))
            ->assertSessionHas('success');

        $owner->refresh();
        $this->assertSame('scan_required', $owner->status);
        $this->assertSame('data:image/png;base64,' . base64_encode('fresh-qr-after-reset'), $owner->qr_code);
    }

    public function test_contact_verify_wa_falls_back_to_other_connected_device_and_syncs_expired_session(): void
    {
        config(['services.whatsapp.waha.core_only' => false]);
        $user = User::factory()->create();

        $expiredDevice = Device::create([
            'user_id' => $user->id,
            'name' => 'CS Expired',
            'phone_number' => '6281912341232',
            'session_id' => 'aero_cs_expired',
            'status' => 'connected',
            'last_active_at' => now(),
        ]);

        $healthyDevice = Device::create([
            'user_id' => $user->id,
            'name' => 'Owner Sehat',
            'phone_number' => '6281912341233',
            'session_id' => 'aero_owner_healthy',
            'status' => 'connected',
            'last_active_at' => now()->subMinute(),
        ]);

        $contact = Contact::create([
            'user_id' => $user->id,
            'name' => 'Calon Klien',
            'phone_number' => '6281234567890',
            'is_valid_wa' => false,
        ]);

        Http::fake([
            '*/api/contacts/check-exists*session=aero_cs_expired*' => Http::response(['message' => 'Session status is not as expected'], 422),
            '*/api/sessions/aero_cs_expired' => Http::response(['status' => 'SCAN_QR_CODE'], 200),
            '*/api/*/auth/qr*' => Http::response('new-qr-for-expired', 200, ['Content-Type' => 'image/png']),
            '*/api/contacts/check-exists*session=aero_owner_healthy*' => Http::response([
                'numberExists' => true,
                'chatId' => '6281234567890@c.us',
            ], 200),
        ]);

        $this->actingAs($user)->post("/contacts/{$contact->id}/verify-wa")
            ->assertRedirect(route('contacts.index'))
            ->assertSessionHas('success');

        $this->assertTrue((bool) $contact->fresh()->is_valid_wa);
        $this->assertSame('scan_required', $expiredDevice->fresh()->status);
        $this->assertSame('connected', $healthyDevice->fresh()->status);
    }

    public function test_broadcast_job_sends_video_via_send_video_and_pdf_via_send_file_with_raw_base64(): void
    {
        Storage::fake('public');

        $device = Device::create([
            'name' => 'WAHA Media',
            'phone_number' => '6281100003333',
            'session_id' => 'aero_media_01',
            'status' => 'connected',
        ]);

        $contact = Contact::create(['name' => 'Nadia', 'phone_number' => '6281299991111']);

        Storage::disk('public')->put('broadcasts/clip.mp4', 'fake-mp4-binary');
        Storage::disk('public')->put('broadcasts/brosur.pdf', '%PDF-1.4 fake-pdf');

        $broadcast = Broadcast::create([
            'device_id' => $device->id,
            'name' => 'Video dan PDF',
            'message' => 'Halo {nama}',
            'delay_seconds' => 60,
            'status' => 'pending',
            'total_recipients' => 1,
        ]);
        $broadcast->contacts()->attach([$contact->id]);
        $broadcast->attachments()->create([
            'file_path' => 'broadcasts/clip.mp4',
            'file_name' => 'clip.mp4',
            'mime_type' => 'application/octet-stream',
            'file_size' => 15,
        ]);
        $broadcast->attachments()->create([
            'file_path' => 'broadcasts/brosur.pdf',
            'file_name' => 'brosur.pdf',
            'mime_type' => 'application/pdf',
            'file_size' => 17,
        ]);

        Http::fake([
            '*/api/sendVideo' => Http::response(['id' => ['_serialized' => 'vid_1']], 200),
            '*/api/sendFile' => Http::response(['id' => ['_serialized' => 'file_1']], 200),
            '*/api/sendText' => Http::response(['id' => ['_serialized' => 'txt_1']], 200),
        ]);

        $job = new ProcessBroadcastJob($broadcast->id, sleepBetweenMessages: false);
        $job->handle(app(WhatsAppGatewayInterface::class));

        $this->assertSame('completed', $broadcast->fresh()->status);

        Http::assertSent(function (Request $req) {
            return str_ends_with($req->url(), '/api/sendVideo')
                && ($req['file']['mimetype'] ?? null) === 'video/mp4'
                && ($req['file']['filename'] ?? null) === 'clip.mp4'
                && ($req['file']['data'] ?? null) === base64_encode('fake-mp4-binary');
        });

        Http::assertSent(function (Request $req) {
            return str_ends_with($req->url(), '/api/sendFile')
                && ($req['file']['mimetype'] ?? null) === 'application/pdf'
                && ($req['file']['filename'] ?? null) === 'brosur.pdf'
                && ($req['file']['data'] ?? null) === base64_encode('%PDF-1.4 fake-pdf');
        });
    }
}
