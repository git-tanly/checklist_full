<?php

namespace Tests\Feature;

use App\Models\Restaurant;
use App\Models\RevenueTarget;
use App\Models\User;
use Spatie\Permission\Models\Role;

class DashboardOutletScopeTest extends OperationalChecklistTestCase
{
    private Restaurant $restaurantA;

    private Restaurant $restaurantB;

    private User $manager;

    private User $superAdmin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(now()->setDate(2026, 12, 15)->setTime(12, 0));

        Role::firstOrCreate(['name' => 'Restaurant Manager']);
        Role::firstOrCreate(['name' => 'Super Admin']);

        $this->restaurantA = $this->makeRestaurant('AAA', 'Alpha Kitchen');
        $this->restaurantB = $this->makeRestaurant('BBB', 'Bravo Kitchen');

        $this->manager = User::factory()->create([
            'name' => 'Manager A',
            'email' => 'manager-a@example.test',
        ]);
        $this->manager->assignRole('Restaurant Manager');
        $this->manager->restaurants()->attach($this->restaurantA->id);

        $this->superAdmin = User::factory()->create([
            'name' => 'Super Admin',
            'email' => 'super-admin@example.test',
        ]);
        $this->superAdmin->assignRole('Super Admin');

        RevenueTarget::create([
            'restaurant_id' => $this->restaurantA->id,
            'year' => now()->year,
            'month' => now()->month,
            'amount' => 111000000,
            'budget_amount' => 222000000,
        ]);

        RevenueTarget::create([
            'restaurant_id' => $this->restaurantB->id,
            'year' => now()->year,
            'month' => now()->month,
            'amount' => 987654321,
            'budget_amount' => 123456789,
        ]);
    }

    public function test_manager_cannot_filter_dashboard_to_another_outlet(): void
    {
        $response = $this->actingAs($this->manager)->get(route('dashboard', $this->periodParams($this->restaurantB)));

        $response->assertForbidden();
    }

    public function test_manager_can_filter_dashboard_to_assigned_outlet_without_leaking_other_outlet(): void
    {
        $response = $this->actingAs($this->manager)->get(route('dashboard', $this->periodParams($this->restaurantA)));

        $response->assertOk();
        $response->assertSee($this->restaurantA->name);
        $response->assertDontSee($this->restaurantB->name);
        $response->assertDontSee('987.654.321');
        $response->assertDontSee('123.456.789');
    }

    public function test_super_admin_can_filter_dashboard_to_any_outlet(): void
    {
        $response = $this->actingAs($this->superAdmin)->get(route('dashboard', $this->periodParams($this->restaurantB)));

        $response->assertOk();
        $response->assertSee($this->restaurantB->name);
        $response->assertSee('987.654.321');
        $response->assertSee('123.456.789');
    }

    /**
     * @return array{start_date: string, end_date: string, restaurant_id: int}
     */
    private function periodParams(Restaurant $restaurant): array
    {
        return [
            'start_date' => now()->startOfMonth()->toDateString(),
            'end_date' => now()->endOfMonth()->toDateString(),
            'restaurant_id' => $restaurant->id,
        ];
    }
}
