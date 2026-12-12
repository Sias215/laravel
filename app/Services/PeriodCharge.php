<?php

namespace App\Services;

use App\Exceptions\PaymentException;
use App\Models\FeeStandard;
use App\Support\Decimal;
use Carbon\Carbon;

class PeriodCharge
{
    /**
     * 按收费时段折算应收。整段加总后再四舍五入到分。
     * 不满整月按天数占当月天数的比例计算。
     */
    public function forPeriod(FeeStandard $standard, ?string $area, Carbon $start, Carbon $end): string
    {
        $start = $start->copy()->startOfDay();
        $end = $end->copy()->startOfDay();

        if ($end->lt($start)) {
            return '0.00';
        }

        $monthly = $this->exactMonthly($standard, $area);

        if ($monthly === null) {
            throw new PaymentException($this->missingPriceMessage($standard));
        }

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
            $share = Decimal::div(Decimal::mul($monthly, (string) $days, 8), (string) $daysInMonth, 8);
            $exact = Decimal::add($exact, $share, 8);
            $cursor->addMonth();
        }

        return $this->roundMoney($exact);
    }

    /**
     * 一整月的应收。缺少面积或单价时返回 null，调用方自行跳过。
     */
    public function fullMonth(FeeStandard $standard, ?string $area): ?string
    {
        $monthly = $this->exactMonthly($standard, $area);

        return $monthly === null ? null : $this->roundMoney($monthly);
    }

    private function exactMonthly(FeeStandard $standard, ?string $area): ?string
    {
        if ($standard->charge_method === FeeStandard::CHARGE_AREA) {
            if ($area === null || $area === '' || $standard->unit_price === null) {
                return null;
            }

            return Decimal::mul($area, (string) $standard->unit_price, 8);
        }

        if ($standard->charge_method === FeeStandard::CHARGE_FIXED) {
            if ($standard->fixed_amount === null) {
                return null;
            }

            return Decimal::add((string) $standard->fixed_amount, '0', 8);
        }

        return null;
    }

    private function missingPriceMessage(FeeStandard $standard): string
    {
        if ($standard->charge_method === FeeStandard::CHARGE_AREA) {
            return '缺少计费面积或单价';
        }

        return '收费标准缺少固定金额';
    }

    /**
     * 四舍五入到分。先加 0.005 再截断到两位。
     */
    private function roundMoney(string $value): string
    {
        $negative = str_starts_with($value, '-');
        $absolute = ltrim($value, '-');
        $rounded = Decimal::add($absolute, '0.005', 2);

        return ($negative ? '-' : '').$rounded;
    }
};
