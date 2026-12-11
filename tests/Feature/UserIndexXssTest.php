<?php

namespace Tests\Feature;

use App\Models\User;
use Spatie\Permission\Models\Role;

class UserIndexXssTest extends OperationalChecklistTestCase
{
    public function test_revoke_confirmation_encodes_user_name_as_javascript_string(): void
    {
        Role::firstOrCreate(['name' => 'Super Admin']);

        $admin = User::factory()->create([
            'name' => 'Super Admin',
            'email' => 'admin-users-index@example.test',
        ]);
        $admin->assignRole('Super Admin');

        $payload = "');alert(document.domain);//";

        User::factory()->create([
            'name' => $payload,
            'email' => 'payload-user@example.test',
        ]);

        $response = $this->actingAs($admin)->get('/users');

        $response->assertOk();
        $response->assertSee('\u0027);alert(document.domain);\/\/', false);
        $response->assertDontSee("onclick=\"return confirm('Apakah Anda yakin ingin mencabut hak akses user &#039;);alert(document.domain);//", false);
    }
}
