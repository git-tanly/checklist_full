<?php

namespace App\Services\Operational;

use App\Models\ChecklistQuestion;
use App\Models\ChecklistSection;
use Illuminate\Support\Facades\DB;

class ChecklistBuffetTemplate
{
    /**
     * 7 item standar buffet. Item ke-8 (nama food + suhu) ditangani
     * oleh tabel `checklist_buffet_temperatures`, bukan pertanyaan.
     *
     * Placeholder `{outlet}` diganti nama outlet saat provisioning.
     *
     * @var array<int, array{check_point: string, key_check_point: string}>
     */
    public const ITEMS = [
        [
            'check_point' => 'Buffet level',
            'key_check_point' => 'All dishes, platters & dispensers ≥½ full; refill before empty, never top up old food with new.',
        ],
        [
            'check_point' => 'Presentation',
            'key_check_point' => 'Neat, garnish fresh, no messy / broken items, dish edges wiped.',
        ],
        [
            'check_point' => 'Temperature',
            'key_check_point' => 'Hot ≥60°C, cold ≤5°C (record readings in Log Temperature, sheet "{outlet}").',
        ],
        [
            'check_point' => 'Labels',
            'key_check_point' => 'Every item has its correct name tag & allergen info; tag matches the dish.',
        ],
        [
            'check_point' => 'Utensils',
            'key_check_point' => 'Clean serving spoon / tongs for every item, placed on underliner, not inside the food.',
        ],
        [
            'check_point' => 'Counters',
            'key_check_point' => 'Dry & clean, no spills or crumbs, no used plates left at the station.',
        ],
        [
            'check_point' => 'Pass-around item served',
            'key_check_point' => 'Item passed around to tables; interval between rounds max. 30 min.',
        ],
    ];

    /**
     * Buat 7 pertanyaan standar untuk section buffet.
     *
     * Hanya berjalan sekali per section, ditandai
     * `buffet_template_seeded_at`. Setelah ditandai, admin bebas
     * menambah/mengubah/menghapus item tanpa takut di-seed ulang.
     *
     * Catatan: `session_type` diisi `breakfast` karena kolomnya NOT NULL,
     * sedangkan buffet tidak memakai sesi. Semua query buffet wajib
     * memfilter section `is_buffet`, bukan mengandalkan kolom ini.
     */
    public function provision(ChecklistSection $section): void
    {
        if ($section->buffet_template_seeded_at !== null) {
            return;
        }

        $section->loadMissing('restaurant');
        $outletName = $section->restaurant?->name ?? 'outlet';

        DB::transaction(function () use ($section, $outletName) {
            // Bila section sudah punya item buffet (mis. hasil migrasi atau
            // item custom), jangan menambah 7 item duplikat. Pertanyaan
            // operational checklist tidak menghalangi provisioning buffet.
            if ($section->questions()->buffetItems()->exists()) {
                $section->forceFill(['buffet_template_seeded_at' => now()])->save();

                return;
            }

            foreach (self::ITEMS as $index => $item) {
                ChecklistQuestion::create([
                    'section_id' => $section->id,
                    'session_type' => 'breakfast',
                    'check_point' => $item['check_point'],
                    'key_check_point' => str_replace('{outlet}', $outletName, $item['key_check_point']),
                    'answer_type' => 'yes_no',
                    'is_buffet_item' => true,
                    'sort_order' => $index + 1,
                    'is_active' => true,
                ]);
            }

            $section->forceFill(['buffet_template_seeded_at' => now()])->save();
        });
    }
}
