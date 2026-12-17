<?php

namespace Tests\Feature;

use App\Models\ChecklistAnswer;
use App\Models\ChecklistQuestion;
use App\Models\ChecklistSection;
use App\Models\ChecklistSubmission;
use App\Models\ChecklistSubmissionRevision;
use App\Models\Employee;
use App\Models\Restaurant;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;

class OperationalChecklistCorrectionTest extends OperationalChecklistTestCase
{
    private Restaurant $outletA;

    private Restaurant $outletB;

    private User $managerA;

    private User $managerB;

    private ChecklistSection $sectionA;

    private ChecklistQuestion $tempQuestionA;

    private ChecklistQuestion $yesQuestionA;

    private Employee $employeeA;

    private ChecklistSubmission $submissionA;

    private ChecklistAnswer $tempAnswerA;

    private ChecklistAnswer $yesAnswerA;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');

        foreach (['Super Admin', 'Restaurant Manager'] as $roleName) {
            Role::firstOrCreate(['name' => $roleName]);
        }

        $this->outletA = $this->makeRestaurant('209', '209 Dining');
        $this->outletB = $this->makeRestaurant('XFH', 'Xiang Fu Hai');

        $this->makeAllDayWindow('lunch');

        $this->managerA = $this->makeManager('manager.a@test.local', 'Manager A', $this->outletA);
        $this->managerB = $this->makeManager('manager.b@test.local', 'Manager B', $this->outletB);

        $this->sectionA = $this->makeSection($this->outletA, 'CORRECT STATION');
        $this->tempQuestionA = $this->makeQuestion($this->sectionA, 'lunch', [
            'check_point' => 'Fridge temp CORRECTA',
            'answer_type' => 'number',
            'temp_max' => 5,
            'unit' => 'C',
            'sort_order' => 1,
        ]);
        $this->yesQuestionA = $this->makeQuestion($this->sectionA, 'lunch', [
            'check_point' => 'Station clean CORRECTA',
            'answer_type' => 'yes_no',
            'sort_order' => 2,
        ]);
        $this->employeeA = $this->makeEmployee($this->outletA, 'Staff A');

        $this->submissionA = $this->makePendingSubmission([
            [
                'question_id' => $this->tempQuestionA->id,
                'result' => 'not_ok',
                'answer_number' => 8.5,
                'check_point' => 'Fridge temp CORRECTA',
                'answer_type' => 'number',
                'unit' => 'C',
                'temp_max' => 5,
            ],
            [
                'question_id' => $this->yesQuestionA->id,
                'result' => 'ok',
                'answer_boolean' => true,
                'check_point' => 'Station clean CORRECTA',
                'answer_type' => 'yes_no',
            ],
        ]);

