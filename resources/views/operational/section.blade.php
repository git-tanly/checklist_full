@extends('layouts.checklist')

@section('title', 'Checklist '.$section->name.' - '.$restaurant->name)
@section('header_title', $section->name)

@section('header_action')
    <a href="{{ route('operational.entry', $restaurant->checklist_token) }}"
        class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-white/10 text-white transition hover:bg-white/20"
        aria-label="Kembali">
        <i class="bi bi-arrow-left"></i>
    </a>
@endsection

@section('content')
    {{-- Info sesi --}}
    <div class="mb-4 flex items-center justify-between rounded-xl bg-[#172a40] px-4 py-3 text-white">
        <div>
            <p class="mb-0 text-[10px] font-semibold uppercase tracking-wider text-white/50">Sesi</p>
            <p class="mb-0 text-base font-bold capitalize">{{ $session['session_type'] }}</p>
        </div>
        <div class="text-right">
            <p class="mb-0 text-[10px] font-semibold uppercase tracking-wider text-white/50">Tanggal</p>
            <p class="mb-0 text-sm font-semibold">
                {{ \Carbon\Carbon::parse($session['business_date'])->translatedFormat('d M Y') }}
            </p>
        </div>
    </div>

    <form id="checklist-form" method="POST" enctype="multipart/form-data"
        action="{{ route('operational.submit', [$restaurant->checklist_token, $section->id]) }}" novalidate>
        @csrf

        {{-- Pilih staff --}}
        <div class="card mb-4 p-4">
            <label for="employee_id" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-slate-500">
                Nama Staff <span class="text-red-500">*</span>
            </label>
            <select name="employee_id" id="employee_id" required
                class="form-select rounded-xl border-slate-300 py-3 text-sm font-medium focus:border-[#172a40] focus:ring-[#172a40]">
                <option value="" disabled {{ old('employee_id') ? '' : 'selected' }}>-- Pilih nama Anda --</option>
                @foreach ($employees as $employee)
                    <option value="{{ $employee->id }}" {{ old('employee_id') == $employee->id ? 'selected' : '' }}>
                        {{ $employee->name }}@if ($employee->position) &mdash; {{ $employee->position }} @endif
                    </option>
                @endforeach
            </select>
        </div>

        {{-- Daftar pertanyaan --}}
        <div class="grid grid-cols-1 gap-3">
            @foreach ($questions as $index => $question)
                @php
                    $value = old('answers.'.$index.'.value');
                    $remarks = old('answers.'.$index.'.remarks', '');
                @endphp
                <div class="card p-4">
                    <div class="mb-3 flex gap-3">
                        <span
                            class="flex h-6 w-6 shrink-0 items-center justify-center rounded-md bg-[#172a40] text-xs font-bold text-white">
                            {{ $index + 1 }}
                        </span>
                        <div class="min-w-0">
                            <p class="mb-1 text-sm font-semibold leading-snug text-[#172a40]">{{ $question->check_point }}</p>
                            @if ($question->key_check_point)
                                <p class="mb-0 text-xs leading-relaxed text-slate-500">
                                    <span class="font-semibold text-slate-600">Panduan: </span>{{ $question->key_check_point }}
                                </p>
                            @endif
                        </div>
                    </div>

                    @if ($question->answer_type === 'number')
                        <div class="flex items-stretch gap-2">
                            <input type="number" step="any" inputmode="decimal"
                                name="answers[{{ $index }}][value]" value="{{ $value }}"
                                placeholder="Isi nilai..." required
                                class="form-control rounded-xl border-slate-300 py-3 text-sm font-semibold focus:border-[#172a40] focus:ring-[#172a40]">
                            @if ($question->unit)
                                <span
                                    class="flex min-w-[52px] items-center justify-center rounded-xl bg-slate-100 px-3 text-xs font-bold uppercase text-slate-500">
                                    {{ $question->unit }}
                                </span>
                            @endif
                        </div>
                    @else
                        <div class="grid grid-cols-2 gap-2">
                            <label class="yes-no-option">
                                <input class="yes-input" type="radio" name="answers[{{ $index }}][value]" value="yes"
                                    {{ $value === 'yes' ? 'checked' : '' }} required>
                                <span><i class="bi bi-check-lg me-1"></i>Yes</span>
                            </label>
                            <label class="yes-no-option">
                                <input class="no-input" type="radio" name="answers[{{ $index }}][value]" value="no"
                                    {{ $value === 'no' ? 'checked' : '' }} required>
                                <span><i class="bi bi-x-lg me-1"></i>No</span>
                            </label>
                        </div>
                    @endif

                    <input type="hidden" name="answers[{{ $index }}][question_id]" value="{{ $question->id }}">

                    {{-- Remarks + foto bukti (wajib bila NOT OK) --}}
                    <div class="mt-3">
                        <button type="button" data-remarks-toggle
                            class="flex items-center gap-1 border-0 bg-transparent p-0 text-xs font-semibold text-[#245177]">
                            <i class="bi bi-chat-left-text"></i> Remarks &amp; Foto
                        </button>
                        <div class="remarks-box mt-2 {{ empty($remarks) ? 'd-none' : '' }}" data-evidence-box>
                            <label for="remarks_{{ $index }}" class="mb-1 block text-[11px] font-bold text-rose-600">
                                Remarks (wajib bila tidak memenuhi standar, min. 3 karakter)
                            </label>
                            <textarea name="answers[{{ $index }}][remarks]" id="remarks_{{ $index }}" rows="2" maxlength="500"
                                placeholder="Jelaskan temuan / tindakan perbaikan..."
                                class="form-control rounded-xl border-slate-300 text-sm focus:border-[#172a40] focus:ring-[#172a40]">{{ $remarks }}</textarea>
                            @error('answers.'.$index.'.remarks')
                                <p class="mb-0 mt-1 text-[11px] font-semibold text-rose-600">{{ $message }}</p>
                            @enderror

                            <label for="photo_{{ $index }}" class="mb-1 mt-3 block text-[11px] font-bold text-rose-600">
                                Foto bukti (wajib bila tidak memenuhi standar, maks. 5 MB)
                            </label>
                            <input type="file" name="answers[{{ $index }}][photo]" id="photo_{{ $index }}" accept="image/jpeg,image/png,image/webp"
                                class="form-control rounded-xl border-dashed border-slate-300 bg-slate-50 py-2.5 text-sm focus:border-[#172a40] focus:ring-[#172a40]">
                            <img data-photo-preview alt="" class="mt-2 hidden h-24 w-32 rounded-lg border border-slate-200 object-cover shadow-sm">
                            @error('answers.'.$index.'.photo')
                                <p class="mb-0 mt-1 text-[11px] font-semibold text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        {{-- Submit --}}
        <div class="sticky bottom-0 -mx-4 mt-5 border-t border-slate-200 bg-[#f4f8fb]/95 px-4 py-3 backdrop-blur sm:-mx-6 sm:px-6">
            <button type="submit" id="submit-btn"
                class="btn btn-navy w-full py-3 text-sm uppercase tracking-wider">
                <i class="bi bi-send me-1.5"></i> Kirim Checklist
            </button>
            <p class="mb-0 mt-2 text-center text-[11px] text-slate-400">
                Pastikan semua poin terisi sebelum mengirim.
            </p>
        </div>
    </form>
