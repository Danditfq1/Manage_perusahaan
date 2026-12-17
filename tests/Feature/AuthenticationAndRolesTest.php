<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class AuthenticationAndRolesTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_registration_is_not_available_and_login_page_is_public(): void
    {
        $this->get('/register')->assertNotFound();
        $this->get(route('login'))->assertOk()->assertSee('Masuk menggunakan akun Serajaya');
    }

    public function test_staff_login_redirects_to_their_role_dashboard(): void
    {
        $user = $this->userWithRole(Role::FINANCE);

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'correct horse battery',
        ])->assertRedirect(route('home'));

        $this->get(route('home'))->assertRedirect(route('finance.index'));
    }

    public function test_admin_dashboard_is_not_visible_to_finance_staff(): void
    {
        $finance = $this->userWithRole(Role::FINANCE);

        $this->actingAs($finance)
            ->get(route('admin.dashboard'))
            ->assertForbidden();
    }

    public function test_password_reset_response_does_not_reveal_if_email_exists(): void
    {
        Notification::fake();

        $this->post(route('password.email'), [
            'email' => 'unknown@example.test',
        ])->assertRedirect()
            ->assertSessionHas('status');

        $this->assertDatabaseCount('users', 0);
        Notification::assertNothingSent();
    }

    public function test_password_reset_email_can_change_a_staff_password(): void
    {
        Notification::fake();
        $user = $this->userWithRole(Role::FINANCE);

        $this->post(route('password.email'), [
            'email' => $user->email,
        ])->assertRedirect()
            ->assertSessionHas('status');

        Notification::assertSentTo($user, ResetPassword::class);
        $notification = Notification::sent($user, ResetPassword::class)->first();

        $this->post(route('password.store'), [
            'token' => $notification->token,
            'email' => $user->email,
            'password' => 'securepass',
            'password_confirmation' => 'securepass',
        ])->assertRedirect(route('login'));

        $this->assertTrue(Hash::check('securepass', $user->fresh()->password));
    }

    public function test_login_shows_validation_feedback_for_invalid_fields_and_credentials(): void
    {
        $this->followingRedirects()->from(route('login'))
            ->post(route('login.store'), ['email' => 'invalid', 'remember' => 'invalid'])
            ->assertOk()
            ->assertSee('Masukkan alamat email yang valid.')
            ->assertSee('Kata sandi wajib diisi.');

        $this->from(route('login'))->post(route('login.store'), [
            'email' => 'unknown@example.test',
            'password' => 'kata sandi salah',
        ])->assertSessionHasErrors(['email' => 'Email atau kata sandi tidak sesuai.']);

        $this->assertGuest();
    }

    public function test_authenticated_user_can_log_out_and_sees_confirmation(): void
    {
        $this->actingAs($this->userWithRole(Role::FINANCE))
            ->get(route('finance.index'))
            ->assertSee('data-confirm-logout', false);

        $this->post(route('logout'))->assertRedirect(route('login'));
        $this->assertGuest();
        $this->get(route('login'))->assertSee('Anda telah keluar dari Serajaya.');

        $this->get(route('finance.index'))->assertRedirect(route('login'));
    }

    private function userWithRole(string $key): User
    {
        $role = Role::firstOrCreate(
            ['key' => $key],
            ['name' => ucfirst($key)],
        );

        return User::factory()->create([
            'role_id' => $role->id,
            'password' => 'correct horse battery',
        ]);
    }
}
