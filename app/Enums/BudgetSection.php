<?php

namespace App\Enums;

enum BudgetSection: string
{
    case Revenue = 'revenue';
    case Expenditure = 'expenditure';
    case Financing = 'financing';

    public function label(): string
    {
        return match ($this) {
            self::Revenue => 'Sumber Pendapatan',
            self::Expenditure => 'Belanja per Bidang',
            self::Financing => 'Pembiayaan Netto',
        };
    }

    public function tableHeading(): string
    {
        return match ($this) {
            self::Revenue => 'Pendapatan Desa',
            self::Expenditure => 'Belanja Desa',
            self::Financing => 'Pembiayaan',
        };
    }
}
