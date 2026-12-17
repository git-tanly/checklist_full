@extends('layouts.portal')

@section('title', 'Rekap NOT OK - Tanly Hospitality')
@section('breadcrumb', 'Rekap NOT OK')

@section('content')
<div class="space-y-6">

    <div class="rounded-2xl border border-slate-200/90 shadow-sm bg-white p-5 md:p-6">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div class="flex items-center gap-3.5">
                <div class="w-12 h-12 rounded-xl flex items-center justify-center shrink-0 shadow-sm" style="background-color: #172a40; color: #B89047;">
                    <i class="ti ti-clipboard-x text-2xl"></i>
                </div>
                <div>
                    <div class="flex items-center gap-2 flex-wrap">
                        <h1 class="text-xl font-bold tracking-tight text-slate-800">Rekap NOT OK</h1>
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-rose-50 text-rose-800 border border-rose-200">
                            {{ $total }} poin
                        </span>
                    </div>
                    <p class="text-xs text-slate-500 mt-0.5">Poin checklist sesi yang berstatus NOT OK, termasuk versi yang pernah ditolak manager.</p>
                </div>
            </div>
            <div class="flex items-center gap-2">
                <span class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl text-xs font-semibold bg-slate-100 text-slate-700 border border-slate-200">
                    <i class="ti ti-building-store text-slate-400"></i>
                    {{ $isSuperAdmin ? 'Semua Outlet' : 'Outlet Anda' }}
                </span>
                <a href="{{ route('operational-checklists.not-ok.export', request()->query()) }}"
                    class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl text-xs font-semibold text-white bg-emerald-600 hover:bg-emerald-700 transition shadow-sm">
                    <i class="ti ti-download text-sm"></i> Export Excel
                </a>
            </div>
        </div>
    </div>

    @if (session('success'))
        <div class="rounded-2xl border border-emerald-200 bg-emerald-50/90 p-4 text-emerald-800 shadow-sm flex items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-xl bg-emerald-100 flex items-center justify-center text-emerald-700 shrink-0">
                    <i class="ti ti-check text-lg"></i>
                </div>
                <div>
                    <h5 class="text-xs font-bold uppercase tracking-wider text-emerald-900 mb-0.5">Berhasil</h5>
                    <p class="text-xs font-medium text-emerald-800 mb-0">{{ session('success') }}</p>
                </div>
            </div>
            <button type="button" class="btn-close text-xs text-emerald-700" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @if (session('error'))
        <div class="rounded-2xl border border-rose-200 bg-rose-50/90 p-4 text-rose-800 shadow-sm flex items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-xl bg-rose-100 flex items-center justify-center text-rose-700 shrink-0">
                    <i class="ti ti-alert-triangle text-lg"></i>
                </div>
                <div>
                    <h5 class="text-xs font-bold uppercase tracking-wider text-rose-900 mb-0.5">Gagal</h5>
                    <p class="text-xs font-medium text-rose-800 mb-0">{{ session('error') }}</p>
                </div>
            </div>
            <button type="button" class="btn-close text-xs text-rose-700" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <div class="card border border-slate-200/90 rounded-2xl shadow-sm bg-white">
        <div class="card-body p-4">
            <form action="{{ route('operational-checklists.not-ok') }}" method="GET" class="row g-3 align-items-end">
                <div class="col-12 col-sm-6 col-md-2">
                    <label for="filter_date_from" class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1.5">
                        <i class="ti ti-calendar me-1 text-slate-400"></i> Dari
                    </label>
                    <input type="date" id="filter_date_from" name="date_from" value="{{ $dateFrom ?? '' }}"
                        class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3.5 py-2 text-xs text-slate-800 focus:outline-none focus:border-[#172a40] focus:ring-2 focus:ring-[#172a40]/10 transition">
                </div>
                <div class="col-12 col-sm-6 col-md-2">
                    <label for="filter_date_to" class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1.5">
                        <i class="ti ti-calendar me-1 text-slate-400"></i> Sampai
                    </label>
                    <input type="date" id="filter_date_to" name="date_to" value="{{ $dateTo ?? '' }}"
                        class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3.5 py-2 text-xs text-slate-800 focus:outline-none focus:border-[#172a40] focus:ring-2 focus:ring-[#172a40]/10 transition">
                </div>
                <div class="col-12 col-sm-6 col-md-2">
                    <label for="filter_restaurant" class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1.5">
                        <i class="ti ti-building-store me-1 text-slate-400"></i> Outlet
                    </label>
                    <select id="filter_restaurant" name="restaurant_id"
                        class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3.5 py-2 text-xs text-slate-800 focus:outline-none focus:border-[#172a40] focus:ring-2 focus:ring-[#172a40]/10 transition">
                        <option value="">Semua Outlet</option>
                        @foreach ($restaurants as $restaurant)
                            <option value="{{ $restaurant->id }}" {{ $restaurantId === $restaurant->id ? 'selected' : '' }}>
                                {{ $restaurant->code }} — {{ $restaurant->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-sm-6 col-md-2">
                    <label for="filter_section" class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1.5">
                        <i class="ti ti-layout-grid me-1 text-slate-400"></i> Section
                    </label>
                    <select id="filter_section" name="section_id"
                        class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3.5 py-2 text-xs text-slate-800 focus:outline-none focus:border-[#172a40] focus:ring-2 focus:ring-[#172a40]/10 transition">
                        <option value="">Semua Section</option>
                        @foreach ($sections as $section)
                            <option value="{{ $section->id }}" {{ $sectionId === $section->id ? 'selected' : '' }}>
                                {{ $section->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-sm-6 col-md-2">
                    <label for="filter_session" class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1.5">
                        <i class="ti ti-clock me-1 text-slate-400"></i> Sesi
                    </label>
                    <select id="filter_session" name="session_type"
                        class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3.5 py-2 text-xs text-slate-800 focus:outline-none focus:border-[#172a40] focus:ring-2 focus:ring-[#172a40]/10 transition">
                        <option value="">Semua Sesi</option>
                        @foreach (['breakfast' => 'Breakfast', 'lunch' => 'Lunch', 'dinner' => 'Dinner'] as $value => $label)
                            <option value="{{ $value }}" {{ $sessionType === $value ? 'selected' : '' }}>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-sm-6 col-md-2">
                    <label for="filter_status" class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider mb-1.5">
                        <i class="ti ti-checks me-1 text-slate-400"></i> Status
                    </label>
                    <select id="filter_status" name="status"
                        class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3.5 py-2 text-xs text-slate-800 focus:outline-none focus:border-[#172a40] focus:ring-2 focus:ring-[#172a40]/10 transition">
                        <option value="">Semua Status</option>
                        @foreach (['pending' => 'Menunggu Verifikasi', 'verified' => 'Terverifikasi', 'rejected' => 'Ditolak'] as $value => $label)
                            <option value="{{ $value }}" {{ $status === $value ? 'selected' : '' }}>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 d-flex gap-2">
                    <button type="submit"
                        class="inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-xl text-xs font-semibold text-white bg-[#172a40] hover:bg-[#112031] transition shadow-sm">
                        <i class="ti ti-filter"></i> Filter
                    </button>
                    @if (request()->hasAny(['date_from', 'date_to', 'restaurant_id', 'section_id', 'session_type', 'status']))
                        <a href="{{ route('operational-checklists.not-ok') }}"
                            class="inline-flex items-center justify-center px-3 py-2 rounded-xl text-xs font-semibold text-slate-600 bg-white border border-slate-300 hover:bg-slate-50 transition"
                            title="Reset Filter">
                            <i class="ti ti-x"></i> Reset
                        </a>
                    @endif
                </div>
            </form>
        </div>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200/90 shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between bg-slate-50/40">
            <div class="flex items-center gap-2.5">
                <div class="w-8 h-8 rounded-lg bg-[#172a40]/5 border border-[#172a40]/10 flex items-center justify-center text-[#172a40]">
                    <i class="ti ti-list-check text-base"></i>
                </div>
                <div>
                    <h2 class="text-sm font-bold text-slate-800 tracking-tight">Daftar NOT OK</h2>
                    <p class="text-[11px] text-slate-400 mb-0">Menampilkan {{ $total }} poin NOT OK sesuai filter</p>
                </div>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-slate-200/80 bg-slate-50/70 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                        <th class="py-3 px-4">Tanggal</th>
                        <th class="py-3 px-4">Outlet</th>
                        <th class="py-3 px-4">Section / Sesi</th>
                        <th class="py-3 px-4">Staff</th>
                        <th class="py-3 px-4">Check Point</th>
                        <th class="py-3 px-4 text-center">Jawaban</th>
                        <th class="py-3 px-4">Remarks</th>
                        <th class="py-3 px-4 text-center">Sumber</th>
                        <th class="py-3 px-4 text-center">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs">
                    @forelse ($rows as $item)
                        @php $parent = $item['parent']; $answer = $item['answer_model']; @endphp
                        <tr class="hover:bg-slate-50/60 transition-colors">
                            <td class="py-3.5 px-4 whitespace-nowrap">
                                <div class="font-bold text-slate-800">{{ $parent?->date?->format('d M Y') ?? '-' }}</div>
                                <div class="text-[11px] text-slate-400">{{ optional($parent?->submitted_at)?->format('H:i') ?? '-' }} WIB</div>
                            </td>
                            <td class="py-3.5 px-4">
                                @if ($parent?->restaurant)
                                    <div class="flex items-center gap-2">
                                        <span class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-500 font-mono text-[10px] font-bold">{{ $parent->restaurant->code }}</span>
                                        <span class="font-semibold text-slate-700">{{ $parent->restaurant->name }}</span>
                                    </div>
                                @else
                                    <span class="text-slate-400 italic">-</span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4">
                                <span class="font-bold text-[#172a40]">{{ $parent?->section?->name ?? '-' }}</span>
                                <div class="text-[11px] text-slate-400 capitalize">{{ $parent?->session_type ?? '-' }}</div>
                            </td>
                            <td class="py-3.5 px-4">
                                @if ($parent?->employee)
                                    <div class="flex items-center gap-2">
                                        <div class="w-7 h-7 rounded-full bg-[#172a40] text-white flex items-center justify-center font-bold text-[10px] shrink-0">
                                            {{ strtoupper(substr($parent->employee->name, 0, 2)) }}
                                        </div>
                                        <div>
                                            <div class="font-medium text-slate-700">{{ $parent->employee->name }}</div>
                                            <div class="text-[11px] text-slate-400">{{ $parent->employee->position }}</div>
                                        </div>
                                    </div>
                                @else
                                    <span class="text-slate-400 italic">-</span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4">
                                <div class="font-bold text-slate-800">{{ $answer->check_point }}</div>
                                @if ($answer->key_check_point)
                                    <div class="text-[11px] text-slate-400">{{ $answer->key_check_point }}</div>
                                @endif
                            </td>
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
                            </td>
                            <td class="py-3.5 px-4 text-slate-500">
                                {{ $answer->remarks ?? '-' }}
                                @if (! empty($item['correction_note']))
                                    <div class="mt-1 text-emerald-700"><span class="font-bold">Koreksi:</span> {{ $item['correction_note'] }}</div>
                                @endif
                                @if (! empty($item['staff_photo_path']))
                                    <div class="mt-1.5">
                                        <a href="{{ route('operational-checklists.answer-photo', $item['photo_answer_id']) }}" target="_blank" rel="noopener">
                                            <img src="{{ route('operational-checklists.answer-photo', $item['photo_answer_id']) }}" alt="Foto bukti staff {{ $answer->check_point }}"
                                                class="h-12 w-[4.5rem] rounded-lg border border-slate-200 object-cover shadow-sm">
                                        </a>
                                        <p class="mb-0 mt-0.5 text-[10px] text-slate-400">Foto staff</p>
                                    </div>
                                @endif
                                @if (! empty($item['correction_photo_path']))
                                    <div class="mt-1.5">
                                        <a href="{{ route('operational-checklists.correction-photo', $item['photo_answer_id']) }}" target="_blank" rel="noopener">
                                            <img src="{{ route('operational-checklists.correction-photo', $item['photo_answer_id']) }}" alt="Foto koreksi {{ $answer->check_point }}"
                                                class="h-12 w-[4.5rem] rounded-lg border border-slate-200 object-cover shadow-sm">
                                        </a>
                                        <p class="mb-0 mt-0.5 text-[10px] text-slate-400">Foto koreksi</p>
                                    </div>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 text-center">
                                @if ($item['source'] === 'archive')
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-amber-50 text-amber-700 border border-amber-200">
                                        <i class="ti ti-archive text-[11px]"></i> Arsip
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-indigo-50 text-indigo-700 border border-indigo-200">
                                        <i class="ti ti-circle-check text-[11px]"></i> Aktif
                                    </span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 text-center">
                                @if ($item['status'] === 'pending')
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-amber-50 text-amber-700 border border-amber-200">
                                        <i class="ti ti-clock text-[11px]"></i> Menunggu
                                    </span>
                                @elseif ($item['status'] === 'verified')
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        <i class="ti ti-circle-check text-[11px]"></i> Terverifikasi
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-rose-50 text-rose-700 border border-rose-200">
                                        <i class="ti ti-circle-x text-[11px]"></i> Ditolak
                                    </span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="py-12 text-center">
                                <div class="flex flex-col items-center justify-center">
                                    <div class="w-12 h-12 rounded-2xl bg-slate-100 flex items-center justify-center text-slate-400 text-xl mb-3">
                                        <i class="ti ti-checklist"></i>
                                    </div>
                                    <h6 class="text-sm font-bold text-slate-700 mb-1">Tidak Ada NOT OK</h6>
                                    <p class="text-xs text-slate-400 max-w-sm">Tidak ada poin NOT OK untuk filter ini. Coba ubah rentang tanggal atau filter lain.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
