@extends('layouts.portal')

@section('title', 'Edit Item Buffet - '.$section->name)
@section('breadcrumb', 'Checklist Sections')

@section('content')
<div class="space-y-6">

    {{-- 1. EXECUTIVE HEADER BANNER --}}
    <div class="rounded-2xl border border-slate-200/90 shadow-sm bg-white p-5 md:p-6">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div class="flex items-center gap-3.5">
                <div class="w-12 h-12 rounded-xl flex items-center justify-center shrink-0 shadow-sm" style="background-color: #172a40; color: #B89047;">
                    <i class="ti ti-edit text-2xl"></i>
                </div>
                <div>
                    <div class="flex items-center gap-2 flex-wrap">
                        <h1 class="text-xl font-bold tracking-tight text-slate-800">Edit Item Buffet</h1>
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-amber-50 text-amber-800 border border-amber-200">
                            {{ $section->name }}
                        </span>
                    </div>
                    <p class="text-xs text-slate-500 mt-0.5">
                        <i class="ti ti-building-store text-slate-400"></i>
                        {{ $section->restaurant->code }} — {{ $section->restaurant->name }}
                    </p>
                </div>
            </div>

            <div class="flex items-center gap-2">
                <a href="{{ route('operational.buffet-items.index', $section->id) }}"
                    class="btn btn-light rounded-xl border border-slate-200 px-4 py-2 text-sm font-semibold text-slate-600 hover:bg-slate-100 transition inline-flex items-center gap-1.5 shadow-sm">
                    <i class="ti ti-arrow-left text-base"></i> Kembali ke Daftar
                </a>
            </div>
        </div>
    </div>

    {{-- ERROR VALIDATION ALERT --}}
    @if ($errors->any())
        <div class="max-w-3xl mx-auto rounded-2xl border border-rose-200 bg-rose-50/90 p-4 text-rose-800 shadow-sm">
            <div class="flex items-start gap-3">
                <div class="w-9 h-9 rounded-xl bg-rose-100 flex items-center justify-center text-rose-700 shrink-0">
                    <i class="ti ti-alert-triangle text-lg"></i>
                </div>
                <div class="flex-1">
                    <h5 class="text-xs font-bold uppercase tracking-wider text-rose-900 mb-1">Terjadi Kesalahan</h5>
                    <ul class="text-xs space-y-1 list-disc list-inside text-rose-700">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
        </div>
    @endif

    {{-- FORM CARD --}}
    <div class="max-w-3xl mx-auto bg-white rounded-2xl border border-slate-200/90 shadow-sm overflow-hidden">
        <div class="bg-gradient-to-r from-slate-900 via-[#172a40] to-slate-800 text-white px-6 py-4 flex items-center justify-between">
            <div class="flex items-center gap-2.5">
                <span class="w-8 h-8 rounded-lg bg-white/10 flex items-center justify-center text-[#B89047]">
                    <i class="ti ti-clipboard-list text-base"></i>
                </span>
                <div>
                    <h2 class="text-sm font-bold text-white tracking-tight">Detail Item Buffet</h2>
                    <p class="text-[11px] text-slate-300 mb-0">Perbarui teks, urutan, dan status aktif item</p>
                </div>
            </div>
            <span class="w-2 h-2 rounded-full bg-[#B89047]"></span>
        </div>

        <div class="p-6">
            <form method="POST" action="{{ route('operational.buffet-items.update', $question->id) }}">
                @csrf
                @method('PUT')

                <div class="mb-5">
                    <label for="check_point" class="block text-xs font-bold text-slate-700 mb-1.5 flex items-center gap-1.5">
                        <i class="ti ti-clipboard-list text-slate-400"></i> Check Point <span class="text-rose-500">*</span>
                    </label>
                    <input type="text" id="check_point" name="check_point" value="{{ old('check_point', $question->check_point) }}" maxlength="2000" required
                        class="w-full px-3.5 py-2.5 bg-slate-50/50 hover:bg-white focus:bg-white border border-slate-300 rounded-xl text-sm font-semibold text-slate-800 focus:outline-none focus:ring-2 focus:ring-[#172a40]/20 focus:border-[#172a40] transition-all">
                </div>

                <div class="mb-5">
                    <label for="key_check_point" class="block text-xs font-bold text-slate-700 mb-1.5 flex items-center gap-1.5">
                        <i class="ti ti-bulb text-slate-400"></i> Key Check Point <span class="text-[11px] font-medium text-slate-400">(guide)</span>
                    </label>
                    <textarea id="key_check_point" name="key_check_point" rows="3" maxlength="2000"
                        class="w-full px-3.5 py-2.5 bg-slate-50/50 hover:bg-white focus:bg-white border border-slate-300 rounded-xl text-sm font-medium text-slate-800 focus:outline-none focus:ring-2 focus:ring-[#172a40]/20 focus:border-[#172a40] transition-all">{{ old('key_check_point', $question->key_check_point) }}</textarea>
                </div>

                <div class="row g-4">
                    <div class="col-12 col-sm-6 mb-5 mb-sm-0">
                        <label for="sort_order" class="block text-xs font-bold text-slate-700 mb-1.5 flex items-center gap-1.5">
                            <i class="ti ti-sort-ascending text-slate-400"></i> Urutan
                        </label>
                        <input type="number" id="sort_order" name="sort_order" value="{{ old('sort_order', $question->sort_order) }}" min="0" max="65535"
                            class="w-full px-3.5 py-2.5 bg-slate-50/50 hover:bg-white focus:bg-white border border-slate-300 rounded-xl text-sm font-semibold text-slate-800 focus:outline-none focus:ring-2 focus:ring-[#172a40]/20 focus:border-[#172a40] transition-all">
                        <p class="text-[11px] text-slate-400 mt-1.5 mb-0">Angka kecil tampil lebih dulu.</p>
                    </div>

                    <div class="col-12 col-sm-6 d-flex align-items-end">
                        <div class="w-full px-3.5 py-2.5 bg-slate-50/50 border border-slate-300 rounded-xl">
                            <div class="form-check form-switch mb-0">
                                <input class="form-check-input cursor-pointer" type="checkbox" role="switch" id="is_active"
                                    name="is_active" value="1" {{ old('is_active', $question->is_active) ? 'checked' : '' }}>
                                <label class="form-check-label text-xs font-bold text-slate-700" for="is_active">
                                    Aktif
                                </label>
                            </div>
                            <p class="text-[11px] text-slate-400 mt-1 mb-0">Item nonaktif tidak tampil di pengisian buffet.</p>
                        </div>
                    </div>
                </div>

                <div class="mt-6 pt-4 border-t border-slate-100 flex items-center justify-end gap-3">
                    <a href="{{ route('operational.buffet-items.index', $section->id) }}"
                        class="btn btn-light rounded-xl border border-slate-200 px-5 py-2.5 text-sm font-semibold text-slate-600 hover:bg-slate-100 transition shadow-2xs">
                        Batal
                    </a>
                    <button type="submit"
                        class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl font-bold text-sm text-white bg-[#172a40] hover:bg-[#112031] transition shadow-sm hover:shadow cursor-pointer">
                        <i class="ti ti-device-floppy text-base"></i> Perbarui Item
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
