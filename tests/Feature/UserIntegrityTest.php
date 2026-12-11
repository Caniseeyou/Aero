<?php

namespace Tests\Feature;

use App\Models\Broadcast;
use App\Models\Contact;
use App\Models\Device;
use App\Models\Group;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class UserIntegrityTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_registration_creates_active_standard_user_and_ignores_role_escalation(): void
    {
        $this->post('/register', [
            'name' => 'Pengguna Baru',
            'email' => 'baru@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'dev',
            'is_active' => false,
        ])->assertRedirect(route('login'));

        $user = User::where('email', 'baru@example.com')->firstOrFail();
        $this->assertSame(User::ROLE_USER, $user->role);
        $this->assertTrue($user->is_active);
    }

    public function test_multi_tenant_isolation_and_anti_idor_across_devices_contacts_groups_and_broadcasts(): void
    {
        Queue::fake();
        config(['services.whatsapp.waha.core_only' => false]);

        $alice = User::factory()->create(['name' => 'Alice']);
        $bob = User::factory()->create(['name' => 'Bob']);

        $aliceDevice = Device::create([
            'user_id' => $alice->id,
            'name' => 'CS Utama',
            'phone_number' => '6281111111111',
            'session_id' => 'aero_alice_1',
            'status' => 'connected',
        ]);
        $aliceGroup = Group::create(['user_id' => $alice->id, 'name' => 'VIP']);
        $aliceContact = Contact::create([
            'user_id' => $alice->id,
            'group_id' => $aliceGroup->id,
            'name' => 'Pelanggan Alice',
            'phone_number' => '6281200001111',
        ]);
        $aliceBroadcast = Broadcast::create([
            'user_id' => $alice->id,
            'device_id' => $aliceDevice->id,
            'name' => 'Promo Rahasia Alice',
            'message' => 'Halo',
            'delay_seconds' => 60,
            'status' => 'draft',
            'total_recipients' => 1,
        ]);

        // Bob tidak melihat data Alice di Dashboard, Header, Devices, Contacts, maupun Broadcasts
        $this->actingAs($bob)->get('/dashboard')
            ->assertOk()
            ->assertSee('WhatsApp Terputus')
            ->assertDontSee('CS Utama')
            ->assertDontSee('Promo Rahasia Alice');

        $this->actingAs($bob)->get('/devices')->assertOk()->assertDontSee('CS Utama');
        $this->actingAs($bob)->get('/contacts')->assertOk()->assertDontSee('Pelanggan Alice')->assertDontSee('VIP');
        $this->actingAs($bob)->get('/broadcasts')->assertOk()->assertDontSee('Promo Rahasia Alice');

        // Bob diblokir (403) saat mencoba mengakses/mengubah resource milik Alice (Anti-IDOR)
        $this->actingAs($bob)->put("/devices/{$aliceDevice->id}", ['name' => 'Hack'])->assertForbidden();
        $this->actingAs($bob)->getJson("/devices/{$aliceDevice->id}/live-status")->assertForbidden();
        $this->actingAs($bob)->delete("/devices/{$aliceDevice->id}")->assertForbidden();
        $this->actingAs($bob)->put("/contacts/{$aliceContact->id}", ['name' => 'Hack', 'phone_number' => '081200001111'])->assertForbidden();
        $this->actingAs($bob)->delete("/contacts/{$aliceContact->id}")->assertForbidden();
        $this->actingAs($bob)->delete("/groups/{$aliceGroup->id}")->assertForbidden();
        $this->actingAs($bob)->post("/broadcasts/{$aliceBroadcast->id}/send")->assertForbidden();
        $this->actingAs($bob)->delete("/broadcasts/{$aliceBroadcast->id}")->assertForbidden();

        // Bob tidak bisa memakai device / grup / kontak Alice saat membuat broadcast
        $this->actingAs($bob)->from('/broadcasts/create')->post('/broadcasts', [
            'name' => 'IDOR Broadcast',
            'device_id' => $aliceDevice->id,
            'contact_ids' => [$aliceContact->id],
            'message' => 'Test',
        ])->assertSessionHasErrors(['device_id', 'contact_ids.0']);

        // Bob boleh punya grup dan perangkat bernama sama serta kontak dengan nomor telepon sama
        $this->actingAs($bob)->post('/groups', ['name' => 'VIP'])->assertRedirect(route('contacts.index'));
        $this->actingAs($bob)->post('/contacts', ['name' => 'Pelanggan Bob', 'phone_number' => '081200001111'])->assertRedirect(route('contacts.index'));

        Http::fake([
            '*/api/sessions' => Http::response(['status' => 'SCAN_QR_CODE'], 201),
            '*/api/sessions/*' => Http::response(['status' => 'SCAN_QR_CODE'], 200),
            '*/api/*/auth/qr*' => Http::response('qr', 200, ['Content-Type' => 'image/png']),
        ]);

        // Bob boleh menamai perangkatnya 'CS Utama', TAPI nomor WhatsApp perangkat tetap unik global (6281111111111 ditolak)
        $this->actingAs($bob)->from('/devices')->post('/devices', [
            'name' => 'CS Utama',
            'phone_number' => '081111111111',
        ])->assertSessionHasErrors('phone_number');

        $this->actingAs($bob)->post('/devices', [
            'name' => 'CS Utama',
            'phone_number' => '085555555555',
        ])->assertRedirect(route('devices.index'));

        // Hapus Semua Grup oleh Bob TIDAK menghapus grup milik Alice
        $this->actingAs($bob)->delete('/groups/all')->assertRedirect(route('contacts.index'));
        $this->assertDatabaseHas('groups', ['id' => $aliceGroup->id, 'user_id' => $alice->id]);
    }

    public function test_role_hierarchy_dev_admin_user_and_inactive_user_lockout(): void
    {
        $dev = User::factory()->dev()->create(['name' => 'Maha Dev']);
        $admin = User::factory()->admin()->create(['name' => 'Admin Kantor']);
        $otherAdmin = User::factory()->admin()->create(['name' => 'Admin Lain']);
        $member = User::factory()->create(['name' => 'Member Biasa']);

        // 1. User biasa ditolak (403) dari seluruh route Kelola User & tidak melihat menu Kelola User
        $this->actingAs($member)->get('/dashboard')->assertOk()->assertDontSee('Kelola User');
        $this->actingAs($member)->get('/users')->assertForbidden();
        $this->actingAs($member)->post('/users', [
            'name' => 'Illegal',
            'email' => 'illegal@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertForbidden();

        // 2. Admin bisa mengelola user biasa, TAPI tidak bisa ubah role, tidak melihat akun/role dev, dan tidak bisa sentuh admin/dev
        $this->actingAs($admin)->get('/users')
            ->assertOk()
            ->assertSee('Kelola User')
            ->assertDontSee($dev->email)
            ->assertDontSee('value="dev"', false);
        $this->actingAs($admin)->get('/users?role=dev')
            ->assertOk()
            ->assertDontSee($dev->email);

        $this->actingAs($admin)->post('/users', [
            'name' => 'User Buatan Admin',
            'email' => 'buatan@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'user',
        ])->assertRedirect(route('users.index'));

        // Admin mencoba buat akun role admin -> 403
        $this->actingAs($admin)->post('/users', [
            'name' => 'Admin Ilegal',
            'email' => 'adminilegal@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'admin',
        ])->assertForbidden();

        // Admin mencoba ubah role -> 403
        $this->actingAs($admin)->patch("/users/{$member->id}/role", ['role' => 'admin'])->assertForbidden();

        // Admin mencoba nonaktifkan / hapus admin lain atau dev -> 403
        $this->actingAs($admin)->patch("/users/{$otherAdmin->id}/toggle-status")->assertForbidden();
        $this->actingAs($admin)->delete("/users/{$dev->id}")->assertForbidden();

        // Admin menonaktifkan member biasa -> berhasil
        $this->actingAs($admin)->patch("/users/{$member->id}/toggle-status")
            ->assertRedirect(route('users.index'));
        $this->assertFalse($member->fresh()->is_active);

        // Akun nonaktif tidak bisa login dan jika sedang login otomatis dikeluarkan middleware active
        auth()->logout();
        $this->post('/login', [
            'email' => $member->email,
            'password' => 'password',
        ])->assertSessionHasErrors('email');

        $this->actingAs($member->fresh())->get('/dashboard')->assertRedirect(route('login'));
        $this->assertGuest();

        // 3. Developer (Maha Admin) bisa mengangkat user -> admin, mengelola admin lain, dan melihat statistik global
        // Akun dan filter role Developer disembunyikan dari Kelola User bagi siapa saja
        $this->actingAs($dev)->get('/users')
            ->assertOk()
            ->assertSee('Perangkat Global')
            ->assertSee($admin->email)
            ->assertViewHas('users', fn ($users) => !$users->contains('id', $dev->id))
            ->assertDontSee('Terlindungi')
            ->assertDontSee('value="dev"', false);

        $this->actingAs($dev)->patch("/users/{$member->id}/role", ['role' => 'admin'])
            ->assertRedirect(route('users.index'));
        $this->assertSame(User::ROLE_ADMIN, $member->fresh()->role);

        // Developer terakhir tidak bisa diturunkan rolenya atau dihapus dari Kelola User maupun Profile
        $this->actingAs($dev)->from('/users')->patch("/users/{$dev->id}/role", ['role' => 'user'])
            ->assertSessionHasErrors('role');
        $this->actingAs($dev)->from('/users')->delete("/users/{$dev->id}")
            ->assertSessionHasErrors('user');
        $this->actingAs($dev)->from('/profile')->delete('/profile', ['password' => 'password'])
            ->assertSessionHasErrorsIn('userDeletion', 'password');
        $this->assertSame(User::ROLE_DEV, $dev->fresh()->role);

        // Developer bisa menghapus akun admin lain
        $this->actingAs($dev)->delete("/users/{$otherAdmin->id}")
            ->assertRedirect(route('users.index'));
        $this->assertDatabaseMissing('users', ['id' => $otherAdmin->id]);
    }

    public function test_password_reset_permissions_from_user_management(): void
    {
        $dev = User::factory()->create(['role' => User::ROLE_DEV]);
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $otherAdmin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $member = User::factory()->create(['role' => User::ROLE_USER]);

        // User biasa ditolak (403)
        $this->actingAs($member)->patch("/users/{$admin->id}/reset-password", [
            'password' => 'newpass1234',
            'password_confirmation' => 'newpass1234',
        ])->assertForbidden();

        // Admin bisa reset password user biasa
        $this->actingAs($admin)->patch("/users/{$member->id}/reset-password", [
            'password' => 'memberbarupass',
            'password_confirmation' => 'memberbarupass',
        ])->assertRedirect(route('users.index'));
        $this->assertTrue(Hash::check('memberbarupass', $member->fresh()->password));

        // Admin ditolak (403) saat mereset password admin lain atau dev
        $this->actingAs($admin)->patch("/users/{$otherAdmin->id}/reset-password", [
            'password' => 'hackedpass12',
            'password_confirmation' => 'hackedpass12',
        ])->assertForbidden();

        $this->actingAs($admin)->patch("/users/{$dev->id}/reset-password", [
            'password' => 'hackedpass12',
            'password_confirmation' => 'hackedpass12',
        ])->assertForbidden();

        // Developer bisa reset password admin lain
        $this->actingAs($dev)->patch("/users/{$otherAdmin->id}/reset-password", [
            'password' => 'adminbarupass',
            'password_confirmation' => 'adminbarupass',
        ])->assertRedirect(route('users.index'));
        $this->assertTrue(Hash::check('adminbarupass', $otherAdmin->fresh()->password));

        // Developer tidak bisa mereset password dev dari Kelola User (diarahkan ke Profil)
        $this->actingAs($dev)->from('/users')->patch("/users/{$dev->id}/reset-password", [
            'password' => 'devbarupass1',
            'password_confirmation' => 'devbarupass1',
        ])->assertSessionHasErrors('password');

        // Validasi konfirmasi password gagal
        $this->actingAs($dev)->from('/users')->patch("/users/{$member->id}/reset-password", [
            'password' => 'sandicocok1',
            'password_confirmation' => 'sandibeda1',
        ])->assertSessionHasErrors('password');
    }
}
