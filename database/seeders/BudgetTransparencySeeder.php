<?php

namespace Database\Seeders;

use App\Enums\BudgetSection;
use App\Enums\ContentStatus;
use App\Models\AdminUser;
use App\Models\BudgetEntry;
use App\Models\BudgetReport;
use Illuminate\Database\Seeder;

class BudgetTransparencySeeder extends Seeder
{
    public function run(): void
    {
        $adminId = AdminUser::query()->orderBy('id')->value('id');
        $publishedAt = now()->subDays(5);

        $reports = [
            [
                'fiscal_year' => 2026,
                'title' => 'APBDes Tahun Anggaran 2026',
                'source_note' => 'Perdes APBDes No. 03 Tahun 2026 (Ilustrasi Transparansi Publik)',
                'realization_cutoff_date' => '2026-11-30',
                'notes' => 'Ringkasan pendapatan, belanja per bidang penyelenggaraan pemerintahan dan pembangunan desa, serta pembiayaan netto Tahun Anggaran 2026.',
                'entries' => [
                    // Pendapatan Desa (Total 2.680.000.000 | Realisasi 2.342.000.000)
                    ['section' => BudgetSection::Revenue, 'name' => 'Dana Desa (DD)', 'budget' => 1_240_000_000, 'realized' => 1_116_000_000, 'order' => 1],
                    ['section' => BudgetSection::Revenue, 'name' => 'Alokasi Dana Desa (ADD)', 'budget' => 890_000_000, 'realized' => 756_500_000, 'order' => 2],
                    ['section' => BudgetSection::Revenue, 'name' => 'Bagi Hasil Pajak & Retribusi Daerah', 'budget' => 420_000_000, 'realized' => 357_000_000, 'order' => 3],
                    ['section' => BudgetSection::Revenue, 'name' => 'Pendapatan Asli Desa (PADes)', 'budget' => 130_000_000, 'realized' => 112_500_000, 'order' => 4],

                    // Belanja per Bidang Permendagri 20/2018 (Total 2.615.000.000 | Realisasi 2.138.000.000)
                    ['section' => BudgetSection::Expenditure, 'name' => 'Penyelenggaraan Pemerintahan Desa', 'budget' => 845_000_000, 'realized' => 743_600_000, 'order' => 1],
                    ['section' => BudgetSection::Expenditure, 'name' => 'Pelaksanaan Pembangunan Desa', 'budget' => 1_080_000_000, 'realized' => 864_000_000, 'order' => 2],
                    ['section' => BudgetSection::Expenditure, 'name' => 'Pembinaan Kemasyarakatan', 'budget' => 245_000_000, 'realized' => 191_100_000, 'order' => 3],
                    ['section' => BudgetSection::Expenditure, 'name' => 'Pemberdayaan Masyarakat', 'budget' => 295_000_000, 'realized' => 221_300_000, 'order' => 4],
                    ['section' => BudgetSection::Expenditure, 'name' => 'Penanggulangan Bencana, Darurat & Mendesak', 'budget' => 150_000_000, 'realized' => 118_000_000, 'order' => 5],

                    // Pembiayaan Netto
                    ['section' => BudgetSection::Financing, 'name' => 'SiLPA Tahun Sebelumnya', 'budget' => 115_000_000, 'realized' => 115_000_000, 'order' => 1],
                ],
            ],
            [
                'fiscal_year' => 2025,
                'title' => 'APBDes Tahun Anggaran 2025',
                'source_note' => 'Perdes Pertanggungjawaban Realisasi APBDes TA 2025',
                'realization_cutoff_date' => '2025-12-31',
                'notes' => 'Realisasi penuh Tahun Anggaran 2025 untuk perbandingan transparansi lintas tahun.',
                'entries' => [
                    ['section' => BudgetSection::Revenue, 'name' => 'Dana Desa (DD)', 'budget' => 1_195_000_000, 'realized' => 1_195_000_000, 'order' => 1],
                    ['section' => BudgetSection::Revenue, 'name' => 'Alokasi Dana Desa (ADD)', 'budget' => 845_000_000, 'realized' => 845_000_000, 'order' => 2],
                    ['section' => BudgetSection::Revenue, 'name' => 'Bagi Hasil Pajak & Retribusi Daerah', 'budget' => 390_000_000, 'realized' => 382_400_000, 'order' => 3],
                    ['section' => BudgetSection::Revenue, 'name' => 'Pendapatan Asli Desa (PADes)', 'budget' => 115_000_000, 'realized' => 118_200_000, 'order' => 4],

                    ['section' => BudgetSection::Expenditure, 'name' => 'Penyelenggaraan Pemerintahan Desa', 'budget' => 810_000_000, 'realized' => 798_500_000, 'order' => 1],
                    ['section' => BudgetSection::Expenditure, 'name' => 'Pelaksanaan Pembangunan Desa', 'budget' => 1_020_000_000, 'realized' => 984_600_000, 'order' => 2],
                    ['section' => BudgetSection::Expenditure, 'name' => 'Pembinaan Kemasyarakatan', 'budget' => 225_000_000, 'realized' => 216_000_000, 'order' => 3],
                    ['section' => BudgetSection::Expenditure, 'name' => 'Pemberdayaan Masyarakat', 'budget' => 270_000_000, 'realized' => 258_900_000, 'order' => 4],
                    ['section' => BudgetSection::Expenditure, 'name' => 'Penanggulangan Bencana, Darurat & Mendesak', 'budget' => 140_000_000, 'realized' => 129_500_000, 'order' => 5],

                    ['section' => BudgetSection::Financing, 'name' => 'SiLPA Tahun Sebelumnya', 'budget' => 95_000_000, 'realized' => 95_000_000, 'order' => 1],
                ],
            ],
        ];

        foreach ($reports as $reportData) {
            $report = BudgetReport::query()->updateOrCreate(
                ['fiscal_year' => $reportData['fiscal_year']],
                [
                    'title' => $reportData['title'],
                    'source_note' => $reportData['source_note'],
                    'realization_cutoff_date' => $reportData['realization_cutoff_date'],
                    'notes' => $reportData['notes'],
                    'status' => ContentStatus::Published->value,
                    'created_by' => $adminId,
                    'reviewed_by' => $adminId,
                    'reviewed_at' => $publishedAt,
                    'published_at' => $publishedAt,
                ]
            );

            foreach ($reportData['entries'] as $entry) {
                BudgetEntry::query()->updateOrCreate(
                    [
                        'budget_report_id' => $report->id,
                        'section' => $entry['section']->value,
                        'category_name' => $entry['name'],
                    ],
                    [
                        'budget_amount' => $entry['budget'],
                        'realized_amount' => $entry['realized'],
                        'sort_order' => $entry['order'],
                    ]
                );
            }
        }
    }
}
