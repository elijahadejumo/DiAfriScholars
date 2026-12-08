<?php

namespace Modules\Admin\Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Modules\Admin\Models\Activity;
use Tests\TestCase;

class AdminTeamTest extends TestCase
{
    use RefreshDatabase;

    private User $super;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->super = User::factory()->superAdmin()->create(['name' => 'Owner']);
    }

    public function test_only_super_admins_can_manage_the_team(): void
    {
        $admin = User::factory()->create();

        $this->actingAs($admin)->get('/admin/team')->assertForbidden();
        $this->actingAs($admin)->get('/admin/activity')->assertForbidden();
        $this->actingAs($admin)->post('/admin/team', ['name' => 'X', 'email' => 'x@example.org', 'role' => 'super_admin'])->assertForbidden();
        $this->actingAs($admin)->get('/admin')->assertOk()->assertDontSee('href="'.route('admin.team.index').'"', false);

        $this->actingAs($this->super)->get('/admin/team')->assertOk()->assertSee('Add an admin');
    }

    public function test_a_new_admin_sets_a_password_from_their_link_and_signs_in(): void
    {
        $this->actingAs($this->super)
            ->post('/admin/team', ['name' => 'Amina', 'email' => 'Amina@Example.org', 'role' => 'admin'])
            ->assertRedirect('/admin/team')
            ->assertSessionHas('invite');

        $amina = User::where('email', 'amina@example.org')->sole();
        $this->assertFalse($amina->isSuperAdmin());

        $url = session('invite')['url'];
        $token = basename(parse_url($url, PHP_URL_PATH));
        auth()->logout();

        $this->get($url)->assertOk()->assertSee('Set your password');
        $this->post('/admin/set-password', [
            'token' => $token, 'email' => 'amina@example.org',
            'password' => 'a-long-new-password', 'password_confirmation' => 'a-long-new-password',
        ])->assertRedirect('/admin/login');

        $this->assertTrue(Hash::check('a-long-new-password', $amina->fresh()->password));

        // Each link works once.
        $this->post('/admin/set-password', [
            'token' => $token, 'email' => 'amina@example.org',
            'password' => 'another-password!', 'password_confirmation' => 'another-password!',
        ])->assertSessionHasErrors('email');

        $this->post('/admin/login', ['email' => 'amina@example.org', 'password' => 'a-long-new-password'])->assertRedirect('/admin');
        $this->assertAuthenticatedAs($amina);
    }

    public function test_a_disabled_admin_is_signed_out_and_cannot_sign_in(): void
    {
        $admin = User::factory()->create();

        $this->actingAs($this->super)->post("/admin/team/{$admin->id}/disable")->assertRedirect();
        $this->assertTrue($admin->fresh()->isDisabled());

        $this->actingAs($admin->fresh())->get('/admin')->assertRedirect('/admin/login');
        $this->assertGuest();

        $this->post('/admin/login', ['email' => $admin->email, 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->actingAs($this->super)->post("/admin/team/{$admin->id}/enable");
        $this->assertFalse($admin->fresh()->isDisabled());
    }

    public function test_a_super_admin_cannot_change_their_own_account_from_the_team_page(): void
    {
        $this->actingAs($this->super)->post("/admin/team/{$this->super->id}/disable")->assertForbidden();
        $this->actingAs($this->super)->put("/admin/team/{$this->super->id}/role", ['role' => 'admin'])->assertForbidden();
        $this->actingAs($this->super)->delete("/admin/team/{$this->super->id}")->assertForbidden();

        $this->assertTrue($this->super->fresh()->isSuperAdmin());
    }

    public function test_roles_can_be_changed_and_admins_deleted(): void
    {
        $admin = User::factory()->create(['name' => 'Kofi']);

        $this->actingAs($this->super)->put("/admin/team/{$admin->id}/role", ['role' => 'super_admin']);
        $this->assertTrue($admin->fresh()->isSuperAdmin());

        $this->actingAs($this->super)->delete("/admin/team/{$admin->id}")->assertRedirect('/admin/team');
        $this->assertNull($admin->fresh());

        // The log keeps the name of who did what.
        $this->assertTrue(Activity::where('summary', 'Deleted the admin account of Kofi.')->where('user_name', 'Owner')->exists());
        $this->actingAs($this->super)->get('/admin/activity')->assertOk()->assertSee('Kofi is now Super admin.');
    }

    public function test_admins_change_their_own_password(): void
    {
        $admin = User::factory()->create();

        $this->actingAs($admin)->put('/admin/account/password', [
            'current_password' => 'wrong', 'password' => 'a-long-new-password', 'password_confirmation' => 'a-long-new-password',
        ])->assertSessionHasErrors('current_password');

        $this->actingAs($admin)->put('/admin/account/password', [
            'current_password' => 'password', 'password' => 'a-long-new-password', 'password_confirmation' => 'a-long-new-password',
        ])->assertSessionHasNoErrors();

        $this->assertTrue(Hash::check('a-long-new-password', $admin->fresh()->password));
    }
}
