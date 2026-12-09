@extends('layouts.portal')

@section('title', 'Item Buffet - '.$section->name)
@section('breadcrumb', 'Checklist Sections')

@section('content')
<div class="space-y-6">

    {{-- 1. EXECUTIVE HEADER BANNER --}}
    <div class="rounded-2xl border border-slate-200/90 shadow-sm bg-white p-5 md:p-6">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div class="flex items-center gap-3.5">
                <div class="w-12 h-12 rounded-xl flex items-center justify-center shrink-0 shadow-sm" style="background-color: #172a40; color: #B89047;">
                    <i class="ti ti-list text-2xl"></i>
                </div>
                <div>
                    <div class="flex items-center gap-2 flex-wrap">
                        <h1 class="text-xl font-bold tracking-tight text-slate-800">Item Buffet</h1>
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-amber-50 text-amber-800 border border-amber-200">
                            {{ $section->name }}
                        </span>
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-sky-50 text-sky-800 border border-sky-200">
                            {{ $items->count() }} Item
                        </span>
                    </div>
                    <p class="text-xs text-slate-500 mt-0.5">
                        <i class="ti ti-building-store text-slate-400"></i>
                        {{ $section->restaurant->code }} — {{ $section->restaurant->name }}
                    </p>
                </div>
            </div>

            <div class="flex items-center gap-2">
                <a href="{{ route('operational.questions.create', ['section' => $section->id]) }}"
                    class="btn btn-light rounded-xl border border-slate-200 px-4 py-2 text-sm font-semibold text-slate-600 hover:bg-slate-100 transition inline-flex items-center gap-1.5 shadow-sm">
                    <i class="ti ti-list-check text-base"></i> Kelola Pertanyaan
                </a>

                <a href="{{ route('operational.sections.index', ['restaurant_id' => $section->restaurant_id, 'type' => 'buffet']) }}"
                    class="btn btn-light rounded-xl border border-slate-200 px-4 py-2 text-sm font-semibold text-slate-600 hover:bg-slate-100 transition inline-flex items-center gap-1.5 shadow-sm">
                    <i class="ti ti-arrow-left text-base"></i> Kembali ke Sections
                </a>
            </div>
        </div>
    </div>

    {{-- ALERTS --}}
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

    @if ($errors->any())
        <div class="rounded-2xl border border-rose-200 bg-rose-50/90 p-4 text-rose-800 shadow-sm">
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

    {{-- FORM TAMBAH ITEM --}}
    <div class="bg-white rounded-2xl border border-slate-200/90 shadow-sm overflow-hidden">
        <div class="bg-gradient-to-r from-slate-900 via-[#172a40] to-slate-800 text-white px-6 py-4 flex items-center justify-between">
            <div class="flex items-center gap-2.5">
                <span class="w-8 h-8 rounded-lg bg-white/10 flex items-center justify-center text-[#B89047]">
                    <i class="ti ti-plus text-base"></i>
                </span>
                <div>
                    <h2 class="text-sm font-bold text-white tracking-tight">Tambah Item Buffet</h2>
                    <p class="text-[11px] text-slate-300 mb-0">Item baru otomatis dipakai pada pengisian berikutnya</p>
                </div>
            </div>
            <span class="w-2 h-2 rounded-full bg-[#B89047]"></span>
        </div>

        <div class="p-6">
            <form method="POST" action="{{ route('operational.buffet-items.store', $section->id) }}" id="buffet-item-form">
                @csrf

                <div class="grid grid-cols-1 md:grid-cols-6 gap-5">
                    <div class="md:col-span-6">
                        <label for="check_point" class="block text-xs font-bold text-slate-700 mb-1.5 flex items-center gap-1.5">
                            <i class="ti ti-clipboard-list text-slate-400"></i> Check Point <span class="text-rose-500">*</span>
                        </label>
                        <input type="text" id="check_point" name="check_point" value="{{ old('check_point') }}" maxlength="2000" required
                            placeholder="Contoh: Buffet level"
                            class="w-full px-3.5 py-2.5 bg-slate-50/50 hover:bg-white focus:bg-white border border-slate-300 rounded-xl text-sm font-semibold text-slate-800 focus:outline-none focus:ring-2 focus:ring-[#172a40]/20 focus:border-[#172a40] transition-all">
                    </div>

                    <div class="md:col-span-6">
                        <label for="key_check_point" class="block text-xs font-bold text-slate-700 mb-1.5 flex items-center gap-1.5">
                            <i class="ti ti-bulb text-slate-400"></i> Key Check Point <span class="text-[11px] font-medium text-slate-400">(guide)</span>
                        </label>
                        <textarea id="key_check_point" name="key_check_point" rows="2" maxlength="2000"
                            placeholder="Contoh: All dishes, platters & dispensers ≥½ full..."
                            class="w-full px-3.5 py-2.5 bg-slate-50/50 hover:bg-white focus:bg-white border border-slate-300 rounded-xl text-sm font-medium text-slate-800 focus:outline-none focus:ring-2 focus:ring-[#172a40]/20 focus:border-[#172a40] transition-all">{{ old('key_check_point') }}</textarea>
                    </div>

                    <div class="md:col-span-2">
                        <label for="sort_order" class="block text-xs font-bold text-slate-700 mb-1.5 flex items-center gap-1.5">
                            <i class="ti ti-sort-ascending text-slate-400"></i> Urutan
                        </label>
                        <input type="number" id="sort_order" name="sort_order" value="{{ old('sort_order', $items->count() + 1) }}" min="0" max="65535"
                            class="w-full px-3.5 py-2.5 bg-slate-50/50 hover:bg-white focus:bg-white border border-slate-300 rounded-xl text-sm font-semibold text-slate-800 focus:outline-none focus:ring-2 focus:ring-[#172a40]/20 focus:border-[#172a40] transition-all">
                    </div>

                    <div class="md:col-span-4 d-flex align-items-end">
                        <div class="w-full px-3.5 py-2.5 bg-slate-50/50 border border-slate-300 rounded-xl">
                            <div class="form-check form-switch mb-0">
                                <input class="form-check-input cursor-pointer" type="checkbox" role="switch" id="is_active"
                                    name="is_active" value="1" {{ old('is_active', true) ? 'checked' : '' }}>
                                <label class="form-check-label text-xs font-bold text-slate-700" for="is_active">
                                    Aktif
                                </label>
                            </div>
                            <p class="text-[11px] text-slate-400 mt-1 mb-0">Item nonaktif tidak tampil di halaman pengisian buffet.</p>
                        </div>
                    </div>
                </div>

                <div class="mt-6 pt-4 border-t border-slate-100 flex items-center justify-end">
                    <button type="submit"
                        class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl font-bold text-sm text-white bg-[#172a40] hover:bg-[#112031] transition shadow-sm hover:shadow cursor-pointer">
                        <i class="ti ti-plus text-base"></i> Tambah Item
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- DAFTAR ITEM --}}
    <div class="bg-white rounded-2xl border border-slate-200/90 shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between bg-slate-50/40">
            <div class="flex items-center gap-2.5">
                <div class="w-8 h-8 rounded-lg bg-[#172a40]/5 border border-[#172a40]/10 flex items-center justify-center text-[#172a40]">
                    <i class="ti ti-list text-base"></i>
                </div>
                <div>
                    <h2 class="text-sm font-bold text-slate-800 tracking-tight">Daftar Item Buffet</h2>
                    <p class="text-[11px] text-slate-400 mb-0">Urut berdasarkan nomor urut, lalu ID</p>
                </div>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-slate-200/80 bg-slate-50/70 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                        <th class="py-3 px-4 w-14 text-center">No</th>
                        <th class="py-3 px-4 min-w-[200px]">Check Point</th>
                        <th class="py-3 px-4 min-w-[240px]">Key Check Point</th>
                        <th class="py-3 px-4 text-center">Urutan</th>
                        <th class="py-3 px-4 text-center">Status</th>
                        <th class="py-3 px-4 text-right w-24">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs">
                    @forelse ($items as $item)
                        <tr class="hover:bg-slate-50/60 transition-colors {{ $item->is_active ? '' : 'opacity-60' }}">
                            <td class="py-3.5 px-4 text-center font-semibold text-slate-400">{{ $loop->iteration }}</td>
                            <td class="py-3.5 px-4">
                                <div class="font-bold text-slate-800 text-sm leading-snug">{{ $item->check_point }}</div>
                                <div class="text-[11px] text-slate-400">ID: #{{ $item->id }}</div>
                            </td>
                            <td class="py-3.5 px-4 text-slate-500 leading-snug">{{ $item->key_check_point ?? '—' }}</td>
                            <td class="py-3.5 px-4 text-center font-semibold text-slate-600">{{ $item->sort_order }}</td>
                            <td class="py-3.5 px-4 text-center">
                                @if ($item->is_active)
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        <i class="ti ti-circle-check text-[11px]"></i> Aktif
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-slate-100 text-slate-600 border border-slate-200">
                                        <i class="ti ti-circle-minus text-[11px]"></i> Nonaktif
                                    </span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 text-right">
                                <div class="inline-flex items-center gap-1.5">
                                    <a href="{{ route('operational.buffet-items.edit', $item->id) }}"
                                        class="w-8 h-8 rounded-lg bg-amber-50 text-amber-700 hover:bg-amber-100 border border-amber-200/60 flex items-center justify-center transition shadow-2xs"
                                        title="Edit Item">
                                        <i class="ti ti-edit text-sm"></i>
                                    </a>

                                    <form action="{{ route('operational.buffet-items.destroy', $item->id) }}" method="POST"
                                        class="inline-block"
                                        onsubmit="return confirm('Hapus item ini? Riwayat pengisian lama tetap tersimpan sebagai snapshot.')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"
                                            class="w-8 h-8 rounded-lg bg-rose-50 text-rose-700 hover:bg-rose-100 border border-rose-200/60 flex items-center justify-center transition shadow-2xs cursor-pointer"
                                            title="Hapus Item">
                                            <i class="ti ti-trash text-sm"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-12 text-center">
                                <div class="flex flex-col items-center justify-center">
                                    <div class="w-12 h-12 rounded-2xl bg-slate-100 flex items-center justify-center text-slate-400 text-xl mb-3">
                                        <i class="ti ti-list"></i>
                                    </div>
                                    <h6 class="text-sm font-bold text-slate-700 mb-1">Belum Ada Item Buffet</h6>
                                    <p class="text-xs text-slate-400 max-w-sm">Tambahkan item pertama lewat form di atas.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="rounded-2xl border border-slate-200/90 bg-slate-50/60 px-4 py-3 text-[11px] text-slate-500">
        <i class="ti ti-info-circle text-slate-400"></i>
        Perubahan item hanya berlaku untuk pengisian berikutnya. Menghapus item tidak menghapus riwayat pengisian lama.
    </div>
</div>
@endsection
