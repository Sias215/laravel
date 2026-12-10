<?php

namespace App\Services;

use App\Models\Bill;
use App\Models\FeeStandard;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class PeriodCharge
{
    /**
     * 按收费时段折算应收。按面积计费时用面积乘单价的精确月金额，
     * 整段时段加总后再四舍五入到分，避免逐月舍入把误差叠上去。
     * 不满整月按天数占当月天数的比例计算。没有选中账单的月份沿用最近一张账单。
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

        Bill::query()->getModel()->newCollection($bills->all())->loadMissing('feeStandard');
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
        $byMonth = [];

        foreach ($sorted as $bill) {
            $byMonth[sprintf('%04d-%02d', $bill->year, $bill->month)] = $bill;
        }

        $fallback = $sorted->last();
        $cursor = $start->copy()->startOfMonth();
        $lastMonth = $end->copy()->startOfMonth();
        $exact = '0';

        while ($cursor->lte($lastMonth)) {
            $monthStart = $cursor->copy()->startOfMonth();
            $monthEnd = $cursor->copy()->endOfMonth()->startOfDay();
            $overlapStart = $start->greaterThan($monthStart) ? $start->copy() : $monthStart;
            $overlapEnd = $end->lessThan($monthEnd) ? $end->copy() : $monthEnd;
            $days = (int) $overlapStart->diffInDays($overlapEnd) + 1;
            $daysInMonth = $monthStart->daysInMonth;
            $bill = $byMonth[$cursor->format('Y-m')] ?? $fallback;
            $monthly = $this->exactMonthly($bill);
            $share = bcdiv(bcmul($monthly, (string) $days, 8), (string) $daysInMonth, 8);
            $exact = bcadd($exact, $share, 8);
            $cursor->addMonth();
        }

        return $this->roundMoney($exact);
    }

    /**
     * 按面积计费用面积乘单价，保留足够小数。其他计费方式用账单上的月金额。
     */
    private function exactMonthly(Bill $bill): string
    {
        $standard = $bill->feeStandard;

        if ($standard?->charge_method === FeeStandard::CHARGE_AREA && $bill->area !== null && $standard->unit_price !== null) {
            return bcmul((string) $bill->area, (string) $standard->unit_price, 8);
        }

        return bcadd((string) $bill->amount, '0', 8);
    }

    private function add(string $left, string $right): string
    {
        return bcadd($left, $right, 2);
    }

    /**
     * 四舍五入到分。先加 0.005 再截断，避免 bcmath 直接截断。
     */
    private function roundMoney(string $value): string
    {
        $negative = str_starts_with($value, '-');
        $absolute = ltrim($value, '-');
        $rounded = bcadd($absolute, '0.005', 2);

        return ($negative ? '-' : '').$rounded;
    }
}
