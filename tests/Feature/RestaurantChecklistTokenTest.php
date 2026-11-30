<?php

namespace Tests\Feature;

use App\Models\User;
use Spatie\Permission\Models\Role;

class RestaurantChecklistTokenTest extends OperationalChecklistTestCase
{
    public function test_super_admin_can_regenerate_checklist_token(): void
    {
        Role::firstOrCreate(['name' => 'Super Admin']);

        $user = User::create([
            'name' => 'Super Test',
            'email' => 'super@test.local',
            'password' => 'password',
        ]);
        $user->assignRole('Super Admin');

        $restaurant = $this->makeRestaurant('209', '209 Dining');
        $oldToken = $restaurant->checklist_token;

        $this->actingAs($user)
            ->post(route('restaurants.regenerate-token', $restaurant->id))
            ->assertRedirect(route('restaurants.barcode', $restaurant->id))
            ->assertSessionHas('success');

        $newToken = $restaurant->fresh()->checklist_token;

        $this->assertSame(32, strlen((string) $newToken));
        $this->assertNotSame($oldToken, $newToken);
    }

    public function test_barcode_page_uses_latest_token_after_regenerate(): void
    {
        Role::firstOrCreate(['name' => 'Super Admin']);

        $user = User::create([
            'name' => 'Super Test',
            'email' => 'super@test.local',
            'password' => 'password',
        ]);
        $user->assignRole('Super Admin');

        $restaurant = $this->makeRestaurant('209', '209 Dining');
        $oldToken = $restaurant->checklist_token;

        $this->actingAs($user)->post(route('restaurants.regenerate-token', $restaurant->id));

        $token = $restaurant->fresh()->checklist_token;

        $this->actingAs($user)
            ->get(route('restaurants.barcode', $restaurant->id))
            ->assertOk()
            ->assertSee($token)
            ->assertSee(route('operational.entry', $token))
            ->assertDontSee($oldToken);
    }
}
