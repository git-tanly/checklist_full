<?php

namespace Tests\Feature;

use App\Exports\ChecklistNotOkExport;
use App\Models\ChecklistAnswer;
use App\Models\ChecklistQuestion;
use App\Models\ChecklistSection;
use App\Models\ChecklistSubmission;
use App\Models\ChecklistSubmissionRevision;
use App\Models\Employee;
use App\Models\Restaurant;
use App\Models\User;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Spatie\Permission\Models\Role;

class OperationalChecklistNotOkTest extends OperationalChecklistTestCase
{
    private Restaurant $outletA;

    private Restaurant $outletB;

    private User $managerA;

    private User $superAdmin;

    private ChecklistSection $sectionA;

    private ChecklistQuestion $tempQuestionA;

    private ChecklistQuestion $yesQuestionA;

    private Employee $employeeA;

    protected function setUp(): void
    {
        parent::setUp();

        foreach (['Super Admin', 'Restaurant Manager'] as $roleName) {
            Role::firstOrCreate(['name' => $roleName]);
        }

        $this->outletA = $this->makeRestaurant('209', '209 Dining');
        $this->outletB = $this->makeRestaurant('XFH', 'Xiang Fu Hai');

        $this->makeAllDayWindow('lunch');

        $this->managerA = $this->makeManager('manager.a@test.local', 'Manager A', $this->outletA);

        $this->superAdmin = User::create([
            'name' => 'Super Test',
            'email' => 'super@test.local',
            'password' => 'password',
        ]);
        $this->superAdmin->assignRole('Super Admin');

        $this->sectionA = $this->makeSection($this->outletA, 'NOTOK STATION');
        $this->tempQuestionA = $this->makeQuestion($this->sectionA, 'lunch', [
            'check_point' => 'Fridge temp NOTOKA',
            'answer_type' => 'number',
            'temp_max' => 5,
            'unit' => 'C',
            'sort_order' => 1,
        ]);
        $this->yesQuestionA = $this->makeQuestion($this->sectionA, 'lunch', [
            'check_point' => 'Station clean NOTOKA',
            'answer_type' => 'yes_no',
            'sort_order' => 2,
        ]);
        $this->employeeA = $this->makeEmployee($this->outletA, 'Staff A');
    }

    public function test_reject_archives_submission_and_answers(): void
    {
        $submission = $this->makePendingSubmission($this->outletA, $this->sectionA, $this->employeeA, [
            [
                'question_id' => $this->tempQuestionA->id,
                'result' => 'not_ok',
                'answer_number' => 8.5,
                'check_point' => 'Fridge temp NOTOKA',
                'answer_type' => 'number',
                'unit' => 'C',
                'temp_max' => 5,
                'remarks' => '=1+1 door open',
            ],
            [
                'question_id' => $this->yesQuestionA->id,
                'result' => 'ok',
                'answer_boolean' => true,
                'check_point' => 'Station clean NOTOKA',
                'answer_type' => 'yes_no',
            ],
        ]);

        // Reject dipertahankan untuk data lama; tidak ada lagi alur staff submit ulang.
        $this->actingAs($this->managerA)
            ->patch(route('operational-checklists.reject', $submission->id), [
                'verification_note' => 'Suhu kulkas melebihi standar, perbaiki.',
            ])
            ->assertSessionHas('success');

        $revision = ChecklistSubmissionRevision::query()->firstOrFail();
        $this->assertSame($submission->id, $revision->submission_id);
        $this->assertSame($this->outletA->id, $revision->restaurant_id);
        $this->assertSame('rejected', $revision->status);
        $this->assertSame('Suhu kulkas melebihi standar, perbaiki.', $revision->verification_note);
        $this->assertSame($this->managerA->id, $revision->verified_by);
        $this->assertNotNull($revision->rejected_at);
        $this->assertCount(2, $revision->answers);
        $archivedTemp = $revision->answers->firstWhere('check_point', 'Fridge temp NOTOKA');
        $this->assertSame('not_ok', $archivedTemp->result);
        $this->assertSame('8.50', (string) $archivedTemp->answer_number);

        // Staff tidak bisa submit ulang; submission terkunci apa pun statusnya.
        $this->travelTo(now()->setTime(13, 0));
        $this->from(route('operational.section', [$this->outletA->checklist_token, $this->sectionA->id]))
            ->post(route('operational.submit', [$this->outletA->checklist_token, $this->sectionA->id]), [
                'employee_id' => $this->employeeA->id,
                'answers' => [
                    ['question_id' => $this->tempQuestionA->id, 'value' => '4'],
                    ['question_id' => $this->yesQuestionA->id, 'value' => 'yes'],
                ],
            ])
            ->assertRedirect();

        $this->assertSame('rejected', $submission->fresh()->status);
        $this->assertSame('8.50', (string) $submission->fresh()->answers->firstWhere('check_point', 'Fridge temp NOTOKA')->answer_number);
        $this->assertSame(1, ChecklistSubmissionRevision::count());
    }

