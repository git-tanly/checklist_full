<?php

namespace Tests\Feature;

use App\Models\ChecklistBuffetAnswer;
use App\Models\ChecklistBuffetCheck;
use App\Models\ChecklistBuffetTemperature;
use App\Models\ChecklistSubmission;
use App\Models\Employee;
use App\Models\Restaurant;
use App\Models\User;
use Spatie\Permission\Models\Role;

class OperationalBuffetReviewTest extends OperationalChecklistTestCase
{
    private Restaurant $outletA;

    private Restaurant $outletB;

    private User $managerA;

    private User $managerB;

    private User $superAdmin;

    private ChecklistBuffetCheck $checkA;

    private ChecklistBuffetCheck $checkB;

    protected function setUp(): void
    {
        parent::setUp();

        foreach (['Super Admin', 'Restaurant Manager'] as $roleName) {
            Role::firstOrCreate(['name' => $roleName]);
        }

        $this->outletA = $this->makeRestaurant('209', '209 Dining');
        $this->outletB = $this->makeRestaurant('XFH', 'Xiang Fu Hai');

        $this->managerA = $this->makeManager('manager.a@test.local', 'Manager A', $this->outletA);
        $this->managerB = $this->makeManager('manager.b@test.local', 'Manager B', $this->outletB);

        $this->superAdmin = User::create([
            'name' => 'Super Test',
            'email' => 'super@test.local',
            'password' => 'password',
        ]);
        $this->superAdmin->assignRole('Super Admin');

        $sectionA = $this->makeBuffetSection($this->outletA, 'BUFFET A');
        $itemA = $this->makeQuestion($sectionA, 'breakfast', [
            'check_point' => 'Buffet level A',
            'key_check_point' => 'Refill before empty',
            'is_buffet_item' => true,
            'sort_order' => 1,
        ]);
        $employeeA = $this->makeEmployee($this->outletA, 'Staff A');
        $this->checkA = $this->makeBuffetCheck($this->outletA, $sectionA, $employeeA, $itemA);

        $sectionB = $this->makeBuffetSection($this->outletB, 'BUFFET B');
        $itemB = $this->makeQuestion($sectionB, 'breakfast', [
            'check_point' => 'Buffet level B',
            'is_buffet_item' => true,
            'sort_order' => 1,
        ]);
        $employeeB = $this->makeEmployee($this->outletB, 'Staff B');
        $this->checkB = $this->makeBuffetCheck($this->outletB, $sectionB, $employeeB, $itemB);
    }

    public function test_manager_only_sees_own_outlet_buffet_checks(): void
    {
        $this->actingAs($this->managerA)
            ->get(route('operational-checklists.index', ['tab' => 'buffet']))
            ->assertOk()
            ->assertSee('209 Dining')
            ->assertDontSee('Xiang Fu Hai');
    }

    public function test_buffet_tab_and_session_tab_are_separate(): void
    {
        $section = $this->makeSection($this->outletA, 'REGULAR SECTION');
        $employee = $this->makeEmployee($this->outletA, 'Staff Regular');

        ChecklistSubmission::create([
            'restaurant_id' => $this->outletA->id,
            'section_id' => $section->id,
            'employee_id' => $employee->id,
            'session_type' => 'lunch',
            'date' => now()->toDateString(),
            'status' => 'pending',
            'submitted_at' => now(),
        ]);

        $this->actingAs($this->superAdmin)
            ->get(route('operational-checklists.index', ['tab' => 'buffet']))
            ->assertOk()
            ->assertSee('BUFFET A')
            ->assertDontSee('REGULAR SECTION');

        $this->actingAs($this->superAdmin)
            ->get(route('operational-checklists.index'))
            ->assertOk()
            ->assertSee('REGULAR SECTION')
            ->assertDontSee('BUFFET A');
    }

    public function test_manager_can_view_own_buffet_detail(): void
    {
        $this->actingAs($this->managerA)
            ->get(route('operational-checklists.buffet.show', $this->checkA->id))
            ->assertOk()
            ->assertSee('BUFFET A')
            ->assertSee('Buffet level A')
            ->assertSee('Grilled chicken');
    }

    public function test_manager_from_other_outlet_cannot_view_or_verify_buffet(): void
    {
        $this->actingAs($this->managerB)
            ->get(route('operational-checklists.buffet.show', $this->checkA->id))
            ->assertRedirect(route('operational-checklists.index', ['tab' => 'buffet']))
            ->assertSessionHas('error');

        $this->actingAs($this->managerB)
            ->patch(route('operational-checklists.buffet.verify', $this->checkA->id))
            ->assertRedirect(route('operational-checklists.index', ['tab' => 'buffet']))
            ->assertSessionHas('error');

        $this->assertSame('pending', $this->checkA->fresh()->status);
    }

