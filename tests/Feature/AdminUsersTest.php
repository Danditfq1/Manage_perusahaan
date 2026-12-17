<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminUsersTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_an_account_with_the_selected_role(): void
    {
        $admin = $this->createUserWithRole(Role::ADMIN);
        $finance = Role::create(['key' => Role::FINANCE, 'name' => 'Keuangan']);

        $this->actingAs($admin)->get(route('admin.users.index'))
            ->assertOk()
            ->assertSee('Kelola Pengguna')
            ->assertSee('Keuangan');

        $this->post(route('admin.users.store'), [
            'name' => 'Staf Baru',
            'email' => 'STAF@example.test',
            'role_id' => $finance->id,
            'password' => 'sandi baru aman',
            'password_confirmation' => 'sandi baru aman',
        ])->assertRedirect(route('admin.users.index'))->assertSessionHas('success');

        $user = User::where('email', 'staf@example.test')->firstOrFail();
        $this->assertSame($finance->id, $user->role_id);
        $this->assertTrue(Hash::check('sandi baru aman', $user->password));
        $this->get(route('admin.users.index'))->assertSee('Staf Baru');
    }

    public function test_admin_cannot_create_an_account_with_invalid_input(): void
    {
        $admin = $this->createUserWithRole(Role::ADMIN);

        $this->actingAs($admin)
            ->from(route('admin.users.index'))
            ->post(route('admin.users.store'), [
                'name' => '',
                'email' => strtoupper($admin->email),
                'role_id' => 999,
                'password' => 'sandi yang panjang',
                'password_confirmation' => 'tidak sama',
            ])->assertRedirect(route('admin.users.index'))
            ->assertSessionHasErrors(['name', 'email', 'role_id', 'password'])
            ->assertSessionMissing('_old_input.password')
            ->assertSessionMissing('_old_input.password_confirmation');

        $this->assertDatabaseCount('users', 1);
    }

    public function test_only_admin_can_open_the_page_or_create_users(): void
    {
        $this->get(route('admin.users.index'))->assertRedirect(route('login'));
        $this->post(route('admin.users.store'))->assertRedirect(route('login'));

        $this->actingAs($this->createUserWithRole(Role::FINANCE));
        $this->get(route('admin.users.index'))->assertForbidden();
        $this->post(route('admin.users.store'))->assertForbidden();
        $this->assertDatabaseCount('users', 1);
    }

    private function createUserWithRole(string $key): User
    {
        $role = Role::create(['key' => $key, 'name' => ucfirst($key)]);

        return User::factory()->create(['role_id' => $role->id]);
    }
}