    public function test_not_ok_page_shows_active_and_archived_scoped_to_manager_outlets(): void
    {
        // Active NOT OK di outlet A.
        $this->makePendingSubmission($this->outletA, $this->sectionA, $this->employeeA, [
            [
                'question_id' => $this->tempQuestionA->id,
                'result' => 'not_ok',
                'answer_number' => 9,
                'check_point' => 'Active temp NOTOKA',
                'answer_type' => 'number',
                'unit' => 'C',
                'temp_max' => 5,
            ],
        ]);

        // Archived NOT OK di outlet A (arsip penolakan lama).
        $archived = $this->makePendingSubmission($this->outletA, $this->sectionA, $this->employeeA, [
            [
                'question_id' => $this->tempQuestionA->id,
                'result' => 'not_ok',
                'answer_number' => 8,
                'check_point' => 'Archived temp NOTOKA',
                'answer_type' => 'number',
                'unit' => 'C',
                'temp_max' => 5,
            ],
        ], '2026-12-14');
        // Pindahkan tanggal submissions di atas agar tidak bentrok unique dengan active di hari sama:
        // active tetap dibuat di tanggal berbeda di bawah bila perlu.
        $this->actingAs($this->managerA)
            ->patch(route('operational-checklists.reject', $archived->id), [
                'verification_note' => 'Perlu perbaikan suhu.',
            ]);

        // Active NOT OK di outlet B (tidak boleh terlihat Manager A).
        $sectionB = $this->makeSection($this->outletB, 'B STATION');
        $questionB = $this->makeQuestion($sectionB, 'lunch', ['check_point' => 'B temp NOTOKB', 'answer_type' => 'number', 'temp_max' => 5, 'unit' => 'C']);
        $employeeB = $this->makeEmployee($this->outletB, 'Staff B');
        $this->makePendingSubmission($this->outletB, $sectionB, $employeeB, [
            [
                'question_id' => $questionB->id,
                'result' => 'not_ok',
                'answer_number' => 12,
                'check_point' => 'B temp NOTOKB',
                'answer_type' => 'number',
                'unit' => 'C',
                'temp_max' => 5,
            ],
        ]);

        $this->actingAs($this->managerA);
        $this->get(route('operational-checklists.not-ok'))
            ->assertOk()
            ->assertSee('Rekap NOT OK')
            ->assertSee('Active temp NOTOKA')
            ->assertSee('Archived temp NOTOKA')
            ->assertDontSee('B temp NOTOKB');

        $this->actingAs($this->superAdmin);
        $this->get(route('operational-checklists.not-ok'))
            ->assertOk()
            ->assertSee('B temp NOTOKB');
    }

    public function test_submission_detail_shows_rejection_history_panel(): void
    {
        $submission = $this->makePendingSubmission($this->outletA, $this->sectionA, $this->employeeA, [
            [
                'question_id' => $this->tempQuestionA->id,
                'result' => 'not_ok',
                'answer_number' => 8.5,
                'check_point' => 'Fridge temp NOTOKA',
                'answer_type' => 'number',
                'unit' => 'C',
                'temp_max' => 5,
            ],
        ]);

        // Data lama yang ditolak tetap ditampilkan pada panel riwayat detail.
        $this->actingAs($this->managerA)
            ->patch(route('operational-checklists.reject', $submission->id), [
                'verification_note' => 'Suhu kulkas melebihi standar, perbaiki.',
            ]);

        $this->actingAs($this->managerA)
            ->get(route('operational-checklists.show', $submission->id))
            ->assertOk()
            ->assertSee('Riwayat Koreksi')
            ->assertSee('Suhu kulkas melebihi standar, perbaiki.');
    }

