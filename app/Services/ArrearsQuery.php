<?php

namespace App\Services;

use App\Models\Bill;
use App\Models\FeeStandard;
use App\Models\House;
use App\Support\ChargeSubject;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class ArrearsQuery
{
    /**
     * @param  array{year: int|null, month: int|null, building_id: int|null, type: string|null, unpaid_only: bool}  $filters
     * @return Builder<Bill>
     */
    public function builder(array $filters): Builder
    {
        $query = Bill::query()
            ->with(['feeStandard'])
            ->with(['subject' => function (MorphTo $morphTo) {
                $morphTo->morphWith([
                    House::class => ['building'],
                ]);
            }])
            ->orderBy('due_date')
            ->orderBy('id');

        if ($filters['year'] !== null) {
            $query->where('year', $filters['year']);
        }

        if ($filters['month'] !== null) {
            $query->where('month', $filters['month']);
        }

        if ($filters['building_id'] !== null) {
            $buildingId = $filters['building_id'];
            $query->where('subject_type', FeeStandard::TYPE_HOUSE)
                ->whereIn('subject_id', House::query()->where('building_id', $buildingId)->select('id'));
        }

        if ($filters['type'] !== null) {
            $query->where('subject_type', $filters['type']);
        }

        if ($filters['unpaid_only']) {
            $query->where('status', Bill::STATUS_UNPAID);
        }

        return $query;
    }

    /**
     * @return array{subject_type: string, subject_label: string, owner_name: string, fee_name: string, amount: string, due_date: string, overdue_days: int}
     */
    public function present(Bill $bill): array
    {
        $summary = ChargeSubject::summary($bill);

        return [
            'subject_type' => $summary['subject_type'],
            'subject_label' => $summary['subject_label'],
            'owner_name' => $summary['name'],
            'fee_name' => $bill->feeStandard?->name ?? '',
            'amount' => number_format((float) $bill->amount, 2, '.', ''),
            'due_date' => $bill->due_date->toDateString(),
            'overdue_days' => $this->overdueDays($bill),
        ];
    }

    /**
     * 未缴费且已过最晚缴费日才计算逾期天数，当天到期算 0 天。
     */
    public function overdueDays(Bill $bill): int
    {
        if ($bill->status !== Bill::STATUS_UNPAID) {
            return 0;
        }

        $due = $bill->due_date->copy()->startOfDay();
        $today = now()->startOfDay();

        if ($today->lessThanOrEqualTo($due)) {
            return 0;
        }

        return (int) $due->diffInDays($today);
    }
}
