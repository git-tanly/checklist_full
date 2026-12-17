@extends('layouts.checklist')

@section('title', 'Checklist Terkirim - '.$restaurant->name)
@section('header_title', 'Checklist Terkirim')

@section('content')
    <div class="overflow-hidden rounded-2xl border border-slate-200/90 bg-white shadow-sm">
        <div class="border-b border-slate-100 bg-slate-50/50 px-4 py-3">
            <div class="flex items-center gap-2.5">
                <div class="flex h-8 w-8 items-center justify-center rounded-lg border border-[#172a40]/10 bg-[#172a40]/5 text-[#172a40]">
                    <i class="ti ti-clipboard-check text-base"></i>
                </div>
                <div class="min-w-0">
                    <h2 class="mb-0 truncate text-xs font-bold tracking-tight text-slate-800">Hasil Pengisian</h2>
                    <p class="mb-0 text-[10px] text-slate-400">{{ $restaurant->name }} &middot; Outlet {{ $restaurant->code }}</p>
                </div>
                <span class="ml-auto inline-flex shrink-0 items-center gap-1 rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-0.5 text-[10px] font-bold uppercase tracking-wide text-emerald-700">
                    <i class="ti ti-circle-check text-[11px]"></i> Terkirim
                </span>
            </div>
        </div>

        <div class="bg-emerald-600 px-5 py-6 text-center text-white">
            <div class="mx-auto mb-3 flex h-14 w-14 items-center justify-center rounded-full bg-white/15">
                <i class="ti ti-circle-check text-2xl"></i>
            </div>
            <h2 class="mb-1 text-lg font-bold">Checklist berhasil dikirim</h2>
            <p class="mb-0 text-sm text-white/80">
                <span class="font-semibold text-white">{{ $summary['section'] ?? '-' }}</span>
                &middot; Sesi <span class="font-semibold capitalize text-white">{{ $summary['session'] ?? '-' }}</span>
                &middot; {{ now()->translatedFormat('d M Y, H:i') }}
            </p>
        </div>

        <div class="grid grid-cols-2 divide-x divide-slate-100">
            <div class="px-4 py-5 text-center">
                <p class="mb-1 text-3xl font-extrabold text-emerald-600">{{ $summary['ok'] ?? 0 }}</p>
                <p class="mb-0 flex items-center justify-center gap-1 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                    <i class="ti ti-circle-check text-xs text-emerald-600"></i> OK
                </p>
            </div>
            <div class="px-4 py-5 text-center">
                <p class="mb-1 text-3xl font-extrabold {{ ($summary['not_ok'] ?? 0) > 0 ? 'text-red-600' : 'text-slate-300' }}">
                    {{ $summary['not_ok'] ?? 0 }}
                </p>
                <p class="mb-0 flex items-center justify-center gap-1 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                    <i class="ti {{ ($summary['not_ok'] ?? 0) > 0 ? 'ti-alert-triangle text-red-500' : 'ti-circle text-slate-300' }} text-xs"></i> Not OK
                </p>
            </div>
        </div>

        <div class="border-t border-slate-100 bg-amber-50 px-4 py-3 text-center">
            <p class="mb-0 inline-flex items-center gap-1.5 text-xs font-semibold text-amber-800">
                <i class="ti ti-clock"></i> Status: menunggu verifikasi Restaurant Manager
            </p>
        </div>
    </div>

    <a href="{{ route('operational.entry', $restaurant->checklist_token) }}"
        class="btn btn-navy mt-4 flex w-full items-center justify-center gap-2 py-3 text-sm uppercase tracking-wider no-underline">
        <i class="ti ti-arrow-left"></i> Kembali ke Daftar Checklist
    </a>
@endsection
