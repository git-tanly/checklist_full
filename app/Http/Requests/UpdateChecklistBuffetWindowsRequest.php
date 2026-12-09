<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateChecklistBuffetWindowsRequest extends FormRequest
{
    /**
     * Master data hanya boleh dikelola Super Admin (route sudah dibatasi middleware role).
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
            'restaurant_id' => ['nullable', 'integer', 'exists:restaurants,id'],
            'remove_override' => ['nullable', 'boolean'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    /**
     * Satu window tidak boleh berdurasi nol.
     *
     * @return array<string, mixed>
     */
    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $start = $this->input('start_time');
            $end = $this->input('end_time');

            if (is_string($start) && is_string($end) && $start === $end) {
                $validator->errors()->add(
                    'end_time',
                    'Jam mulai dan jam selesai tidak boleh sama.'
                );
            }
        });
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'start_time.required' => 'Jam mulai wajib diisi.',
            'start_time.date_format' => 'Format jam mulai harus HH:MM.',
            'end_time.required' => 'Jam selesai wajib diisi.',
            'end_time.date_format' => 'Format jam selesai harus HH:MM.',
            'restaurant_id.exists' => 'Outlet tidak ditemukan.',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function validated($key = null, $default = null)
    {
        $data = parent::validated();

        $data['restaurant_id'] = $data['restaurant_id'] ?? null;
        $data['remove_override'] = (bool) ($data['remove_override'] ?? false);
        $data['start_time'] = $data['start_time'].':00';
        $data['end_time'] = $data['end_time'].':00';
        $data['is_active'] = (bool) ($data['is_active'] ?? false);

        return $data;
    }
}
