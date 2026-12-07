<?php

namespace App\Services;

use Illuminate\Support\Collection;

class PublicStatisticsDisclosureService
{
    /**
     * Gabungkan sel kecil menjadi kategori "Lainnya" atau terapkan suppression
     * komplementer agar nilainya tidak bisa dihitung dari jumlah dimensi.
     *
     * @return array{rows: Collection, suppressed: bool}
     */
    public function disclose(Collection $rows): array
    {
        $threshold = max(2, (int) config('desa.statistics.small_cell_threshold', 5));
        $small = $rows->filter(fn ($row): bool => (int) $row->population_count < $threshold)->values();
        $visible = $rows->reject(fn ($row): bool => (int) $row->population_count < $threshold)->values();

        if ($small->isEmpty()) {
            return ['rows' => $rows->values(), 'suppressed' => false];
        }

        $smallTotal = (int) $small->sum('population_count');
        if ($small->count() >= 2 && $smallTotal >= $threshold) {
            $visible->push((object) [
                'category_name' => 'Lainnya',
                'population_count' => $smallTotal,
                'sort_order' => PHP_INT_MAX,
            ]);

            return ['rows' => $visible->values(), 'suppressed' => true];
        }

        // Jika kelompok kecil tunggal atau gabungannya tetap kecil, sembunyikan
        // satu kategori aman terbesar sebagai perlindungan terhadap pengurangan.
        $complementary = $visible->sortByDesc('population_count')->first();
        if ($complementary) {
            $visible = $visible->reject(fn ($row): bool => $row->is($complementary))->values();
        }

        return ['rows' => $visible, 'suppressed' => true];
    }
}
