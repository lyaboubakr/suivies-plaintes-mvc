<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_active_user_can_log_in_and_open_a_protected_page(): void
    {
        $user = $this->createUser('active@example.test');

        $this->post(route('login.post'), [
            'email' => $user->email,
            'password' => 'correct-password',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
        $this->assertSame((string) $user->getRememberToken(), session('auth.session_version'));
        $this->get(route('dashboard'))->assertOk();
    }

    public function test_remember_cookie_restores_access_after_the_session_expires(): void
    {
        $user = $this->createUser('remembered@example.test');
        $recallerName = Auth::guard()->getRecallerName();

        $loginResponse = $this->post(route('login.post'), [
            'email' => $user->email,
            'password' => 'correct-password',
            'remember_me' => '1',
        ])->assertRedirect(route('dashboard'));

        $recallerCookie = $loginResponse->getCookie($recallerName);
        $this->assertNotNull($recallerCookie);

        $this->flushSession();
        $this->app['session']->forget(Auth::guard()->getName());
        $this->app['auth']->forgetGuards();

        $this->withUnencryptedCookie($recallerName, $recallerCookie->getValue())
            ->get(route('dashboard'))
            ->assertOk();

        $this->assertSame((string) $user->fresh()->getRememberToken(), session('auth.session_version'));
    }

    private function createUser(string $email): User
    {
        return User::create([
            'name' => $email,
            'email' => $email,
            'password_hash' => Hash::make('correct-password'),
            'role' => 'agent',
            'is_active' => true,
        ]);
    }
}
