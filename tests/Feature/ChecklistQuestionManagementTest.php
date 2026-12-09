<?php

namespace Tests\Feature;

use App\Models\ChecklistQuestion;
use App\Models\ChecklistSection;
use App\Models\ChecklistSubmission;
use App\Models\Restaurant;
use App\Models\User;
use Spatie\Permission\Models\Role;

class ChecklistQuestionManagementTest extends OperationalChecklistTestCase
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

    public function test_operational_question_page_is_available_for_buffet_section(): void
    {
        $this->makeBuffetItem('Buffet item only', 1);

        $this->actingAs($this->superAdmin)
            ->get(route('operational.questions.create', ['section' => $this->buffetSection->id]))
            ->assertOk()
            ->assertSee('Pertanyaan Checklist')
            ->assertDontSee('Buffet item only');
    }

    public function test_operational_question_can_be_created_on_buffet_section(): void
    {
        $this->actingAs($this->superAdmin)
            ->post(route('operational.questions.store', $this->buffetSection->id), [
                'session_type' => 'lunch',
                'check_point' => 'Buffet area clean',
                'answer_type' => 'yes_no',
                'sort_order' => 1,
                'is_active' => 1,
            ])
            ->assertRedirect(route('operational.questions.create', ['section' => $this->buffetSection->id]))
            ->assertSessionHas('success');

        $question = ChecklistQuestion::query()
            ->where('check_point', 'Buffet area clean')
            ->firstOrFail();

        $this->assertFalse($question->is_buffet_item);
        $this->assertSame($this->buffetSection->id, $question->section_id);
    }

    public function test_buffet_items_and_operational_questions_are_listed_separately(): void
    {
        $this->makeBuffetItem('Buffet item only', 1);
        $this->makeOperationalQuestion('Operational only', 'lunch');

        $this->actingAs($this->superAdmin)
            ->get(route('operational.questions.create', ['section' => $this->buffetSection->id]))
            ->assertOk()
            ->assertSee('Operational only')
            ->assertDontSee('Buffet item only');

        $this->actingAs($this->superAdmin)
            ->get(route('operational.buffet-items.index', $this->buffetSection->id))
            ->assertOk()
            ->assertSee('Buffet item only')
            ->assertDontSee('Operational only');
    }

    public function test_buffet_item_cannot_be_managed_through_operational_question_routes(): void
    {
        $item = $this->makeBuffetItem('Buffet item only', 1);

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
            'check_point' => 'Buffet item only',
        ]);
    }

    public function test_sections_index_shows_both_management_links_for_buffet_section(): void
    {
        $this->actingAs($this->superAdmin)
            ->get(route('operational.sections.index'))
            ->assertOk()
            ->assertSee(route('operational.questions.create', ['section' => $this->buffetSection->id]), false)
            ->assertSee(route('operational.buffet-items.index', $this->buffetSection->id), false);
    }

    public function test_buffet_section_with_operational_question_appears_in_session_checklist(): void
    {
        $this->makeBuffetItem('Buffet item only', 1);
        $question = $this->makeOperationalQuestion('Session check', 'lunch');
        $employee = $this->makeEmployee($this->restaurant, 'Staff Session');
        $this->makeAllDayWindow('lunch');

        $this->travelTo(now()->setTime(13, 0));

        $this->get(route('operational.entry', $this->restaurant->checklist_token))
            ->assertOk()
            ->assertSee(route('operational.section', [
                $this->restaurant->checklist_token,
                $this->buffetSection->id,
            ]), false);

        $this->get(route('operational.section', [
            $this->restaurant->checklist_token,
            $this->buffetSection->id,
        ]))
            ->assertOk()
            ->assertSee('Session check')
            ->assertDontSee('Buffet item only');

        $this->post(route('operational.submit', [
            $this->restaurant->checklist_token,
            $this->buffetSection->id,
        ]), [
            'employee_id' => $employee->id,
            'answers' => [
                ['question_id' => $question->id, 'value' => 'yes'],
            ],
        ])->assertRedirect(route('operational.submitted', $this->restaurant->checklist_token));

        $this->assertSame(1, ChecklistSubmission::query()->count());
    }

    private function makeBuffetItem(string $checkPoint, int $sortOrder): ChecklistQuestion
    {
        return $this->makeQuestion($this->buffetSection, 'breakfast', [
            'check_point' => $checkPoint,
            'is_buffet_item' => true,
            'sort_order' => $sortOrder,
        ]);
    }

    private function makeOperationalQuestion(string $checkPoint, string $session): ChecklistQuestion
    {
        return $this->makeQuestion($this->buffetSection, $session, [
            'check_point' => $checkPoint,
            'is_buffet_item' => false,
            'sort_order' => 1,
        ]);
    }
}
