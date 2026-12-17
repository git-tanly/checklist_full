<?php

namespace App\Http\Controllers\Operational;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreChecklistBuffetRequest;
use App\Models\ChecklistBuffetAnswer;
use App\Models\ChecklistBuffetCheck;
use App\Models\ChecklistBuffetTemperature;
use App\Models\ChecklistQuestion;
use App\Models\ChecklistSection;
use App\Models\Employee;
use App\Models\Restaurant;
use App\Services\Operational\ChecklistBuffetResolver;
use App\Services\Operational\ChecklistBuffetTemperatureEvaluator;
use App\Services\Operational\ChecklistCorrectionPhotoService;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class OperationalBuffetChecklistController extends Controller
{
    public function __construct(
        private readonly ChecklistBuffetResolver $resolver,
        private readonly ChecklistBuffetTemperatureEvaluator $temperatureEvaluator,
        private readonly ChecklistCorrectionPhotoService $photos,
    ) {}

    /**
     * Form pengisian buffet untuk satu area (tanpa login).
     */
    public function create(Restaurant $restaurant, ChecklistSection $section): View
    {
        $this->ensureBuffetSection($restaurant, $section);

        $items = $this->activeItems($section);
        $activeWindow = $this->resolver->activeWindow($restaurant);
        $effectiveWindow = $this->resolver->windowFor($restaurant);

        $employees = collect();
        $filledHours = collect();

        if ($activeWindow !== null && $items->isNotEmpty()) {
            $employees = Employee::query()
                ->where('restaurant_id', $restaurant->id)
                ->orderBy('name')
                ->get(['id', 'name', 'position']);

            $filledHours = ChecklistBuffetCheck::query()
                ->where('section_id', $section->id)
                ->whereDate('date', $activeWindow['date'])
                ->pluck('scheduled_hour')
                ->filter(fn ($hour) => $hour !== null)
                ->map(fn ($hour) => sprintf('%02d:00', (int) $hour))
                ->unique()
                ->sort()
                ->values();
        }

        return view('operational.buffet', [
            'restaurant' => $restaurant,
            'section' => $section,
            'items' => $items,
            'employees' => $employees,
            'activeWindow' => $activeWindow,
            'effectiveWindow' => $effectiveWindow,
            'filledHours' => $filledHours,
            'minTemperature' => $this->temperatureEvaluator->minTemperature(),
        ]);
    }

    /**
     * Simpan pengisian buffet (check + answers + temperatures).
     */
    public function store(
        StoreChecklistBuffetRequest $request,
        Restaurant $restaurant,
        ChecklistSection $section
    ): RedirectResponse {
        $this->ensureBuffetSection($restaurant, $section);

        $items = $this->activeItems($section);

        if ($items->isEmpty()) {
            return back()
                ->withInput()
                ->with('error', 'Belum ada item buffet aktif untuk area ini.');
        }

        $activeWindow = $this->resolver->activeWindow($restaurant);

        if ($activeWindow === null) {
            return back()
                ->withInput()
                ->with('error', 'Checklist buffet di luar jam operasional. Jawaban tidak disimpan.');
        }

        $scheduledTime = (string) $request->input('scheduled_time');
        $scheduledMoment = Carbon::parse(now()->toDateString().' '.$scheduledTime.':00');

        if (! $this->resolver->isWithin($restaurant, $scheduledMoment)) {
            return back()
                ->withInput()
                ->with('error', 'Jam pengisian yang dipilih berada di luar jam operasional buffet.');
        }

        $scheduledHour = (int) substr($scheduledTime, 0, 2);

        $alreadyFilled = ChecklistBuffetCheck::query()
            ->where('section_id', $section->id)
            ->whereDate('date', $activeWindow['date'])
            ->where('scheduled_hour', $scheduledHour)
            ->exists();

        if ($alreadyFilled) {
            $slotStart = sprintf('%02d:00', $scheduledHour);
            $slotEnd = sprintf('%02d:00', ($scheduledHour + 1) % 24);

            return back()
                ->withInput()
                ->with('error', "Area ini sudah diisi untuk jam {$slotStart}–{$slotEnd} hari ini. Setiap jam hanya boleh satu kali pengisian.");
        }

        $answers = collect($request->input('answers', []))->keyBy('question_id');

        $activeIds = $items->pluck('id')->map(fn ($id) => (int) $id)->all();
        $submittedIds = $answers->keys()->map(fn ($id) => (int) $id)->all();

        if (array_diff($submittedIds, $activeIds) !== [] || array_diff($activeIds, $submittedIds) !== []) {
            return back()
                ->withInput()
                ->with('error', 'Item buffet yang dikirim tidak sesuai dengan area ini.');
        }

        $storedPhotoPaths = [];

        try {
            $summary = DB::transaction(function () use (
                $request,
                $restaurant,
                $section,
                $items,
                $answers,
                $activeWindow,
                $scheduledTime,
                $scheduledHour,
                &$storedPhotoPaths
            ) {
                $check = ChecklistBuffetCheck::create([
                    'restaurant_id' => $restaurant->id,
                    'section_id' => $section->id,
                    'employee_id' => $request->integer('employee_id'),
                    'date' => $activeWindow['date'],
                    'scheduled_time' => $scheduledTime.':00',
                    'scheduled_hour' => $scheduledHour,
                    'checked_at' => now(),
                    'status' => 'pending',
                ]);

                $okCount = 0;
                $notOkCount = 0;

                foreach ($items as $itemIndex => $item) {
                    $input = $answers->get($item->id, []);
                    $value = $input['value'] ?? null;
                    $isYes = $value === 'yes';
                    $remarks = trim((string) ($input['remarks'] ?? ''));

                    $photoPath = null;
                    $photo = $request->file('answers.'.$itemIndex.'.photo');

                    if ($photo !== null) {
                        $photoPath = $this->photos->store($photo, $check->id, 'checklist-buffet/'.$check->id);
                        $storedPhotoPaths[] = $photoPath;
                    }

                    ChecklistBuffetAnswer::create([
                        'buffet_check_id' => $check->id,
                        'question_id' => $item->id,
                        'answer_boolean' => $isYes,
                        'remarks' => $remarks === '' ? null : $remarks,
                        'photo_path' => $photoPath,
                        'result' => $isYes ? 'ok' : 'not_ok',
                        'check_point' => $item->check_point,
                        'key_check_point' => $item->key_check_point,
                        'sort_order' => $item->sort_order,
                    ]);

                    $isYes ? $okCount++ : $notOkCount++;
                }

                $temperatures = collect($request->input('temperatures', []))->values();
                $foodsNotOk = 0;

                foreach ($temperatures as $index => $row) {
                    $temperatureValue = $row['temperature'] ?? null;
                    $result = $this->temperatureEvaluator->evaluate($temperatureValue);

                    $photoPath = null;
                    $photo = $request->file('temperatures.'.$index.'.photo');

                    if ($photo !== null) {
                        $photoPath = $this->photos->store($photo, $check->id, 'checklist-buffet/'.$check->id);
                        $storedPhotoPaths[] = $photoPath;
                    }

                    ChecklistBuffetTemperature::create([
                        'buffet_check_id' => $check->id,
                        'food_name' => trim((string) ($row['food_name'] ?? '')),
                        'temperature' => $temperatureValue,
                        'result' => $result,
                        'std_min' => $this->temperatureEvaluator->minTemperature(),
                        'photo_path' => $photoPath,
                        'sort_order' => $index + 1,
                    ]);

                    if ($result === ChecklistBuffetTemperatureEvaluator::RESULT_OK) {
                        $okCount++;
                    } else {
                        $notOkCount++;
                        $foodsNotOk++;
                    }
                }

                return [
                    'ok' => $okCount,
                    'not_ok' => $notOkCount,
                    'section' => $section->name,
                    'foods' => $temperatures->count(),
                    'foods_not_ok' => $foodsNotOk,
                    'min_temperature' => $this->temperatureEvaluator->minTemperature(),
                    'scheduled_time' => substr($scheduledTime, 0, 5),
                    'date' => $activeWindow['date'],
                ];
            });
        } catch (QueryException $exception) {
            foreach ($storedPhotoPaths as $path) {
                Storage::disk('local')->delete($path);
            }

            $sqlState = $exception->errorInfo[0] ?? $exception->getCode();

            if ($sqlState === '23000') {
                return back()
                    ->withInput()
                    ->with('error', 'Area ini sudah diisi untuk jam tersebut hari ini. Setiap jam hanya boleh satu kali pengisian.');
            }

            throw $exception;
        } catch (\Throwable $exception) {
            foreach ($storedPhotoPaths as $path) {
                Storage::disk('local')->delete($path);
            }

            throw $exception;
        }

        return redirect()
            ->route('operational.buffet.submitted', [$restaurant->checklist_token, $section->id])
            ->with('buffet_summary', $summary);
    }

    /**
     * Ringkasan setelah submit buffet.
     */
    public function submitted(Restaurant $restaurant, ChecklistSection $section): View|RedirectResponse
    {
        $this->ensureBuffetSection($restaurant, $section, requireActive: false);

        $summary = session('buffet_summary');

        if (! is_array($summary)) {
            return redirect()->route('operational.entry', $restaurant->checklist_token);
        }

        return view('operational.buffet-submitted', [
            'restaurant' => $restaurant,
            'section' => $section,
            'summary' => $summary,
        ]);
    }

    private function ensureBuffetSection(
        Restaurant $restaurant,
        ChecklistSection $section,
        bool $requireActive = true
    ): void {
        abort_unless((int) $section->restaurant_id === (int) $restaurant->id, 404);
        abort_unless($section->is_buffet, 404);

        if ($requireActive) {
            abort_unless($section->is_active, 404, 'Area buffet tidak aktif.');
        }
    }

    /**
     * @return \Illuminate\Database\Eloquent\Collection<int, ChecklistQuestion>
     */
    private function activeItems(ChecklistSection $section)
    {
        return $section->questions()
            ->buffetItems()
            ->where('is_active', true)
            ->where('answer_type', 'yes_no')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();
    }
}