    public function test_super_admin_can_verify_any_buffet_check(): void
    {
        $this->actingAs($this->superAdmin)
            ->patch(route('operational-checklists.buffet.verify', $this->checkA->id))
            ->assertSessionHas('success');

        $check = $this->checkA->fresh();

        $this->assertSame('verified', $check->status);
        $this->assertSame($this->superAdmin->id, $check->verified_by);
        $this->assertNotNull($check->verified_at);
    }

    public function test_only_pending_buffet_check_can_be_verified(): void
    {
        $this->checkA->update(['status' => 'verified']);

        $this->actingAs($this->superAdmin)
            ->patch(route('operational-checklists.buffet.verify', $this->checkA->id))
            ->assertSessionHas('error');
    }

    public function test_reject_requires_note(): void
    {
        $this->actingAs($this->superAdmin)
            ->patch(route('operational-checklists.buffet.reject', $this->checkA->id), [
                'verification_note' => '',
            ])
            ->assertSessionHasErrors('verification_note');

        $this->assertSame('pending', $this->checkA->fresh()->status);
    }

    public function test_reject_sets_status_and_note(): void
    {
        $this->actingAs($this->superAdmin)
            ->patch(route('operational-checklists.buffet.reject', $this->checkA->id), [
                'verification_note' => 'Suhu food perlu dicek ulang.',
            ])
            ->assertSessionHas('success');

        $check = $this->checkA->fresh();

        $this->assertSame('rejected', $check->status);
        $this->assertSame('Suhu food perlu dicek ulang.', $check->verification_note);
        $this->assertSame($this->superAdmin->id, $check->verified_by);
    }

    public function test_buffet_detail_marks_cold_food_as_not_ok(): void
    {
        $section = $this->makeBuffetSection($this->outletA, 'BUFFET TEMP');
        $item = $this->makeQuestion($section, 'breakfast', [
            'check_point' => 'Buffet level temp',
            'is_buffet_item' => true,
            'sort_order' => 1,
        ]);
        $employee = $this->makeEmployee($this->outletA, 'Staff Temp');

        $check = $this->makeBuffetCheck($this->outletA, $section, $employee, $item);
        $check->temperatures()->create([
            'food_name' => 'Cold soup',
            'temperature' => 55,
            'sort_order' => 2,
            'result' => 'not_ok',
            'std_min' => 60,
        ]);
        $check->temperatures()->where('food_name', 'Grilled chicken')->first()
            ->update(['result' => 'ok', 'std_min' => 60]);

        $this->actingAs($this->managerA)
            ->get(route('operational-checklists.buffet.show', $check->id))
            ->assertOk()
            ->assertSee('Cold soup')
            ->assertSee('NOT OK')
            ->assertSee('60');
    }

    private function makeManager(string $email, string $name, Restaurant $outlet): User
    {
        $user = User::create([
            'name' => $name,
            'email' => $email,
            'password' => 'password',
        ]);

        $user->assignRole('Restaurant Manager');
        $user->restaurants()->sync([$outlet->id]);

        return $user;
    }

    private function makeBuffetSection(Restaurant $outlet, string $name)
    {
        $section = $this->makeSection($outlet, $name);
        $section->update([
            'is_buffet' => true,
            'buffet_template_seeded_at' => now(),
        ]);

        return $section;
    }

    private function makeBuffetCheck(
        Restaurant $outlet,
        $section,
        Employee $employee,
        $item
    ): ChecklistBuffetCheck {
        $check = ChecklistBuffetCheck::create([
            'restaurant_id' => $outlet->id,
            'section_id' => $section->id,
            'employee_id' => $employee->id,
            'date' => now()->toDateString(),
            'scheduled_time' => '08:00:00',
            'checked_at' => now(),
            'status' => 'pending',
        ]);

        ChecklistBuffetAnswer::create([
            'buffet_check_id' => $check->id,
            'question_id' => $item->id,
            'answer_boolean' => false,
            'remarks' => 'Perlu perbaikan',
            'result' => 'not_ok',
            'check_point' => $item->check_point,
            'key_check_point' => $item->key_check_point,
            'sort_order' => $item->sort_order,
        ]);

        ChecklistBuffetTemperature::create([
            'buffet_check_id' => $check->id,
            'food_name' => 'Grilled chicken',
            'temperature' => 60,
            'sort_order' => 1,
        ]);

        return $check;
    }
}
