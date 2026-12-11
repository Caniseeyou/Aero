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

        // Update password tidak boleh sama dengan password lama
        $this->actingAs($user)
            ->from('/profile')
            ->put('/password', [
                'current_password' => 'secret12345',
                'password' => 'secret12345',
                'password_confirmation' => 'secret12345',
            ])
            ->assertSessionHasErrorsIn('updatePassword', 'password');

        // Update password baru berhasil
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
}
