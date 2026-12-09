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
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class OperationalBuffetChecklistController extends Controller
{
    public function __construct(private readonly ChecklistBuffetResolver $resolver) {}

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

        if ($activeWindow !== null && $items->isNotEmpty()) {
            $employees = Employee::query()
                ->where('restaurant_id', $restaurant->id)
                ->orderBy('name')
                ->get(['id', 'name', 'position']);
        }

        return view('operational.buffet', [
            'restaurant' => $restaurant,
            'section' => $section,
            'items' => $items,
            'employees' => $employees,
            'activeWindow' => $activeWindow,
            'effectiveWindow' => $effectiveWindow,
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

        $answers = collect($request->input('answers', []))->keyBy('question_id');

        $activeIds = $items->pluck('id')->map(fn ($id) => (int) $id)->all();
        $submittedIds = $answers->keys()->map(fn ($id) => (int) $id)->all();

        if (array_diff($submittedIds, $activeIds) !== [] || array_diff($activeIds, $submittedIds) !== []) {
            return back()
                ->withInput()
                ->with('error', 'Item buffet yang dikirim tidak sesuai dengan area ini.');
        }

        $summary = DB::transaction(function () use (
            $request,
            $restaurant,
            $section,
            $items,
            $answers,
            $activeWindow,
            $scheduledTime
        ) {
            $check = ChecklistBuffetCheck::create([
                'restaurant_id' => $restaurant->id,
                'section_id' => $section->id,
                'employee_id' => $request->integer('employee_id'),
                'date' => $activeWindow['date'],
                'scheduled_time' => $scheduledTime.':00',
                'checked_at' => now(),
                'status' => 'pending',
            ]);

            $okCount = 0;
            $notOkCount = 0;

            foreach ($items as $item) {
                $input = $answers->get($item->id, []);
                $value = $input['value'] ?? null;
                $isYes = $value === 'yes';
                $remarks = trim((string) ($input['remarks'] ?? ''));

                ChecklistBuffetAnswer::create([
                    'buffet_check_id' => $check->id,
                    'question_id' => $item->id,
                    'answer_boolean' => $isYes,
                    'remarks' => $remarks === '' ? null : $remarks,
                    'result' => $isYes ? 'ok' : 'not_ok',
                    'check_point' => $item->check_point,
                    'key_check_point' => $item->key_check_point,
                    'sort_order' => $item->sort_order,
                ]);

                $isYes ? $okCount++ : $notOkCount++;
            }

            $temperatures = collect($request->input('temperatures', []))->values();

            foreach ($temperatures as $index => $row) {
                ChecklistBuffetTemperature::create([
                    'buffet_check_id' => $check->id,
                    'food_name' => trim((string) ($row['food_name'] ?? '')),
                    'temperature' => $row['temperature'],
                    'sort_order' => $index + 1,
                ]);
            }

            return [
                'ok' => $okCount,
                'not_ok' => $notOkCount,
                'section' => $section->name,
                'foods' => $temperatures->count(),
                'scheduled_time' => substr($scheduledTime, 0, 5),
                'date' => $activeWindow['date'],
            ];
        });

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