    public function test_export_not_ok_downloads_xlsx_and_neutralizes_formula_cells(): void
    {
        $this->makePendingSubmission($this->outletA, $this->sectionA, $this->employeeA, [
            [
                'question_id' => $this->tempQuestionA->id,
                'result' => 'not_ok',
                'answer_number' => 8.5,
                'check_point' => 'Fridge temp NOTOKA',
                'answer_type' => 'number',
                'unit' => 'C',
                'temp_max' => 5,
                'remarks' => '=1+1',
            ],
        ]);

        // Export class langsung: baca balik XLSX dan pastikan sel remarks bertipe string.
        $exporter = new ChecklistNotOkExport(
            startDate: now()->subDays(7)->toDateString(),
            endDate: now()->toDateString(),
            restaurantIds: [$this->outletA->id],
        );
        $result = $exporter->export();
        $spreadsheet = IOFactory::load($result['file']);
        $sheet = $spreadsheet->getActiveSheet();
        $found = false;
        foreach ($sheet->getRowIterator(2) as $row) {
            foreach ($row->getCellIterator() as $cell) {
                $value = (string) $cell->getValue();
                if (str_contains($value, '1+1')) {
                    $found = true;
                    $this->assertSame('s', $cell->getDataType());
                    $this->assertStringStartsWith("'", $value);
                }
            }
        }
        $this->assertTrue($found, 'Baris export berisi remarks tidak ditemukan.');
        @unlink($result['file']);

        // Endpoint export mengembalikan download.
        $response = $this->actingAs($this->managerA)->get(route('operational-checklists.not-ok.export', [
            'date_from' => now()->subDays(7)->toDateString(),
            'date_to' => now()->toDateString(),
        ]));
        $response->assertOk();
        $response->assertDownload();
    }

    public function test_export_rejects_date_range_over_one_year(): void
    {
        $this->actingAs($this->superAdmin)
            ->get(route('operational-checklists.not-ok.export', [
                'date_from' => '2020-01-01',
                'date_to' => '2026-01-01',
            ]))
            ->assertSessionHasErrors(['date_to']);
    }

    public function test_default_pages_without_filters_show_all_dates(): void
    {
        // Data lama (2 tahun lalu) harus ikut tampil tanpa parameter filter apa pun.
        $this->makePendingSubmission($this->outletA, $this->sectionA, $this->employeeA, [
            [
                'question_id' => $this->tempQuestionA->id,
                'result' => 'not_ok',
                'answer_number' => 9,
                'check_point' => 'Old temp NOTOKA',
                'answer_type' => 'number',
                'unit' => 'C',
                'temp_max' => 5,
            ],
        ], '2024-01-15');

        // Halaman verifikasi: tanpa filter -> semua submission (termasuk tanggal lama).
        $this->actingAs($this->managerA)
            ->get(route('operational-checklists.index'))
            ->assertOk()
            ->assertSee('NOTOK STATION');

        // Rekap NOT OK: tanpa filter -> semua poin NOT OK (termasuk tanggal lama).
        $this->actingAs($this->managerA)
            ->get(route('operational-checklists.not-ok'))
            ->assertOk()
            ->assertSee('Old temp NOTOKA');

        // Dengan filter tanggal eksplisit, perilaku lama tetap berlaku.
        $this->actingAs($this->managerA)
            ->get(route('operational-checklists.index', ['date' => '2024-01-15']))
            ->assertOk()
            ->assertSee('NOTOK STATION');

        $this->actingAs($this->managerA)
            ->get(route('operational-checklists.index', ['date' => '2024-01-16']))
            ->assertDontSee('NOTOK STATION');
    }

    public function test_portal_navbar_merges_checklist_links_into_one_dropdown(): void
    {
        $response = $this->actingAs($this->managerA)->get(route('operational-checklists.index'));

        $response->assertOk();
        $response->assertSee('Verifikasi Checklist');
        $response->assertSee('Rekap NOT OK');

        // Desktop: tepat satu tombol "Operational Checklist" (dropdown) di navbar.
        $content = $response->getContent();
        $this->assertStringContainsString('<span>Operational Checklist</span>', $content);
        $this->assertSame(1, substr_count($content, '<span>Operational Checklist</span>'));

        // Mobile: satu label grup + dua sub-link, bukan dua baris sejajar lama.
        $mobileStart = strpos($content, 'MOBILE NAVIGATION DRAWER');
        $this->assertNotFalse($mobileStart);
        $mobile = substr($content, $mobileStart);
        $this->assertStringContainsString('Operational Checklist</div>', $mobile);
        $this->assertStringContainsString('Verifikasi Checklist', $mobile);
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

    private function makePendingSubmission(Restaurant $outlet, ChecklistSection $section, Employee $employee, array $answers, ?string $date = null): ChecklistSubmission
    {
        $submission = ChecklistSubmission::create([
            'restaurant_id' => $outlet->id,
            'section_id' => $section->id,
            'employee_id' => $employee->id,
            'session_type' => 'lunch',
            'date' => $date ?? now()->toDateString(),
            'status' => 'pending',
            'submitted_at' => now(),
        ]);

        foreach ($answers as $answer) {
            ChecklistAnswer::create(array_merge([
                'submission_id' => $submission->id,
            ], $answer));
        }

        return $submission;
    }
}
