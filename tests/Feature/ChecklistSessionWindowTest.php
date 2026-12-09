<?php

namespace Tests\Feature;

use App\Models\ChecklistSessionWindow;
use App\Models\Restaurant;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;

class ChecklistSessionWindowTest extends OperationalChecklistTestCase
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

    public function test_super_admin_can_view_session_windows_page(): void
    {
        $this->actingAs($this->superAdmin)
            ->get(route('operational.session-windows.edit'))
            ->assertOk()
            ->assertSee('Jam Sesi Checklist');
    }

    public function test_global_page_shows_global_values_not_outlet_override(): void
    {
        $this->makeWindow(null, 'lunch', '11:00:00', '16:00:00');
        $this->makeWindow($this->restaurant->id, 'lunch', '12:00:00', '15:00:00');

        $response = $this->actingAs($this->superAdmin)
            ->get(route('operational.session-windows.edit'));

        $response->assertOk();
        // Form scope global harus memakai jam global, bukan override outlet.
        $response->assertSee('value="11:00"', false);
        $response->assertDontSee('value="12:00"', false);
    }

    public function test_edit_with_unknown_outlet_returns_404(): void
    {
        $this->actingAs($this->superAdmin)
            ->get(route('operational.session-windows.edit', ['restaurant_id' => 99999]))
            ->assertNotFound();
    }

    public function test_outlet_page_prefills_global_when_outlet_has_no_override(): void
    {
        $this->makeWindow(null, 'lunch', '11:00:00', '16:00:00');

        $this->actingAs($this->superAdmin)
            ->get(route('operational.session-windows.edit', ['restaurant_id' => $this->restaurant->id]))
            ->assertOk()
            ->assertSee('value="11:00"', false)
            ->assertSee('Memakai global');
    }

    public function test_outlet_page_shows_its_own_override(): void
    {
        $this->makeWindow(null, 'lunch', '11:00:00', '16:00:00');
        $this->makeWindow($this->restaurant->id, 'lunch', '12:00:00', '15:00:00');

        $this->actingAs($this->superAdmin)
            ->get(route('operational.session-windows.edit', ['restaurant_id' => $this->restaurant->id]))
            ->assertOk()
            ->assertSee('value="12:00"', false)
            ->assertSee('Override aktif');
    }

    public function test_effective_table_shows_resolved_windows_per_outlet(): void
    {
        $this->makeWindow(null, 'breakfast', '06:00:00', '11:00:00');
        $this->makeWindow(null, 'lunch', '11:00:00', '16:00:00');
        $this->makeWindow(null, 'dinner', '16:00:00', '23:00:00');
        $this->makeWindow($this->restaurant->id, 'lunch', '12:00:00', '15:00:00');

        $this->actingAs($this->superAdmin)
            ->get(route('operational.session-windows.edit'))
            ->assertOk()
            // Outlet tanpa override memakai jam global.
            ->assertSee('06:00 - 11:00')
            // Outlet dengan override memakai jam outlet.
            ->assertSee('12:00 - 15:00')
            ->assertSee('16:00 - 23:00');
    }

    public function test_duplicate_session_types_are_rejected(): void
    {
        $payload = $this->payload();
        $payload['windows'][2]['session_type'] = 'lunch';

        $this->actingAs($this->superAdmin)
            ->put(route('operational.session-windows.update'), $payload)
            ->assertSessionHasErrors('windows.2.session_type');

        $this->assertSame(0, ChecklistSessionWindow::query()->count());
    }

    public function test_super_admin_can_save_global_windows(): void
    {
        $response = $this->actingAs($this->superAdmin)
            ->put(route('operational.session-windows.update'), $this->payload());

        $response->assertRedirect(route('operational.session-windows.edit'));
        $response->assertSessionHas('success');

        $windows = ChecklistSessionWindow::query()->global()->get()->keyBy('session_type');

        $this->assertCount(3, $windows);
        $this->assertSame('06:00:00', $windows['breakfast']->start_time);
        $this->assertSame('11:00:00', $windows['breakfast']->end_time);
        $this->assertTrue($windows['breakfast']->is_active);
        $this->assertSame('16:00:00', $windows['dinner']->start_time);
        $this->assertSame('23:00:00', $windows['dinner']->end_time);
    }

    public function test_saving_inactive_window_persists_inactive_state(): void
    {
        $payload = $this->payload();
        unset($payload['windows'][1]['is_active']);

        $this->actingAs($this->superAdmin)
            ->put(route('operational.session-windows.update'), $payload)
            ->assertRedirect();

        $lunch = ChecklistSessionWindow::query()->global()->where('session_type', 'lunch')->first();

        $this->assertNotNull($lunch);
        $this->assertFalse($lunch->is_active);
    }

    public function test_saving_global_windows_does_not_change_outlet_override(): void
    {
        $this->makeWindow($this->restaurant->id, 'lunch', '12:00:00', '15:00:00');

        $this->actingAs($this->superAdmin)
            ->put(route('operational.session-windows.update'), $this->payload())
            ->assertRedirect();

        $override = ChecklistSessionWindow::query()
            ->forRestaurant($this->restaurant->id)
            ->where('session_type', 'lunch')
            ->first();

        $this->assertNotNull($override);
        $this->assertSame('12:00:00', $override->start_time);
        $this->assertSame('15:00:00', $override->end_time);
        $this->assertSame(3, ChecklistSessionWindow::query()->global()->count());
    }

    public function test_super_admin_can_create_outlet_override(): void
    {
        $payload = $this->payload();
        $payload['restaurant_id'] = $this->restaurant->id;

        $this->actingAs($this->superAdmin)
            ->put(route('operational.session-windows.update'), $payload)
            ->assertRedirect(route('operational.session-windows.edit', ['restaurant_id' => $this->restaurant->id]))
            ->assertSessionHas('success');

        $this->assertSame(3, ChecklistSessionWindow::query()->forRestaurant($this->restaurant->id)->count());
        $this->assertSame(0, ChecklistSessionWindow::query()->global()->count());
    }

    public function test_hapus_override_removes_outlet_rows(): void
    {
        $this->makeWindow($this->restaurant->id, 'breakfast', '06:00:00', '11:00:00');
        $this->makeWindow($this->restaurant->id, 'lunch', '11:00:00', '16:00:00');
        $this->makeWindow($this->restaurant->id, 'dinner', '16:00:00', '23:00:00');

        $payload = $this->payload();
        $payload['restaurant_id'] = $this->restaurant->id;
        $payload['remove_override'] = 1;

        $this->actingAs($this->superAdmin)
            ->put(route('operational.session-windows.update'), $payload)
            ->assertRedirect(route('operational.session-windows.edit', ['restaurant_id' => $this->restaurant->id]))
            ->assertSessionHas('success');

        $this->assertSame(0, ChecklistSessionWindow::query()->forRestaurant($this->restaurant->id)->count());
    }

    public function test_overlapping_active_windows_are_rejected(): void
    {
        $payload = $this->payload();
        $payload['windows'][1]['start_time'] = '10:00'; // lunch mulai sebelum breakfast selesai

        $this->actingAs($this->superAdmin)
            ->put(route('operational.session-windows.update'), $payload)
            ->assertSessionHasErrors('windows');

        $this->assertSame(0, ChecklistSessionWindow::query()->count());
    }

    public function test_zero_length_active_window_is_rejected(): void
    {
        $payload = $this->payload();
        $payload['windows'][0]['end_time'] = '06:00';

        $this->actingAs($this->superAdmin)
            ->put(route('operational.session-windows.update'), $payload)
            ->assertSessionHasErrors();

        $this->assertSame(0, ChecklistSessionWindow::query()->count());
    }

    public function test_inactive_window_may_overlap(): void
    {
        $payload = $this->payload();
        $payload['windows'][1]['start_time'] = '10:00';
        unset($payload['windows'][1]['is_active']);

        $this->actingAs($this->superAdmin)
            ->put(route('operational.session-windows.update'), $payload)
            ->assertSessionHasNoErrors()
            ->assertRedirect();
    }

    public function test_effective_table_does_not_query_per_outlet(): void
    {
        $this->makeRestaurant('XFH', 'Xiang Fu Hai');
        $this->makeRestaurant('CHA', 'Chamas');
        $this->makeRestaurant('NJR', 'Nagano');

        $this->makeWindow(null, 'lunch', '11:00:00', '16:00:00');
        $this->makeWindow($this->restaurant->id, 'lunch', '12:00:00', '15:00:00');

        DB::flushQueryLog();
        DB::enableQueryLog();

        $this->actingAs($this->superAdmin)
            ->get(route('operational.session-windows.edit'))
            ->assertOk();

        $queries = collect(DB::getQueryLog())
            ->filter(fn (array $query) => str_contains($query['query'], 'checklist_session_windows'))
            ->count();

        DB::disableQueryLog();

        $this->assertLessThanOrEqual(2, $queries, 'Halaman tidak boleh melakukan query per outlet.');
    }

    private function makeWindow(?int $restaurantId, string $session, string $start, string $end): ChecklistSessionWindow
    {
        return ChecklistSessionWindow::create([
            'restaurant_id' => $restaurantId,
            'session_type' => $session,
            'start_time' => $start,
            'end_time' => $end,
            'is_active' => true,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(): array
    {
        return [
            'restaurant_id' => '',
            'windows' => [
                ['session_type' => 'breakfast', 'start_time' => '06:00', 'end_time' => '11:00', 'is_active' => '1'],
                ['session_type' => 'lunch', 'start_time' => '11:00', 'end_time' => '16:00', 'is_active' => '1'],
                ['session_type' => 'dinner', 'start_time' => '16:00', 'end_time' => '23:00', 'is_active' => '1'],
            ],
        ];
    }
}
