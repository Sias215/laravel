<?php

namespace App\Services;

use App\Models\FeeStandard;
use App\Models\House;
use App\Models\Payment;
use App\Models\Storefront;
use App\Models\Vehicle;
use App\Support\ChargeRule;
use App\Support\ChargeSubject;
use App\Support\Decimal;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

class FeeCoverage
{
    public function __construct(private readonly PeriodCharge $charges) {}

    /**
     * 统计日。所选月份就是本月时用今天，这样和待缴费「有效期小于今天」一致。
     * 其他月份用该月最后一天，按当前有效期判断有没有覆盖到那一天。
     */
    public function cutoff(int $year, int $month): string
    {
        $end = Carbon::create($year, $month, 1, 0, 0, 0, 'Asia/Shanghai')->endOfMonth()->startOfDay();
        $today = now('Asia/Shanghai')->startOfDay();

        if ($end->format('Y-m') === $today->format('Y-m')) {
            return $today->toDateString();
        }

        return $end->toDateString();
    }

    public function today(): string
    {
        return now('Asia/Shanghai')->toDateString();
    }

    /**
     * @return array{cutoff_date: string, receivable_amount: string, received_amount: string, arrears_amount: string}
     */
    public function summarize(FeeStandard $standard, int $year, int $month): array
    {
        $cutoff = $this->cutoff($year, $month);
        $received = '0.00';
        $arrears = '0.00';

        $paidIds = ChargeRule::periodic((string) $standard->charge_method)
            ? []
            : $this->paidSubjectIds(
                $standard,
                Carbon::create($year, $month, 1, 0, 0, 0, 'Asia/Shanghai')->startOfDay(),
                Carbon::create($year, $month, 1, 0, 0, 0, 'Asia/Shanghai')->endOfMonth()->startOfDay(),
            );

        foreach ($this->subjects($standard) as $subject) {
            $amount = $this->charges->fullMonth($standard, $subject);

            if ($amount === null) {
                continue;
            }

            if (! ChargeRule::periodic((string) $standard->charge_method)) {
                if (in_array((int) $subject->getKey(), $paidIds, true)) {
                    $received = $this->add($received, $amount);
                } else {
                    $arrears = $this->add($arrears, $amount);
                }

                continue;
            }

            $validUntil = ChargeSubject::readValidity($subject);

            if ($validUntil !== null && $validUntil >= $cutoff) {
                $received = $this->add($received, $amount);
            } else {
                $arrears = $this->add($arrears, $amount);
            }
        }

        return [
            'cutoff_date' => $cutoff,
            'receivable_amount' => $this->add($received, $arrears),
            'received_amount' => $received,
            'arrears_amount' => $arrears,
        ];
    }

    /**
     * 待缴费：有效期为空，或有效期早于今天。传了日期区间时只保留有效期落在区间内的记录。
     *
     * @param  Builder<Model>  $query
     * @return Builder<Model>
     */
    public function overdue(Builder $query, string $column, ?string $start, ?string $end): Builder
    {
        $today = $this->today();

        if ($start !== null && $end !== null) {
            return $query->whereBetween($column, [$start, $end])->where($column, '<', $today);
        }

        return $query->where(function (Builder $inner) use ($column, $today): void {
            $inner->whereNull($column)->orWhere($column, '<', $today);
        });
    }

    /**
     * @return Collection<int, Model>
     */
    private function subjects(FeeStandard $standard): Collection
    {
        return match ($standard->type) {
            FeeStandard::TYPE_HOUSE => House::query()->where('status', 1)->orderBy('id')->get(),
            FeeStandard::TYPE_VEHICLE => Vehicle::query()->orderBy('id')->get(),
            FeeStandard::TYPE_STOREFRONT => Storefront::query()->orderBy('id')->get(),
            default => collect(),
        };
    }

    /**
     * 抄表类费用在这段日期里已经缴过的对象。
     *
     * @return list<int>
     */
    public function paidSubjectIds(FeeStandard $standard, ?Carbon $start, ?Carbon $end): array
    {
        $query = Payment::query()
            ->where('fee_standard_id', $standard->id)
            ->where('subject_type', $standard->type)
            ->where('status', Payment::STATUS_VALID);

        if ($start !== null && $end !== null) {
            $query->where(function ($inner) use ($start, $end): void {
                $inner->where(function ($period) use ($start, $end): void {
                    $period->whereNotNull('period_start')
                        ->whereNotNull('valid_until')
                        ->whereDate('period_start', '<=', $end->toDateString())
                        ->whereDate('valid_until', '>=', $start->toDateString());
                })->orWhere(function ($paid) use ($start, $end): void {
                    $paid->whereNull('period_start')
                        ->whereBetween('paid_at', [
                            $start->copy()->utc(),
                            $end->copy()->endOfDay()->utc(),
                        ]);
                });
            });
        }

        return $query->pluck('subject_id')->map(fn ($id) => (int) $id)->unique()->values()->all();
    }

    private function add(string $left, string $right): string
    {
        return Decimal::add($left, $right, 2);
    }
};
