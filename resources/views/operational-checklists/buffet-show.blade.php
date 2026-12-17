@extends('layouts.portal')

@section('title', 'Detail Buffet Checklist - Tanly Hospitality')
@section('breadcrumb', 'Operational Checklist')

@section('content')
<div class="space-y-6">

    {{-- EXECUTIVE HEADER BANNER --}}
    <div class="rounded-2xl border border-slate-200/90 shadow-sm bg-white p-5 md:p-6">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div class="flex items-center gap-3.5">
                <a href="{{ route('operational-checklists.index', ['tab' => 'buffet']) }}"
                    class="w-10 h-10 rounded-xl bg-slate-100 text-slate-600 hover:bg-slate-200 flex items-center justify-center shrink-0 transition"
                    title="Kembali">
                    <i class="ti ti-arrow-left text-lg"></i>
                </a>
                <div>
                    <div class="flex items-center gap-2 flex-wrap">
                        <h1 class="text-xl font-bold tracking-tight text-slate-800">{{ $buffetCheck->section->name }}</h1>
                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-amber-50 text-amber-800 border border-amber-200">
                            <i class="ti ti-tools-kitchen-2 text-[11px]"></i> Buffet
                        </span>
                        @if ($buffetCheck->status === 'pending')
                            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-amber-50 text-amber-800 border border-amber-200">
                                <i class="ti ti-clock text-[11px]"></i> Menunggu Verifikasi
                            </span>
                        @elseif ($buffetCheck->status === 'verified')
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
                        {{ $buffetCheck->restaurant->name }} &middot;
                        {{ $buffetCheck->date->format('d M Y') }} &middot;
                        Jam {{ substr($buffetCheck->scheduled_time, 0, 5) }}
                        @if ($buffetCheck->checked_at)
                            &middot; aktual {{ $buffetCheck->checked_at->format('H:i') }} WIB
                        @endif
                    </p>
                </div>
            </div>

            <div class="flex items-center gap-2 flex-wrap">
                <span class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl text-xs font-semibold bg-slate-100 text-slate-700 border border-slate-200">
                    <i class="ti ti-list-check text-slate-400"></i>
                    {{ $answers->count() }} Item
                </span>
                <span class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl text-xs font-semibold bg-amber-50 text-amber-700 border border-amber-200">
                    <i class="ti ti-temperature text-amber-500"></i>
                    {{ $temperatures->count() }} Suhu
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
                    <h2 class="text-sm font-bold text-slate-800 tracking-tight">Informasi Checklist Buffet</h2>
                    <p class="text-[11px] text-slate-400 mb-0">Detail pengisian dan status verifikasi</p>
                </div>
            </div>
        </div>

        <div class="p-5 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 text-xs">
            <div>
                <p class="text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1">Outlet</p>
                <p class="mb-0 font-semibold text-slate-800">{{ $buffetCheck->restaurant->code }} — {{ $buffetCheck->restaurant->name }}</p>
            </div>
            <div>
                <p class="text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1">Staff</p>
                <p class="mb-0 font-semibold text-slate-800">{{ $buffetCheck->employee?->name ?? '-' }}</p>
                <p class="mb-0 text-[11px] text-slate-400">{{ $buffetCheck->employee?->position ?? '' }}</p>
            </div>
            <div>
                <p class="text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1">Jam Pengisian</p>
                <p class="mb-0 font-semibold text-slate-800 font-mono">{{ substr($buffetCheck->scheduled_time, 0, 5) }}</p>
                <p class="mb-0 text-[11px] text-slate-400">
                    Aktual {{ optional($buffetCheck->checked_at)?->format('d M Y, H:i') ?? '-' }} WIB
                </p>
            </div>
            <div>
                <p class="text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1">Tanggal Bisnis</p>
                <p class="mb-0 font-semibold text-slate-800">{{ $buffetCheck->date->format('d M Y') }}</p>
                <p class="mb-0 text-[11px] text-slate-400">Area: {{ $buffetCheck->section->name }}</p>
            </div>
        </div>

        @if ($buffetCheck->status === 'verified' && $buffetCheck->verifier)
            <div class="px-5 pb-4">
                <div class="rounded-xl border border-emerald-200 bg-emerald-50/70 px-4 py-3 text-xs text-emerald-800">
                    <i class="ti ti-circle-check me-1"></i>
                    Diverifikasi oleh <span class="font-bold">{{ $buffetCheck->verifier->name }}</span>
                    pada {{ optional($buffetCheck->verified_at)?->format('d M Y, H:i') }} WIB.
                </div>
            </div>
        @elseif ($buffetCheck->status === 'rejected' && $buffetCheck->verification_note)
            <div class="px-5 pb-4">
                <div class="rounded-xl border border-rose-200 bg-rose-50/70 px-4 py-3 text-xs text-rose-800">
                    <i class="ti ti-alert-triangle me-1"></i>
                    <span class="font-bold">Catatan penolakan:</span> {{ $buffetCheck->verification_note }}
                </div>
            </div>
        @endif
    </div>

    {{-- ANSWERS CARD --}}
    <div class="bg-white rounded-2xl border border-slate-200/90 shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between bg-slate-50/40">
            <div class="flex items-center gap-2.5">
                <div class="w-8 h-8 rounded-lg bg-[#172a40]/5 border border-[#172a40]/10 flex items-center justify-center text-[#172a40]">
                    <i class="ti ti-clipboard-list text-base"></i>
                </div>
                <div>
                    <h2 class="text-sm font-bold text-slate-800 tracking-tight">Hasil Item Buffet</h2>
                    <p class="text-[11px] text-slate-400 mb-0">Snapshot item saat pengisian</p>
                </div>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-slate-200/80 bg-slate-50/70 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                        <th class="py-3 px-4 w-12 text-center">No</th>
                        <th class="py-3 px-4">Check Point</th>
                        <th class="py-3 px-4">Key Check Point</th>
                        <th class="py-3 px-4 text-center">Jawaban</th>
                        <th class="py-3 px-4">Remarks</th>
                        <th class="py-3 px-4 text-center">Hasil</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs">
                    @forelse ($answers as $index => $answer)
                        <tr class="{{ $answer->result === 'not_ok' ? 'bg-rose-50/50' : '' }} hover:bg-slate-50/60 transition-colors">
                            <td class="py-3.5 px-4 text-center font-semibold text-slate-400">{{ $index + 1 }}</td>
                            <td class="py-3.5 px-4">
                                <div class="font-bold text-slate-800">{{ $answer->check_point }}</div>
                            </td>
                            <td class="py-3.5 px-4 text-slate-500">{{ $answer->key_check_point ?? '-' }}</td>
                            <td class="py-3.5 px-4 text-center">
                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-semibold {{ $answer->answer_boolean ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-rose-50 text-rose-700 border border-rose-200' }}">
                                    {{ $answer->answer_boolean ? 'Yes' : 'No' }}
                                </span>
                            </td>
                            <td class="py-3.5 px-4 text-slate-500">
                                {{ $answer->remarks ?? '-' }}
                                @if ($answer->photo_path)
                                    <div class="mt-1.5">
                                        <a href="{{ route('operational-checklists.buffet-answer-photo', $answer->id) }}" target="_blank" rel="noopener">
                                            <img src="{{ route('operational-checklists.buffet-answer-photo', $answer->id) }}" alt="Foto bukti {{ $answer->check_point }}"
                                                class="h-14 w-20 rounded-lg border border-slate-200 object-cover shadow-sm">
                                        </a>
                                    </div>
                                @endif
                            </td>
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
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-10 text-center text-xs text-slate-400">Tidak ada item pada checklist ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- TEMPERATURE LOG CARD --}}
    <div class="bg-white rounded-2xl border border-slate-200/90 shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between bg-slate-50/40">
            <div class="flex items-center gap-2.5">
                <div class="w-8 h-8 rounded-lg bg-amber-50 border border-amber-200/70 flex items-center justify-center text-amber-600">
                    <i class="ti ti-temperature text-base"></i>
                </div>
                <div>
                    <h2 class="text-sm font-bold text-slate-800 tracking-tight">Log Suhu Food</h2>
                    <p class="text-[11px] text-slate-400 mb-0">Catatan suhu per food — dinilai terhadap standar minimal 60 °C</p>
                </div>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-slate-200/80 bg-slate-50/70 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                        <th class="py-3 px-4 w-12 text-center">No</th>
                        <th class="py-3 px-4">Nama Food</th>
                        <th class="py-3 px-4 text-center">Suhu (°C)</th>
                        <th class="py-3 px-4 text-center">Standar</th>
                        <th class="py-3 px-4 text-center">Hasil</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs">
                    @forelse ($temperatures as $index => $temperature)
                        <tr class="{{ $temperature->result === 'not_ok' ? 'bg-rose-50/50' : '' }} hover:bg-slate-50/60 transition-colors">
                            <td class="py-3.5 px-4 text-center font-semibold text-slate-400">{{ $index + 1 }}</td>
                            <td class="py-3.5 px-4 font-semibold text-slate-800">{{ $temperature->food_name }}</td>
                            <td class="py-3.5 px-4 text-center">
                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-lg text-[11px] font-mono font-bold {{ $temperature->result === 'not_ok' ? 'bg-rose-50 text-rose-700 border border-rose-200' : 'bg-sky-50 text-sky-700 border border-sky-200' }}">
                                    {{ $temperature->temperature }} °C
                                </span>
                            </td>
                            <td class="py-3.5 px-4 text-center text-slate-500">
                                @if ($temperature->std_min !== null)
                                    &ge; {{ rtrim(rtrim((string) $temperature->std_min, '0'), '.') }} °C
                                @else
                                    -
                                @endif
                            </td>
                            <td class="py-3.5 px-4 text-center">
                                @if ($temperature->result === 'not_ok')
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-rose-50 text-rose-700 border border-rose-200">
                                        <i class="ti ti-x text-[11px]"></i> NOT OK
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        <i class="ti ti-check text-[11px]"></i> OK
                                    </span>
                                @endif
                                @if ($temperature->photo_path)
                                    <div class="mt-1.5">
                                        <a href="{{ route('operational-checklists.buffet-temperature-photo', $temperature->id) }}" target="_blank" rel="noopener">
                                            <img src="{{ route('operational-checklists.buffet-temperature-photo', $temperature->id) }}" alt="Foto bukti {{ $temperature->food_name }}"
                                                class="mx-auto h-12 w-[4.5rem] rounded-lg border border-slate-200 object-cover shadow-sm">
                                        </a>
                                    </div>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-10 text-center text-xs text-slate-400">Tidak ada data suhu.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- VERIFICATION ACTION CARD --}}
    @if ($buffetCheck->status === 'pending')
        <div class="bg-white rounded-2xl border border-slate-200/90 shadow-sm overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-100 bg-slate-50/40">
                <h2 class="text-sm font-bold text-slate-800 tracking-tight mb-0.5">Aksi Verifikasi</h2>
                <p class="text-[11px] text-slate-400 mb-0">Tolak akan meminta staff mengisi ulang buffet check; riwayat ini tetap tersimpan.</p>
            </div>
            <div class="p-5 flex flex-col sm:flex-row gap-3">
                <form method="POST" action="{{ route('operational-checklists.buffet.verify', $buffetCheck->id) }}" class="flex-1">
                    @csrf
                    @method('PATCH')
                    <button type="submit"
                        class="inline-flex items-center justify-center gap-2 w-full px-4 py-2.5 rounded-xl text-xs font-bold text-white bg-emerald-600 hover:bg-emerald-700 transition shadow-sm">
                        <i class="ti ti-circle-check text-base"></i> Verifikasi (Setujui)
                    </button>
                </form>

                <form method="POST" action="{{ route('operational-checklists.buffet.reject', $buffetCheck->id) }}"
                    class="flex-1" id="buffet-reject-form">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="verification_note" id="buffet-reject-note">
                    <button type="submit"
                        class="inline-flex items-center justify-center gap-2 w-full px-4 py-2.5 rounded-xl text-xs font-bold text-rose-700 bg-rose-50 hover:bg-rose-100 border border-rose-200 transition shadow-sm">
                        <i class="ti ti-circle-x text-base"></i> Tolak (Minta Perbaikan)
                    </button>
                </form>
            </div>
        </div>
    @endif
</div>
@endsection

@push('scripts')
    <script>
        // Catatan penolakan lewat SweetAlert2 (konsisten dengan halaman verifikasi lain).
        const buffetRejectForm = document.getElementById('buffet-reject-form');

        if (buffetRejectForm) {
            buffetRejectForm.addEventListener('submit', function (event) {
                event.preventDefault();

                Swal.fire({
                    title: 'Tolak checklist buffet?',
                    input: 'textarea',
                    inputLabel: 'Catatan untuk staff (minimal 5 karakter)',
                    inputPlaceholder: 'Contoh: Suhu food dingin di bawah standar, mohon dicek ulang.',
                    inputAttributes: { maxlength: 1000 },
                    showCancelButton: true,
                    confirmButtonText: 'Ya, tolak',
                    cancelButtonText: 'Batal',
                    confirmButtonColor: '#b91c1c',
                    inputValidator: (value) => {
                        if (!value || value.trim().length < 5) {
                            return 'Catatan penolakan minimal 5 karakter.';
                        }
                    },
                }).then((result) => {
                    if (result.isConfirmed) {
                        document.getElementById('buffet-reject-note').value = result.value.trim();
                        buffetRejectForm.submit();
                    }
                });
            });
        }
    </script>
@endpush
