<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    /**
     * A basic test example.
     */
    public function test_the_application_returns_a_successful_response(): void
    {
        $response = $this->get('/');

        $response->assertRedirect(route('dashboard'));
    }

    public function test_auth_pages_render_and_login_and_password_update_work(): void
    {
        $this->get('/login')->assertOk()->assertSee('Masuk');
        $this->get('/register')->assertOk();
        $this->get('/forgot-password')->assertOk();

        $user = User::factory()->create([
            'password' => Hash::make('secret12345'),
        ]);

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'secret12345',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);

        $this->actingAs($user)
            ->from('/profile')
            ->put('/password', [
                'current_password' => 'secret12345',
                'password' => 'secret12345',
                'password_confirmation' => 'secret12345',
            ])
            ->assertSessionHasErrorsIn('updatePassword', 'password');

        $this->actingAs($user)
            ->from('/profile')
            ->put('/password', [
                'current_password' => 'secret12345',
                'password' => 'newsecret12345',
                'password_confirmation' => 'newsecret12345',
            ])
            ->assertRedirect('/profile')
            ->assertSessionHas('status', 'password-updated');

        $this->assertTrue(Hash::check('newsecret12345', $user->fresh()->password));
    }

    public function test_ui_pages_use_consistent_font_indonesian_copy_and_no_template_html_comments(): void
    {
        $user = User::factory()->admin()->create();

        foreach (['/login', '/register', '/forgot-password'] as $guestPath) {
            $this->get($guestPath)
                ->assertOk()
                ->assertSee('Plus Jakarta Sans')
                ->assertDontSee('<!--', false);
        }

        $this->actingAs($user)
            ->get('/confirm-password')
            ->assertOk()
            ->assertSee('Konfirmasi')
            ->assertDontSee('<!--', false);

        foreach (['/dashboard', '/devices', '/contacts', '/broadcasts/create', '/broadcasts', '/users', '/profile'] as $appPath) {
            $this->actingAs($user)
                ->get($appPath)
                ->assertOk()
                ->assertSee('Plus Jakarta Sans')
                ->assertSee('Broadcast WhatsApp')
                ->assertSee('Profil')
                ->assertSee('Keluar')
                ->assertDontSee('<!--', false);
        }
    }
}
