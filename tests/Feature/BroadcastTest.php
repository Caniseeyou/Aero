<?php

namespace Tests\Feature;

use App\Jobs\ProcessBroadcastJob;
use App\Models\Broadcast;
use App\Models\BroadcastAttachment;
use App\Models\Contact;
use App\Models\Device;
use App\Models\Group;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BroadcastTest extends TestCase
{
    use RefreshDatabase;

    private function createDevice(?User $user = null): Device
    {
        return Device::create([
            'user_id' => $user?->id,
            'name' => 'CS Utama',
            'phone_number' => '6281100009999',
            'session_id' => 'sess-' . uniqid(),
            'status' => 'connected',
        ]);
    }

    public function test_broadcast_create_and_deduplicates_overlapping_group_and_individual_recipients(): void
    {
        Queue::fake();

        $user = User::factory()->create();
        $device = $this->createDevice($user);
        $group = Group::create(['user_id' => $user->id, 'name' => 'Promo Group']);

        $c1 = Contact::create(['user_id' => $user->id, 'name' => 'Satu', 'phone_number' => '6281200000001', 'group_id' => $group->id]);
        Contact::create(['user_id' => $user->id, 'name' => 'Dua', 'phone_number' => '6281200000002', 'group_id' => $group->id]);
        $c3 = Contact::create(['user_id' => $user->id, 'name' => 'Tiga', 'phone_number' => '6281200000003', 'group_id' => null]);

        $response = $this->actingAs($user)->post('/broadcasts', [
            'name' => 'Campaign Anti Dobel',
            'device_id' => $device->id,
            'group_ids' => [$group->id],
            'contact_ids' => [$c1->id, $c3->id],
            'message' => 'Halo {nama}',
            'delay_seconds' => 60,
            'action' => 'send',
        ]);

        $response->assertRedirect(route('broadcasts.index'));

        $broadcast = Broadcast::firstOrFail();
        $this->assertSame('pending', $broadcast->status);
        $this->assertSame(3, $broadcast->total_recipients);
        $this->assertCount(1, $broadcast->groups);
        $this->assertCount(2, $broadcast->contacts);
        Queue::assertPushed(ProcessBroadcastJob::class, fn ($job) => $job->broadcastId === $broadcast->id);
    }

    public function test_broadcast_handles_null_delay_and_rejects_invalid_targets_or_negative_delay(): void
    {
        $user = User::factory()->create();
        $device = $this->createDevice($user);
        $contact = Contact::create(['user_id' => $user->id, 'name' => 'Target', 'phone_number' => '6281200000010']);

        $this->actingAs($user)->from('/broadcasts/create')->post('/broadcasts', [
            'name' => 'Tanpa Target',
            'device_id' => $device->id,
            'message' => 'Pesan tes',
        ])->assertSessionHasErrors('targets');

        $this->actingAs($user)->from('/broadcasts/create')->post('/broadcasts', [
            'name' => 'Delay Negatif',
            'device_id' => $device->id,
            'contact_ids' => [$contact->id],
            'message' => 'Pesan tes',
            'delay_seconds' => -5,
        ])->assertSessionHasErrors('delay_seconds');

        $this->actingAs($user)->post('/broadcasts', [
            'name' => 'Delay Kosong',
            'device_id' => $device->id,
            'contact_ids' => [$contact->id],
            'message' => 'Pesan tes',
            'delay_seconds' => null,
            'action' => 'draft',
        ])->assertRedirect(route('broadcasts.index'));

        $broadcast = Broadcast::where('name', 'Delay Kosong')->firstOrFail();
        $this->assertSame('draft', $broadcast->status);
        $this->assertSame(60, $broadcast->delay_seconds);
    }

    public function test_draft_can_be_sent_to_pending_queue(): void
    {
        Queue::fake();

        $user = User::factory()->create();
        $device = $this->createDevice($user);
        $contact = Contact::create(['user_id' => $user->id, 'name' => 'Penerima Draft', 'phone_number' => '6281200008888']);

        $draft = Broadcast::create([
            'user_id' => $user->id,
            'device_id' => $device->id,
            'name' => 'Draft Uji',
            'message' => 'Isi draft',
            'delay_seconds' => 30,
            'status' => 'draft',
            'total_recipients' => 1,
        ]);
        $draft->contacts()->attach([$contact->id]);

        $this->actingAs($user)
            ->post("/broadcasts/{$draft->id}/send")
            ->assertRedirect(route('broadcasts.index'))
            ->assertSessionHas('success');

        $this->assertSame('pending', $draft->fresh()->status);
        Queue::assertPushed(ProcessBroadcastJob::class, fn ($job) => $job->broadcastId === $draft->id);
    }

    public function test_broadcast_attachments_duplicate_max_limit_and_cleanup_on_destroy(): void
    {
        Queue::fake();
        Storage::fake('public');

        $user = User::factory()->create();
        $device = $this->createDevice($user);
        $contact = Contact::create(['user_id' => $user->id, 'name' => 'Lampiran User', 'phone_number' => '6281200000099']);

        $file1 = UploadedFile::fake()->create('promo1.jpg', 100, 'image/jpeg');
        $file2 = UploadedFile::fake()->create('katalog.pdf', 120, 'application/pdf');

        $this->actingAs($user)->post('/broadcasts', [
            'name' => 'Promo Awal',
            'device_id' => $device->id,
            'contact_ids' => [$contact->id],
            'message' => 'Cek lampiran',
            'delay_seconds' => 60,
            'attachments' => [$file1, $file2],
            'action' => 'send',
        ])->assertRedirect(route('broadcasts.index'));

        $original = Broadcast::firstOrFail();
        $original->update(['status' => 'completed']);
        $this->assertCount(2, $original->attachments);
        foreach ($original->attachments as $att) {
            Storage::disk('public')->assertExists($att->file_path);
        }

        $this->actingAs($user)
            ->get("/broadcasts/{$original->id}/duplicate")
            ->assertOk()
            ->assertSee('Promo Awal (Ulang)')
            ->assertSee('promo1.jpg')
            ->assertDontSee('Pilih Semua');

        Contact::create(['user_id' => $user->id, 'name' => 'Lampiran User 2', 'phone_number' => '6281200000100']);
        $this->actingAs($user)
            ->get('/broadcasts/create')
            ->assertOk()
            ->assertSee('Pilih Semua');

        $nineFiles = [];
        for ($i = 0; $i < 9; $i++) {
            $nineFiles[] = UploadedFile::fake()->create("extra{$i}.txt", 10);
        }
        $this->actingAs($user)
            ->from("/broadcasts/{$original->id}/duplicate")
            ->post('/broadcasts', [
                'name' => 'Over Limit',
                'device_id' => $device->id,
                'contact_ids' => [$contact->id],
                'message' => 'Tes limit',
                'keep_attachment_ids' => $original->attachments->pluck('id')->all(),
                'attachments' => $nineFiles,
            ])
            ->assertSessionHasErrors('attachments');

        $keptId = $original->attachments->first()->id;
        $this->actingAs($user)->post('/broadcasts', [
            'name' => 'Promo Awal (Ulang)',
            'device_id' => $device->id,
            'contact_ids' => [$contact->id],
            'message' => 'Cek lampiran',
            'delay_seconds' => 60,
            'keep_attachment_ids' => [$keptId],
            'action' => 'send',
        ])->assertRedirect(route('broadcasts.index'));

        $cloned = Broadcast::where('name', 'Promo Awal (Ulang)')->firstOrFail();
        $this->assertCount(1, $cloned->attachments);
        $clonedPath = $cloned->attachments->first()->file_path;
        $originalPath = BroadcastAttachment::findOrFail($keptId)->file_path;
        $this->assertNotSame($originalPath, $clonedPath);
        Storage::disk('public')->assertExists($clonedPath);

        $this->actingAs($user)->delete("/broadcasts/{$cloned->id}")
            ->assertRedirect(route('broadcasts.index'));

        Storage::disk('public')->assertMissing($clonedPath);
        Storage::disk('public')->assertExists($originalPath);
    }

    public function test_broadcast_history_search_and_status_filter(): void
    {
        $user = User::factory()->create();
        $device = $this->createDevice($user);

        Broadcast::create([
            'user_id' => $user->id,
            'device_id' => $device->id,
            'name' => 'Flash Sale',
            'message' => 'A',
            'delay_seconds' => 60,
            'status' => 'completed',
        ]);

        Broadcast::create([
            'user_id' => $user->id,
            'device_id' => $device->id,
            'name' => 'Info Maintenance',
            'message' => 'B',
            'delay_seconds' => 60,
            'status' => 'draft',
        ]);

        $this->actingAs($user)->get('/broadcasts?status=draft')
            ->assertOk()
            ->assertSee('Info Maintenance')
            ->assertDontSee('Flash Sale');

        $this->actingAs($user)->get('/broadcasts?search=Flash')
            ->assertOk()
            ->assertSee('Flash Sale')
            ->assertDontSee('Info Maintenance');
    }

    public function test_broadcast_live_status_and_json_send_draft_return_realtime_progress(): void
    {
        Queue::fake();

        $user = User::factory()->create();
        $device = $this->createDevice($user);
        $contact = Contact::create(['user_id' => $user->id, 'name' => 'Galih', 'phone_number' => '6285927001324']);
        $contact2 = Contact::create(['user_id' => $user->id, 'name' => 'Bima', 'phone_number' => '6285927001325']);

        $draft = Broadcast::create([
            'user_id' => $user->id,
            'device_id' => $device->id,
            'name' => 'Spooky',
            'message' => 'Halo',
            'delay_seconds' => 60,
            'status' => 'draft',
            'total_recipients' => 2,
            'sent_count' => 0,
            'failed_count' => 0,
        ]);
        $draft->contacts()->attach([$contact->id, $contact2->id]);

        $this->actingAs($user)
            ->postJson("/broadcasts/{$draft->id}/send")
            ->assertOk()
            ->assertJson([
                'ok' => true,
                'broadcast' => [
                    'id' => $draft->id,
                    'status' => 'pending',
                    'status_label' => 'Pending',
                    'sent_count' => 0,
                    'total_recipients' => 2,
                    'percent' => 0,
                ],
            ]);

        Queue::assertPushed(ProcessBroadcastJob::class, fn ($job) => $job->broadcastId === $draft->id);

        $draft->update(['status' => 'sending', 'sent_count' => 1]);
        $draft->logs()->create([
            'contact_id' => $contact->id,
            'phone_number' => $contact->phone_number,
            'status' => 'sent',
            'sent_at' => now(),
        ]);

        $this->actingAs($user)
            ->getJson("/broadcasts/live-status?ids={$draft->id}")
            ->assertOk()
            ->assertJsonPath("broadcasts.{$draft->id}.status", 'sending')
            ->assertJsonPath("broadcasts.{$draft->id}.status_label", 'Sending')
            ->assertJsonPath("broadcasts.{$draft->id}.sent_count", 1)
            ->assertJsonPath("broadcasts.{$draft->id}.total_recipients", 2)
            ->assertJsonPath("broadcasts.{$draft->id}.percent", 50)
            ->assertJsonPath("broadcasts.{$draft->id}.logs.0.phone", '6285927001324');
    }

    public function test_cannot_send_broadcast_using_disconnected_device_but_can_save_as_draft(): void
    {
        Queue::fake();

        $user = User::factory()->create();
        $disconnectedDevice = Device::create([
            'user_id' => $user->id,
            'name' => 'Device Putus',
            'session_id' => 'sess-putus-01',
            'status' => 'disconnected',
        ]);
        $contact = Contact::create(['user_id' => $user->id, 'name' => 'Galih', 'phone_number' => '6285927001324']);

        $this->actingAs($user)
            ->from('/broadcasts/create')
            ->post('/broadcasts', [
                'name' => 'Gagal Putus',
                'device_id' => $disconnectedDevice->id,
                'contact_ids' => [$contact->id],
                'message' => 'Halo',
                'action' => 'send',
            ])
            ->assertSessionHasErrors('device_id');

        $this->assertDatabaseCount('broadcasts', 0);

        $this->actingAs($user)
            ->post('/broadcasts', [
                'name' => 'Draft Putus',
                'device_id' => $disconnectedDevice->id,
                'contact_ids' => [$contact->id],
                'message' => 'Halo',
                'action' => 'draft',
            ])
            ->assertRedirect(route('broadcasts.index'));

        $draft = Broadcast::where('name', 'Draft Putus')->firstOrFail();
        $this->assertSame('draft', $draft->status);

        $this->actingAs($user)
            ->postJson("/broadcasts/{$draft->id}/send")
            ->assertStatus(422)
            ->assertJson(['ok' => false]);

        $this->actingAs($user)
            ->from('/broadcasts')
            ->post("/broadcasts/{$draft->id}/send")
            ->assertSessionHasErrors('device_id');

        $this->assertSame('draft', $draft->fresh()->status);
        Queue::assertNothingPushed();
    }

    public function test_process_broadcast_job_cleans_up_spacing_when_contact_has_no_name(): void
    {
        $device = $this->createDevice();
        $contact = Contact::create(['name' => null, 'phone_number' => '6281200001234']);

        $broadcast = Broadcast::create([
            'device_id' => $device->id,
            'name' => 'Template Tanpa Nama',
            'message' => "Halo {nama}, cek promo hari ini!\n\nTerima kasih {nama} .",
            'delay_seconds' => 60,
            'status' => 'pending',
            'total_recipients' => 1,
        ]);
        $broadcast->contacts()->attach([$contact->id]);

        \Illuminate\Support\Facades\Http::fake([
            '*/api/sendText' => \Illuminate\Support\Facades\Http::response(['id' => ['_serialized' => 'msg_clean_1']], 200),
        ]);

        $job = new ProcessBroadcastJob($broadcast->id, sleepBetweenMessages: false);
        $job->handle(app(\App\Services\WhatsApp\WhatsAppGatewayInterface::class));

        \Illuminate\Support\Facades\Http::assertSent(function (\Illuminate\Http\Client\Request $req) {
            return str_ends_with($req->url(), '/api/sendText')
                && ($req['text'] ?? null) === "Halo, cek promo hari ini!\n\nTerima kasih.";
        });
    }

    public function test_cannot_send_to_empty_group_and_send_draft_resyncs_or_rejects_empty_recipients(): void
    {
        Queue::fake();

        $user = User::factory()->create();
        $device = $this->createDevice($user);
        $emptyGroup = Group::create(['user_id' => $user->id, 'name' => 'Grup Kosong']);
        $activeGroup = Group::create(['user_id' => $user->id, 'name' => 'Grup Berisi']);
        $c1 = Contact::create(['user_id' => $user->id, 'name' => 'Satu', 'phone_number' => '6281200001111', 'group_id' => $activeGroup->id]);

        $this->actingAs($user)
            ->from('/broadcasts/create')
            ->post('/broadcasts', [
                'name' => 'Kirim Ke Kosong',
                'device_id' => $device->id,
                'group_ids' => [$emptyGroup->id],
                'message' => 'Halo',
                'action' => 'send',
            ])
            ->assertSessionHasErrors('targets');

        $this->actingAs($user)
            ->post('/broadcasts', [
                'name' => 'Draft Sinkron',
                'device_id' => $device->id,
                'group_ids' => [$activeGroup->id],
                'message' => 'Halo',
                'action' => 'draft',
            ])
            ->assertRedirect(route('broadcasts.index'));

        $draft = Broadcast::where('name', 'Draft Sinkron')->firstOrFail();
        $this->assertSame(1, $draft->total_recipients);

        $c2 = Contact::create(['user_id' => $user->id, 'name' => 'Dua', 'phone_number' => '6281200002222', 'group_id' => $activeGroup->id]);

        $this->actingAs($user)
            ->postJson("/broadcasts/{$draft->id}/send")
            ->assertOk()
            ->assertJsonPath('broadcast.total_recipients', 2);

        $draftEmpty = Broadcast::create([
            'user_id' => $user->id,
            'device_id' => $device->id,
            'name' => 'Draft Kosong',
            'message' => 'Halo',
            'delay_seconds' => 60,
            'status' => 'draft',
            'total_recipients' => 2,
        ]);
        $draftEmpty->contacts()->attach([$c1->id, $c2->id]);
        $c1->delete();
        $c2->delete();

        $this->actingAs($user)
            ->postJson("/broadcasts/{$draftEmpty->id}/send")
            ->assertStatus(422)
            ->assertJson(['ok' => false]);
        $this->assertSame('draft', $draftEmpty->fresh()->status);
    }

    public function test_broadcast_create_page_provides_clickable_nama_variable_insert_button(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/broadcasts/create')
            ->assertOk()
            ->assertSee("insertVariable('{nama}')", false)
            ->assertSee('x-ref="messageInput"', false);
    }
}
