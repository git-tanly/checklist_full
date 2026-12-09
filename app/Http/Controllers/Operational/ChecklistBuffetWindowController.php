<?php

namespace App\Http\Controllers\Operational;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateChecklistBuffetWindowsRequest;
use App\Models\ChecklistBuffetWindow;
use App\Models\Restaurant;
use App\Services\Operational\ChecklistBuffetResolver;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ChecklistBuffetWindowController extends Controller
{
    public function __construct(private readonly ChecklistBuffetResolver $resolver) {}

    /**
     * Halaman pengaturan jam operasional buffet: global atau override per outlet.
     */
    public function edit(Request $request): View
    {
        $restaurants = Restaurant::orderBy('name')->get(['id', 'code', 'name']);

        $restaurantId = $request->filled('restaurant_id') && $request->integer('restaurant_id') > 0
            ? $request->integer('restaurant_id')
            : null;

        $restaurant = $restaurantId ? Restaurant::find($restaurantId) : null;
        abort_if($restaurantId !== null && $restaurant === null, 404, 'Outlet tidak ditemukan.');

        // Semua window dimuat sekali agar form dan tabel efektif tidak
        // melakukan query per outlet. Scope global hanya membaca baris
        // restaurant_id IS NULL, bukan override outlet.
        $allWindows = ChecklistBuffetWindow::query()->get();
        $globalWindow = $allWindows->whereNull('restaurant_id')->first();

        $window = $restaurantId
            ? $allWindows->where('restaurant_id', $restaurantId)->first()
            : $globalWindow;

        $row = $window ?? $globalWindow ?? new ChecklistBuffetWindow([
            'restaurant_id' => $restaurantId,
            'start_time' => '00:00:00',
            'end_time' => '00:00:00',
            'is_active' => false,
        ]);

        $effectiveWindows = $this->resolver->windowsForMany($restaurants, $allWindows);

        $effectivePerOutlet = $restaurants->mapWithKeys(function (Restaurant $item) use ($effectiveWindows) {
            $effective = $effectiveWindows[$item->id] ?? null;

            return [$item->id => $effective !== null
                ? substr($effective->start_time, 0, 5).' - '.substr($effective->end_time, 0, 5)
                : '-'];
        });

        return view('operational.buffet-windows.edit', [
            'restaurants' => $restaurants,
            'restaurant' => $restaurant,
            'restaurantId' => $restaurantId,
            'row' => $row,
            'hasOverride' => $restaurantId !== null && $window !== null,
            'effectivePerOutlet' => $effectivePerOutlet,
        ]);
    }

    /**
     * Simpan jam operasional buffet untuk scope terpilih.
     */
    public function update(UpdateChecklistBuffetWindowsRequest $request): RedirectResponse
    {
        $restaurantId = $request->integer('restaurant_id') ?: null;

        if ($restaurantId !== null && $request->boolean('remove_override')) {
            ChecklistBuffetWindow::query()
                ->forRestaurant($restaurantId)
                ->delete();

            return redirect()
                ->route('operational.buffet-windows.edit', ['restaurant_id' => $restaurantId])
                ->with('success', 'Override jam operasional buffet dihapus. Outlet kembali memakai jam global.');
        }

        $validated = $request->validated();

        DB::transaction(function () use ($validated, $restaurantId) {
            ChecklistBuffetWindow::updateOrCreate(
                ['restaurant_id' => $restaurantId],
                [
                    'start_time' => $validated['start_time'],
                    'end_time' => $validated['end_time'],
                    'is_active' => $validated['is_active'],
                ]
            );
        });

        $scopeLabel = $restaurantId
            ? Restaurant::find($restaurantId)?->name
            : 'global (semua outlet)';

        return redirect()
            ->route('operational.buffet-windows.edit', $restaurantId ? ['restaurant_id' => $restaurantId] : [])
            ->with('success', 'Jam operasional buffet untuk '.$scopeLabel.' berhasil disimpan.');
    }
}
