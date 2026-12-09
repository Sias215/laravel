<?php

namespace App\Services;

use App\Models\Bill;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class PeriodCharge
{
    /**
     * 按收费时段折算应收。同一个收费标准只取一份月单价：
     * 时段里某个月有选中账单时用该账单金额，没有则用最近一张账单的金额。
     * 不满整月按天数占当月天数的比例计算。
     *
     * @param  Collection<int, Bill>  $bills
     */
    public function forBills(Collection $bills, Carbon $start, Carbon $end): string
    {
        $start = $start->copy()->startOfDay();
        $end = $end->copy()->startOfDay();

        if ($bills->isEmpty() || $end->lt($start)) {
            return '0.00';
        }

        $total = '0.00';

        foreach ($bills->groupBy('fee_standard_id') as $group) {
            $total = $this->add($total, $this->forStandard($group, $start, $end));
        }

        return $total;
    }

    /**
     * @param  Collection<int, Bill>  $group
     */
    private function forStandard(Collection $group, Carbon $start, Carbon $end): string
    {
        $sorted = $group->sortBy([['year', 'asc'], ['month', 'asc'], ['id', 'asc']])->values();
        $rates = [];

        foreach ($sorted as $bill) {
            $rates[sprintf('%04d-%02d', $bill->year, $bill->month)] = $this->toCents($this->money((string) $bill->amount));
        }

        $fallback = $this->toCents($this->money((string) $sorted->last()->amount));
        $cursor = $start->copy()->startOfMonth();
        $lastMonth = $end->copy()->startOfMonth();
        $cents = 0;

        while ($cursor->lte($lastMonth)) {
            $monthStart = $cursor->copy()->startOfMonth();
            $monthEnd = $cursor->copy()->endOfMonth()->startOfDay();
            $overlapStart = $start->greaterThan($monthStart) ? $start->copy() : $monthStart;
            $overlapEnd = $end->lessThan($monthEnd) ? $end->copy() : $monthEnd;
            $days = (int) $overlapStart->diffInDays($overlapEnd) + 1;
            $daysInMonth = $monthStart->daysInMonth;
            $monthly = $rates[$cursor->format('Y-m')] ?? $fallback;
            $cents += (int) round($monthly * $days / $daysInMonth);
            $cursor->addMonth();
        }

        return $this->fromCents($cents);
    }

    private function add(string $left, string $right): string
    {
        if (function_exists('bcadd')) {
            return bcadd($left, $right, 2);
        }

        return $this->money((string) (((float) $left) + ((float) $right)));
    }

    private function money(string $value): string
    {
        return number_format((float) $value, 2, '.', '');
    }

    private function toCents(string $amount): int
    {
        if (function_exists('bcmul')) {
            return (int) bcmul($this->money($amount), '100', 0);
        }

        return (int) round((float) $this->money($amount) * 100);
    }

    private function fromCents(int $cents): string
    {
        $sign = $cents < 0 ? '-' : '';
        $cents = abs($cents);

        return $sign.intdiv($cents, 100).'.'.str_pad((string) ($cents % 100), 2, '0', STR_PAD_LEFT);
    }
}