        $this->tempAnswerA = $this->submissionA->answers()->where('check_point', 'Fridge temp CORRECTA')->firstOrFail();
        $this->yesAnswerA = $this->submissionA->answers()->where('check_point', 'Station clean CORRECTA')->firstOrFail();
    }

    public function test_correction_requires_note_and_photo_when_an_answer_changes(): void
    {
        $this->actingAs($this->managerA);

        // Tanpa catatan dan tanpa foto -> validasi gagal, tidak ada yang berubah.
        $this->from(route('operational-checklists.show', $this->submissionA->id))
            ->patch(route('operational-checklists.correct', $this->submissionA->id), [
                'answers' => [
                    $this->tempAnswerA->id => ['value' => '4'],
                ],
            ])
            ->assertSessionHasErrors([
                'answers.'.$this->tempAnswerA->id.'.correction_note',
                'answers.'.$this->tempAnswerA->id.'.photo',
            ]);

        $this->assertSame('8.50', (string) $this->tempAnswerA->fresh()->answer_number);
        $this->assertSame(0, ChecklistSubmissionRevision::count());

        // Dengan catatan saja (tanpa foto) tetap gagal.
        $this->from(route('operational-checklists.show', $this->submissionA->id))
            ->patch(route('operational-checklists.correct', $this->submissionA->id), [
                'answers' => [
                    $this->tempAnswerA->id => ['value' => '4', 'correction_note' => 'Suhu sudah dicek ulang, pintu tertutup rapat.'],
                ],
            ])
            ->assertSessionHasErrors(['answers.'.$this->tempAnswerA->id.'.photo']);

        $this->assertSame(0, ChecklistSubmissionRevision::count());
    }

    public function test_correction_archives_original_not_ok_and_stores_compressed_photo(): void
    {
        $photo = UploadedFile::fake()->image('fridge.jpg', 1600, 1200);

        $this->actingAs($this->managerA)
            ->patch(route('operational-checklists.correct', $this->submissionA->id), [
                'answers' => [
                    $this->tempAnswerA->id => [
                        'value' => '4',
                        'correction_note' => 'Suhu sudah dicek ulang, pintu tertutup rapat.',
                        'photo' => $photo,
                    ],
                ],
            ])
            ->assertSessionHas('success');

        $fresh = $this->tempAnswerA->fresh();
        $this->assertSame('4.00', (string) $fresh->answer_number);
        $this->assertSame('ok', $fresh->result);
        $this->assertSame('Suhu sudah dicek ulang, pintu tertutup rapat.', $fresh->correction_note);
        $this->assertSame($this->managerA->id, $fresh->corrected_by);
        $this->assertNotNull($fresh->corrected_at);
        $this->assertNotNull($fresh->correction_photo_path);
        Storage::disk('local')->assertExists($fresh->correction_photo_path);

        // File tersimpan terkompresi: lebih kecil dari foto asli yang di-upload.
        $storedSize = Storage::disk('local')->size($fresh->correction_photo_path);
        $this->assertLessThan($photo->getSize(), $storedSize);

        // Arsip berisi versi sebelum koreksi (NOT OK awal tetap tersimpan).
        $revision = ChecklistSubmissionRevision::query()->firstOrFail();
        $this->assertSame($this->submissionA->id, $revision->submission_id);
        $archived = $revision->answers()->where('check_point', 'Fridge temp CORRECTA')->firstOrFail();
        $this->assertSame('not_ok', $archived->result);
        $this->assertSame('8.50', (string) $archived->answer_number);

        // Submission tetap pending sampai diverifikasi; staf tidak bisa submit ulang.
        $this->assertSame('pending', $this->submissionA->fresh()->status);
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
        $this->assertSame(1, ChecklistSubmission::count());
    }

    public function test_correction_history_panel_shows_staff_photo_for_archived_answer(): void
    {
        // Beri foto staff pada jawaban aktif, lalu koreksi agar tercipta arsip.
        $this->tempAnswerA->update([
            'photo_path' => 'checklist-answers/'.$this->submissionA->id.'/staff.jpg',
        ]);
        Storage::disk('local')->put($this->tempAnswerA->photo_path, 'fake-image');

        $this->actingAs($this->managerA)
            ->patch(route('operational-checklists.correct', $this->submissionA->id), [
                'answers' => [
                    $this->tempAnswerA->id => [
                        'value' => '4',
                        'correction_note' => 'Suhu sudah dicek ulang, pintu tertutup rapat.',
                        'photo' => UploadedFile::fake()->image('fridge.jpg'),
                    ],
                ],
            ])
            ->assertSessionHas('success');

        $archived = \App\Models\ChecklistSubmissionRevisionAnswer::query()
            ->where('check_point', 'Fridge temp CORRECTA')
            ->where('result', 'not_ok')
            ->firstOrFail();
        $this->assertSame('checklist-answers/'.$this->submissionA->id.'/staff.jpg', $archived->photo_path);

        // Panel Riwayat Koreksi harus menunjuk endpoint foto arsip, bukan endpoint jawaban aktif.
        $response = $this->actingAs($this->managerA)
            ->get(route('operational-checklists.show', $this->submissionA->id));
        $response->assertOk();
        $content = $response->getContent();
        $historyStart = strpos($content, 'Riwayat Koreksi');
        $this->assertNotFalse($historyStart);
        $history = substr($content, $historyStart);
        $this->assertStringContainsString('/revision-answers/'.$archived->id.'/photo', $history);
        $this->assertStringNotContainsString('/answers/'.$archived->id.'/photo', $history);

        // Endpoint arsip benar-benar mengembalikan foto untuk manager outlet pemilik.
        $this->actingAs($this->managerA)
            ->get(route('operational-checklists.revision-answer-photo', $archived->id))
            ->assertOk();
    }

    public function test_ok_answers_cannot_be_corrected(): void
    {
        $this->actingAs($this->managerA);

        $this->patch(route('operational-checklists.correct', $this->submissionA->id), [
            'answers' => [
                $this->yesAnswerA->id => [
                    'value' => 'no',
                    'correction_note' => 'Ternyata belum bersih.',
                    'photo' => UploadedFile::fake()->image('station.jpg'),
                ],
            ],
        ])->assertSessionHasErrors(['answers.'.$this->yesAnswerA->id.'.value']);

        $this->assertTrue((bool) $this->yesAnswerA->fresh()->answer_boolean);
        $this->assertSame(0, ChecklistSubmissionRevision::count());
    }

    public function test_correction_photo_is_only_visible_to_owning_outlet_manager(): void
    {
        $this->actingAs($this->managerA)
            ->patch(route('operational-checklists.correct', $this->submissionA->id), [
                'answers' => [
                    $this->tempAnswerA->id => [
                        'value' => '4',
                        'correction_note' => 'Suhu sudah dicek ulang, pintu tertutup rapat.',
                        'photo' => UploadedFile::fake()->image('fridge.jpg'),
                    ],
                ],
            ])
            ->assertSessionHas('success');

        $path = $this->tempAnswerA->fresh()->correction_photo_path;

        $this->actingAs($this->managerA)
            ->get(route('operational-checklists.correction-photo', $this->tempAnswerA->id))
            ->assertOk();
        Storage::disk('local')->assertExists($path);

        $this->actingAs($this->managerB)
            ->get(route('operational-checklists.correction-photo', $this->tempAnswerA->id))
            ->assertRedirect(route('operational-checklists.index'));

        auth()->logout();
        $this->get(route('operational-checklists.correction-photo', $this->tempAnswerA->id))
            ->assertRedirect(route('login'));
    }

    public function test_recap_shows_correction_photo_thumbnail_for_archived_not_ok(): void
    {
        $this->actingAs($this->managerA)
            ->patch(route('operational-checklists.correct', $this->submissionA->id), [
                'answers' => [
                    $this->tempAnswerA->id => [
                        'value' => '4',
                        'correction_note' => 'Suhu sudah dicek ulang, pintu tertutup rapat.',
                        'photo' => UploadedFile::fake()->image('fridge.jpg'),
                    ],
                ],
            ])
            ->assertSessionHas('success');

        $this->actingAs($this->managerA)
            ->get(route('operational-checklists.not-ok'))
            ->assertOk()
            ->assertSee('Fridge temp CORRECTA')
            ->assertSee('/corrections/'.$this->tempAnswerA->id.'/photo');
    }

    public function test_recap_archived_row_shows_current_submission_status(): void
    {
        // Koreksi manager lalu verifikasi: submission menjadi verified.
        $this->actingAs($this->managerA)
            ->patch(route('operational-checklists.correct', $this->submissionA->id), [
                'answers' => [
                    $this->tempAnswerA->id => [
                        'value' => '4',
                        'correction_note' => 'Suhu sudah dicek ulang, pintu tertutup rapat.',
                        'photo' => UploadedFile::fake()->image('fridge.jpg'),
                    ],
                ],
            ])
            ->assertSessionHas('success');

        $this->actingAs($this->managerA)
            ->patch(route('operational-checklists.verify', $this->submissionA->id))
            ->assertSessionHas('success');

        $this->assertSame('verified', $this->submissionA->fresh()->status);

        // Baris arsip NOT OK tetap ada, tetapi statusnya mengikuti submission terkini.
        // (Halaman juga memuat teks "Terverifikasi" lain, jadi periksa badge barisnya.)
        $response = $this->actingAs($this->managerA)
            ->get(route('operational-checklists.not-ok'));
        $response->assertOk();
        $content = $response->getContent();
        $this->assertStringContainsString('Fridge temp CORRECTA', $content);
        $rowStart = strpos($content, 'Fridge temp CORRECTA');
        $row = substr($content, $rowStart, 3000);
        $this->assertStringContainsString('Terverifikasi', $row);
        $this->assertStringNotContainsString('> Menunggu', $row);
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

    private function makePendingSubmission(array $answers): ChecklistSubmission
    {
        $submission = ChecklistSubmission::create([
            'restaurant_id' => $this->outletA->id,
            'section_id' => $this->sectionA->id,
            'employee_id' => $this->employeeA->id,
            'session_type' => 'lunch',
            'date' => now()->toDateString(),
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
