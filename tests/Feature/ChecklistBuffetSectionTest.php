<?php

namespace Tests\Feature;

use App\Models\ChecklistBuffetCheck;
use App\Models\ChecklistSection;
use App\Models\Restaurant;
use App\Models\User;
use Spatie\Permission\Models\Role;

class ChecklistBuffetSectionTest extends OperationalChecklistTestCase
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

    public function test_creating_buffet_section_seeds_seven_items_once(): void
    {
        $this->actingAs($this->superAdmin)
            ->post(route('operational.sections.store'), $this->sectionPayload([
                'name' => 'BUFFET LINE 1',
            ]))
            ->assertRedirect(route('operational.sections.index', [
                'restaurant_id' => $this->restaurant->id,
            ]))
            ->assertSessionHas('success');

        $section = ChecklistSection::query()->where('name', 'BUFFET LINE 1')->firstOrFail();

        $this->assertTrue($section->is_buffet);
        $this->assertNotNull($section->buffet_template_seeded_at);
        $this->assertSame(7, $section->questions()->count());
    }

    public function test_creating_regular_section_does_not_seed_items(): void
    {
        $this->actingAs($this->superAdmin)
            ->post(route('operational.sections.store'), $this->sectionPayload([
                'name' => 'BAR STATION',
                'is_buffet' => 0,
            ]))
            ->assertRedirect();

        $section = ChecklistSection::query()->where('name', 'BAR STATION')->firstOrFail();

        $this->assertFalse($section->is_buffet);
        $this->assertNull($section->buffet_template_seeded_at);
        $this->assertSame(0, $section->questions()->count());
    }

    public function test_updating_buffet_section_does_not_reseed_after_items_deleted(): void
    {
        $section = $this->createBuffetSection('BUFFET LINE 1');
        $section->questions()->delete();

        $this->actingAs($this->superAdmin)
            ->put(route('operational.sections.update', $section->id), $this->sectionPayload([
                'name' => 'BUFFET LINE 1',
            ]))
            ->assertRedirect();

        $section->refresh();

        $this->assertNotNull($section->buffet_template_seeded_at);
        $this->assertSame(0, $section->questions()->count());
    }

    public function test_toggling_buffet_off_keeps_items_and_seed_flag(): void
    {
        $section = $this->createBuffetSection('BUFFET LINE 1');

        $this->actingAs($this->superAdmin)
            ->put(route('operational.sections.update', $section->id), $this->sectionPayload([
                'name' => 'BUFFET LINE 1',
                'is_buffet' => 0,
            ]))
            ->assertRedirect();

        $section->refresh();

        $this->assertFalse($section->is_buffet);
        $this->assertNotNull($section->buffet_template_seeded_at);
        $this->assertSame(7, $section->questions()->count());
    }

    public function test_destroy_blocked_when_buffet_area_has_history(): void
    {
        $section = $this->createBuffetSection('BUFFET LINE 1');

        ChecklistBuffetCheck::create([
            'restaurant_id' => $this->restaurant->id,
            'section_id' => $section->id,
            'date' => now()->toDateString(),
            'scheduled_time' => '08:00:00',
            'checked_at' => now(),
        ]);

        $this->actingAs($this->superAdmin)
            ->from(route('operational.sections.index'))
            ->delete(route('operational.sections.destroy', $section->id))
            ->assertRedirect(route('operational.sections.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('checklist_sections', ['id' => $section->id]);
    }

    public function test_destroy_allowed_for_buffet_area_without_history(): void
    {
        $section = $this->createBuffetSection('BUFFET LINE 1');

        $this->actingAs($this->superAdmin)
            ->delete(route('operational.sections.destroy', $section->id))
            ->assertRedirect(route('operational.sections.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('checklist_sections', ['id' => $section->id]);
        $this->assertSame(0, $section->questions()->count());
    }

    public function test_index_can_filter_buffet_sections(): void
    {
        $buffet = $this->createBuffetSection('BUFFET LINE 1');
        $regular = $this->makeSection($this->restaurant, 'BAR STATION');

        $this->actingAs($this->superAdmin)
            ->get(route('operational.sections.index', ['type' => 'buffet']))
            ->assertOk()
            ->assertSee($buffet->name)
            ->assertDontSee($regular->name);
    }

    public function test_buffet_toggle_with_existing_operational_question_still_seeds_items(): void
    {
        $section = $this->makeSection($this->restaurant, 'MIXED SECTION');
        $this->makeQuestion($section, 'lunch', ['check_point' => 'Operational check']);

        $this->actingAs($this->superAdmin)
            ->put(route('operational.sections.update', $section->id), $this->sectionPayload([
                'name' => 'MIXED SECTION',
                'is_buffet' => 1,
            ]))
            ->assertRedirect();

        $section->refresh();

        $this->assertTrue($section->is_buffet);
        $this->assertNotNull($section->buffet_template_seeded_at);
        $this->assertSame(8, $section->questions()->count());
        $this->assertSame(7, $section->questions()->where('is_buffet_item', true)->count());
        $this->assertSame(1, $section->questions()->where('is_buffet_item', false)->count());
    }

    private function createBuffetSection(string $name): ChecklistSection
    {
        $this->actingAs($this->superAdmin)
            ->post(route('operational.sections.store'), $this->sectionPayload(['name' => $name]))
            ->assertRedirect();

        return ChecklistSection::query()->where('name', $name)->firstOrFail();
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function sectionPayload(array $overrides = []): array
    {
        return array_merge([
            'restaurant_id' => $this->restaurant->id,
            'name' => 'SECTION',
            'sort_order' => 1,
            'is_active' => 1,
            'is_buffet' => 1,
        ], $overrides);
    }
}
