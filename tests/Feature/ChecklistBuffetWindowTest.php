<?php

namespace Tests\Feature;

use App\Models\ChecklistBuffetWindow;
use App\Models\Restaurant;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;

class ChecklistBuffetWindowTest extends OperationalChecklistTestCase
{
    private User $superAdmin;

    private Restaurant $restaurant;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'Super Admin']);

        $this->superAdmin = User::create([
            'name' => 'Super Test',
            'email' => 'super@test.local',
            'password' => 'password',
        ]);
        $this->superAdmin->assignRole('Super Admin');

        $this->restaurant = $this->makeRestaurant('209', '209 Dining');
    }

    public function test_super_admin_can_view_buffet_windows_page(): void
    {
        $this->actingAs($this->superAdmin)
            ->get(route('operational.buffet-windows.edit'))
            ->assertOk()
            ->assertSee('Jam Operasional Buffet');
    }

    public function test_global_page_shows_global_values_not_outlet_override(): void
    {
        $this->makeWindow(null, '08:00:00', '16:00:00');
        $this->makeWindow($this->restaurant->id, '10:00:00', '14:00:00');

        $this->actingAs($this->superAdmin)
            ->get(route('operational.buffet-windows.edit'))
            ->assertOk()
            ->assertSee('value="08:00"', false)
            ->assertDontSee('value="10:00"', false);
    }

    public function test_outlet_page_prefills_global_when_no_override(): void
    {
        $this->makeWindow(null, '08:00:00', '16:00:00');

        $this->actingAs($this->superAdmin)
            ->get(route('operational.buffet-windows.edit', ['restaurant_id' => $this->restaurant->id]))
            ->assertOk()
            ->assertSee('value="08:00"', false)
            ->assertSee('Memakai global');
    }

    public function test_outlet_page_shows_its_own_override(): void
    {
        $this->makeWindow(null, '08:00:00', '16:00:00');
        $this->makeWindow($this->restaurant->id, '10:00:00', '14:00:00');

        $this->actingAs($this->superAdmin)
            ->get(route('operational.buffet-windows.edit', ['restaurant_id' => $this->restaurant->id]))
            ->assertOk()
            ->assertSee('value="10:00"', false)
            ->assertSee('Override aktif');
    }

    public function test_saving_global_window_persists_values(): void
    {
        $this->actingAs($this->superAdmin)
            ->put(route('operational.buffet-windows.update'), $this->payload())
            ->assertRedirect(route('operational.buffet-windows.edit'))
            ->assertSessionHas('success');

        $window = ChecklistBuffetWindow::query()->global()->first();

        $this->assertNotNull($window);
        $this->assertSame('08:00:00', $window->start_time);
        $this->assertSame('16:00:00', $window->end_time);
        $this->assertTrue($window->is_active);
    }

    public function test_saving_inactive_window_persists_inactive_state(): void
    {
        $payload = $this->payload();
        unset($payload['is_active']);

        $this->actingAs($this->superAdmin)
            ->put(route('operational.buffet-windows.update'), $payload)
            ->assertRedirect();

        $window = ChecklistBuffetWindow::query()->global()->first();

        $this->assertNotNull($window);
        $this->assertFalse($window->is_active);
    }

    public function test_start_equal_end_is_rejected(): void
    {
        $payload = $this->payload(['end_time' => '08:00']);

        $this->actingAs($this->superAdmin)
            ->put(route('operational.buffet-windows.update'), $payload)
            ->assertSessionHasErrors('end_time');

        $this->assertSame(0, ChecklistBuffetWindow::query()->count());
    }

    public function test_edit_with_unknown_outlet_returns_404(): void
    {
        $this->actingAs($this->superAdmin)
            ->get(route('operational.buffet-windows.edit', ['restaurant_id' => 99999]))
            ->assertNotFound();
    }

    public function test_global_save_does_not_change_outlet_override(): void
    {
        $this->makeWindow($this->restaurant->id, '10:00:00', '14:00:00');

        $this->actingAs($this->superAdmin)
            ->put(route('operational.buffet-windows.update'), $this->payload([
                'start_time' => '07:00',
                'end_time' => '15:00',
            ]))
            ->assertRedirect();

        $override = ChecklistBuffetWindow::query()
            ->forRestaurant($this->restaurant->id)
            ->first();

        $this->assertNotNull($override);
        $this->assertSame('10:00:00', $override->start_time);
        $this->assertSame('14:00:00', $override->end_time);
    }

    public function test_outlet_override_can_be_created_and_removed(): void
    {
        $payload = $this->payload([
            'restaurant_id' => $this->restaurant->id,
            'start_time' => '09:00',
            'end_time' => '17:00',
        ]);

        $this->actingAs($this->superAdmin)
            ->put(route('operational.buffet-windows.update'), $payload)
            ->assertRedirect(route('operational.buffet-windows.edit', [
                'restaurant_id' => $this->restaurant->id,
            ]))
            ->assertSessionHas('success');

        $this->assertSame(1, ChecklistBuffetWindow::query()->forRestaurant($this->restaurant->id)->count());

        $this->actingAs($this->superAdmin)
            ->put(route('operational.buffet-windows.update'), $this->payload([
                'restaurant_id' => $this->restaurant->id,
                'remove_override' => 1,
            ]))
            ->assertRedirect(route('operational.buffet-windows.edit', [
                'restaurant_id' => $this->restaurant->id,
            ]))
            ->assertSessionHas('success');

        $this->assertSame(0, ChecklistBuffetWindow::query()->forRestaurant($this->restaurant->id)->count());
    }

    public function test_effective_table_shows_resolved_window_per_outlet(): void
    {
        $this->makeRestaurant('XFH', 'Xiang Fu Hai');

        $this->makeWindow(null, '08:00:00', '16:00:00');
        $this->makeWindow($this->restaurant->id, '10:00:00', '14:00:00');

        $this->actingAs($this->superAdmin)
            ->get(route('operational.buffet-windows.edit'))
            ->assertOk()
            ->assertSee('08:00 - 16:00')
            ->assertSee('10:00 - 14:00');
    }

    public function test_effective_table_does_not_query_per_outlet(): void
    {
        $this->makeRestaurant('XFH', 'Xiang Fu Hai');
        $this->makeRestaurant('CHA', 'Chamas');
        $this->makeRestaurant('NJR', 'Nagano');

        $this->makeWindow(null, '08:00:00', '16:00:00');
        $this->makeWindow($this->restaurant->id, '10:00:00', '14:00:00');

        DB::flushQueryLog();
        DB::enableQueryLog();

        $this->actingAs($this->superAdmin)
            ->get(route('operational.buffet-windows.edit'))
            ->assertOk();

        $queries = collect(DB::getQueryLog())
            ->filter(fn (array $query) => str_contains($query['query'], 'checklist_buffet_windows'))
            ->count();

        DB::disableQueryLog();

        $this->assertLessThanOrEqual(2, $queries, 'Halaman tidak boleh melakukan query per outlet.');
    }

    private function makeWindow(
        ?int $restaurantId,
        string $start,
        string $end,
        bool $isActive = true
    ): ChecklistBuffetWindow {
        return ChecklistBuffetWindow::create([
            'restaurant_id' => $restaurantId,
            'start_time' => $start,
            'end_time' => $end,
            'is_active' => $isActive,
        ]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'restaurant_id' => '',
            'start_time' => '08:00',
            'end_time' => '16:00',
            'is_active' => '1',
        ], $overrides);
    }
}
