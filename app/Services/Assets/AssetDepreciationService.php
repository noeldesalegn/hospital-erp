<?php

namespace App\Services\Assets;

class AssetDepreciationService
{
    public function straightLineSchedule(float $cost, float $salvage, int $usefulLifeYears): array
    {
        $annualExpense = round(($cost - $salvage) / max(1, $usefulLifeYears), 2);
        $bookValue     = $cost;
        $accumulated   = 0.0;
        $schedule      = [];

        for ($year = 1; $year <= $usefulLifeYears; $year++) {
            $expense      = ($year === $usefulLifeYears) ? round($bookValue - $salvage, 2) : $annualExpense;
            $accumulated  = round($accumulated + $expense, 2);
            $bookValue    = round($bookValue - $expense, 2);

            $schedule[] = [
                'year'                    => $year,
                'annual_depreciation'     => $expense,
                'accumulated_depreciation'=> $accumulated,
                'ending_book_value'       => max($salvage, $bookValue),
            ];
        }

        return $schedule;
    }

    public function decliningBalanceSchedule(float $cost, float $salvage, int $usefulLifeYears, float $factor = 2.0): array
    {
        $rate        = ($factor / max(1, $usefulLifeYears));
        $bookValue   = $cost;
        $accumulated = 0.0;
        $schedule    = [];

        for ($year = 1; $year <= $usefulLifeYears; $year++) {
            $rawExpense = round($bookValue * $rate, 2);
            if ($bookValue - $rawExpense < $salvage) {
                $rawExpense = max(0.0, round($bookValue - $salvage, 2));
            }

            $accumulated = round($accumulated + $rawExpense, 2);
            $bookValue   = round($bookValue - $rawExpense, 2);

            $schedule[] = [
                'year'                    => $year,
                'annual_depreciation'     => $rawExpense,
                'accumulated_depreciation'=> $accumulated,
                'ending_book_value'       => $bookValue,
            ];
        }

        return $schedule;
    }
}