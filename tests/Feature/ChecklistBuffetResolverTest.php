<?php

namespace Tests\Feature;

use App\Models\ChecklistBuffetWindow;
use App\Models\Restaurant;
use App\Services\Operational\ChecklistBuffetResolver;
use Carbon\Carbon;

class ChecklistBuffetResolverTest extends OperationalChecklistTestCase
{
    private ChecklistBuffetResolver $resolver;

    private Restaurant $restaurant;

    protected function setUp(): void
    {
        parent::setUp();

        $this->resolver = app(ChecklistBuffetResolver::class);
        $this->restaurant = $this->makeRestaurant('209', '209 Dining');
    }

    public function test_global_window_is_used_when_outlet_has_no_override(): void
    {
        $this->makeWindow(null, '08:00:00', '16:00:00');

        $result = $this->resolver->activeWindow(
            $this->restaurant,
            Carbon::parse('2026-12-08 12:00:00')
        );

        $this->assertSame([
            'date' => '2026-12-08',
            'start' => '08:00:00',
            'end' => '16:00:00',
        ], $result);
    }

    public function test_start_is_inclusive_and_end_is_exclusive(): void
    {
        $this->makeWindow(null, '08:00:00', '16:00:00');

        $this->assertNotNull($this->resolver->activeWindow(
            $this->restaurant,
            Carbon::parse('2026-12-08 08:00:00')
        ));

        $this->assertNull($this->resolver->activeWindow(
            $this->restaurant,
            Carbon::parse('2026-12-08 16:00:00')
        ));
    }

    public function test_cross_midnight_window_uses_previous_business_date(): void
    {
        $this->makeWindow(null, '18:00:00', '01:00:00');

        $earlyMorning = $this->resolver->activeWindow(
            $this->restaurant,
            Carbon::parse('2026-12-08 00:30:00')
        );

        $this->assertSame('2026-12-07', $earlyMorning['date']);

        $evening = $this->resolver->activeWindow(
            $this->restaurant,
            Carbon::parse('2026-12-08 20:00:00')
        );

        $this->assertSame('2026-12-08', $evening['date']);
    }

    public function test_outlet_override_wins_over_global(): void
    {
        $this->makeWindow(null, '08:00:00', '16:00:00');
        $this->makeWindow($this->restaurant->id, '10:00:00', '14:00:00');

        // Di luar override outlet, walaupun masih di dalam window global.
        $this->assertNull($this->resolver->activeWindow(
            $this->restaurant,
            Carbon::parse('2026-12-08 09:00:00')
        ));

        $result = $this->resolver->activeWindow(
            $this->restaurant,
            Carbon::parse('2026-12-08 11:00:00')
        );

        $this->assertSame('10:00:00', $result['start']);
        $this->assertSame('14:00:00', $result['end']);
    }

    public function test_inactive_outlet_window_disables_buffet_without_global_fallback(): void
    {
        $this->makeWindow(null, '08:00:00', '16:00:00');
        $this->makeWindow($this->restaurant->id, '08:00:00', '16:00:00', false);

        $this->assertNull($this->resolver->windowFor($this->restaurant));
        $this->assertNull($this->resolver->activeWindow(
            $this->restaurant,
            Carbon::parse('2026-12-08 12:00:00')
        ));
    }

    public function test_inactive_global_window_is_ignored(): void
    {
        $this->makeWindow(null, '08:00:00', '16:00:00', false);

        $this->assertNull($this->resolver->windowFor($this->restaurant));
    }

    public function test_time_outside_window_returns_null(): void
    {
        $this->makeWindow(null, '08:00:00', '16:00:00');

        $this->assertNull($this->resolver->activeWindow(
            $this->restaurant,
            Carbon::parse('2026-12-08 17:00:00')
        ));
    }

    public function test_zero_length_window_is_not_active(): void
    {
        $this->makeWindow(null, '08:00:00', '08:00:00');

        $this->assertNull($this->resolver->activeWindow(
            $this->restaurant,
            Carbon::parse('2026-12-08 08:00:00')
        ));
    }

    public function test_is_within_helper_validates_chosen_time(): void
    {
        $this->makeWindow(null, '08:00:00', '16:00:00');

        $this->assertTrue($this->resolver->isWithin(
            $this->restaurant,
            Carbon::parse('2026-12-08 12:00:00')
        ));

        $this->assertFalse($this->resolver->isWithin(
            $this->restaurant,
            Carbon::parse('2026-12-08 17:00:00')
        ));
    }

    public function test_windows_for_exposes_effective_resolution(): void
    {
        $global = $this->makeWindow(null, '08:00:00', '16:00:00');
        $outlet = $this->makeWindow($this->restaurant->id, '10:00:00', '14:00:00');

        $windows = $this->resolver->windowsFor($this->restaurant);

        $this->assertSame($global->id, $windows['global']->id);
        $this->assertSame($outlet->id, $windows['outlet']->id);
        $this->assertSame($outlet->id, $windows['effective']->id);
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
}
