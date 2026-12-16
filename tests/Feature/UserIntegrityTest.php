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

        $this->actingAs($bob)->get('/dashboard')
            ->assertOk()
            ->assertSee('WhatsApp Terputus')
            ->assertDontSee('CS Utama')
            ->assertDontSee('Promo Rahasia Alice');

        $this->actingAs($bob)->get('/devices')->assertOk()->assertDontSee('CS Utama');
        $this->actingAs($bob)->get('/contacts')->assertOk()->assertDontSee('Pelanggan Alice')->assertDontSee('VIP');
        $this->actingAs($bob)->get('/broadcasts')->assertOk()->assertDontSee('Promo Rahasia Alice');

        $this->actingAs($bob)->put("/devices/{$aliceDevice->id}", ['name' => 'Hack'])->assertForbidden();
        $this->actingAs($bob)->getJson("/devices/{$aliceDevice->id}/live-status")->assertForbidden();
        $this->actingAs($bob)->delete("/devices/{$aliceDevice->id}")->assertForbidden();
        $this->actingAs($bob)->put("/contacts/{$aliceContact->id}", ['name' => 'Hack', 'phone_number' => '081200001111'])->assertForbidden();
        $this->actingAs($bob)->delete("/contacts/{$aliceContact->id}")->assertForbidden();
        $this->actingAs($bob)->delete("/groups/{$aliceGroup->id}")->assertForbidden();
        $this->actingAs($bob)->post("/broadcasts/{$aliceBroadcast->id}/send")->assertForbidden();
        $this->actingAs($bob)->delete("/broadcasts/{$aliceBroadcast->id}")->assertForbidden();

        $this->actingAs($bob)->from('/broadcasts/create')->post('/broadcasts', [
            'name' => 'IDOR Broadcast',
            'device_id' => $aliceDevice->id,
            'contact_ids' => [$aliceContact->id],
            'message' => 'Test',
        ])->assertSessionHasErrors(['device_id', 'contact_ids.0']);

        $this->actingAs($bob)->post('/groups', ['name' => 'VIP'])->assertRedirect(route('contacts.index'));
        $this->actingAs($bob)->post('/contacts', ['name' => 'Pelanggan Bob', 'phone_number' => '081200001111'])->assertRedirect(route('contacts.index'));

        Http::fake([
            '*/api/sessions' => Http::response(['status' => 'SCAN_QR_CODE'], 201),
            '*/api/sessions/*' => Http::response(['status' => 'SCAN_QR_CODE'], 200),
            '*/api/*/auth/qr*' => Http::response('qr', 200, ['Content-Type' => 'image/png']),
        ]);

        $this->actingAs($bob)->from('/devices')->post('/devices', [
            'name' => 'CS Utama',
            'phone_number' => '081111111111',
        ])->assertSessionHasErrors('phone_number');

        $this->actingAs($bob)->post('/devices', [
            'name' => 'CS Utama',
            'phone_number' => '085555555555',
        ])->assertRedirect(route('devices.index'));

        $this->actingAs($bob)->delete('/groups/all')->assertRedirect(route('contacts.index'));
        $this->assertDatabaseHas('groups', ['id' => $aliceGroup->id, 'user_id' => $alice->id]);
    }

    public function test_role_hierarchy_dev_admin_user_and_inactive_user_lockout(): void
    {
        $dev = User::factory()->dev()->create(['name' => 'Maha Dev']);
        $admin = User::factory()->admin()->create(['name' => 'Admin Kantor']);
        $otherAdmin = User::factory()->admin()->create(['name' => 'Admin Lain']);
        $member = User::factory()->create(['name' => 'Member Biasa']);

        $this->actingAs($member)->get('/dashboard')->assertOk()->assertDontSee('Kelola User');
        $this->actingAs($member)->get('/users')->assertForbidden();
        $this->actingAs($member)->post('/users', [
            'name' => 'Illegal',
            'email' => 'illegal@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertForbidden();

        $this->actingAs($admin)->get('/users')
            ->assertOk()
            ->assertSee('Kelola User')
            ->assertDontSee($dev->email)
            ->assertDontSee('value="dev"', false)
            ->assertDontSee('Promosikan Akun')
            ->assertDontSee('showPromoteModal = true', false)
            ->assertDontSee("/users/{$member->id}/role", false);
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

        $this->actingAs($admin)->post('/users', [
            'name' => 'Admin Ilegal',
            'email' => 'adminilegal@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'admin',
        ])->assertForbidden();

        $this->actingAs($admin)->patch("/users/{$member->id}/role", ['role' => 'admin'])->assertForbidden();

        $this->actingAs($admin)->patch("/users/{$otherAdmin->id}/toggle-status")->assertForbidden();
        $this->actingAs($admin)->delete("/users/{$dev->id}")->assertForbidden();

        $this->actingAs($admin)->patch("/users/{$member->id}/toggle-status")
            ->assertRedirect(route('users.index'));
        $this->assertFalse($member->fresh()->is_active);

        auth()->logout();
        $this->post('/login', [
            'email' => $member->email,
            'password' => 'password',
        ])->assertSessionHasErrors('email');

        $this->actingAs($member->fresh())->get('/dashboard')->assertRedirect(route('login'));
        $this->assertGuest();

        $this->actingAs($dev)->get('/users')
            ->assertOk()
            ->assertSee('Perangkat Global')
            ->assertSee($admin->email)
            ->assertSee('Promote')
            ->assertSee('Promosikan Akun')
            ->assertSee("users\\/{$member->id}\\/role", false)
            ->assertDontSee("action=\"" . route('users.updateRole', $member) . "\"", false)
            ->assertViewHas('users', fn($users) => !$users->contains('id', $dev->id))
            ->assertDontSee('Terlindungi')
            ->assertDontSee('value="dev"', false);

        $this->actingAs($dev)->patch("/users/{$member->id}/role", ['role' => 'admin'])
            ->assertRedirect(route('users.index'));
        $this->assertSame(User::ROLE_ADMIN, $member->fresh()->role);

        $this->actingAs($dev)->from('/users')->patch("/users/{$dev->id}/role", ['role' => 'user'])
            ->assertSessionHasErrors('role');
        $this->actingAs($dev)->from('/users')->delete("/users/{$dev->id}")
            ->assertSessionHasErrors('user');
        $this->actingAs($dev)->from('/profile')->delete('/profile', ['password' => 'password'])
            ->assertSessionHasErrorsIn('userDeletion', 'password');
        $this->assertSame(User::ROLE_DEV, $dev->fresh()->role);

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

        $this->actingAs($member)->patch("/users/{$admin->id}/reset-password", [
            'password' => 'newpass1234',
            'password_confirmation' => 'newpass1234',
        ])->assertForbidden();

        $this->actingAs($admin)->patch("/users/{$member->id}/reset-password", [
            'password' => 'memberbarupass',
            'password_confirmation' => 'memberbarupass',
        ])->assertRedirect(route('users.index'));
        $this->assertTrue(Hash::check('memberbarupass', $member->fresh()->password));

        $this->actingAs($admin)->patch("/users/{$otherAdmin->id}/reset-password", [
            'password' => 'hackedpass12',
            'password_confirmation' => 'hackedpass12',
        ])->assertForbidden();

        $this->actingAs($admin)->patch("/users/{$dev->id}/reset-password", [
            'password' => 'hackedpass12',
            'password_confirmation' => 'hackedpass12',
        ])->assertForbidden();

        $this->actingAs($dev)->patch("/users/{$otherAdmin->id}/reset-password", [
            'password' => 'adminbarupass',
            'password_confirmation' => 'adminbarupass',
        ])->assertRedirect(route('users.index'));
        $this->assertTrue(Hash::check('adminbarupass', $otherAdmin->fresh()->password));

        $this->actingAs($dev)->from('/users')->patch("/users/{$dev->id}/reset-password", [
            'password' => 'devbarupass1',
            'password_confirmation' => 'devbarupass1',
        ])->assertSessionHasErrors('password');

        $this->actingAs($dev)->from('/users')->patch("/users/{$member->id}/reset-password", [
            'password' => 'sandicocok1',
            'password_confirmation' => 'sandibeda1',
        ])->assertSessionHasErrors('password');
    }

    public function test_uppercase_emails_are_normalized_to_lowercase_across_registration_admin_create_and_profile(): void
    {
        $this->post('/register', [
            'name' => 'Kapital Register',
            'email' => 'Kapital.User@Example.COM',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect(route('login'));

        $this->assertDatabaseHas('users', [
            'email' => 'kapital.user@example.com',
        ]);

        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->post('/users', [
            'name' => 'Kapital Admin Create',
            'email' => 'Baru.Admin@Example.COM',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect(route('users.index'));

        $this->assertDatabaseHas('users', [
            'email' => 'baru.admin@example.com',
        ]);

        $this->actingAs($admin)->from('/users')->post('/users', [
            'name' => 'Duplikat Kapital',
            'email' => 'BARU.ADMIN@EXAMPLE.COM',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertSessionHasErrors('email');

        $member = User::where('email', 'kapital.user@example.com')->firstOrFail();
        $this->actingAs($member)->patch('/profile', [
            'name' => 'Kapital Updated',
            'email' => 'Updated.User@Example.COM',
        ])->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $this->assertSame('updated.user@example.com', $member->fresh()->email);
    }
}