@endsection

@section('scripts')
    <script>
        const checklistForm = document.getElementById('checklist-form');

        // Buka/tutup remarks & foto per poin.
        checklistForm.querySelectorAll('[data-remarks-toggle]').forEach(function (button) {
            button.addEventListener('click', function () {
                const box = button.parentElement.querySelector('[data-evidence-box]');
                if (box) box.classList.toggle('d-none');
            });
        });

        // Preview foto bukti yang dipilih.
        checklistForm.querySelectorAll('input[type="file"][name$="[photo]"]').forEach(function (input) {
            input.addEventListener('change', function () {
                const card = input.closest('.card');
                const preview = card ? card.querySelector('[data-photo-preview]') : null;
                if (!preview) return;

                const file = input.files && input.files[0];
                if (!file) {
                    preview.classList.add('hidden');
                    preview.removeAttribute('src');
                    return;
                }

                preview.src = URL.createObjectURL(file);
                preview.classList.remove('hidden');
            });
        });

        // Untuk Yes/No: tampilkan remarks & foto otomatis saat No dipilih (UX; server tetap penentu).
        checklistForm.querySelectorAll('input[type="radio"].no-input').forEach(function (radio) {
            radio.addEventListener('change', function () {
                const card = radio.closest('.card');
                const box = card ? card.querySelector('[data-evidence-box]') : null;
                if (box) box.classList.remove('d-none');
            });
        });

        // Cegah submit ganda + konfirmasi ringan.
        document.getElementById('checklist-form').addEventListener('submit', function (e) {
            const form = e.target;

            if (!form.checkValidity()) {
                e.preventDefault();
                form.reportValidity();
                return;
            }

            const btn = document.getElementById('submit-btn');
            btn.disabled = true;
            btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Mengirim...';
        });
    </script>
@endsection
