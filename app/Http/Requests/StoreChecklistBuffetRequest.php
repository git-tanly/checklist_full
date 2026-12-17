<?php

namespace App\Http\Requests;

use App\Models\Restaurant;
use App\Services\Operational\ChecklistBuffetTemperatureEvaluator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreChecklistBuffetRequest extends FormRequest
{
    /**
     * Halaman buffet publik tidak memakai login.
     */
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
            'employee_id' => [
                'required',
                'integer',
                Rule::exists('employees', 'id')->where(
                    'restaurant_id',
                    $this->restaurantId()
                ),
            ],
            'scheduled_time' => ['required', 'date_format:H:i'],
            'answers' => ['required', 'array', 'min:1'],
            'answers.*' => ['array'],
            'answers.*.question_id' => ['required', 'integer', 'distinct'],
            'answers.*.value' => ['required', 'in:yes,no'],
            'answers.*.remarks' => ['nullable', 'string', 'max:500'],
            'answers.*.photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'temperatures' => ['required', 'array', 'min:1', 'max:50'],
            'temperatures.*' => ['array'],
            'temperatures.*.food_name' => ['required', 'string', 'min:2', 'max:120'],
            'temperatures.*.temperature' => ['required', 'numeric', 'between:-50,150'],
            'temperatures.*.photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ];
    }

    /**
     * Remarks + foto wajib ketika jawaban No; foto wajib untuk suhu di bawah standar.
     *
     * @return array<string, mixed>
     */
    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            foreach ((array) $this->input('answers', []) as $index => $answer) {
                if (! is_array($answer) || ($answer['value'] ?? null) !== 'no') {
                    continue;
                }

                $remarks = trim((string) ($answer['remarks'] ?? ''));

                if (mb_strlen($remarks) < 3) {
                    $validator->errors()->add(
                        'answers.'.$index.'.remarks',
                        'Remarks wajib diisi minimal 3 karakter untuk jawaban No.'
                    );
                }

                if (! $this->file('answers.'.$index.'.photo')) {
                    $validator->errors()->add(
                        'answers.'.$index.'.photo',
                        'Foto bukti wajib dilampirkan untuk jawaban No.'
                    );
                }
            }

            $evaluator = app(ChecklistBuffetTemperatureEvaluator::class);

            foreach ((array) $this->input('temperatures', []) as $index => $row) {
                if (! is_array($row)) {
                    continue;
                }

                $temperature = $row['temperature'] ?? null;

                if (! is_numeric($temperature)) {
                    continue;
                }

                if ($evaluator->evaluate($temperature) === ChecklistBuffetTemperatureEvaluator::RESULT_NOT_OK
                    && ! $this->file('temperatures.'.$index.'.photo')) {
                    $validator->errors()->add(
                        'temperatures.'.$index.'.photo',
                        'Foto bukti wajib dilampirkan untuk suhu di bawah '.$evaluator->minTemperature().' °C.'
                    );
                }
            }
        });
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'employee_id.required' => 'Nama staff wajib dipilih.',
            'employee_id.exists' => 'Staff yang dipilih tidak terdaftar di outlet ini.',
            'scheduled_time.required' => 'Jam pengisian wajib dipilih.',
            'scheduled_time.date_format' => 'Format jam pengisian harus HH:MM.',
            'answers.required' => 'Jawaban item buffet wajib diisi.',
            'answers.min' => 'Jawaban item buffet wajib diisi.',
            'answers.*.question_id.required' => 'Item buffet tidak valid.',
            'answers.*.question_id.distinct' => 'Item buffet tidak boleh duplikat.',
            'answers.*.value.required' => 'Setiap item buffet wajib dijawab Yes atau No.',
            'answers.*.value.in' => 'Jawaban item buffet harus Yes atau No.',
            'answers.*.remarks.max' => 'Remarks maksimal 500 karakter.',
            'answers.*.photo.image' => 'Foto bukti harus berupa gambar.',
            'answers.*.photo.mimes' => 'Foto bukti harus berformat JPG, PNG, atau WEBP.',
            'answers.*.photo.max' => 'Foto bukti maksimal 5 MB.',
            'temperatures.required' => 'Minimal satu baris suhu food wajib diisi.',
            'temperatures.min' => 'Minimal satu baris suhu food wajib diisi.',
            'temperatures.max' => 'Maksimal 50 baris suhu food.',
            'temperatures.*.food_name.required' => 'Nama food wajib diisi.',
            'temperatures.*.food_name.min' => 'Nama food minimal 2 karakter.',
            'temperatures.*.food_name.max' => 'Nama food maksimal 120 karakter.',
            'temperatures.*.temperature.required' => 'Suhu food wajib diisi.',
            'temperatures.*.temperature.numeric' => 'Suhu food harus berupa angka.',
            'temperatures.*.temperature.between' => 'Suhu food harus di antara -50 dan 150.',
            'temperatures.*.photo.image' => 'Foto bukti harus berupa gambar.',
            'temperatures.*.photo.mimes' => 'Foto bukti harus berformat JPG, PNG, atau WEBP.',
            'temperatures.*.photo.max' => 'Foto bukti maksimal 5 MB.',
        ];
    }

    private function restaurantId(): ?int
    {
        $restaurant = $this->route('restaurant');

        return $restaurant instanceof Restaurant ? $restaurant->id : null;
    }
}
