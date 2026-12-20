<?php

namespace App\Services;

use App\Exceptions\PaymentException;
use App\Models\FeeStandard;
use App\Support\ChargeRule;
use App\Support\Decimal;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

class PeriodCharge
{
    /**
     * 按收费规则计算应收。
     * 按月的费用：结束日等于开始日加若干个月再减一天时按整月，否则按各月天数折算。
     * 抄表差额按最近读数减底数，再乘单价，不按月份折算。
     */
    public function forPeriod(FeeStandard $standard, Model $subject, Carbon $start, Carbon $end): string
    {
        $start = $start->copy()->startOfDay();
        $end = $end->copy()->startOfDay();

        if ($end->lt($start)) {
            return '0.00';
        }

        $base = ChargeRule::requireBaseAmount($standard, $subject);

        if (! ChargeRule::periodic((string) $standard->charge_method)) {
            return $this->roundMoney($base);
        }

        $months = $this->wholeMonths($start, $end);

        if ($months !== null) {
            return $this->roundMoney(Decimal::mul($base, (string) $months, 8));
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
            $share = Decimal::div(Decimal::mul($base, (string) $days, 8), (string) $daysInMonth, 8);
            $exact = Decimal::add($exact, $share, 8);
            $cursor->addMonth();
        }

        return $this->roundMoney($exact);
    }

    /**
     * 结束日正好是开始日往后推整月再减一天时，返回整月数。
     */
    private function wholeMonths(Carbon $start, Carbon $end): ?int
    {
        for ($months = 1; $months <= 240; $months++) {
            $periodEnd = $start->copy()->addMonthsNoOverflow($months)->subDay();

            if ($periodEnd->equalTo($end)) {
                return $months;
            }

            if ($periodEnd->greaterThan($end)) {
                return null;
            }
        }

        return null;
    }

    /**
     * 一笔基础应收。按月费用是一个月，抄表差额是当前用量。算不出来时返回 null。
     */
    public function fullMonth(FeeStandard $standard, Model $subject): ?string
    {
        $base = ChargeRule::baseAmount($standard, $subject);

        return $base === null ? null : $this->roundMoney($base);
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
}
