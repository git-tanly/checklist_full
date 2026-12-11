<?php

namespace Tests\Feature;

use App\Models\DailyReport;
use App\Models\DailyReportDetail;
use App\Models\Restaurant;
use App\Models\User;
use Spatie\Permission\Models\Role;

class DailyReportStoredXssTest extends OperationalChecklistTestCase
{
    private Restaurant $restaurant;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'Daily Worker']);

        $this->restaurant = $this->makeRestaurant('209', '209 Dining');
    }

    public function test_draft_submission_sanitizes_malicious_json_fields(): void
    {
        $user = $this->makeStaffUser();
        $payload = '<img src=x onerror=alert(document.domain)>';

        $response = $this->actingAs($user)->post(route('daily-reports.store'), [
            'restaurant_id' => $this->restaurant->id,
            'date' => now()->toDateString(),
            'action' => 'draft',
            'session' => [
                'breakfast' => [
                    'revenue_food' => '1.000',
                    'revenue_beverage' => '2.000',
                    'revenue_others' => '0',
                    'revenue_event' => '0',
                    'cover_data' => ['total_actual_cover' => 10],
                    'competitor_data' => ['shangrila_cover' => 1],
                    'additional_data' => [],
                    'remarks' => 'Aman',
                    'staff_on_duty' => json_encode([$payload, 'Alice']),
                    'upselling_data' => json_encode([
                        'food' => [['name' => $payload, 'pax' => '2']],
                        'beverage' => [['name' => 'Iced Tea', 'pax' => '3']],
                    ]),
                    'vip_remarks' => json_encode([['name' => $payload, 'position' => $payload]]),
                ],
            ],
        ]);

        $response->assertRedirect(route('daily-reports.index'));
        $response->assertSessionHasNoErrors();

        $detail = DailyReportDetail::query()->firstOrFail();

        $this->assertSame([], $detail->upselling_data['food']);
        $this->assertSame([['name' => 'Iced Tea', 'pax' => 3]], $detail->upselling_data['beverage']);
        $this->assertSame(['Alice'], $detail->staff_on_duty);
        $this->assertSame([], $detail->vip_remarks);
        $this->assertStringNotContainsString('<img', json_encode($detail->upselling_data));
        $this->assertStringNotContainsString('onerror', json_encode($detail->vip_remarks));
    }

    public function test_safe_json_values_are_preserved(): void
    {
        $user = $this->makeStaffUser();

        $response = $this->actingAs($user)->post(route('daily-reports.store'), [
            'restaurant_id' => $this->restaurant->id,
            'date' => now()->toDateString(),
            'action' => 'draft',
            'session' => [
                'breakfast' => [
                    'revenue_food' => '0',
                    'revenue_beverage' => '0',
                    'revenue_others' => '0',
                    'revenue_event' => '0',
                    'cover_data' => [],
                    'competitor_data' => [],
                    'additional_data' => [],
                    'remarks' => 'Aman',
                    'staff_on_duty' => json_encode(['Alice', 'Bob']),
                    'upselling_data' => json_encode([
                        'food' => [['name' => 'Fish & Chips', 'pax' => '2']],
                        'beverage' => [],
                    ]),
                    'vip_remarks' => json_encode([['name' => 'Mr. Smith', 'position' => 'CEO']]),
                ],
            ],
        ]);

        $response->assertRedirect(route('daily-reports.index'));
        $response->assertSessionHasNoErrors();

        $detail = DailyReportDetail::query()->firstOrFail();

        $this->assertSame([['name' => 'Fish & Chips', 'pax' => 2]], $detail->upselling_data['food']);
        $this->assertSame(['Alice', 'Bob'], $detail->staff_on_duty);
        $this->assertSame([['name' => 'Mr. Smith', 'position' => 'CEO']], $detail->vip_remarks);
    }

    public function test_malformed_session_payload_does_not_error(): void
    {
        $user = $this->makeStaffUser();

        $response = $this->actingAs($user)->post(route('daily-reports.store'), [
            'restaurant_id' => $this->restaurant->id,
            'date' => now()->toDateString(),
            'action' => 'draft',
            'session' => [
                'breakfast' => 'bukan-array',
            ],
        ]);

        $response->assertRedirect(route('daily-reports.index'));
        $response->assertSessionHasNoErrors();
        $this->assertSame(0, DailyReportDetail::count());
    }

    public function test_create_renderer_escapes_json_derived_values(): void
    {
        $user = $this->makeStaffUser();

        $response = $this->actingAs($user)->get(route('daily-reports.create'));

        $response->assertOk();
        $response->assertDontSee('@js(', false);
        $response->assertSee('escapeHtml(String(item.name', false);
        $response->assertSee('escapeHtml(String(item.position', false);
        $response->assertSee('escapeHtml(String(name', false);
    }

    public function test_edit_renderer_escapes_json_derived_values(): void
    {
        $user = $this->makeStaffUser();
        $payload = '<img src=x onerror=alert(1)>';

        $report = DailyReport::create([
            'restaurant_id' => $this->restaurant->id,
            'user_id' => $user->id,
            'date' => now()->toDateString(),
            'status' => 'draft',
        ]);

        $report->details()->create([
            'session_type' => 'breakfast',
            'revenue_food' => 0,
            'revenue_beverage' => 0,
            'revenue_others' => 0,
            'revenue_event' => 0,
            'cover_data' => [],
            'competitor_data' => [],
            'additional_data' => [],
            'remarks' => 'Aman',
            'upselling_data' => [
                'food' => [['name' => $payload, 'pax' => 1]],
                'beverage' => [],
            ],
            'vip_remarks' => [['name' => $payload, 'position' => 'CEO']],
            'staff_on_duty' => [$payload],
        ]);

        $response = $this->actingAs($user)->get(route('daily-reports.edit', $report));

        $response->assertOk();
        $response->assertDontSee($payload, false);
        $response->assertSee('escapeHtml(String(item.name', false);
        $response->assertSee('escapeHtml(String(item.position', false);
        $response->assertSee('escapeHtml(String(name', false);
    }

    public function test_ird_edit_page_does_not_emit_raw_vip_payload(): void
    {
        $restaurant = $this->makeRestaurant('IRD', 'In Room Dining');
        $user = $this->makeStaffUser($restaurant, 'staffird@example.test');
        $payload = '<img src=x onerror=alert(1)>';

        $report = DailyReport::create([
            'restaurant_id' => $restaurant->id,
            'user_id' => $user->id,
            'date' => now()->toDateString(),
            'status' => 'draft',
        ]);

        $report->details()->create([
            'session_type' => 'breakfast',
            'revenue_food' => 0,
            'revenue_beverage' => 0,
            'revenue_others' => 0,
            'revenue_event' => 0,
            'cover_data' => [],
            'competitor_data' => [],
            'additional_data' => [],
            'remarks' => 'Aman',
            'upselling_data' => ['food' => [], 'beverage' => []],
            'vip_remarks' => [['name' => $payload, 'position' => 'CEO']],
            'staff_on_duty' => [],
        ]);

        $response = $this->actingAs($user)->get(route('daily-reports.edit', $report));

        $response->assertOk();
        $response->assertDontSee($payload, false);
    }

    private function makeStaffUser(?Restaurant $restaurant = null, string $email = 'staff209@example.test'): User
    {
        $restaurant ??= $this->restaurant;

        $user = User::factory()->create([
            'name' => 'Staff '.$restaurant->code,
            'email' => $email,
        ]);

        $user->assignRole('Daily Worker');
        $user->restaurants()->attach($restaurant->id);

        return $user;
    }
}
