<?php

namespace Tests\Feature;

use App\Models\ChecklistBuffetCheck;
use App\Models\ChecklistBuffetWindow;
use App\Models\ChecklistSection;

class OperationalBuffetFlowTest extends OperationalChecklistTestCase
{
    private $restaurant;

    private ChecklistSection $section;

    private $employee;

    private $itemA;

    private $itemB;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(now()->setTime(12, 0));

        $this->restaurant = $this->makeRestaurant('209', '209 Dining');
        $this->section = $this->makeSection($this->restaurant, 'BUFFET LINE 1');
        $this->section->update([
            'is_buffet' => true,
            'buffet_template_seeded_at' => now(),
        ]);

        $this->itemA = $this->makeQuestion($this->section, 'breakfast', [
            'check_point' => 'Buffet level',
            'key_check_point' => 'Refill before empty',
            'is_buffet_item' => true,
            'sort_order' => 1,
        ]);
        $this->itemB = $this->makeQuestion($this->section, 'breakfast', [
            'check_point' => 'Labels',
            'is_buffet_item' => true,
            'sort_order' => 2,
        ]);

        $this->employee = $this->makeEmployee($this->restaurant, 'Staff Buffet');

        ChecklistBuffetWindow::create([
            'restaurant_id' => null,
            'start_time' => '08:00:00',
            'end_time' => '16:00:00',
            'is_active' => true,
        ]);
    }

    public function test_entry_shows_buffet_area_and_form_renders(): void
    {
        $this->get(route('operational.entry', $this->restaurant->checklist_token))
            ->assertOk()
            ->assertSee('BUFFET LINE 1')
            ->assertSee('Area Buffet');

        $this->get(route('operational.buffet', [$this->restaurant->checklist_token, $this->section->id]))
            ->assertOk()
            ->assertSee('Buffet level')
            ->assertSee('Induction Display')
            ->assertSee('Food Temperature');
    }

    public function test_submit_saves_check_answers_and_temperatures(): void
    {
        $response = $this->post(route('operational.buffet.submit', [
            $this->restaurant->checklist_token,
            $this->section->id,
        ]), $this->payload());

        $response->assertRedirect(route('operational.buffet.submitted', [
            $this->restaurant->checklist_token,
            $this->section->id,
        ]));

        $check = ChecklistBuffetCheck::query()->firstOrFail();

        $this->assertSame('pending', $check->status);
        $this->assertSame($this->employee->id, $check->employee_id);
        $this->assertSame(now()->toDateString(), $check->date->toDateString());
        $this->assertSame('12:00:00', $check->scheduled_time);
        $this->assertNotNull($check->checked_at);
        $this->assertSame(2, $check->answers()->count());
        $this->assertSame(2, $check->answers()->where('result', 'ok')->count() + $check->answers()->where('result', 'not_ok')->count());
        $this->assertSame(1, $check->answers()->where('result', 'not_ok')->count());
        $this->assertSame(1, $check->temperatures()->count());
        $this->assertDatabaseHas('checklist_buffet_temperatures', [
            'buffet_check_id' => $check->id,
            'food_name' => 'Grilled chicken',
        ]);
    }

    public function test_no_answer_requires_remarks_and_photo(): void
    {
        \Illuminate\Support\Facades\Storage::fake('local');
        $payload = $this->payload();
        $payload['answers'][0] = ['question_id' => $this->itemA->id, 'value' => 'no'];

        $this->post(route('operational.buffet.submit', [
            $this->restaurant->checklist_token,
            $this->section->id,
        ]), $payload)->assertSessionHasErrors(['answers.0.remarks', 'answers.0.photo']);

        $this->assertSame(0, ChecklistBuffetCheck::query()->count());

        // Remarks terisi tetapi foto belum ada -> tetap ditolak khusus fotonya.
        $payload['answers'][0]['remarks'] = 'Level buffet kosong';
        $this->post(route('operational.buffet.submit', [
            $this->restaurant->checklist_token,
            $this->section->id,
        ]), $payload)->assertSessionHasErrors(['answers.0.photo']);

        $this->assertSame(0, ChecklistBuffetCheck::query()->count());
    }

    public function test_cold_food_requires_photo(): void
    {
        \Illuminate\Support\Facades\Storage::fake('local');
        $payload = $this->payload(['scheduled_time' => '12:00']);
        $payload['answers'] = [
            ['question_id' => $this->itemA->id, 'value' => 'yes'],
            ['question_id' => $this->itemB->id, 'value' => 'yes'],
        ];
        $payload['temperatures'] = [
            ['food_name' => 'Soup', 'temperature' => 55],
        ];

        $this->post(route('operational.buffet.submit', [
            $this->restaurant->checklist_token,
            $this->section->id,
        ]), $payload)->assertSessionHasErrors(['temperatures.0.photo']);

        $this->assertSame(0, ChecklistBuffetCheck::query()->count());

        $payload['temperatures'][0]['photo'] = \Illuminate\Http\UploadedFile::fake()->image('soup.jpg');
        $this->post(route('operational.buffet.submit', [
            $this->restaurant->checklist_token,
            $this->section->id,
        ]), $payload)->assertRedirect(route('operational.buffet.submitted', [
            $this->restaurant->checklist_token,
            $this->section->id,
        ]));

        $check = ChecklistBuffetCheck::query()->firstOrFail();
        $soup = $check->temperatures()->where('food_name', 'Soup')->firstOrFail();
        $this->assertSame('not_ok', $soup->result);
        $this->assertNotNull($soup->photo_path);
        \Illuminate\Support\Facades\Storage::disk('local')->assertExists($soup->photo_path);
    }

    public function test_multiple_checks_same_day_are_allowed(): void
    {
        $url = route('operational.buffet.submit', [
            $this->restaurant->checklist_token,
            $this->section->id,
        ]);

        $this->post($url, $this->payload(['scheduled_time' => '12:00']));
        $this->post($url, $this->payload(['scheduled_time' => '13:00']));

        $this->assertSame(2, ChecklistBuffetCheck::query()->count());
    }

    public function test_second_fill_in_same_hour_is_rejected_but_next_hour_allowed(): void
    {
        $url = route('operational.buffet.submit', [
            $this->restaurant->checklist_token,
            $this->section->id,
        ]);

        $this->post($url, $this->payload(['scheduled_time' => '11:30']))
            ->assertRedirect(route('operational.buffet.submitted', [
                $this->restaurant->checklist_token,
                $this->section->id,
            ]));

        // Jam yang sama (11:40) harus ditolak: satu jam hanya satu kali pengisian per area.
        $this->from($url)->post($url, $this->payload(['scheduled_time' => '11:40']))
            ->assertRedirect($url)
            ->assertSessionHas('error');
        $this->assertSame(1, ChecklistBuffetCheck::query()->count());

        // Jam berikutnya (12:00) masih boleh.
        $this->post($url, $this->payload(['scheduled_time' => '12:00']))
            ->assertRedirect(route('operational.buffet.submitted', [
                $this->restaurant->checklist_token,
                $this->section->id,
            ]));
        $this->assertSame(2, ChecklistBuffetCheck::query()->count());
    }

    public function test_temperature_below_60_is_not_ok_at_exactly_60_is_ok(): void
    {
        \Illuminate\Support\Facades\Storage::fake('local');
        $url = route('operational.buffet.submit', [
            $this->restaurant->checklist_token,
            $this->section->id,
        ]);

        $payload = $this->payload(['scheduled_time' => '12:00']);
        $payload['answers'] = [
            ['question_id' => $this->itemA->id, 'value' => 'yes'],
            ['question_id' => $this->itemB->id, 'value' => 'yes'],
        ];
        $payload['temperatures'] = [
            ['food_name' => 'Soup', 'temperature' => 59.9, 'photo' => \Illuminate\Http\UploadedFile::fake()->image('soup.jpg')],
            ['food_name' => 'Rice', 'temperature' => 60],
            ['food_name' => 'Chicken', 'temperature' => 62],
        ];

        $response = $this->post($url, $payload);
        $response->assertRedirect(route('operational.buffet.submitted', [
            $this->restaurant->checklist_token,
            $this->section->id,
        ]));
        // Ringkasan: 2 item OK + 2 food OK = 4 OK; 1 food di bawah 60 = 1 NOT OK.
        $response->assertSessionHas('buffet_summary', fn ($summary) => ($summary['ok'] ?? null) === 4
            && ($summary['not_ok'] ?? null) === 1
            && ($summary['foods_not_ok'] ?? null) === 1);

        $check = ChecklistBuffetCheck::query()->firstOrFail();
        $soup = $check->temperatures()->where('food_name', 'Soup')->firstOrFail();
        $rice = $check->temperatures()->where('food_name', 'Rice')->firstOrFail();
        $chicken = $check->temperatures()->where('food_name', 'Chicken')->firstOrFail();

        $this->assertSame('not_ok', $soup->result);
        $this->assertSame('60.00', (string) $soup->std_min);
        $this->assertSame('ok', $rice->result);
        $this->assertSame('ok', $chicken->result);
        $this->assertSame(12, (int) $check->scheduled_hour);
    }

    public function test_form_shows_threshold_note_and_filled_hours(): void
    {
        $url = route('operational.buffet.submit', [
            $this->restaurant->checklist_token,
            $this->section->id,
        ]);
        $this->post($url, $this->payload(['scheduled_time' => '11:30']));

        $this->get(route('operational.buffet', [$this->restaurant->checklist_token, $this->section->id]))
            ->assertOk()
            ->assertSee('60 °C')
            ->assertSee('Sudah terisi');
    }

    public function test_closed_state_shows_when_outside_window(): void
    {
        ChecklistBuffetWindow::query()->delete();
        ChecklistBuffetWindow::create([
            'restaurant_id' => null,
            'start_time' => '18:00:00',
            'end_time' => '23:00:00',
            'is_active' => true,
        ]);

        $this->get(route('operational.buffet', [$this->restaurant->checklist_token, $this->section->id]))
            ->assertOk()
            ->assertSee('Di luar jam operasional buffet')
            ->assertDontSee('Kirim Checklist Buffet');
    }

    public function test_submit_outside_window_is_rejected(): void
    {
        ChecklistBuffetWindow::query()->delete();
        ChecklistBuffetWindow::create([
            'restaurant_id' => null,
            'start_time' => '18:00:00',
            'end_time' => '23:00:00',
            'is_active' => true,
        ]);

        $this->post(route('operational.buffet.submit', [
            $this->restaurant->checklist_token,
            $this->section->id,
        ]), $this->payload())->assertSessionHas('error');

        $this->assertSame(0, ChecklistBuffetCheck::query()->count());
    }

    public function test_missing_active_item_is_rejected(): void
    {
        $payload = $this->payload();
        unset($payload['answers'][1]);

        $this->post(route('operational.buffet.submit', [
            $this->restaurant->checklist_token,
            $this->section->id,
        ]), $payload)->assertSessionHas('error');

        $this->assertSame(0, ChecklistBuffetCheck::query()->count());
    }

    public function test_non_buffet_section_returns_404(): void
    {
        $regular = $this->makeSection($this->restaurant, 'BAR STATION');

        $this->get(route('operational.buffet', [$this->restaurant->checklist_token, $regular->id]))
            ->assertNotFound();

        $this->post(route('operational.buffet.submit', [
            $this->restaurant->checklist_token,
            $regular->id,
        ]), $this->payload())->assertNotFound();
    }

    public function test_section_from_other_outlet_returns_404(): void
    {
        $other = $this->makeRestaurant('XFH', 'Xiang Fu Hai');
        $otherSection = $this->makeSection($other, 'BUFFET XFH');
        $otherSection->update(['is_buffet' => true, 'buffet_template_seeded_at' => now()]);

        $this->get(route('operational.buffet', [$this->restaurant->checklist_token, $otherSection->id]))
            ->assertNotFound();
    }

    public function test_smuggled_item_is_rejected(): void
    {
        $otherSection = $this->makeSection($this->restaurant, 'OTHER BUFFET');
        $otherSection->update(['is_buffet' => true, 'buffet_template_seeded_at' => now()]);
        $foreignItem = $this->makeQuestion($otherSection, 'breakfast', ['check_point' => 'Foreign']);

        $payload = $this->payload();
        $payload['answers'][0] = ['question_id' => $foreignItem->id, 'value' => 'yes'];

        $this->post(route('operational.buffet.submit', [
            $this->restaurant->checklist_token,
            $this->section->id,
        ]), $payload)->assertSessionHas('error');

        $this->assertSame(0, ChecklistBuffetCheck::query()->count());
    }

    public function test_inactive_buffet_section_cannot_be_filled(): void
    {
        $this->section->update(['is_active' => false]);

        $this->get(route('operational.buffet', [
            $this->restaurant->checklist_token,
            $this->section->id,
        ]))->assertNotFound();

        $this->post(route('operational.buffet.submit', [
            $this->restaurant->checklist_token,
            $this->section->id,
        ]), $this->payload())->assertNotFound();

        $this->assertSame(0, ChecklistBuffetCheck::query()->count());
    }

    public function test_submitted_page_rejects_section_from_another_outlet(): void
    {
        $other = $this->makeRestaurant('XFH', 'Xiang Fu Hai');
        $otherSection = $this->makeSection($other, 'BUFFET XFH');
        $otherSection->update(['is_buffet' => true, 'buffet_template_seeded_at' => now()]);

        $this->withSession(['buffet_summary' => $this->summary()])
            ->get(route('operational.buffet.submitted', [
                $this->restaurant->checklist_token,
                $otherSection->id,
            ]))->assertNotFound();
    }

    public function test_submitted_page_rejects_non_buffet_section(): void
    {
        $regular = $this->makeSection($this->restaurant, 'BAR STATION');

        $this->withSession(['buffet_summary' => $this->summary()])
            ->get(route('operational.buffet.submitted', [
                $this->restaurant->checklist_token,
                $regular->id,
            ]))->assertNotFound();
    }

    public function test_submitted_page_renders_for_own_buffet_section(): void
    {
        $this->withSession(['buffet_summary' => $this->summary()])
            ->get(route('operational.buffet.submitted', [
                $this->restaurant->checklist_token,
                $this->section->id,
            ]))
            ->assertOk()
            ->assertSee('BUFFET LINE 1');
    }

    public function test_operational_question_is_not_part_of_buffet_form(): void
    {
        $operational = $this->makeQuestion($this->section, 'lunch', [
            'check_point' => 'Operational only',
        ]);

        $this->get(route('operational.buffet', [
            $this->restaurant->checklist_token,
            $this->section->id,
        ]))
            ->assertOk()
            ->assertDontSee('Operational only');

        $payload = $this->payload();
        $payload['answers'][] = ['question_id' => $operational->id, 'value' => 'yes'];

        $this->post(route('operational.buffet.submit', [
            $this->restaurant->checklist_token,
            $this->section->id,
        ]), $payload)->assertSessionHas('error');

        $this->assertSame(0, ChecklistBuffetCheck::query()->count());
    }

    /**
     * @return array<string, mixed>
     */
    private function summary(): array
    {
        return [
            'ok' => 1,
            'not_ok' => 0,
            'section' => 'BUFFET LINE 1',
            'foods' => 1,
            'scheduled_time' => '12:00',
            'date' => now()->toDateString(),
        ];
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'employee_id' => $this->employee->id,
            'scheduled_time' => '12:00',
            'answers' => [
                ['question_id' => $this->itemA->id, 'value' => 'yes'],
                ['question_id' => $this->itemB->id, 'value' => 'no', 'remarks' => 'Label salah', 'photo' => \Illuminate\Http\UploadedFile::fake()->image('label.jpg')],
            ],
            'temperatures' => [
                ['food_name' => 'Grilled chicken', 'temperature' => 70],
            ],
        ], $overrides);
    }
}
