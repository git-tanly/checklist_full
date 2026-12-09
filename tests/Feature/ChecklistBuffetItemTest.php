<?php

namespace Tests\Feature;

use App\Models\ChecklistBuffetAnswer;
use App\Models\ChecklistBuffetCheck;
use App\Models\ChecklistQuestion;
use App\Models\ChecklistSection;
use App\Models\Restaurant;
use App\Models\User;
use Spatie\Permission\Models\Role;

class ChecklistBuffetItemTest extends OperationalChecklistTestCase
{
    private User $superAdmin;

    private Restaurant $restaurant;

    private ChecklistSection $buffetSection;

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

        $this->buffetSection = $this->makeSection($this->restaurant, 'BUFFET LINE 1');
        $this->buffetSection->update([
            'is_buffet' => true,
            'buffet_template_seeded_at' => now(),
        ]);
    }

    public function test_index_lists_items_ordered_by_sort_order(): void
    {
        $this->makeItem('ITEM B', 2);
        $this->makeItem('ITEM A', 1);

        $this->actingAs($this->superAdmin)
            ->get(route('operational.buffet-items.index', $this->buffetSection->id))
            ->assertOk()
            ->assertSee('BUFFET LINE 1')
            ->assertSeeInOrder(['ITEM A', 'ITEM B']);
    }

    public function test_store_creates_yes_no_item_with_placeholder_session(): void
    {
        $this->actingAs($this->superAdmin)
            ->post(route('operational.buffet-items.store', $this->buffetSection->id), [
                'check_point' => 'Buffet level',
                'key_check_point' => 'Never top up old food with new.',
                'sort_order' => 3,
                'is_active' => 1,
            ])
            ->assertRedirect(route('operational.buffet-items.index', $this->buffetSection->id))
            ->assertSessionHas('success');

        $item = ChecklistQuestion::query()->where('check_point', 'Buffet level')->firstOrFail();

        $this->assertSame($this->buffetSection->id, $item->section_id);
        $this->assertSame('yes_no', $item->answer_type);
        $this->assertSame('breakfast', $item->session_type);
        $this->assertNull($item->std_min);
        $this->assertNull($item->std_max);
        $this->assertNull($item->temp_max);
        $this->assertSame(3, $item->sort_order);
        $this->assertTrue($item->is_active);
        $this->assertTrue($item->is_buffet_item);
    }

    public function test_store_defaults_is_active_to_false_when_unchecked(): void
    {
        $this->actingAs($this->superAdmin)
            ->post(route('operational.buffet-items.store', $this->buffetSection->id), [
                'check_point' => 'Inactive item',
            ])
            ->assertRedirect();

        $this->assertFalse(
            ChecklistQuestion::query()->where('check_point', 'Inactive item')->firstOrFail()->is_active
        );
    }

    public function test_check_point_is_required(): void
    {
        $this->actingAs($this->superAdmin)
            ->post(route('operational.buffet-items.store', $this->buffetSection->id), [
                'key_check_point' => 'Guide only',
            ])
            ->assertSessionHasErrors('check_point');

        $this->assertSame(0, ChecklistQuestion::query()->count());
    }

    public function test_update_edits_item_fields(): void
    {
        $item = $this->makeItem('Old name', 1);

        $this->actingAs($this->superAdmin)
            ->put(route('operational.buffet-items.update', $item->id), [
                'check_point' => 'New name',
                'key_check_point' => 'New guide',
                'sort_order' => 5,
                'is_active' => 1,
            ])
            ->assertRedirect(route('operational.buffet-items.index', $this->buffetSection->id))
            ->assertSessionHas('success');

        $item->refresh();

        $this->assertSame('New name', $item->check_point);
        $this->assertSame('New guide', $item->key_check_point);
        $this->assertSame(5, $item->sort_order);
        $this->assertSame('yes_no', $item->answer_type);
        $this->assertSame('breakfast', $item->session_type);
    }

    public function test_edit_page_renders(): void
    {
        $item = $this->makeItem('Buffet level', 1);

        $this->actingAs($this->superAdmin)
            ->get(route('operational.buffet-items.edit', $item->id))
            ->assertOk()
            ->assertSee('Edit Item Buffet')
            ->assertSee('Buffet level');
    }

    public function test_destroy_keeps_history_snapshot(): void
    {
        $item = $this->makeItem('Buffet level', 1);

        $check = ChecklistBuffetCheck::create([
            'restaurant_id' => $this->restaurant->id,
            'section_id' => $this->buffetSection->id,
            'date' => now()->toDateString(),
            'scheduled_time' => '08:00:00',
            'checked_at' => now(),
        ]);

        $answer = ChecklistBuffetAnswer::create([
            'buffet_check_id' => $check->id,
            'question_id' => $item->id,
            'answer_boolean' => false,
            'remarks' => 'Perlu perbaikan',
            'result' => 'not_ok',
            'check_point' => $item->check_point,
            'key_check_point' => $item->key_check_point,
            'sort_order' => $item->sort_order,
        ]);

        $this->actingAs($this->superAdmin)
            ->delete(route('operational.buffet-items.destroy', $item->id))
            ->assertRedirect(route('operational.buffet-items.index', $this->buffetSection->id))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('checklist_questions', ['id' => $item->id]);

        $answer->refresh();

        $this->assertNull($answer->question_id);
        $this->assertSame('Buffet level', $answer->check_point);
        $this->assertFalse($answer->answer_boolean);
        $this->assertSame('not_ok', $answer->result);
    }

    public function test_non_buffet_section_returns_404(): void
    {
        $regular = $this->makeSection($this->restaurant, 'BAR STATION');

        $this->actingAs($this->superAdmin)
            ->get(route('operational.buffet-items.index', $regular->id))
            ->assertNotFound();

        $this->actingAs($this->superAdmin)
            ->post(route('operational.buffet-items.store', $regular->id), [
                'check_point' => 'Item',
            ])
            ->assertNotFound();
    }

    public function test_buffet_item_cannot_be_managed_through_operational_question_routes(): void
    {
        $item = $this->makeItem('Buffet level', 1);

        $this->actingAs($this->superAdmin)
            ->get(route('operational.questions.edit', $item->id))
            ->assertNotFound();

        $payload = [
            'session_type' => 'breakfast',
            'check_point' => 'Should not be updated',
            'answer_type' => 'yes_no',
            'sort_order' => 1,
            'is_active' => 1,
        ];

        $this->actingAs($this->superAdmin)
            ->put(route('operational.questions.update', $item->id), $payload)
            ->assertNotFound();

        $this->actingAs($this->superAdmin)
            ->delete(route('operational.questions.destroy', $item->id))
            ->assertNotFound();

        $this->assertDatabaseHas('checklist_questions', [
            'id' => $item->id,
            'check_point' => 'Buffet level',
        ]);
    }

    private function makeItem(string $checkPoint, int $sortOrder): ChecklistQuestion
    {
        return $this->makeQuestion($this->buffetSection, 'breakfast', [
            'check_point' => $checkPoint,
            'key_check_point' => 'Guide for '.$checkPoint,
            'is_buffet_item' => true,
            'sort_order' => $sortOrder,
        ]);
    }
}
