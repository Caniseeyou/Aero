<?php

namespace Tests\Feature;

use App\Models\Contact;
use App\Models\Group;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class ContactAndGroupTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_create_and_normalize_contact_phone_number(): void
    {
        $user = User::factory()->create();
        $group = Group::create(['user_id' => $user->id, 'name' => 'VIP']);

        $response = $this->actingAs($user)->post('/contacts', [
            'name' => 'Budi Santoso',
            'phone_number' => '0812-3456-7890',
            'group_id' => $group->id,
        ]);

        $response->assertRedirect(route('contacts.index'));
        $this->assertDatabaseHas('contacts', [
            'name' => 'Budi Santoso',
            'phone_number' => '6281234567890',
            'group_id' => $group->id,
            'is_valid_wa' => true,
        ]);
    }

    public function test_invalid_non_numeric_or_short_phone_number_is_rejected(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->from('/contacts')
            ->post('/contacts', [
                'name' => 'Rusak',
                'phone_number' => 'abc---',
            ])
            ->assertSessionHasErrors('phone_number');

        $this->assertDatabaseCount('contacts', 0);

        $contact = Contact::create([
            'user_id' => $user->id,
            'name' => 'Valid Awal',
            'phone_number' => '6281234567890',
        ]);

        $this->actingAs($user)
            ->from('/contacts')
            ->put("/contacts/{$contact->id}", [
                'name' => 'Valid Awal',
                'phone_number' => '123',
            ])
            ->assertSessionHasErrors('phone_number');

        $this->assertSame('6281234567890', $contact->fresh()->phone_number);
    }

    public function test_user_can_update_and_delete_contact(): void
    {
        $user = User::factory()->create();
        $group = Group::create(['user_id' => $user->id, 'name' => 'Reseller']);
        $contact = Contact::create([
            'user_id' => $user->id,
            'name' => 'Lama',
            'phone_number' => '6281111111111',
            'is_valid_wa' => true,
        ]);

        $this->actingAs($user)
            ->put("/contacts/{$contact->id}", [
                'name' => 'Baru',
                'phone_number' => '+62 812-2222-3333',
                'group_id' => $group->id,
            ])
            ->assertRedirect(route('contacts.index'));

        $contact->refresh();
        $this->assertSame('Baru', $contact->name);
        $this->assertSame('6281222223333', $contact->phone_number);
        $this->assertSame($group->id, $contact->group_id);
        $this->assertFalse((bool) $contact->is_valid_wa);

        $this->actingAs($user)
            ->delete("/contacts/{$contact->id}")
            ->assertRedirect(route('contacts.index'));

        $this->assertDatabaseMissing('contacts', ['id' => $contact->id]);
    }

    public function test_contact_search_supports_name_local_zero_prefix_and_plus_prefix(): void
    {
        $user = User::factory()->create();
        Contact::create(['user_id' => $user->id, 'name' => 'Andi Wijaya', 'phone_number' => '6281234567890']);
        Contact::create(['user_id' => $user->id, 'name' => 'Dewi Lestari', 'phone_number' => '6285700001111']);

        $this->actingAs($user)->get('/contacts?search=0812345')
            ->assertOk()
            ->assertSee('Andi Wijaya')
            ->assertDontSee('Dewi Lestari');

        $this->actingAs($user)->get('/contacts?search=' . urlencode('+628570000'))
            ->assertOk()
            ->assertSee('Dewi Lestari')
            ->assertDontSee('Andi Wijaya');
    }

    public function test_contact_filter_by_group_and_none_works(): void
    {
        $user = User::factory()->create();
        $group = Group::create(['user_id' => $user->id, 'name' => 'Member']);
        Contact::create(['user_id' => $user->id, 'name' => 'Punya Grup', 'phone_number' => '6281211111111', 'group_id' => $group->id]);
        Contact::create(['user_id' => $user->id, 'name' => 'Tanpa Grup Kontak', 'phone_number' => '6281222222222', 'group_id' => null]);

        $this->actingAs($user)->get('/contacts?group_id=' . $group->id)
            ->assertOk()
            ->assertSee('Punya Grup')
            ->assertDontSee('Tanpa Grup Kontak');

        $this->actingAs($user)->get('/contacts?group_id=none')
            ->assertOk()
            ->assertSee('Tanpa Grup Kontak')
            ->assertDontSee('Punya Grup');
    }

    public function test_csv_import_handles_semicolon_bom_skips_headers_and_allows_optional_names(): void
    {
        $user = User::factory()->create();
        $group = Group::create(['user_id' => $user->id, 'name' => 'Import Group']);

        $csvContent = "\xEF\xBB\xBF  Nama Kontak;Nomor\n"
            . "Galih;081234567890\n"
            . "Rina;+6289988776655\n"
            . ";08111111111\n"
            . "085799998888\n";

        $file = UploadedFile::fake()->createWithContent('contacts.csv', $csvContent);

        $this->actingAs($user)->post('/contacts/import', [
            'file' => $file,
            'group_id' => $group->id,
        ])->assertRedirect(route('contacts.index'));

        $this->assertDatabaseCount('contacts', 4);
        $this->assertDatabaseHas('contacts', [
            'name' => 'Galih',
            'phone_number' => '6281234567890',
            'group_id' => $group->id,
        ]);
        $this->assertDatabaseHas('contacts', [
            'name' => 'Rina',
            'phone_number' => '6289988776655',
            'group_id' => $group->id,
        ]);
        $this->assertDatabaseHas('contacts', [
            'name' => null,
            'phone_number' => '628111111111',
            'group_id' => $group->id,
        ]);
        $this->assertDatabaseHas('contacts', [
            'name' => null,
            'phone_number' => '6285799998888',
            'group_id' => $group->id,
        ]);
    }

    public function test_contact_name_is_optional_on_store_and_update(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/contacts', [
            'name' => '',
            'phone_number' => '081277771111',
        ])->assertRedirect(route('contacts.index'));

        $contact = Contact::where('phone_number', '6281277771111')->firstOrFail();
        $this->assertNull($contact->name);
        $this->assertSame('+6281277771111', $contact->display_name);

        $contact->update(['name' => 'Sempat Dinamai']);
        $this->actingAs($user)->put("/contacts/{$contact->id}", [
            'name' => '',
            'phone_number' => '6281277771111',
            'is_valid_wa' => true,
        ])->assertRedirect(route('contacts.index'));

        $this->assertNull($contact->fresh()->name);

        $this->actingAs($user)->get('/contacts')
            ->assertOk()
            ->assertSee('Tanpa Nama');
    }

    public function test_groups_can_be_created_deleted_individually_and_deleted_all_without_deleting_contacts(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/groups', ['name' => 'Event A'])
            ->assertRedirect(route('contacts.index'));

        $this->actingAs($user)->post('/groups', ['name' => 'Event B'])
            ->assertRedirect(route('contacts.index'));

        $this->actingAs($user)->from('/contacts')->post('/groups', ['name' => 'Event A'])
            ->assertSessionHasErrors(['name' => 'Nama grup sudah ada.']);

        $groupA = Group::where('name', 'Event A')->firstOrFail();
        $groupB = Group::where('name', 'Event B')->firstOrFail();

        $contactA = Contact::create(['user_id' => $user->id, 'name' => 'Kontak A', 'phone_number' => '6281200000001', 'group_id' => $groupA->id]);
        $contactB = Contact::create(['user_id' => $user->id, 'name' => 'Kontak B', 'phone_number' => '6281200000002', 'group_id' => $groupB->id]);

        $this->actingAs($user)->delete("/groups/{$groupA->id}")
            ->assertRedirect(route('contacts.index'));

        $this->assertDatabaseMissing('groups', ['id' => $groupA->id]);
        $this->assertNull($contactA->fresh()->group_id);

        $this->actingAs($user)->delete('/groups/all')
            ->assertRedirect(route('contacts.index'));

        $this->assertDatabaseCount('groups', 0);
        $this->assertNotNull($contactB->fresh());
        $this->assertNull($contactB->fresh()->group_id);

        $this->actingAs($user)->delete('/groups/all')
            ->assertRedirect(route('contacts.index'));
    }

    public function test_duplicate_phone_number_is_rejected_on_store_update_and_skipped_on_import(): void
    {
        $user = User::factory()->create();

        $law = Contact::create(['user_id' => $user->id, 'name' => 'Law', 'phone_number' => '6281298765432']);
        $nao = Contact::create(['user_id' => $user->id, 'name' => 'Nao', 'phone_number' => '6281234567809']);

        $this->actingAs($user)
            ->from('/contacts')
            ->post('/contacts', [
                'name' => 'ell',
                'phone_number' => '081298765432',
            ])
            ->assertSessionHasErrors(['phone_number' => 'Nomor WhatsApp sudah terdaftar.']);

        $this->assertDatabaseCount('contacts', 2);

        $this->actingAs($user)
            ->from('/contacts')
            ->put("/contacts/{$nao->id}", [
                'name' => 'Nao',
                'phone_number' => '+6281298765432',
            ])
            ->assertSessionHasErrors(['phone_number' => 'Nomor WhatsApp sudah terdaftar.']);

        $this->assertSame('6281234567809', $nao->fresh()->phone_number);

        $this->actingAs($user)
            ->put("/contacts/{$law->id}", [
                'name' => 'Law Updated',
                'phone_number' => '+6281298765432',
            ])
            ->assertRedirect(route('contacts.index'));

        $this->assertSame('Law Updated', $law->fresh()->name);

        $csvContent = "Nama,Nomor\n"
            . "Duplikat DB,081298765432\n"
            . "Baru Satu,081555566667\n"
            . "Duplikat CSV,+6281555566667\n";

        $file = UploadedFile::fake()->createWithContent('dupes.csv', $csvContent);

        $this->actingAs($user)
            ->post('/contacts/import', ['file' => $file])
            ->assertRedirect(route('contacts.index'))
            ->assertSessionHas('success', '1 kontak berhasil diimpor. 2 nomor duplikat dilewati.');

        $this->assertDatabaseCount('contacts', 3);
    }

    public function test_phone_number_starting_with_8_is_normalized_to_628(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/contacts', [
            'name' => 'Vanno',
            'phone_number' => '81909450956',
        ])->assertRedirect(route('contacts.index'));

        $this->assertDatabaseHas('contacts', [
            'name' => 'Vanno',
            'phone_number' => '6281909450956',
        ]);

        $this->actingAs($user)
            ->from('/contacts')
            ->post('/contacts', [
                'name' => 'Vanno Duplikat',
                'phone_number' => '081909450956',
            ])
            ->assertSessionHasErrors(['phone_number' => 'Nomor WhatsApp sudah terdaftar.']);

        $csvContent = "Nama,Nomor\n"
            . "Excel Row,85712345678\n";
        $file = UploadedFile::fake()->createWithContent('excel.csv', $csvContent);

        $this->actingAs($user)->post('/contacts/import', ['file' => $file])
            ->assertRedirect(route('contacts.index'));

        $this->assertDatabaseHas('contacts', [
            'name' => 'Excel Row',
            'phone_number' => '6285712345678',
        ]);
    }

    public function test_empty_or_invalid_csv_import_returns_validation_error(): void
    {
        $user = User::factory()->create();

        $csvContent = "Nama,Nomor\nTanpaDigit,abc---\nPendek,123\nTerlaluPanjang,123456789012345678901\n";
        $file = UploadedFile::fake()->createWithContent('invalid.csv', $csvContent);

        $this->actingAs($user)
            ->from('/contacts')
            ->post('/contacts/import', ['file' => $file])
            ->assertSessionHasErrors('file');

        $this->assertDatabaseCount('contacts', 0);
    }

    public function test_contact_institution_and_gender_can_be_stored_updated_filtered_searched_and_imported(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/contacts', [
            'name' => 'Raka',
            'phone_number' => '081211112222',
            'institution' => 'Dinas Pendidikan',
            'gender' => 'Laki-laki',
        ])->assertRedirect(route('contacts.index'));

        $raka = Contact::where('name', 'Raka')->firstOrFail();
        $this->assertSame('Dinas Pendidikan', $raka->institution);
        $this->assertSame('Laki-laki', $raka->gender);

        $this->actingAs($user)->from('/contacts')->post('/contacts', [
            'name' => 'Salah Gender',
            'phone_number' => '081211119999',
            'gender' => 'Lainnya',
        ])->assertSessionHasErrors('gender');

        $this->actingAs($user)->put("/contacts/{$raka->id}", [
            'name' => 'Raka Pratama',
            'phone_number' => '6281211112222',
            'institution' => 'PT Aero Nusantara',
            'gender' => 'Laki-laki',
            'is_valid_wa' => true,
        ])->assertRedirect(route('contacts.index'));

        $this->assertSame('PT Aero Nusantara', $raka->fresh()->institution);

        $csvContent = "Nama,Nomor,Instansi,Gender\n"
            . "Sinta,081355556666,Universitas Brawijaya,P\n"
            . "Bagas,081377778888,PT Sumber Makmur,Laki-laki\n";
        $file = UploadedFile::fake()->createWithContent('lengkap.csv', $csvContent);

        $this->actingAs($user)->post('/contacts/import', ['file' => $file])
            ->assertRedirect(route('contacts.index'));

        $this->assertDatabaseHas('contacts', [
            'name' => 'Sinta',
            'phone_number' => '6281355556666',
            'institution' => 'Universitas Brawijaya',
            'gender' => 'Perempuan',
        ]);
        $this->assertDatabaseHas('contacts', [
            'name' => 'Bagas',
            'phone_number' => '6281377778888',
            'institution' => 'PT Sumber Makmur',
            'gender' => 'Laki-laki',
        ]);

        $this->actingAs($user)->get('/contacts?search=Brawijaya')
            ->assertOk()
            ->assertSee('Sinta')
            ->assertDontSee('Raka Pratama');

        $this->actingAs($user)->get('/contacts?gender=Perempuan')
            ->assertOk()
            ->assertSee('Sinta')
            ->assertDontSee('Bagas');
    }
}
