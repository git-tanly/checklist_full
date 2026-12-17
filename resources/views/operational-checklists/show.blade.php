@extends('layouts.portal')

@section('title', 'Detail Checklist Operasional - Tanly Hospitality')
@section('breadcrumb', 'Operational Checklist')

@section('content')
<div class="space-y-6">

    {{-- EXECUTIVE HEADER BANNER --}}
    <div class="rounded-2xl border border-slate-200/90 shadow-sm bg-white p-5 md:p-6">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div class="flex items-center gap-3.5">
                <a href="{{ route('operational-checklists.index') }}"
                    class="w-10 h-10 rounded-xl bg-slate-100 text-slate-600 hover:bg-slate-200 flex items-center justify-center shrink-0 transition"
                    title="Kembali">
                    <i class="ti ti-arrow-left text-lg"></i>
                </a>
                <div>
                    <div class="flex items-center gap-2 flex-wrap">
                        <h1 class="text-xl font-bold tracking-tight text-slate-800">{{ $submission->section->name }}</h1>
                        @if ($submission->status === 'pending')
                            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-amber-50 text-amber-800 border border-amber-200">
                                <i class="ti ti-clock text-[11px]"></i> Menunggu Verifikasi
                            </span>
                        @elseif ($submission->status === 'verified')
                            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-800 border border-emerald-200">
                                <i class="ti ti-circle-check text-[11px]"></i> Terverifikasi
                            </span>
                        @else
                            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-rose-50 text-rose-800 border border-rose-200">
                                <i class="ti ti-circle-x text-[11px]"></i> Ditolak
                            </span>
                        @endif
                    </div>
                    <p class="text-xs text-slate-500 mt-0.5">
                        {{ $submission->restaurant->name }} &middot;
                        {{ $submission->date->format('d M Y') }} &middot;
                        <span class="capitalize">{{ $submission->session_type }}</span>
                    </p>
                </div>
            </div>

            <div class="flex items-center gap-2">
                <span class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl text-xs font-semibold bg-slate-100 text-slate-700 border border-slate-200">
                    <i class="ti ti-list-check text-slate-400"></i>
                    {{ $answers->count() }} Poin Checklist
                </span>
            </div>
        </div>
    </div>

    {{-- SUBMISSION INFO CARD --}}
    <div class="bg-white rounded-2xl border border-slate-200/90 shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between bg-slate-50/40">
            <div class="flex items-center gap-2.5">
                <div class="w-8 h-8 rounded-lg bg-[#172a40]/5 border border-[#172a40]/10 flex items-center justify-center text-[#172a40]">
                    <i class="ti ti-info-circle text-base"></i>
                </div>
                <div>
                    <h2 class="text-sm font-bold text-slate-800 tracking-tight">Informasi Checklist</h2>
                    <p class="text-[11px] text-slate-400 mb-0">Detail pengisian dan status verifikasi</p>
                </div>
            </div>
        </div>

        <div class="p-5 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 text-xs">
            <div>
                <p class="text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1">Outlet</p>
                <p class="mb-0 font-semibold text-slate-800">{{ $submission->restaurant->code }} — {{ $submission->restaurant->name }}</p>
            </div>
            <div>
                <p class="text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1">Staff</p>
                <p class="mb-0 font-semibold text-slate-800">{{ $submission->employee?->name ?? '-' }}</p>
                <p class="mb-0 text-[11px] text-slate-400">{{ $submission->employee?->position ?? '' }}</p>
            </div>
            <div>
                <p class="text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1">Dikirim</p>
                <p class="mb-0 font-semibold text-slate-800">{{ optional($submission->submitted_at)?->format('d M Y, H:i') ?? '-' }} WIB</p>
            </div>
            <div>
                <p class="text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1">Sesi</p>
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-indigo-50 text-indigo-700 border border-indigo-200 capitalize">
                    {{ $submission->session_type }}
                </span>
            </div>
        </div>

        @if ($submission->status === 'verified' && $submission->verifier)
            <div class="px-5 pb-4">
                <div class="rounded-xl border border-emerald-200 bg-emerald-50/70 px-4 py-3 text-xs text-emerald-800">
                    <i class="ti ti-circle-check me-1"></i>
                    Diverifikasi oleh <span class="font-bold">{{ $submission->verifier->name }}</span>
                    pada {{ optional($submission->verified_at)?->format('d M Y, H:i') }} WIB.
                </div>
            </div>
        @elseif ($submission->status === 'rejected' && $submission->verification_note)
            <div class="px-5 pb-4">
                <div class="rounded-xl border border-rose-200 bg-rose-50/70 px-4 py-3 text-xs text-rose-800">
                    <i class="ti ti-alert-triangle me-1"></i>
                    <span class="font-bold">Catatan penolakan:</span> {{ $submission->verification_note }}
                </div>
            </div>
        @endif
    </div>

    {{-- ANSWERS CARD (dengan koreksi manager untuk poin NOT OK) --}}
    <div class="bg-white rounded-2xl border border-slate-200/90 shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between bg-slate-50/40">
            <div class="flex items-center gap-2.5">
                <div class="w-8 h-8 rounded-lg bg-[#172a40]/5 border border-[#172a40]/10 flex items-center justify-center text-[#172a40]">
                    <i class="ti ti-clipboard-list text-base"></i>
                </div>
                <div>
                    <h2 class="text-sm font-bold text-slate-800 tracking-tight">Hasil Checklist</h2>
                    <p class="text-[11px] text-slate-400 mb-0">Snapshot jawaban staff — manager dapat mengoreksi poin NOT OK</p>
                </div>
            </div>
        </div>

        <form method="POST" enctype="multipart/form-data" action="{{ route('operational-checklists.correct', $submission->id) }}" id="correction-form">
            @csrf
            @method('PATCH')

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="border-b border-slate-200/80 bg-slate-50/70 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                            <th class="py-3 px-4 w-12 text-center">No</th>
                            <th class="py-3 px-4">Check Point</th>
                            <th class="py-3 px-4">Key Check Point</th>
                            <th class="py-3 px-4 text-center">Jawaban Awal</th>
                            <th class="py-3 px-4">Remarks</th>
                            <th class="py-3 px-4 text-center">Hasil</th>
                            @if ($submission->status === 'pending')
                                <th class="py-3 px-4">Koreksi Manager</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-xs">
                        @foreach ($answers as $index => $answer)
                            @php $editable = $submission->status === 'pending' && $answer->result === 'not_ok'; @endphp
                            <tr class="{{ $answer->result === 'not_ok' ? 'bg-rose-50/50' : '' }} hover:bg-slate-50/60 transition-colors">
                                <td class="py-3.5 px-4 text-center font-semibold text-slate-400">{{ $index + 1 }}</td>
                                <td class="py-3.5 px-4">
                                    <div class="font-bold text-slate-800">{{ $answer->check_point }}</div>
                                    @if ($answer->correction_note)
                                        <div class="mt-1 rounded-lg border border-emerald-200 bg-emerald-50/70 px-2.5 py-1.5 text-[11px] text-emerald-800">
                                            <span class="font-bold">Koreksi:</span> {{ $answer->correction_note }}
                                            @if ($answer->corrector)
                                                <span class="text-emerald-600">— {{ $answer->corrector->name }}, {{ optional($answer->corrected_at)?->format('d M Y, H:i') }} WIB</span>
                                            @endif
                                        </div>
                                    @endif
                                </td>
                                <td class="py-3.5 px-4 text-slate-500">{{ $answer->key_check_point ?? '-' }}</td>
                                <td class="py-3.5 px-4 text-center">
                                    @if ($answer->answer_type === 'number')
                                        <span class="font-bold text-slate-800">{{ $answer->answer_number }}</span>
                                        @if ($answer->unit)
                                            <span class="text-[11px] text-slate-400">{{ $answer->unit }}</span>
                                        @endif
                                    @else
                                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-semibold {{ $answer->answer_boolean ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-rose-50 text-rose-700 border border-rose-200' }}">
                                            {{ $answer->answer_boolean ? 'Yes' : 'No' }}
                                        </span>
                                    @endif
                                    @if ($answer->photo_path)
                                        <div class="mt-1.5">
                                            <a href="{{ route('operational-checklists.answer-photo', $answer->id) }}" target="_blank" rel="noopener">
                                                <img src="{{ route('operational-checklists.answer-photo', $answer->id) }}" alt="Foto bukti staff {{ $answer->check_point }}"
                                                    class="mx-auto h-14 w-20 rounded-lg border border-slate-200 object-cover shadow-sm">
                                            </a>
                                            <p class="mb-0 mt-0.5 text-center text-[10px] text-slate-400">Foto staff</p>
                                        </div>
                                    @endif
                                    @if ($answer->correction_photo_path)
                                        <div class="mt-1.5">
                                            <a href="{{ route('operational-checklists.correction-photo', $answer->id) }}" target="_blank" rel="noopener">
                                                <img src="{{ route('operational-checklists.correction-photo', $answer->id) }}" alt="Foto koreksi {{ $answer->check_point }}"
                                                    class="mx-auto h-14 w-20 rounded-lg border border-slate-200 object-cover shadow-sm">
                                            </a>
                                            <p class="mb-0 mt-0.5 text-center text-[10px] text-slate-400">Foto koreksi</p>
                                        </div>
                                    @endif
                                </td>
                                <td class="py-3.5 px-4 text-slate-500">{{ $answer->remarks ?? '-' }}</td>
                                <td class="py-3.5 px-4 text-center">
                                    @if ($answer->result === 'ok')
                                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                            <i class="ti ti-check text-[11px]"></i> OK
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-rose-50 text-rose-700 border border-rose-200">
                                            <i class="ti ti-x text-[11px]"></i> NOT OK
                                        </span>
                                    @endif
                                </td>
                                @if ($submission->status === 'pending')
                                    <td class="py-3.5 px-4 min-w-[220px]">
                                        @if ($editable)
                                            <div class="space-y-2">
                                                @if ($answer->answer_type === 'number')
                                                    <div class="flex items-center gap-1.5">
                                                        <input type="number" step="any" inputmode="decimal"
                                                            name="answers[{{ $answer->id }}][value]"
                                                            value="{{ old('answers.'.$answer->id.'.value', $answer->answer_number) }}"
                                                            placeholder="Nilai koreksi"
                                                            class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-2 text-xs font-semibold focus:border-[#172a40] focus:ring-2 focus:ring-[#172a40]/10">
                                                        @if ($answer->unit)
                                                            <span class="text-[11px] font-bold text-slate-400">{{ $answer->unit }}</span>
                                                        @endif
                                                    </div>
                                                @else
                                                    <div class="flex gap-1.5">
                                                        <label class="inline-flex cursor-pointer items-center gap-1 rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-[11px] font-semibold has-checked:border-emerald-500 has-checked:bg-emerald-50">
                                                            <input type="radio" name="answers[{{ $answer->id }}][value]" value="yes" class="sr-only" {{ old('answers.'.$answer->id.'.value', $answer->answer_boolean ? 'yes' : 'no') === 'yes' ? 'checked' : '' }}> Yes
                                                        </label>
                                                        <label class="inline-flex cursor-pointer items-center gap-1 rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-[11px] font-semibold has-checked:border-rose-500 has-checked:bg-rose-50">
                                                            <input type="radio" name="answers[{{ $answer->id }}][value]" value="no" class="sr-only" {{ old('answers.'.$answer->id.'.value', $answer->answer_boolean ? 'yes' : 'no') === 'no' ? 'checked' : '' }}> No
                                                        </label>
                                                    </div>
                                                @endif
                                                <textarea name="answers[{{ $answer->id }}][correction_note]" rows="2" maxlength="1000"
                                                    placeholder="Catatan koreksi (wajib bila diubah, min. 5 karakter)"
                                                    class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-2 text-xs focus:border-[#172a40] focus:ring-2 focus:ring-[#172a40]/10">{{ old('answers.'.$answer->id.'.correction_note', $answer->correction_note) }}</textarea>
                                                <input type="file" name="answers[{{ $answer->id }}][photo]" accept="image/jpeg,image/png,image/webp"
                                                    class="w-full rounded-lg border border-dashed border-slate-300 bg-slate-50 px-2.5 py-2 text-[11px] text-slate-600">
                                                <p class="mb-0 text-[10px] text-slate-400">Foto bukti wajib bila nilai diubah. Maks. 5 MB — akan dikompresi otomatis.</p>
                                                @error('answers.'.$answer->id.'.correction_note')
                                                    <p class="mb-0 text-[11px] font-semibold text-rose-600">{{ $message }}</p>
                                                @enderror
                                                @error('answers.'.$answer->id.'.photo')
                                                    <p class="mb-0 text-[11px] font-semibold text-rose-600">{{ $message }}</p>
                                                @enderror
                                                @error('answers.'.$answer->id.'.value')
                                                    <p class="mb-0 text-[11px] font-semibold text-rose-600">{{ $message }}</p>
                                                @enderror
                                            </div>
                                        @else
                                            <span class="text-[11px] text-slate-300"><i class="ti ti-lock"></i> OK — tidak dapat dikoreksi</span>
                                        @endif
                                    </td>
                                @endif
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($submission->status === 'pending')
                <div class="border-t border-slate-100 bg-slate-50/50 px-5 py-4 flex flex-col sm:flex-row sm:items-center gap-3">
                    <p class="mb-0 flex-1 text-[11px] leading-relaxed text-slate-500">
                        Hanya poin NOT OK yang dapat dikoreksi. Poin yang nilainya diubah wajib disertai catatan koreksi dan foto bukti; versi awal NOT OK tetap tersimpan di riwayat koreksi.
                    </p>
                    <button type="submit"
                        class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl text-xs font-bold text-white bg-[#172a40] hover:bg-[#112031] transition shadow-sm">
                        <i class="ti ti-edit text-base"></i> Simpan Koreksi
                    </button>
                </div>
            @endif
        </form>
    </div>

    {{-- CORRECTION HISTORY CARD --}}
    @if ($submission->revisions->isNotEmpty())
        <div class="bg-white rounded-2xl border border-slate-200/90 shadow-sm overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between bg-slate-50/40">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-lg bg-[#172a40]/5 border border-[#172a40]/10 flex items-center justify-center text-[#172a40]">
                        <i class="ti ti-history text-base"></i>
                    </div>
                    <div>
                        <h2 class="text-sm font-bold text-slate-800 tracking-tight">Riwayat Koreksi</h2>
                        <p class="text-[11px] text-slate-400 mb-0">Versi jawaban sebelum koreksi manager (termasuk NOT OK awal)</p>
                    </div>
                </div>
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-rose-50 text-rose-700 border border-rose-200">
                    {{ $submission->revisions->count() }}x koreksi
                </span>
            </div>

            <div class="divide-y divide-slate-100">
                @foreach ($submission->revisions->sortByDesc('rejected_at') as $revision)
                    <div class="px-5 py-4">
                        <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs mb-2">
                            <span class="font-bold text-slate-800">
                                {{ $revision->verification_note ? 'Ditolak' : 'Dikoreksi' }} {{ optional($revision->rejected_at)?->format('d M Y, H:i') ?? '-' }} WIB
                            </span>
                            @if ($revision->verifier)
                                <span class="text-slate-500">oleh <span class="font-semibold text-slate-700">{{ $revision->verifier->name }}</span></span>
                            @endif
                            <span class="text-slate-400">
                                Submit asli {{ optional($revision->submitted_at)?->format('d M Y, H:i') ?? '-' }} WIB
                            </span>
                        </div>

                        @if ($revision->verification_note)
                            <div class="rounded-xl border border-rose-200 bg-rose-50/70 px-3.5 py-2.5 text-xs text-rose-800 mb-3">
                                <i class="ti ti-alert-triangle me-1"></i>
                                <span class="font-bold">Catatan penolakan:</span> {{ $revision->verification_note }}
                            </div>
                        @endif

                        <div class="overflow-x-auto">
                            <table class="w-full text-left border-collapse">
                                <thead>
                                    <tr class="border-b border-slate-200/80 bg-slate-50/70 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                                        <th class="py-2.5 px-3 w-10 text-center">No</th>
                                        <th class="py-2.5 px-3">Check Point</th>
                                        <th class="py-2.5 px-3 text-center">Jawaban</th>
                                        <th class="py-2.5 px-3">Remarks / Catatan Koreksi</th>
                                        <th class="py-2.5 px-3 text-center">Foto</th>
                                        <th class="py-2.5 px-3 text-center">Hasil</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100 text-xs">
                                    @foreach ($revision->answers as $index => $answer)
                                        <tr class="{{ $answer->result === 'not_ok' ? 'bg-rose-50/50' : '' }}">
                                            <td class="py-2.5 px-3 text-center font-semibold text-slate-400">{{ $index + 1 }}</td>
                                            <td class="py-2.5 px-3">
                                                <div class="font-bold text-slate-800">{{ $answer->check_point }}</div>
                                                @if ($answer->key_check_point)
                                                    <div class="text-[11px] text-slate-400">{{ $answer->key_check_point }}</div>
                                                @endif
                                            </td>
                                            <td class="py-2.5 px-3 text-center">
                                                @if ($answer->answer_type === 'number')
                                                    <span class="font-bold text-slate-800">{{ $answer->answer_number }}</span>
                                                    @if ($answer->unit)
                                                        <span class="text-[11px] text-slate-400">{{ $answer->unit }}</span>
                                                    @endif
                                                @else
                                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-semibold {{ $answer->answer_boolean ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-rose-50 text-rose-700 border border-rose-200' }}">
                                                        {{ $answer->answer_boolean ? 'Yes' : 'No' }}
                                                    </span>
                                                @endif
                                            </td>
                                            <td class="py-2.5 px-3 text-slate-500">
                                                {{ $answer->remarks ?? '-' }}
                                                @if ($answer->correction_note)
                                                    <div class="mt-1 text-emerald-700"><span class="font-bold">Koreksi:</span> {{ $answer->correction_note }}</div>
                                                @endif
                                            </td>
                                            <td class="py-2.5 px-3 text-center">
                                                @if ($answer->photo_path)
                                                    <a href="{{ route('operational-checklists.revision-answer-photo', $answer->id) }}" target="_blank" rel="noopener">
                                                        <img src="{{ route('operational-checklists.revision-answer-photo', $answer->id) }}" alt="Foto bukti staff {{ $answer->check_point }}"
                                                            class="mx-auto h-12 w-[4.5rem] rounded-lg border border-slate-200 object-cover shadow-sm">
                                                    </a>
                                                @elseif ($answer->correction_photo_path)
                                                    <a href="{{ route('operational-checklists.revision-correction-photo', $answer->id) }}" target="_blank" rel="noopener">
                                                        <img src="{{ route('operational-checklists.revision-correction-photo', $answer->id) }}" alt="Foto koreksi {{ $answer->check_point }}"
                                                            class="mx-auto h-12 w-[4.5rem] rounded-lg border border-slate-200 object-cover shadow-sm">
                                                    </a>
                                                @else
                                                    <span class="text-slate-300">-</span>
                                                @endif
                                            </td>
                                            <td class="py-2.5 px-3 text-center">
                                                @if ($answer->result === 'ok')
                                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                                        <i class="ti ti-check text-[11px]"></i> OK
                                                    </span>
                                                @else
                                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-bold bg-rose-50 text-rose-700 border border-rose-200">
                                                        <i class="ti ti-x text-[11px]"></i> NOT OK
                                                    </span>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    {{-- VERIFICATION ACTION CARD --}}
    @if ($submission->status === 'pending')
        <div class="bg-white rounded-2xl border border-slate-200/90 shadow-sm overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-100 bg-slate-50/40">
                <h2 class="text-sm font-bold text-slate-800 tracking-tight mb-0.5">Aksi Verifikasi</h2>
                <p class="text-[11px] text-slate-400 mb-0">Koreksi poin NOT OK melalui tombol Simpan Koreksi di tabel hasil, lalu verifikasi untuk menyetujui checklist.</p>
            </div>
            <div class="p-5">
                <form method="POST" action="{{ route('operational-checklists.verify', $submission->id) }}">
                    @csrf
                    @method('PATCH')
                    <button type="submit"
                        class="inline-flex items-center justify-center gap-2 w-full sm:w-auto px-5 py-2.5 rounded-xl text-xs font-bold text-white bg-emerald-600 hover:bg-emerald-700 transition shadow-sm">
                        <i class="ti ti-circle-check text-base"></i> Verifikasi (Setujui)
                    </button>
                </form>
            </div>
        </div>
    @endif
</div>
@endsection
