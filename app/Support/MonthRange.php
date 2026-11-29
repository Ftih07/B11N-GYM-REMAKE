<?php

namespace App\Support;

use Carbon\Carbon;
use Illuminate\Contracts\Database\Query\Builder;

/**
 * Filter "bulan X tahun Y" sebagai rentang (>= tgl 1, < tgl 1 bulan berikutnya), bukan whereMonth/whereYear,
 * supaya index pada kolom tanggal tetap terpakai (PERF-04). Berlaku untuk kolom DATE maupun TIMESTAMP.
 */
class MonthRange
{
    public static function apply(Builder $query, string $column, int|string $year, int|string $month): Builder
    {
        $start = Carbon::create((int) $year, (int) $month, 1);

        return $query
            ->where($column, '>=', $start->toDateString())
            ->where($column, '<', $start->copy()->addMonthNoOverflow()->toDateString());
    }
}
