<?php

namespace Tests\Feature;

use App\Models\ChecklistSection;
use App\Services\Operational\ChecklistBuffetTemplate;

class ChecklistBuffetTemplateTest extends OperationalChecklistTestCase
{
    private ChecklistBuffetTemplate $template;

    protected function setUp(): void
    {
        parent::setUp();

        $this->template = app(ChecklistBuffetTemplate::class);
    }

    public function test_provision_creates_seven_standard_items(): void
    {
        $section = $this->makeBuffetSection();

        $this->template->provision($section);

        $questions = $section->questions()->orderBy('sort_order')->get();

        $this->assertCount(7, $questions);
        $this->assertSame('Buffet level', $questions[0]->check_point);
        $this->assertSame('Presentation', $questions[1]->check_point);
        $this->assertSame('Pass-around item served', $questions[6]->check_point);
        $this->assertSame('yes_no', $questions[0]->answer_type);
        $this->assertSame('breakfast', $questions[0]->session_type);
        $this->assertSame([1, 2, 3, 4, 5, 6, 7], $questions->pluck('sort_order')->all());
        $this->assertTrue($questions[0]->is_active);
        $this->assertTrue($questions->every(fn ($question) => $question->is_buffet_item));
        $this->assertNotNull($section->fresh()->buffet_template_seeded_at);
    }

    public function test_third_item_uses_outlet_name_instead_of_placeholder(): void
    {
        $section = $this->makeBuffetSection();

        $this->template->provision($section);

        $temperatureItem = $section->questions()
            ->where('check_point', 'Temperature')
            ->first();

        $this->assertStringContainsString('209 Dining', $temperatureItem->key_check_point);
        $this->assertStringNotContainsString('{outlet}', $temperatureItem->key_check_point);
    }

    public function test_provision_is_idempotent(): void
    {
        $section = $this->makeBuffetSection();

        $this->template->provision($section);
        $this->template->provision($section);

        $this->assertSame(7, $section->questions()->count());
    }

    public function test_provision_does_not_overwrite_existing_buffet_items(): void
    {
        $section = $this->makeBuffetSection();
        $this->makeQuestion($section, 'breakfast', [
            'check_point' => 'Custom item',
            'is_buffet_item' => true,
        ]);

        $this->template->provision($section);

        $this->assertSame(1, $section->questions()->count());
        $this->assertSame('Custom item', $section->questions()->first()->check_point);
        $this->assertNotNull($section->fresh()->buffet_template_seeded_at);
    }

    public function test_provision_adds_items_even_when_operational_questions_exist(): void
    {
        $section = $this->makeBuffetSection();
        $this->makeQuestion($section, 'lunch', [
            'check_point' => 'Operational check',
            'is_buffet_item' => false,
        ]);

        $this->template->provision($section);

        $this->assertSame(8, $section->questions()->count());
        $this->assertSame(7, $section->questions()->where('is_buffet_item', true)->count());
        $this->assertSame(
            'Operational check',
            $section->questions()->where('is_buffet_item', false)->value('check_point')
        );
    }

    public function test_provision_does_not_reseed_after_items_are_deleted(): void
    {
        $section = $this->makeBuffetSection();

        $this->template->provision($section);
        $section->questions()->delete();

        $this->template->provision($section->fresh());

        $this->assertSame(0, $section->questions()->count());
    }

    private function makeBuffetSection(): ChecklistSection
    {
        $restaurant = $this->makeRestaurant('209', '209 Dining');
        $section = $this->makeSection($restaurant, 'BUFFET LINE 1');
        $section->update(['is_buffet' => true]);

        return $section;
    }
}
