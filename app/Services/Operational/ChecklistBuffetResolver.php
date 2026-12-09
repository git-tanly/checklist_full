<?php

namespace App\Services\Operational;

use App\Models\ChecklistBuffetWindow;
use App\Models\Restaurant;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

class ChecklistBuffetResolver
{
    /**
     * Window buffet untuk sebuah outlet.
     *
     * Window outlet menang; bila tidak ada, dipakai window global
     * (`restaurant_id = NULL`). Window dengan `is_active = false`
     * dianggap tidak ada (tidak fallback ke global).
     *
     * @return array{global: ?ChecklistBuffetWindow, outlet: ?ChecklistBuffetWindow, effective: ?ChecklistBuffetWindow}
     */
    public function windowsFor(Restaurant $restaurant): array
    {
        $outlet = ChecklistBuffetWindow::query()
            ->forRestaurant($restaurant->id)
            ->first();

        $global = ChecklistBuffetWindow::query()->global()->first();

        $effective = $outlet ?? $global;

        return [
            'global' => $global,
            'outlet' => $outlet,
            'effective' => $this->activeOrDefault($effective),
        ];
    }

    /**
     * Window efektif untuk banyak outlet sekaligus.
     *
     * Dipakai halaman pengaturan agar tidak melakukan query per outlet.
     * Bila `$allWindows` diberikan, tidak ada query tambahan sama sekali.
     *
     * @param  iterable<int, Restaurant>  $restaurants
     * @param  Collection<int, ChecklistBuffetWindow>|null  $allWindows
     * @return array<int, ?ChecklistBuffetWindow>
     */
    public function windowsForMany(iterable $restaurants, ?Collection $allWindows = null): array
    {
        $allWindows ??= ChecklistBuffetWindow::query()->get();

        $outletWindows = $allWindows->whereNotNull('restaurant_id')->keyBy('restaurant_id');
        $global = $allWindows->whereNull('restaurant_id')->first();

        $windows = [];

        foreach ($restaurants as $restaurant) {
            $windows[$restaurant->id] = $this->activeOrDefault(
                $outletWindows->get($restaurant->id) ?? $global
            );
        }

        return $windows;
    }

    /**
     * Window outlet menang; bila tidak ada, pakai global. Window nonaktif
     * dianggap tidak ada (outlet ditutup, bukan fallback ke global).
     */
    private function activeOrDefault(?ChecklistBuffetWindow $effective): ?ChecklistBuffetWindow
    {
        return ($effective !== null && $effective->is_active) ? $effective : null;
    }

    /**
     * Window efektif yang sedang berlaku untuk outlet.
     */
    public function windowFor(Restaurant $restaurant): ?ChecklistBuffetWindow
    {
        return $this->windowsFor($restaurant)['effective'];
    }

    /**
     * Window buffet yang aktif pada waktu tertentu.
     *
     * `[start, end)`, mendukung lintas tengah malam. Tanggal bisnis
     * adalah tanggal mulai window (mis. 00:30 pada window 18:00-01:00
     * menghasilkan tanggal kemarin).
     *
     * @return array{date: string, start: string, end: string}|null
     */
    public function activeWindow(Restaurant $restaurant, ?CarbonInterface $now = null): ?array
    {
        $window = $this->windowFor($restaurant);

        if ($window === null) {
            return null;
        }

        $moment = $now === null
            ? Carbon::now(config('app.timezone'))
            : Carbon::instance($now);

        $today = $moment->copy()->startOfDay();

        $start = Carbon::parse($today->format('Y-m-d').' '.$window->start_time, $today->timezone);
        $end = Carbon::parse($today->format('Y-m-d').' '.$window->end_time, $today->timezone);

        // start == end bukan window yang valid (tidak ada durasi).
        if ($start->equalTo($end)) {
            return null;
        }

        // Window normal: [start, end) pada hari yang sama.
        if ($end->greaterThan($start)) {
            if ($moment->greaterThanOrEqualTo($start) && $moment->lessThan($end)) {
                return $this->payload($today, $window);
            }

            return null;
        }

        // Window lintas tengah malam, mis. 18:00 - 01:00.
        if ($moment->greaterThanOrEqualTo($start)) {
            return $this->payload($today, $window);
        }

        if ($moment->lessThan($end)) {
            return $this->payload($today->copy()->subDay(), $window);
        }

        return null;
    }

    /**
     * Apakah sebuah waktu berada di dalam jam operasional buffet?
     *
     * Dipakai untuk memvalidasi jam pengisian yang dipilih staff
     * (gabungkan tanggal + jam pilihan menjadi Carbon) dan jam aktual.
     */
    public function isWithin(Restaurant $restaurant, CarbonInterface $moment): bool
    {
        return $this->activeWindow($restaurant, $moment) !== null;
    }

    /**
     * @return array{date: string, start: string, end: string}
     */
    private function payload(Carbon $date, ChecklistBuffetWindow $window): array
    {
        return [
            'date' => $date->toDateString(),
            'start' => $window->start_time,
            'end' => $window->end_time,
        ];
    }
}
