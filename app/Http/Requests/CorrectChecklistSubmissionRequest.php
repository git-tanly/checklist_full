<?php

namespace App\Http\Requests;

use App\Models\ChecklistAnswer;
use App\Models\ChecklistSubmission;
use App\Services\Operational\ChecklistAnswerEvaluator;
use Illuminate\Foundation\Http\FormRequest;

class CorrectChecklistSubmissionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'answers' => ['required', 'array', 'min:1'],
            'answers.*' => ['array'],
            'answers.*.value' => ['required'],
            'answers.*.correction_note' => ['nullable', 'string', 'max:1000'],
            'answers.*.photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'answers.required' => 'Tidak ada koreksi yang dikirim.',
            'answers.*.value.required' => 'Nilai koreksi wajib diisi untuk poin yang diubah.',
            'answers.*.correction_note.max' => 'Catatan koreksi maksimal 1000 karakter.',
            'answers.*.photo.image' => 'Foto bukti koreksi harus berupa gambar.',
            'answers.*.photo.mimes' => 'Foto bukti koreksi harus berformat JPG, PNG, atau WEBP.',
            'answers.*.photo.max' => 'Foto bukti koreksi maksimal 5 MB.',
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $submission = $this->route('submission');

            if (! $submission instanceof ChecklistSubmission) {
                return;
            }

            $evaluator = app(ChecklistAnswerEvaluator::class);
            $answersById = ChecklistAnswer::query()
                ->where('submission_id', $submission->id)
                ->get()
                ->keyBy('id');

            foreach ((array) $this->input('answers', []) as $answerId => $input) {
                $answer = $answersById->get((int) $answerId);

                if ($answer === null) {
                    $validator->errors()->add('answers.'.$answerId.'.value', 'Poin jawaban tidak ditemukan pada checklist ini.');

                    continue;
                }

                if ($answer->result !== 'not_ok') {
                    $validator->errors()->add('answers.'.$answerId.'.value', 'Hanya poin NOT OK yang dapat dikoreksi.');

                    continue;
                }

                $newValue = is_array($input) ? ($input['value'] ?? null) : null;

                if ($answer->answer_type === 'number') {
                    if ($newValue === null || $newValue === '' || ! is_numeric($newValue)) {
                        $validator->errors()->add('answers.'.$answerId.'.value', 'Nilai koreksi harus berupa angka.');

                        continue;
                    }
                } elseif (! in_array($newValue, ['yes', 'no'], true)) {
                    $validator->errors()->add('answers.'.$answerId.'.value', 'Nilai koreksi harus Yes atau No.');

                    continue;
                }

                // Poin yang nilainya tidak berubah tidak dianggap dikoreksi.
                $changed = $answer->answer_type === 'number'
                    ? abs((float) $newValue - (float) $answer->answer_number) > 0.0001
                    : (($newValue === 'yes') !== (bool) $answer->answer_boolean);

                if (! $changed) {
                    continue;
                }

                $note = trim((string) ($input['correction_note'] ?? ''));

                if (mb_strlen($note) < 5) {
                    $validator->errors()->add(
                        'answers.'.$answerId.'.correction_note',
                        'Catatan koreksi wajib diisi minimal 5 karakter untuk poin yang diubah.'
                    );
                }

                $photo = $this->file('answers.'.$answerId.'.photo');

                if (! $photo) {
                    $validator->errors()->add(
                        'answers.'.$answerId.'.photo',
                        'Foto bukti koreksi wajib dilampirkan untuk poin yang diubah.'
                    );
                }
            }
        });
    }
}
