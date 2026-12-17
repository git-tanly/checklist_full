<?php

namespace App\Http\Controllers\Operational;

use App\Exports\ChecklistNotOkExport;
use App\Http\Controllers\Controller;
use App\Http\Requests\CorrectChecklistSubmissionRequest;
use App\Models\ChecklistAnswer;
use App\Models\ChecklistBuffetAnswer;
use App\Models\ChecklistBuffetCheck;
use App\Models\ChecklistBuffetTemperature;
use App\Models\ChecklistSubmission;
use App\Models\ChecklistSubmissionRevisionAnswer;
use App\Models\Restaurant;
use App\Services\Operational\ChecklistAnswerEvaluator;
use App\Services\Operational\ChecklistCorrectionPhotoService;
use App\Services\Operational\ChecklistSubmissionArchiver;
use Illuminate\Contracts\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class OperationalChecklistReviewController extends Controller
{
    public function __construct(
        private readonly ChecklistSubmissionArchiver $archiver,
        private readonly ChecklistNotOkExport $notOkExporter,
        private readonly ChecklistCorrectionPhotoService $correctionPhotos,
        private readonly ChecklistAnswerEvaluator $evaluator,
    ) {}

    /**
     * Daftar submission checklist untuk diverifikasi manager.
     */
    public function index(Request $request): View
    {
        $user = Auth::user();
        $isSuperAdmin = $user->hasRole('Super Admin');

        $restaurants = $isSuperAdmin
            ? Restaurant::orderBy('name')->get(['id', 'code', 'name'])
            : $user->restaurants()->orderBy('restaurants.name')->get(['restaurants.id', 'restaurants.code', 'restaurants.name']);

        $date = $request->filled('date') && strtotime((string) $request->input('date'))
            ? $request->date('date')->toDateString()
            : null;

        $restaurantId = $request->filled('restaurant_id') && $request->integer('restaurant_id') > 0
            ? $request->integer('restaurant_id')
            : null;

        $status = in_array($request->input('status'), ['pending', 'verified', 'rejected'], true)
            ? $request->input('status')
            : null;

        $allowedIds = $isSuperAdmin ? null : $restaurants->pluck('id')->all();

        $tab = $request->input('tab') === 'buffet' ? 'buffet' : 'sesi';

        $sessionQuery = ChecklistSubmission::query()
            ->when($date, fn (Builder $query) => $query->whereDate('date', $date))
            ->when($restaurantId, fn (Builder $query) => $query->where('restaurant_id', $restaurantId))
            ->when($status, fn (Builder $query) => $query->where('status', $status))
            ->when($allowedIds !== null, fn (Builder $query) => $query->whereIn('restaurant_id', $allowedIds));

        $buffetQuery = ChecklistBuffetCheck::query()
            ->when($date, fn (Builder $query) => $query->whereDate('date', $date))
            ->when($restaurantId, fn (Builder $query) => $query->where('restaurant_id', $restaurantId))
            ->when($status, fn (Builder $query) => $query->where('status', $status))
            ->when($allowedIds !== null, fn (Builder $query) => $query->whereIn('restaurant_id', $allowedIds));

        $sessionCount = (clone $sessionQuery)->count();
        $buffetCount = (clone $buffetQuery)->count();

        if ($tab === 'buffet') {
            $records = (clone $buffetQuery)
                ->with(['restaurant:id,code,name', 'section:id,name', 'employee:id,name,position'])
                ->withCount([
                    'answers as not_ok_count' => fn (Builder $query) => $query->where('result', 'not_ok'),
                    'answers as answers_count',
                    'temperatures as temperatures_count',
                    'temperatures as temperatures_not_ok_count' => fn (Builder $query) => $query->where('result', 'not_ok'),
                ])
                ->orderBy('date', 'desc')
                ->orderBy('restaurant_id')
                ->orderBy('scheduled_time')
                ->orderBy('id')
                ->paginate(15)
                ->withQueryString();
        } else {
            $records = (clone $sessionQuery)
                ->with(['restaurant:id,code,name', 'section:id,name', 'employee:id,name,position'])
                ->withCount([
                    'answers as not_ok_count' => fn (Builder $query) => $query->where('result', 'not_ok'),
                    'answers as answers_count',
                ])
                ->orderBy('date', 'desc')
                ->orderBy('restaurant_id')
                ->orderBy('id')
                ->paginate(15)
                ->withQueryString();
        }

        return view('operational-checklists.index', [
            'records' => $records,
            'tab' => $tab,
            'sessionCount' => $sessionCount,
            'buffetCount' => $buffetCount,
            'restaurants' => $restaurants,
            'date' => $date,
            'restaurantId' => $restaurantId,
            'status' => $status,
            'isSuperAdmin' => $isSuperAdmin,
        ]);
    }

    /**
     * Detail checklist + snapshot jawaban untuk verifikasi.
     */
    public function show(ChecklistSubmission $submission): View|RedirectResponse
    {
        if (! $this->canReview($submission)) {
            return redirect()
                ->route('operational-checklists.index')
                ->with('error', 'Anda tidak memiliki akses ke checklist outlet ini.');
        }

        $submission->load([
            'restaurant:id,code,name',
            'section:id,name',
            'employee:id,name,position',
            'verifier:id,name',
            'answers' => fn (Builder $query) => $query->orderBy('id'),
            'revisions.answers' => fn (Builder $query) => $query->orderBy('id'),
            'revisions.verifier:id,name',
        ]);

        return view('operational-checklists.show', [
            'submission' => $submission,
            'answers' => $submission->answers,
        ]);
    }

    /**
     * Setujui checklist (hanya yang pending).
     */
    public function verify(ChecklistSubmission $submission): RedirectResponse
    {
        if (! $this->canReview($submission)) {
            return redirect()
                ->route('operational-checklists.index')
                ->with('error', 'Anda tidak memiliki akses untuk memverifikasi checklist outlet ini.');
        }

        if ($submission->status !== 'pending') {
            return back()->with('error', 'Hanya checklist berstatus Menunggu Verifikasi yang bisa disetujui.');
        }

        $submission->update([
            'status' => 'verified',
            'verified_by' => Auth::id(),
            'verified_at' => now(),
        ]);

        return back()->with('success', 'Checklist berhasil diverifikasi.');
    }

    /**
     * Tolak checklist: staff memperbaiki submission yang sama (kembali pending).
     */
    public function reject(Request $request, ChecklistSubmission $submission): RedirectResponse
    {
        if (! $this->canReview($submission)) {
            return redirect()
                ->route('operational-checklists.index')
                ->with('error', 'Anda tidak memiliki akses untuk menolak checklist outlet ini.');
        }

        $validated = $request->validate(
            ['verification_note' => ['required', 'string', 'min:5', 'max:1000']],
            [
                'verification_note.required' => 'Catatan penolakan wajib diisi.',
                'verification_note.min' => 'Catatan penolakan minimal 5 karakter.',
            ]
        );

        if ($submission->status !== 'pending') {
            return back()->with('error', 'Hanya checklist berstatus Menunggu Verifikasi yang bisa ditolak.');
        }

        $this->archiver->archiveOnReject($submission, $validated['verification_note']);

        return back()->with('success', 'Checklist ditolak.');
    }

    /**
     * Koreksi manager atas poin NOT OK (catatan + foto bukti per poin yang diubah).
     * Versi sebelum koreksi diarsipkan terlebih dahulu; status tetap pending.
     */
    public function correct(CorrectChecklistSubmissionRequest $request, ChecklistSubmission $submission): RedirectResponse
    {
        if (! $this->canReview($submission)) {
            return redirect()
                ->route('operational-checklists.index')
                ->with('error', 'Anda tidak memiliki akses untuk mengoreksi checklist outlet ini.');
        }

        if ($submission->status !== 'pending') {
            return back()->with('error', 'Hanya checklist berstatus Menunggu Verifikasi yang dapat dikoreksi.');
        }

        $answersById = $submission->answers()->get()->keyBy('id');
        $inputs = $request->input('answers', []);
        $changed = [];

        foreach ($inputs as $answerId => $input) {
            $answer = $answersById->get((int) $answerId);

            if ($answer === null || ! is_array($input)) {
                continue;
            }

            $newValue = $input['value'] ?? null;

            $isChanged = $answer->answer_type === 'number'
                ? abs((float) $newValue - (float) $answer->answer_number) > 0.0001
                : (($newValue === 'yes') !== (bool) $answer->answer_boolean);

            if ($isChanged) {
                $changed[$answer->id] = ['answer' => $answer, 'input' => $input, 'value' => $newValue];
            }
        }

        if ($changed === []) {
            return back()->with('error', 'Tidak ada poin NOT OK yang berubah. Koreksi tidak disimpan.');
        }

        $storedPaths = [];

        try {
            DB::transaction(function () use ($submission, $changed, $request, &$storedPaths) {
                // Arsipkan versi sebelum koreksi agar NOT OK awal tetap tersimpan.
                $this->archiver->archiveOnCorrection($submission->fresh());

                foreach ($changed as $item) {
                    $answer = $item['answer'];
                    $input = $item['input'];
                    $value = $item['value'];
                    $photo = $request->file('answers.'.$answer->id.'.photo');
                    $photoPath = $this->correctionPhotos->store($photo, $submission->id);
                    $storedPaths[] = $photoPath;

                    $isNumber = $answer->answer_type === 'number';
                    $probe = new \App\Models\ChecklistQuestion([
                        'answer_type' => $answer->answer_type,
                        'temp_max' => $answer->temp_max,
                        'std_min' => $answer->std_min,
                        'std_max' => $answer->std_max,
                    ]);
                    $result = $this->evaluator->evaluate($probe, $isNumber ? $value : ($value === 'yes' ? 'yes' : 'no'));

                    $answer->update([
                        'answer_number' => $isNumber ? $value : null,
                        'answer_boolean' => $isNumber ? null : $value === 'yes',
                        'correction_note' => trim((string) ($input['correction_note'] ?? '')),
                        'correction_photo_path' => $photoPath,
                        'corrected_by' => Auth::id(),
                        'corrected_at' => now(),
                        'result' => $result,
                    ]);
                }
            });
        } catch (\Throwable $exception) {
            foreach ($storedPaths as $path) {
                Storage::disk('local')->delete($path);
            }

            throw $exception;
        }

        return back()->with('success', 'Koreksi berhasil disimpan. Riwayat NOT OK awal tetap tersimpan di arsip.');
    }

    /**
     * Foto bukti koreksi — hanya untuk manager outlet pemilik submission.
     */
    public function correctionPhoto(ChecklistAnswer $answer)
    {
        $submission = $answer->submission;

        if ($submission === null || ! $this->canReview($submission)) {
            return redirect()
                ->route('operational-checklists.index')
                ->with('error', 'Anda tidak memiliki akses ke foto koreksi ini.');
        }

        if (! $answer->correction_photo_path || ! Storage::disk('local')->exists($answer->correction_photo_path)) {
            abort(404, 'Foto koreksi tidak ditemukan.');
        }

        return Storage::disk('local')->response($answer->correction_photo_path);
    }

    /**
     * Foto bukti staff pada jawaban checklist sesi — hanya manager outlet pemilik.
     */
    public function answerPhoto(ChecklistAnswer $answer)
    {
        $submission = $answer->submission;

        if ($submission === null || ! $this->canReview($submission)) {
            return redirect()
                ->route('operational-checklists.index')
                ->with('error', 'Anda tidak memiliki akses ke foto ini.');
        }

        if (! $answer->photo_path || ! Storage::disk('local')->exists($answer->photo_path)) {
            abort(404, 'Foto tidak ditemukan.');
        }

        return Storage::disk('local')->response($answer->photo_path);
    }

    /**
     * Foto bukti staff pada item buffet — hanya manager outlet pemilik.
     */
    public function buffetAnswerPhoto(ChecklistBuffetAnswer $answer)
    {
        $check = $answer->check;

        if ($check === null || ! $this->canReviewRestaurant((int) $check->restaurant_id)) {
            return redirect()
                ->route('operational-checklists.index', ['tab' => 'buffet'])
                ->with('error', 'Anda tidak memiliki akses ke foto ini.');
        }

        if (! $answer->photo_path || ! Storage::disk('local')->exists($answer->photo_path)) {
            abort(404, 'Foto tidak ditemukan.');
        }

        return Storage::disk('local')->response($answer->photo_path);
    }

    /**
     * Foto bukti staff pada suhu food buffet — hanya manager outlet pemilik.
     */
    public function buffetTemperaturePhoto(ChecklistBuffetTemperature $temperature)
    {
        $check = $temperature->check;

        if ($check === null || ! $this->canReviewRestaurant((int) $check->restaurant_id)) {
            return redirect()
                ->route('operational-checklists.index', ['tab' => 'buffet'])
                ->with('error', 'Anda tidak memiliki akses ke foto ini.');
        }

        if (! $temperature->photo_path || ! Storage::disk('local')->exists($temperature->photo_path)) {
            abort(404, 'Foto tidak ditemukan.');
        }

        return Storage::disk('local')->response($temperature->photo_path);
    }

    /**
     * Foto bukti staff pada baris arsip (panel riwayat koreksi).
     */
    public function revisionAnswerPhoto(ChecklistSubmissionRevisionAnswer $answer)
    {
        $revision = $answer->revision;
        $submission = $revision?->submission;

        if ($submission === null || ! $this->canReview($submission)) {
            return redirect()
                ->route('operational-checklists.index')
                ->with('error', 'Anda tidak memiliki akses ke foto ini.');
        }

        if (! $answer->photo_path || ! Storage::disk('local')->exists($answer->photo_path)) {
            abort(404, 'Foto tidak ditemukan.');
        }

        return Storage::disk('local')->response($answer->photo_path);
    }

    /**
     * Foto bukti koreksi pada baris arsip (panel riwayat).
     */
    public function revisionCorrectionPhoto(ChecklistSubmissionRevisionAnswer $answer)
    {
        $revision = $answer->revision;
        $submission = $revision?->submission;

        if ($submission === null || ! $this->canReview($submission)) {
            return redirect()
                ->route('operational-checklists.index')
                ->with('error', 'Anda tidak memiliki akses ke foto koreksi ini.');
        }

        if (! $answer->correction_photo_path || ! Storage::disk('local')->exists($answer->correction_photo_path)) {
            abort(404, 'Foto koreksi tidak ditemukan.');
        }

        return Storage::disk('local')->response($answer->correction_photo_path);
    }

    /**
     * Detail buffet check + snapshot jawaban & suhu untuk verifikasi.
     */
    public function buffetShow(ChecklistBuffetCheck $buffetCheck): View|RedirectResponse
    {
        if (! $this->canReviewRestaurant((int) $buffetCheck->restaurant_id)) {
            return redirect()
                ->route('operational-checklists.index', ['tab' => 'buffet'])
                ->with('error', 'Anda tidak memiliki akses ke checklist buffet outlet ini.');
        }

        $buffetCheck->load([
            'restaurant:id,code,name',
            'section:id,name',
            'employee:id,name,position',
            'verifier:id,name',
            'answers' => fn (Builder $query) => $query->orderBy('sort_order')->orderBy('id'),
            'temperatures' => fn (Builder $query) => $query->orderBy('sort_order')->orderBy('id'),
        ]);

        return view('operational-checklists.buffet-show', [
            'buffetCheck' => $buffetCheck,
            'answers' => $buffetCheck->answers,
            'temperatures' => $buffetCheck->temperatures,
        ]);
    }

    /**
     * Setujui buffet check (hanya yang pending).
     */
    public function buffetVerify(ChecklistBuffetCheck $buffetCheck): RedirectResponse
    {
        if (! $this->canReviewRestaurant((int) $buffetCheck->restaurant_id)) {
            return redirect()
                ->route('operational-checklists.index', ['tab' => 'buffet'])
                ->with('error', 'Anda tidak memiliki akses untuk memverifikasi checklist buffet outlet ini.');
        }

        if ($buffetCheck->status !== 'pending') {
            return back()->with('error', 'Hanya checklist buffet berstatus Menunggu Verifikasi yang bisa disetujui.');
        }

        $buffetCheck->update([
            'status' => 'verified',
            'verified_by' => Auth::id(),
            'verified_at' => now(),
        ]);

        return back()->with('success', 'Checklist buffet berhasil diverifikasi.');
    }

    /**
     * Tolak buffet check: staff mengisi ulang sebagai baris baru.
     */
    public function buffetReject(Request $request, ChecklistBuffetCheck $buffetCheck): RedirectResponse
    {
        if (! $this->canReviewRestaurant((int) $buffetCheck->restaurant_id)) {
            return redirect()
                ->route('operational-checklists.index', ['tab' => 'buffet'])
                ->with('error', 'Anda tidak memiliki akses untuk menolak checklist buffet outlet ini.');
        }

        $validated = $request->validate(
            ['verification_note' => ['required', 'string', 'min:5', 'max:1000']],
            [
                'verification_note.required' => 'Catatan penolakan wajib diisi.',
                'verification_note.min' => 'Catatan penolakan minimal 5 karakter.',
            ]
        );

        if ($buffetCheck->status !== 'pending') {
            return back()->with('error', 'Hanya checklist buffet berstatus Menunggu Verifikasi yang bisa ditolak.');
        }

        $buffetCheck->update([
            'status' => 'rejected',
            'verified_by' => Auth::id(),
            'verified_at' => now(),
            'verification_note' => $validated['verification_note'],
        ]);

        return back()->with('success', 'Checklist buffet ditolak. Staff dapat mengisi ulang.');
    }

    /**
     * Rekap poin NOT OK checklist sesi: versi aktif + arsip penolakan.
     */
    public function notOk(Request $request): View
    {
        $filters = $this->notOkFilters($request);

        $exporter = new ChecklistNotOkExport(
            startDate: $filters['date_from'],
            endDate: $filters['date_to'],
            restaurantIds: $filters['allowedIds'],
            sectionId: $filters['section_id'],
            sessionType: $filters['session_type'],
            status: $filters['status'],
        );

        $rows = $exporter->rows();

        return view('operational-checklists.not-ok', [
            'rows' => $rows,
            'total' => $rows->count(),
            'restaurants' => $filters['restaurants'],
            'sections' => $filters['sections'],
            'dateFrom' => $filters['date_from'],
            'dateTo' => $filters['date_to'],
            'restaurantId' => $filters['restaurant_id'],
            'sectionId' => $filters['section_id'],
            'sessionType' => $filters['session_type'],
            'status' => $filters['status'],
            'isSuperAdmin' => $filters['isSuperAdmin'],
        ]);
    }

    public function notOkExport(Request $request)
    {
        $request->validate([
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
            'restaurant_id' => ['nullable', 'integer', 'exists:restaurants,id'],
            'section_id' => ['nullable', 'integer', 'exists:checklist_sections,id'],
            'session_type' => ['nullable', 'in:breakfast,lunch,dinner'],
            'status' => ['nullable', 'in:pending,verified,rejected'],
        ], [
            'date_to.after_or_equal' => 'Tanggal akhir harus setelah tanggal mulai.',
        ]);

        $dateFrom = $request->filled('date_from') ? $request->date('date_from')->toDateString() : null;
        $dateTo = $request->filled('date_to') ? $request->date('date_to')->toDateString() : null;

        if ($dateFrom && $dateTo && \Carbon\Carbon::parse($dateFrom)->diffInDays($dateTo) > 366) {
            return back()->withErrors(['date_to' => 'Rentang tanggal maksimal 366 hari.'])->withInput();
        }

        $filters = $this->notOkFilters($request);

        $exporter = new ChecklistNotOkExport(
            startDate: $filters['date_from'],
            endDate: $filters['date_to'],
            restaurantIds: $filters['allowedIds'],
            sectionId: $filters['section_id'],
            sessionType: $filters['session_type'],
            status: $filters['status'],
        );

        $result = $exporter->export();

        return response()->download($result['file'], $result['filename'])->deleteFileAfterSend(true);
    }

    /**
     * @return array<string, mixed>
     */
    private function notOkFilters(Request $request): array
    {
        $user = Auth::user();
        $isSuperAdmin = $user->hasRole('Super Admin');

        $restaurants = $isSuperAdmin
            ? Restaurant::orderBy('name')->get(['id', 'code', 'name'])
            : $user->restaurants()->orderBy('restaurants.name')->get(['restaurants.id', 'restaurants.code', 'restaurants.name']);

        $allowedIds = $isSuperAdmin ? null : $restaurants->pluck('id')->all();

        $restaurantId = $request->filled('restaurant_id') && $request->integer('restaurant_id') > 0
            ? $request->integer('restaurant_id')
            : null;

        // Manager hanya boleh outlet di pivot-nya.
        if ($restaurantId !== null && $allowedIds !== null && ! in_array($restaurantId, $allowedIds, true)) {
            abort(403, 'Unauthorized outlet filter.');
        }

        $effectiveIds = $restaurantId !== null ? [$restaurantId] : $allowedIds;

        $dateFrom = $request->filled('date_from') && strtotime((string) $request->input('date_from'))
            ? $request->date('date_from')->toDateString()
            : null;

        $dateTo = $request->filled('date_to') && strtotime((string) $request->input('date_to'))
            ? $request->date('date_to')->toDateString()
            : null;

        $sectionId = $request->filled('section_id') && $request->integer('section_id') > 0
            ? $request->integer('section_id')
            : null;

        $sessionType = in_array($request->input('session_type'), ['breakfast', 'lunch', 'dinner'], true)
            ? $request->input('session_type')
            : null;

        $status = in_array($request->input('status'), ['pending', 'verified', 'rejected'], true)
            ? $request->input('status')
            : null;

        $sectionsQuery = \App\Models\ChecklistSection::query()
            ->when($effectiveIds !== null, fn (Builder $q) => $q->whereIn('restaurant_id', $effectiveIds));

        return [
            'isSuperAdmin' => $isSuperAdmin,
            'restaurants' => $restaurants,
            'allowedIds' => $effectiveIds,
            'restaurant_id' => $restaurantId,
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
            'section_id' => $sectionId,
            'sections' => $sectionsQuery->orderBy('name')->get(['id', 'name', 'restaurant_id']),
            'session_type' => $sessionType,
            'status' => $status,
        ];
    }

    /**
     * Super Admin boleh semua outlet; Restaurant Manager hanya outlet di pivot.
     */
    private function canReview(ChecklistSubmission $submission): bool
    {
        return $this->canReviewRestaurant((int) $submission->restaurant_id);
    }

    private function canReviewRestaurant(int $restaurantId): bool
    {
        $user = Auth::user();

        if ($user->hasRole('Super Admin')) {
            return true;
        }

        if (! $user->hasRole('Restaurant Manager')) {
            return false;
        }

        return $user->restaurants()->where('restaurants.id', $restaurantId)->exists();
    }
}
