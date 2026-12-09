@extends('layouts.checklist')

@section('title', 'Buffet '.$section->name.' - '.$restaurant->name)
@section('header_title', $section->name)

@section('header_action')
    <a href="{{ route('operational.entry', $restaurant->checklist_token) }}"
        class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-white/10 text-white transition hover:bg-white/20"
        aria-label="Kembali">
        <i class="bi bi-arrow-left"></i>
    </a>
@endsection

@section('content')
    @php
        $closed = $activeWindow === null;
        $noItems = $items->isEmpty();
        $startTime = $effectiveWindow ? substr($effectiveWindow->start_time, 0, 5) : null;
        $endTime = $effectiveWindow ? substr($effectiveWindow->end_time, 0, 5) : null;
        $crossesMidnight = $startTime !== null && $endTime !== null && $endTime < $startTime;

        $temperatureRows = old('temperatures', [['food_name' => '', 'temperature' => '']]);
        if (! is_array($temperatureRows) || count($temperatureRows) === 0) {
            $temperatureRows = [['food_name' => '', 'temperature' => '']];
        }
    @endphp

    {{-- INFO AREA --}}
    <div class="mb-4 overflow-hidden rounded-2xl shadow-sm" style="background-color: #172a40;">
        <div class="h-1 w-full" style="background: linear-gradient(90deg, #B89047 0%, #B89047 35%, rgba(255,255,255,.12) 35%, rgba(255,255,255,.12) 100%);"></div>

        <div class="flex items-center justify-between gap-3 px-4 py-4 text-white">
            <div class="flex min-w-0 items-center gap-3">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-white/10 text-[#B89047]">
                    <i class="ti ti-tools-kitchen-2 text-lg"></i>
                </span>
                <div class="min-w-0">
                    <p class="mb-0 text-[10px] font-semibold uppercase tracking-wider text-white/50">Area Buffet</p>
                    <p class="mb-0 truncate text-base font-bold leading-tight">{{ $section->name }}</p>
                    @if ($startTime !== null && $endTime !== null)
                        <p class="mb-0 text-[11px] font-mono text-white/60">
                            {{ $startTime }} &ndash; {{ $endTime }}
                            @if ($crossesMidnight)
                                <span class="ml-1 rounded-full bg-indigo-400/20 px-2 py-0.5 text-[9px] font-sans font-bold uppercase tracking-wide text-indigo-100">Lintas malam</span>
                            @endif
                        </p>
                    @endif
                </div>
            </div>

            <div class="shrink-0 text-right">
                @if ($closed)
                    <span class="inline-flex items-center gap-1 rounded-full border border-amber-300/30 bg-amber-400/15 px-2.5 py-1 text-[11px] font-semibold text-amber-200">
                        <i class="ti ti-clock text-[11px]"></i> Tutup
                    </span>
                @else
                    <span class="inline-flex items-center gap-1 rounded-full border border-emerald-300/30 bg-emerald-400/15 px-2.5 py-1 text-[11px] font-semibold text-emerald-200">
                        <i class="ti ti-circle-check text-[11px]"></i> Buka
                    </span>
                    <p class="mb-0 mt-1 text-[10px] text-white/50">
                        {{ \Carbon\Carbon::parse($activeWindow['date'])->translatedFormat('d M Y') }}
                    </p>
                @endif
            </div>
        </div>
    </div>

    @if ($closed)
        {{-- DI LUAR JAM OPERASIONAL --}}
        <div class="overflow-hidden rounded-2xl border border-amber-200 bg-white shadow-sm">
            <div class="flex items-start gap-3 border-b border-amber-100 bg-amber-50/70 px-4 py-4">
                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-amber-100 text-amber-700">
                    <i class="ti ti-clock text-lg"></i>
                </div>
                <div>
                    <h3 class="mb-0.5 text-sm font-bold text-amber-900">Di luar jam operasional buffet</h3>
                    <p class="mb-0 text-[11px] leading-relaxed text-amber-800">
                        Checklist buffet hanya dapat diisi pada jam operasional yang berlaku.
                        @if ($startTime !== null && $endTime !== null)
                            Jam operasional saat ini: <span class="font-mono font-bold">{{ $startTime }} &ndash; {{ $endTime }}</span>.
                        @else
                            Jam operasional buffet belum diatur. Hubungi Restaurant Manager.
                        @endif
                    </p>
                </div>
            </div>
            <div class="px-4 py-3">
                <a href="{{ route('operational.entry', $restaurant->checklist_token) }}"
                    class="btn btn-navy w-full py-2.5 text-sm">
                    <i class="bi bi-arrow-left me-1"></i> Kembali ke Daftar
                </a>
            </div>
        </div>
    @elseif ($noItems)
        {{-- TIDAK ADA ITEM AKTIF --}}
        <div class="rounded-2xl border border-slate-200/90 bg-white px-4 py-10 text-center shadow-sm">
            <div class="mx-auto mb-3 flex h-12 w-12 items-center justify-center rounded-2xl bg-slate-100 text-xl text-slate-400">
                <i class="ti ti-list"></i>
            </div>
            <h3 class="mb-1 text-sm font-bold text-slate-700">Belum ada item buffet</h3>
            <p class="mb-0 text-xs text-slate-400">
                Area ini belum memiliki item aktif. Hubungi Restaurant Manager.
            </p>
        </div>
    @else
        <form id="buffet-form" method="POST"
            action="{{ route('operational.buffet.submit', [$restaurant->checklist_token, $section->id]) }}" novalidate>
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

            {{-- Jam pengisian --}}
            <div class="card mb-4 p-4">
                <label for="scheduled_time" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-slate-500">
                    Jam Pengisian <span class="text-red-500">*</span>
                </label>
                <input type="time" name="scheduled_time" id="scheduled_time"
                    value="{{ old('scheduled_time', now()->format('H:i')) }}" required
                    @if ($startTime !== null && ! $crossesMidnight) min="{{ $startTime }}" max="{{ $endTime }}" @endif
                    class="form-control rounded-xl border-slate-300 py-3 text-sm font-semibold focus:border-[#172a40] focus:ring-[#172a40]">
                <p class="mb-0 mt-1.5 text-[11px] text-slate-400">
                    <i class="ti ti-info-circle"></i>
                    Pilih jam saat pengecekan dilakukan. Jam aktual submit tetap disimpan otomatis.
                </p>
            </div>

            {{-- Item buffet --}}
            <div class="grid grid-cols-1 gap-3">
                @foreach ($items as $index => $item)
                    @php
                        $oldValue = old('answers.'.$index.'.value');
                        $oldRemarks = old('answers.'.$index.'.remarks');
                    @endphp

                    <div class="card p-4">
                        <div class="mb-3 flex gap-3">
                            <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-md bg-[#172a40] text-xs font-bold text-white">
                                {{ $index + 1 }}
                            </span>
                            <div class="min-w-0">
                                <p class="mb-1 text-sm font-semibold leading-snug text-[#172a40]">{{ $item->check_point }}</p>
                                @if ($item->key_check_point)
                                    <p class="mb-0 text-xs leading-relaxed text-slate-500">
                                        <span class="font-semibold text-slate-600">Panduan: </span>{{ $item->key_check_point }}
                                    </p>
                                @endif
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-2">
                            <label class="yes-no-option">
                                <input class="yes-input" type="radio" name="answers[{{ $index }}][value]" value="yes"
                                    {{ $oldValue === 'yes' ? 'checked' : '' }} required>
                                <span><i class="bi bi-check-lg me-1"></i>Yes</span>
                            </label>
                            <label class="yes-no-option">
                                <input class="no-input" type="radio" name="answers[{{ $index }}][value]" value="no"
                                    {{ $oldValue === 'no' ? 'checked' : '' }} required>
                                <span><i class="bi bi-x-lg me-1"></i>No</span>
                            </label>
                        </div>

                        <input type="hidden" name="answers[{{ $index }}][question_id]" value="{{ $item->id }}">

                        <div class="mt-3 {{ $oldValue === 'no' ? '' : 'hidden' }}" data-remarks-box>
                            <label for="remarks_{{ $index }}" class="mb-1 block text-[11px] font-bold text-rose-600">
                                Remarks (wajib saat No, min. 3 karakter)
                            </label>
                            <textarea name="answers[{{ $index }}][remarks]" id="remarks_{{ $index }}" rows="2" maxlength="500"
                                placeholder="Jelaskan temuan / tindakan perbaikan..."
                                class="form-control rounded-xl border-slate-300 text-sm focus:border-[#172a40] focus:ring-[#172a40]">{{ $oldRemarks }}</textarea>
                        </div>
                    </div>
                @endforeach
            </div>

            {{-- Log suhu food --}}
            <div class="card mt-4 overflow-hidden">
                <div class="flex items-center gap-2.5 border-b border-slate-100 bg-slate-50/60 px-4 py-3">
                    <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-[#172a40]/5 text-[#172a40]">
                        <i class="ti ti-temperature text-base"></i>
                    </span>
                    <div>
                        <h3 class="mb-0 text-xs font-bold tracking-tight text-slate-800">Food Temperature</h3>
                        <p class="mb-0 text-[10px] text-slate-400">Catat nama food dan suhunya (minimal 1 baris)</p>
                    </div>
                </div>

                <div class="p-4">
                    <div id="temperature-rows" class="space-y-3">
                        @foreach ($temperatureRows as $index => $row)
                            <div class="rounded-xl border border-slate-200 bg-slate-50/50 p-3" data-temperature-row>
                                <div class="mb-2 flex items-center justify-between gap-2">
                                    <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Food {{ $index + 1 }}</span>
                                    <button type="button" data-remove-temperature
                                        class="flex h-7 w-7 items-center justify-center rounded-lg border border-rose-200 bg-rose-50 text-rose-600 transition hover:bg-rose-100"
                                        aria-label="Hapus baris food">
                                        <i class="ti ti-trash text-sm"></i>
                                    </button>
                                </div>
                                <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                                    <div class="sm:col-span-2">
                                        <label class="mb-1 block text-[10px] font-bold uppercase tracking-wider text-slate-400">Nama Food</label>
                                        <input type="text" name="temperatures[{{ $index }}][food_name]"
                                            value="{{ $row['food_name'] ?? '' }}" required minlength="2" maxlength="120"
                                            placeholder="Contoh: Grilled chicken"
                                            class="form-control rounded-xl border-slate-300 text-sm focus:border-[#172a40] focus:ring-[#172a40]">
                                    </div>
                                    <div>
                                        <label class="mb-1 block text-[10px] font-bold uppercase tracking-wider text-slate-400">Suhu (°C)</label>
                                        <input type="number" step="any" inputmode="decimal" name="temperatures[{{ $index }}][temperature]"
                                            value="{{ $row['temperature'] ?? '' }}" required min="-50" max="150"
                                            placeholder="65"
                                            class="form-control rounded-xl border-slate-300 text-sm font-semibold focus:border-[#172a40] focus:ring-[#172a40]">
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <button type="button" id="add-temperature"
                        class="mt-3 inline-flex w-full items-center justify-center gap-1.5 rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-xs font-bold text-slate-600 transition hover:bg-slate-50">
                        <i class="bi bi-plus-lg"></i> Tambah Food
                    </button>
                </div>
            </div>

            {{-- Submit --}}
            <div class="sticky bottom-0 -mx-4 mt-5 border-t border-slate-200 bg-[#f4f8fb]/95 px-4 py-3 backdrop-blur sm:-mx-6 sm:px-6">
                <button type="submit" id="buffet-submit-btn"
                    class="btn btn-navy w-full py-3 text-sm uppercase tracking-wider">
                    <i class="bi bi-send me-1.5"></i> Kirim Checklist Buffet
                </button>
                <p class="mb-0 mt-2 text-center text-[11px] text-slate-400">
                    Pastikan semua item dan minimal satu suhu food sudah diisi.
                </p>
            </div>
        </form>

        <template id="temperature-template">
            <div class="rounded-xl border border-slate-200 bg-slate-50/50 p-3" data-temperature-row>
                <div class="mb-2 flex items-center justify-between gap-2">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Food Baru</span>
                    <button type="button" data-remove-temperature
                        class="flex h-7 w-7 items-center justify-center rounded-lg border border-rose-200 bg-rose-50 text-rose-600 transition hover:bg-rose-100"
                        aria-label="Hapus baris food">
                        <i class="ti ti-trash text-sm"></i>
                    </button>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                    <div class="sm:col-span-2">
                        <label class="mb-1 block text-[10px] font-bold uppercase tracking-wider text-slate-400">Nama Food</label>
                        <input type="text" name="temperatures[__INDEX__][food_name]" required minlength="2" maxlength="120"
                            placeholder="Contoh: Grilled chicken"
                            class="form-control rounded-xl border-slate-300 text-sm focus:border-[#172a40] focus:ring-[#172a40]">
                    </div>
                    <div>
                        <label class="mb-1 block text-[10px] font-bold uppercase tracking-wider text-slate-400">Suhu (°C)</label>
                        <input type="number" step="any" inputmode="decimal" name="temperatures[__INDEX__][temperature]"
                            required min="-50" max="150" placeholder="65"
                            class="form-control rounded-xl border-slate-300 text-sm font-semibold focus:border-[#172a40] focus:ring-[#172a40]">
                    </div>
                </div>
            </div>
        </template>
    @endif
@endsection

@section('scripts')
    @if (! $closed && ! $noItems)
        <script>
            (function () {
                const form = document.getElementById('buffet-form');

                // Tampilkan remarks hanya saat jawaban No dan wajibkan.
                function syncRemarks(radio) {
                    const card = radio.closest('.card');
                    if (!card) return;

                    const box = card.querySelector('[data-remarks-box]');
                    if (!box) return;

                    const isNo = radio.value === 'no';
                    box.classList.toggle('hidden', !isNo);

                    const textarea = box.querySelector('textarea');
                    if (textarea) {
                        textarea.required = isNo;
                    }
                }

                form.querySelectorAll('input[type="radio"]').forEach(function (radio) {
                    radio.addEventListener('change', function () {
                        syncRemarks(radio);
                    });
                });

                form.querySelectorAll('input[type="radio"]:checked').forEach(function (radio) {
                    syncRemarks(radio);
                });

                // Baris suhu dinamis.
                const rows = document.getElementById('temperature-rows');
                const template = document.getElementById('temperature-template');
                let nextIndex = {{ count($temperatureRows) }};

                function bindRemoveButtons() {
                    rows.querySelectorAll('[data-remove-temperature]').forEach(function (button) {
                        button.onclick = function () {
                            const allRows = rows.querySelectorAll('[data-temperature-row]');

                            if (allRows.length <= 1) {
                                const row = button.closest('[data-temperature-row]');
                                row.querySelectorAll('input').forEach(function (input) {
                                    input.value = '';
                                });
                                return;
                            }

                            button.closest('[data-temperature-row]').remove();
                        };
                    });
                }

                document.getElementById('add-temperature').addEventListener('click', function () {
                    const html = template.innerHTML.replaceAll('__INDEX__', nextIndex++);
                    rows.insertAdjacentHTML('beforeend', html);
                    bindRemoveButtons();
                });

                bindRemoveButtons();

                // Cegah submit ganda.
                form.addEventListener('submit', function (event) {
                    if (!form.checkValidity()) {
                        event.preventDefault();
                        form.reportValidity();
                        return;
                    }

                    const button = document.getElementById('buffet-submit-btn');
                    button.disabled = true;
                    button.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Mengirim...';
                });
            })();
        </script>
    @endif
@endsection
