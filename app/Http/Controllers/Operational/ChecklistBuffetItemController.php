<?php

namespace App\Http\Controllers\Operational;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreChecklistBuffetItemRequest;
use App\Models\ChecklistQuestion;
use App\Models\ChecklistSection;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ChecklistBuffetItemController extends Controller
{
    /**
     * Daftar item buffet untuk satu area + form tambah.
     */
    public function index(ChecklistSection $section): View
    {
        $this->ensureBuffetSection($section);

        $section->load('restaurant:id,code,name');

        $items = $section->questions()
            ->buffetItems()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        return view('operational.buffet-items.index', [
            'section' => $section,
            'items' => $items,
        ]);
    }

    /**
     * Tambah item buffet. Tipe jawaban selalu yes/no.
     */
    public function store(StoreChecklistBuffetItemRequest $request, ChecklistSection $section): RedirectResponse
    {
        $this->ensureBuffetSection($section);

        ChecklistQuestion::create($this->payload($request, $section));

        return redirect()
            ->route('operational.buffet-items.index', $section->id)
            ->with('success', 'Item buffet berhasil ditambahkan.');
    }

    /**
     * Form edit item buffet.
     */
    public function edit(ChecklistQuestion $question): View
    {
        $section = $this->buffetSectionFor($question);
        $section->load('restaurant:id,code,name');

        return view('operational.buffet-items.edit', [
            'section' => $section,
            'question' => $question,
        ]);
    }

    /**
     * Update item buffet.
     */
    public function update(
        StoreChecklistBuffetItemRequest $request,
        ChecklistQuestion $question
    ): RedirectResponse {
        $section = $this->buffetSectionFor($question);

        $question->update($this->payload($request, $section, includeSection: false));

        return redirect()
            ->route('operational.buffet-items.index', $section->id)
            ->with('success', 'Item buffet berhasil diperbarui.');
    }

    /**
     * Hapus item buffet. Snapshot jawaban lama tetap tersimpan.
     */
    public function destroy(ChecklistQuestion $question): RedirectResponse
    {
        $section = $this->buffetSectionFor($question);

        $question->delete();

        return redirect()
            ->route('operational.buffet-items.index', $section->id)
            ->with('success', 'Item buffet berhasil dihapus. Riwayat pengisian lama tetap tersimpan.');
    }

    /**
     * Payload item buffet: tipe jawaban, sesi placeholder, dan threshold
     * selalu dipaksa di server — tidak menerima input dari form.
     *
     * @return array<string, mixed>
     */
    private function payload(
        StoreChecklistBuffetItemRequest $request,
        ChecklistSection $section,
        bool $includeSection = true
    ): array {
        $data = array_merge($request->validated(), [
            'answer_type' => 'yes_no',
            'session_type' => 'breakfast',
            'is_buffet_item' => true,
            'std_min' => null,
            'std_max' => null,
            'temp_max' => null,
        ]);

        if ($includeSection) {
            $data['section_id'] = $section->id;
        }

        return $data;
    }

    private function ensureBuffetSection(ChecklistSection $section): void
    {
        abort_unless($section->is_buffet, 404, 'Section bukan area buffet.');
    }

    private function buffetSectionFor(ChecklistQuestion $question): ChecklistSection
    {
        $question->loadMissing('section');

        abort_unless(
            $question->is_buffet_item && $question->section?->is_buffet,
            404,
            'Item bukan milik area buffet.'
        );

        return $question->section;
    }
}
